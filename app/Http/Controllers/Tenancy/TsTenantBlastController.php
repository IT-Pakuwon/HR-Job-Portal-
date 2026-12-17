<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Mail\TenantBlastMail;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantCorrespondent;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Email blast to tenant correspondents. There is no queue worker, so a blast is stored first and
 * then sent a few addresses per request while the popup stays open; it can be resumed later.
 */
class TsTenantBlastController extends Controller
{
    private const BATCH = 5;

    /** Tenant Relation and admins only. */
    public static function canBlast(): bool
    {
        $u = Auth::user();

        return (bool) ($u && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSTR')));
    }

    /** Everything the compose screen picks from. */
    /** Contacts kept on the tenant itself are offered next to the correspondent types, under negative ids. */
    private const PIC_ID = -1;
    private const LESSEE_ID = -2;
    private const TENANT_CONTACTS = [
        self::PIC_ID    => ['PIC', 'picname', 'picemail'],
        self::LESSEE_ID => ['Lessee (Penyewa)', 'lessee_name', 'lessee_email'],
    ];

    public function recipients()
    {
        $this->authorizeBlast();

        $rows = $this->correspondents()
            ->orderBy('t.storename')
            ->get(['c.tenantid', 't.storename', 'tu.floorname', \App\Support\TenantUnit::selectName(), 'c.categoryid', 'k.name as type', 'c.name', 'c.email'])
            ->concat($this->tenantContacts(array_keys(self::TENANT_CONTACTS)));

        // active types, plus retired ones somebody still has
        $types = TsCategory::where('type', TsTenantCorrespondent::TYPE_CATEGORY)
            ->where(fn ($q) => $q->where('status', 'A')->orWhereIn('id', $rows->pluck('categoryid')->unique()->all()))
            ->orderBy('id')
            ->get(['id', 'name']);
        $types = collect(self::TENANT_CONTACTS)->map(fn ($c, $id) => (object) ['id' => $id, 'name' => $c[0]])->values()->concat($types)->values();

        $activeTenants = TsTenant::notFuture()->where('status', 'A')
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->count();

        return response()->json([
            'data'           => $rows,
            'types'          => $types,
            'active_tenants' => $activeTenants,
            'from'           => config('mail.blast_from'),
            'sender'         => $this->sender(),
            'from_domains'   => $this->fromDomains(),
        ]);
    }

    public function index()
    {
        $this->authorizeBlast();

        $this->flagInterrupted();

        $blasts = DB::connection('mysql5')->table('trtenantblast as b')
            ->join('trtenantblastrecipient as r', 'r.blastid', '=', 'b.id')
            ->when(! Auth::user()->isPrimaryAdmin(), fn ($q) => $q->where('b.created_user', Auth::user()->username))
            ->groupBy('b.id', 'b.subject', 'b.body', 'b.from_name', 'b.from_email', 'b.scope', 'b.types', 'b.created_user', 'b.created_datetime')
            ->orderByDesc('b.id')
            ->limit(30)
            ->selectRaw("b.id, b.subject, b.body, b.from_name, b.from_email, b.scope, b.types, b.created_user, b.created_datetime, count(*) as total,
                sum(r.status = 'S') as sent, sum(r.status = 'F') as failed, sum(r.status = 'P') as pending")
            ->get();

        return response()->json(['data' => $blasts]);
    }

    /** Sends the message to the signed-in user only. */
    public function test(Request $request)
    {
        $this->authorizeBlast();
        $data = $this->message($request);

        $email = $this->ownEmail();
        abort_unless($email, 422, 'Your account has no email address to send the test to.');

        try {
            Mail::mailer('blast')->to($email)
                ->send(new TenantBlastMail('[TEST] ' . $data['subject'], $data['body'], $data['from_name'], $data['from_email']));
        } catch (\Throwable $e) {
            Log::warning('Tenant blast test failed: ' . $e->getMessage());

            return response()->json(['message' => 'The test email could not be sent: ' . $e->getMessage()], 500);
        }

        return response()->json(['email' => $email]);
    }

    /** Saves the blast and its recipient list. Nothing is sent yet. */
    public function store(Request $request)
    {
        $this->authorizeBlast();
        $data = $this->message($request) + $request->validate([
            'scope'       => 'required|in:all,selected',
            'tenantids'   => 'nullable|array',
            'tenantids.*' => 'string|max:20',
            'typeids'     => 'nullable|array',
            'typeids.*'   => 'integer',
            'excluded'    => 'nullable|array',
            'excluded.*'  => 'string|max:150',
            'extra'       => 'nullable|array|max:500',
            'extra.*'     => 'email|max:150',
            'cc'          => 'nullable|array|max:20',
            'cc.*'        => 'email|max:150',
        ], [], ['extra.*' => 'To address', 'cc.*' => 'CC address']);

        $lower = fn (array $emails) => collect($emails)->map(fn ($e) => mb_strtolower(trim($e)))->unique()->values();
        $typeIds = $data['typeids'] ?? [];
        $tenantIds = $data['tenantids'] ?? [];

        // the selected tenants' addresses come from the database
        $rows = $typeIds && ($data['scope'] === 'all' || $tenantIds)
            ? $this->correspondents()
                ->whereIn('c.categoryid', $typeIds)
                ->when($data['scope'] === 'selected', fn ($q) => $q->whereIn('c.tenantid', $tenantIds))
                ->orderBy('t.storename')
                ->get(['t.storename', 'c.name', 'c.email'])
                ->concat($this->tenantContacts($typeIds, $data['scope'] === 'selected' ? $tenantIds : null))
            : collect();

        // one email per address, even when it stands for several tenants or roles
        $to = $rows
            ->filter(fn ($r) => filter_var(trim($r->email), FILTER_VALIDATE_EMAIL))
            ->groupBy(fn ($r) => mb_strtolower(trim($r->email)))
            ->except($lower($data['excluded'] ?? [])->all());
        $typed = $lower($data['extra'] ?? [])->reject(fn ($email) => $to->has($email));

        abort_if($to->isEmpty() && $typed->isEmpty(), 422, 'Add at least one To address.');

        $cc = $lower($data['cc'] ?? [])->reject(fn ($email) => $to->has($email) || $typed->contains($email));

        $row = fn (string $role, string $email, $matches = null) => [
            'role'             => $role,
            'email'            => $email,
            'name'             => $matches ? (mb_substr($matches->pluck('name')->filter()->unique()->implode(', '), 0, 500) ?: null) : null,
            'tenants'          => $matches?->pluck('storename')->unique()->implode(', '),
            'status'           => 'P',
            'updated_datetime' => now(),
        ];
        // To first, so the copies go out after the tenants have theirs
        $recipients = $to->map(fn ($matches, $email) => $row('TO', $email, $matches))->values()
            ->concat($typed->map(fn ($email) => $row('TO', $email)))
            ->concat($cc->map(fn ($email) => $row('CC', $email)));

        $db = DB::connection('mysql5');
        $typeNames = $rows->isEmpty() ? '' : collect(self::TENANT_CONTACTS)->only($typeIds)->pluck(0)
            ->concat(TsCategory::whereIn('id', $typeIds)->orderBy('id')->pluck('name'))->implode(', ');

        $id = $db->transaction(function () use ($db, $data, $recipients, $typeNames) {
            $id = $db->table('trtenantblast')->insertGetId([
                'subject'          => $data['subject'],
                'body'             => $data['body'],
                'scope'            => strtoupper($data['scope']),
                'types'            => mb_substr($typeNames, 0, 500) ?: null,
                'from_name'        => $data['from_name'],
                'from_email'       => $data['from_email'],
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);

            $recipients->map(fn ($recipient) => ['blastid' => $id] + $recipient)
                ->chunk(200)
                ->each(fn ($chunk) => $db->table('trtenantblastrecipient')->insert($chunk->values()->all()));

            return $id;
        });

        return response()->json($this->progress($id));
    }

    /** Sends the next few waiting addresses and reports where the blast stands. */
    public function send($id)
    {
        $blast = $this->blast($id);
        $this->abortUnlessMailReady();
        $db = DB::connection('mysql5');
        $this->flagInterrupted();
        $senderName = $blast->from_name ?: config('mail.blast_from.name');
        $senderEmail = $blast->from_email ?: config('mail.blast_from.address');

        // claimed under a lock, so two open windows never send the same address
        $batch = $db->transaction(function () use ($db, $blast) {
            $rows = $db->table('trtenantblastrecipient')->where('blastid', $blast->id)->where('status', 'P')
                ->orderBy('id')->limit(self::BATCH)->lockForUpdate()->get();
            $db->table('trtenantblastrecipient')->whereIn('id', $rows->pluck('id'))
                ->update(['status' => 'I', 'updated_datetime' => now()]);

            return $rows;
        });

        foreach ($batch as $recipient) {
            try {
                Mail::mailer('blast')->to($recipient->email)
                    ->send(new TenantBlastMail($blast->subject, $blast->body, $senderName, $senderEmail));
                $result = ['status' => 'S', 'error' => null, 'sent_datetime' => now()];
            } catch (\Throwable $e) {
                Log::warning("Tenant blast {$blast->id} to {$recipient->email} failed: " . $e->getMessage());
                $result = ['status' => 'F', 'error' => mb_substr($e->getMessage(), 0, 500)];
            }
            $db->table('trtenantblastrecipient')->where('id', $recipient->id)->update($result + ['updated_datetime' => now()]);
        }

        return response()->json($this->progress($blast->id));
    }

    /** Puts the failed addresses back in the waiting list. */
    public function retry($id)
    {
        $blast = $this->blast($id);

        DB::connection('mysql5')->table('trtenantblastrecipient')
            ->where('blastid', $blast->id)->where('status', 'F')
            ->update(['status' => 'P', 'error' => null, 'updated_datetime' => now()]);

        return response()->json($this->progress($blast->id));
    }

    private function authorizeBlast(): void
    {
        abort_unless(self::canBlast(), 403, 'Only Tenant Relation or an admin can send an email blast.');
    }

    /** A blast belongs to who created it; admins may handle any. */
    private function blast($id): object
    {
        $this->authorizeBlast();
        $blast = DB::connection('mysql5')->table('trtenantblast')->where('id', $id)->first();
        abort_unless($blast, 404);
        abort_unless(Auth::user()->isPrimaryAdmin() || $blast->created_user === Auth::user()->username, 403);

        return $blast;
    }

    /**
     * The PIC / Lessee of active tenants on the sites the user may see, shaped like a correspondent row.
     * @param int[] $ids PIC_ID and/or LESSEE_ID (other ids are ignored)
     * @param int[]|null $tenantIds only these tenants
     */
    private function tenantContacts(array $ids, ?array $tenantIds = null)
    {
        $sites = TenantRelationScope::siteIds();
        $rows = collect();

        foreach (self::TENANT_CONTACTS as $id => [$label, $nameColumn, $emailColumn]) {
            if (! in_array($id, $ids, true)) continue;

            $rows = $rows->concat(DB::connection('mysql5')->table('mstenant as t')
                ->leftJoin('msunit as tu', 'tu.unitid', '=', 't.unitid')
                ->where('t.status', 'A')
                ->whereRaw("coalesce(t.unittype, '') <> ?", [TsTenant::FUTURE_TYPE])
                ->whereRaw("trim(coalesce(t.{$emailColumn}, '')) <> ''")
                ->when($sites !== null, fn ($q) => $q->whereIn('t.siteid', $sites))
                ->when($tenantIds !== null, fn ($q) => $q->whereIn('t.tenantid', $tenantIds))
                ->orderBy('t.storename')
                ->get(['t.tenantid as tenantid', 't.storename', 'tu.floorname', \App\Support\TenantUnit::selectName(), "t.{$nameColumn} as name", "t.{$emailColumn} as email"])
                ->map(function ($r) use ($id, $label) {
                    $r->categoryid = $id;
                    $r->type = $label;

                    return $r;
                }));
        }

        return $rows;
    }

    /** Active correspondents of active tenants on the sites the user may see. */
    private function correspondents()
    {
        $sites = TenantRelationScope::siteIds();

        return DB::connection('mysql5')->table('mstenantcorrespondent as c')
            ->join('mstenant as t', 't.tenantid', '=', 'c.tenantid')
            ->join('mscategory as k', 'k.id', '=', 'c.categoryid')
            ->leftJoin('msunit as tu', 'tu.unitid', '=', 't.unitid')
            ->where('c.status', 'A')
            ->where('t.status', 'A')
            ->when($sites !== null, fn ($q) => $q->whereIn('t.siteid', $sites));
    }

    /** @return string[] domains a sender address may be on */
    private function fromDomains(): array
    {
        return array_values(array_filter(array_map(
            fn ($domain) => mb_strtolower(trim($domain)),
            explode(',', (string) config('mail.blast_from_domains'))
        )));
    }

    private function abortUnlessMailReady(): void
    {
        abort_unless(config('mail.mailers.blast.host'), 422, 'The Email Blast mail server is not set up (BLAST_MAIL_HOST).');
    }

    /** The default sender: the signed-in user. The mail server only sends for its own domains, so another address falls back to the standard one. */
    private function sender(): array
    {
        $user = Auth::user();
        $standard = config('mail.blast_from');
        $email = trim((string) ($user->email ?? ''));
        $ok = filter_var($email, FILTER_VALIDATE_EMAIL) && in_array(mb_strtolower(Str::afterLast($email, '@')), $this->fromDomains(), true);

        return [
            'name'    => trim((string) ($user->name ?? '')) ?: ($standard['name'] ?? ''),
            'address' => $ok ? $email : ($standard['address'] ?? ''),
        ];
    }

    /** Sender, subject and body, the body reduced to plain formatting. */
    private function message(Request $request): array
    {
        $this->abortUnlessMailReady();

        $domains = $this->fromDomains();
        $data = $request->validate([
            'from_name'  => 'required|string|max:100',
            // the mail server only sends for its own domains, and nobody should pose as an outsider
            'from_email' => ['required', 'email', 'max:150', function ($attribute, $value, $fail) use ($domains) {
                if (! in_array(mb_strtolower(Str::afterLast($value, '@')), $domains, true)) {
                    $fail('The sender email must end with @' . implode(' or @', $domains) . '.');
                }
            }],
            'subject'    => 'required|string|max:200',
            'body'       => 'required|string|max:100000',
        ], [], ['from_name' => 'sender name', 'from_email' => 'sender email']);

        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,u,s,h1,h2,h3,ul,ol,li,a[href],blockquote');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $data['body'] = (new \HTMLPurifier($config))->purify($data['body']);

        abort_if(trim(html_entity_decode(strip_tags($data['body']))) === '', 422, 'The message is empty.');

        return $data;
    }

    private function ownEmail(): ?string
    {
        $email = Auth::user()->notification_email ?: Auth::user()->email;

        return filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
    }

    /** A request that died mid-send leaves rows "sending": shown as failed, to be retried on purpose. */
    private function flagInterrupted(): void
    {
        DB::connection('mysql5')->table('trtenantblastrecipient')
            ->where('status', 'I')->where('updated_datetime', '<', now()->subMinutes(10))
            ->update(['status' => 'F', 'error' => 'Interrupted while sending: it may already have arrived.', 'updated_datetime' => now()]);
    }

    private function progress(int $id): array
    {
        $table = fn () => DB::connection('mysql5')->table('trtenantblastrecipient')->where('blastid', $id);
        $counts = $table()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'id'      => $id,
            'total'   => (int) $counts->sum(),
            'sent'    => (int) ($counts['S'] ?? 0),
            'failed'  => (int) ($counts['F'] ?? 0),
            'pending' => (int) ($counts['P'] ?? 0),
            'errors'  => $table()->where('status', 'F')->orderByDesc('id')->limit(20)->get(['email', 'error']),
        ];
    }
}
