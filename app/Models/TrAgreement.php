<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrAgreement extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'tr_agreement';

    protected $fillable = [
        'agreement_id', 'renewal_sequence', 'agreement_date', 'prev_agreement_id', 'parent_agreement_id', 'agreement_type', 'cpny_id', 'site_id',
        'business_id', 'business_name', 'tenant_no', 'trade_name', 'property_cd', 'floor_id', 'unit_id', 'floor_loi', 'unit_loi',
        'business_address', 'pic_penyewa', 'pic_phonenumber_penyewa', 'pic_email_penyewa', 'pic_legal', 'pic_leasing',
        'no_psm_or_addendum', 'psm_or_addendum_date', 'psm_or_addendum_delivery_date',
        'agreement_step_id', 'agreement_step_order', 'agreement_step_created_user', 'agreement_step_created_at',
        'status', 'created_user', 'created_at', 'updated_user', 'updated_at', 'deleted_by', 'deleted_at',
    ];

    public function activities()
    {
        return $this->hasMany(TrAgreementActivity::class, 'agreement_id', 'agreement_id');
    }

    public function attachments()
    {
        return $this->hasMany(TrAgreementAttachment::class, 'agreement_id', 'agreement_id');
    }

    public function documents()
    {
        return $this->hasMany(TrAgreementDocument::class, 'agreement_id', 'agreement_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_user', 'username');
    }

    // Tenant contacts (PIC), primary first. Read through contactList(), which also covers agreements without rows.
    public function contacts()
    {
        return $this->hasMany(TrAgreementContact::class, 'agreement_id', 'agreement_id')
            ->whereNull('deleted_at')
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    // [[name, phone, email, primary]], primary first. Falls back to the single contact kept on the agreement.
    public function contactList(): array
    {
        $rows = $this->relationLoaded('contacts') ? $this->getRelation('contacts') : $this->contacts()->get();

        if ($rows->isEmpty()) {
            $one = ['name' => $this->pic_penyewa, 'phone' => $this->pic_phonenumber_penyewa, 'email' => $this->pic_email_penyewa];

            return array_filter($one) ? [$one + ['primary' => true]] : [];
        }

        return $rows->map(fn ($c) => [
            'name' => $c->contact_name,
            'phone' => $c->contact_phone,
            'email' => $c->contact_email,
            'primary' => (bool) $c->is_primary,
        ])->values()->all();
    }

    // Every tenant contact's email address (the recipients of Surat 1 / Surat 2).
    public function contactEmails(): array
    {
        return collect($this->contactList())
            ->pluck('email')
            ->map(fn ($email) => trim((string) $email))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique(fn ($email) => strtolower($email))
            ->values()
            ->all();
    }

    /**
     * Saves the rows from TrAgreementContact::prepare() (primary first); null leaves the contacts as they are.
     * A change retires the old rows and writes the new set. The caller saves the primary onto the agreement.
     */
    public function syncContacts(?array $rows, string $username): void
    {
        if ($rows === null) {
            return;
        }

        $shape = fn ($c) => [$c['name'], $c['phone'], $c['email']];
        $current = $this->contacts()->get()->map(fn ($c) => [$c->contact_name, $c->contact_phone, $c->contact_email])->all();

        $this->unsetRelation('contacts');

        if ($current === array_map($shape, $rows)) {
            return;
        }

        TrAgreementContact::query()
            ->where('agreement_id', $this->agreement_id)
            ->whereNull('deleted_at')
            ->update(['status' => 'X', 'deleted_by' => $username, 'deleted_at' => now()]);

        foreach (array_values($rows) as $i => $row) {
            TrAgreementContact::create([
                'agreement_id' => $this->agreement_id,
                'cpny_id' => $this->cpny_id,
                'contact_name' => $row['name'],
                'contact_phone' => $row['phone'],
                'contact_email' => $row['email'],
                'is_primary' => $i === 0,
                'sort_order' => $i,
                'status' => 'A',
                'created_by' => $username,
            ]);
        }
    }

    /**
     * pic_legal/pic_leasing hold a comma-separated list of usernames (same
     * convention as User.cpny_id/department_id elsewhere in this app), since
     * more than one PIC can be assigned.
     */
    public static function splitPicList(?string $value): array
    {
        return collect(explode(',', (string) $value))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();
    }

    public static function joinPicList(array $usernames): ?string
    {
        $clean = collect($usernames)
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        return $clean->isEmpty() ? null : $clean->implode(',');
    }

    public function picLegalList(): array
    {
        return self::splitPicList($this->pic_legal);
    }

    public function picLeasingList(): array
    {
        return self::splitPicList($this->pic_leasing);
    }

    /**
     * Comma-joined display names for a PIC username list; a username with no
     * matching user falls back to the raw username.
     */
    public static function picDisplayNames(array $usernames): string
    {
        if (! $usernames) {
            return '';
        }

        $names = \App\Models\User::query()
            ->whereIn('username', $usernames)
            ->pluck('name', 'username')
            ->mapWithKeys(fn ($name, $username) => [strtolower($username) => $name]);

        return collect($usernames)
            ->map(fn ($u) => $names->get(strtolower($u)) ?: $u)
            ->implode(', ');
    }

    public function hasPic(string $username): bool
    {
        $username = strtolower(trim($username));

        return in_array($username, array_map('strtolower', $this->picLegalList()), true)
            || in_array($username, array_map('strtolower', $this->picLeasingList()), true);
    }

    // PSM/OLA: the creator and the PIC Legal(s) may change the agreement.
    public function canBeUpdatedBy(string $username): bool
    {
        $username = strtolower(trim($username));

        return $username !== ''
            && ($username === strtolower((string) $this->created_user)
                || in_array($username, array_map('strtolower', $this->picLegalList()), true));
    }

    // Types made by New Agreement (PSM / OLA / Addendum). Agreement FU never handles these.
    public const NEW_AGREEMENT_TYPES = ['PSM', 'OLA', 'PEMBUATAN', 'ADDENDUM', 'OTHERS'];

    // Agreement FU's Job tab lists PSM / OLA, Addendum and Others agreements; creating the follow-up
    // converts that row in place to the matching FU type (Mall PSM -> FU_PSM, Office OLA -> FU_OLA,
    // Addendum -> FU_ADDENDUM, Others -> FU_OTHERS). Each can have one follow-up: the converted row leaves the Job tab.
    public const FU_SOURCE_TYPES = ['PSM', 'OLA', 'ADDENDUM', 'OTHERS'];

    // An Others agreement may also skip the follow-up: the Job tab can complete it directly, with notes.
    public const TYPE_OTHERS = 'OTHERS';

    public const FU_TYPES = ['FU_PSM', 'FU_OLA', 'FU_ADDENDUM', 'FU_OTHERS'];

    // Follow-ups of a PSM / OLA: the only ones that can still be the parent of an Addendum / Others.
    public const FU_PARENT_TYPES = ['FU_PSM', 'FU_OLA'];

    public const FU_SOURCE_BY_TYPE = ['FU_PSM' => 'PSM', 'FU_OLA' => 'OLA', 'FU_ADDENDUM' => 'ADDENDUM', 'FU_OTHERS' => 'OTHERS'];

    public static function fuTypeFor(?string $type): ?string
    {
        return array_search($type, self::FU_SOURCE_BY_TYPE, true) ?: null;
    }

    // Activity written by Agreement FU's Revert.
    public const ACTIVITY_FU_REVERT = 'FU_REVERT';

    // A follow-up reverted from Agreement FU and still on Hold: it waits there while its data is updated in
    // New Agreement. The revert's activity carries the step order of that Hold, so any later step change
    // (Activate, Cancel, another Hold) ends this state by itself.
    public function scopeRevertedOnHold($query)
    {
        return $query->where('tr_agreement.agreement_step_id', 'HOLD')->whereExists(fn ($sub) => $sub
            ->selectRaw('1')
            ->from('tr_agreement_activity as rv')
            ->whereNull('rv.deleted_at')
            ->where('rv.agreement_activity_type', self::ACTIVITY_FU_REVERT)
            ->whereColumn('rv.agreement_id', 'tr_agreement.agreement_id')
            ->whereColumn('rv.agreement_step_order', 'tr_agreement.agreement_step_order'));
    }

    public function isRevertedOnHold(): bool
    {
        return static::query()->whereKey($this->getKey())->revertedOnHold()->exists();
    }

    // Agreement FU's own agreements: everything except the New Agreement types.
    public function scopeFollowUp($query)
    {
        return $query->where(fn ($q) => $q->whereNull('agreement_type')->orWhereNotIn('agreement_type', self::NEW_AGREEMENT_TYPES));
    }

    // Addendums still Active that were made from this agreement (it can't be cancelled while they are).
    public static function activeAddendumIds(string $agreementId): array
    {
        return static::query()
            ->whereNull('deleted_at')
            ->where('agreement_type', 'ADDENDUM')
            ->where('agreement_step_id', 'ACTIVE')
            ->where('prev_agreement_id', $agreementId)
            ->pluck('agreement_id')
            ->all();
    }

    public function scopeWherePicLegal($query, string $username)
    {
        return $query->whereRaw("(',' || pic_legal || ',') ILIKE ?", ['%,'.$username.',%']);
    }

    public function scopeWherePicLeasing($query, string $username)
    {
        return $query->whereRaw("(',' || pic_leasing || ',') ILIKE ?", ['%,'.$username.',%']);
    }

    public function scopeWherePicLegalOrLeasing($query, string $username)
    {
        return $query->where(function ($q) use ($username) {
            $q->whereRaw("(',' || pic_legal || ',') ILIKE ?", ['%,'.$username.',%'])
                ->orWhereRaw("(',' || pic_leasing || ',') ILIKE ?", ['%,'.$username.',%']);
        });
    }
}
