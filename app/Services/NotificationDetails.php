<?php

namespace App\Services;

use App\Models\MsCompany;
use App\Models\TrAccess;
use App\Models\TrAgreement;
use App\Models\TrIMBudget;
use App\Models\TrItrecommend;
use App\Models\TrTicket;
use App\Models\User;
use App\Models\ViewDasAll;
use App\Models\ViewJobApply;
use App\Models\ViewtrPurch;
use App\Models\Viewtrxall;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

// Extra document information for the bell's right drawer: document type, subject, company, department,
// requester and document date. Adds 'type', 'subject' and 'details' to the items it can resolve.
class NotificationDetails
{
    private const TYPES = [
        'CS' => 'Canvass Sheet', 'PB' => 'SPPB', 'PJ' => 'SPPJ', 'PK' => 'SPPK', 'PT' => 'SPPT',
        'RB' => 'SPB', 'GR' => 'Receipt', 'IS' => 'Issue', 'WO' => 'Work Order', 'BA' => 'BAST',
        'CA' => 'CALR', 'IM' => 'IM Budget', 'ITR' => 'IT Recommendation', 'ACR' => 'Access Request',
        'VCR' => 'Voucher Taxi', 'BCR' => 'Booking Car', 'JAP' => 'Job Application', 'TRN' => 'Training',
    ];

    // Items that are not about one document row.
    private const SKIP_PREFIXES = ['MAIL_', 'VPLEXP_', 'TRNPUB_', 'BAST_JOB_'];

    public static function attach(string $username, array $items): array
    {
        $wanted = collect($items)->reject(fn ($i) => str_starts_with((string) $i['key'], 'MAIL_')
            || collect(self::SKIP_PREFIXES)->contains(fn ($p) => str_starts_with((string) $i['key'], $p)));

        if ($wanted->isEmpty()) {
            return $items;
        }

        try {
            $cacheKey = 'doc_notif_detail_' . md5($username . '|' . $wanted->pluck('key')->sort()->implode(','));
            $details  = Cache::remember($cacheKey, now()->addMinutes(5), fn () => self::build($wanted));
        } catch (\Throwable $e) {
            report($e); // the list itself must still load

            return $items;
        }

        return array_map(fn ($i) => array_merge($i, $details[$i['key']] ?? []), $items);
    }

    // [item key => ['type' => ?, 'subject' => ?, 'details' => [['label' =>, 'value' =>], ...]]]
    private static function build(Collection $items): array
    {
        $docids = $items->pluck('docid')->map(fn ($d) => trim((string) $d))->filter()->unique()->values()->all();
        $docs   = []; // upper docid => list of candidate documents (a docid can repeat across companies)

        $add = function (string $docid, array $doc) use (&$docs) {
            $docs[strtoupper(trim($docid))][] = array_map(fn ($v) => trim((string) $v), $doc);
        };

        $fetch = function (callable $query) {
            try {
                return $query();
            } catch (\Throwable $e) {
                report($e);

                return collect();
            }
        };

        // Module tables first: they carry richer fields than the summary views.
        foreach ($fetch(fn () => TrAgreement::whereIn('agreement_id', $docids)->whereNull('deleted_at')->get()) as $r) {
            $add($r->agreement_id, [
                'cpny' => $r->cpny_id, 'type' => 'Legal Agreement' . ($r->agreement_type ? ' · ' . $r->agreement_type : ''),
                'subject' => $r->trade_name ?: $r->business_name, 'unit' => collect([$r->floor_id, $r->unit_id])->filter()->implode(' / '),
                'date' => $r->agreement_date,
            ]);
        }

        foreach ($fetch(fn () => TrTicket::whereIn('ticketid', $docids)->get()) as $r) {
            $add($r->ticketid, [
                'cpny' => $r->cpny_id, 'type' => 'Ticket', 'subject' => $r->issue_summary, 'department' => $r->department_id,
                'requester' => $r->user_peminta ?: $r->created_by, 'date' => $r->ticketdate,
            ]);
        }

        $modules = [
            [TrIMBudget::class, 'imbudgetid', 'imbudgetdate', 'IM Budget'],
            [TrItrecommend::class, 'docid', 'itrecommend_date', 'IT Recommendation'],
            [TrAccess::class, 'docid', 'access_date', 'Access Request'],
        ];
        foreach ($modules as [$model, $idCol, $dateCol, $type]) {
            foreach ($fetch(fn () => $model::whereIn($idCol, $docids)->get()) as $r) {
                $add($r->{$idCol}, [
                    'cpny' => $r->cpny_id, 'type' => $type, 'subject' => $r->keperluan, 'department' => $r->department_id,
                    'requester' => $r->user_peminta ?: $r->created_by, 'date' => $r->{$dateCol},
                ]);
            }
        }

        $missing = array_values(array_filter($docids, fn ($d) => !isset($docs[strtoupper($d)])));
        if ($missing) {
            foreach ([Viewtrxall::class, ViewJobApply::class, ViewtrPurch::class, ViewDasAll::class] as $view) {
                foreach ($fetch(fn () => $view::whereIn('docid', $missing)->get()) as $r) {
                    $code = strtoupper(trim((string) $r->doctype));
                    $add($r->docid, [
                        'cpny' => $r->cpnyid, 'type' => self::TYPES[$code] ?? $code, 'subject' => $r->infohd,
                        'department' => $r->departementid, 'requester' => $r->created_user, 'date' => $r->docdate,
                    ]);
                }
            }
        }

        $matched = [];
        foreach ($items as $item) {
            $candidates = collect($docs[strtoupper(trim((string) $item['docid']))] ?? []);
            $cpny       = strtoupper(trim((string) ($item['cpnyid'] ?? '')));
            // Never show another company's document that happens to share the number.
            $doc = $cpny !== ''
                ? $candidates->first(fn ($d) => strtoupper($d['cpny'] ?? '') === $cpny)
                : ($candidates->count() === 1 ? $candidates->first() : null);

            if ($doc) {
                $matched[$item['key']] = $doc;
            }
        }

        $companies = $fetch(fn () => MsCompany::whereIn('cpny_id', collect($matched)->pluck('cpny')->filter()->unique()->values()->all())
            ->pluck('cpny_name', 'cpny_id'));

        $requesters = collect($matched)->pluck('requester')->filter()->map(fn ($u) => strtolower($u))->unique()->values()->all();
        $names      = $requesters
            ? $fetch(fn () => User::whereIn(\DB::raw('lower(username)'), $requesters)->get(['username', 'name'])
                ->mapWithKeys(fn ($u) => [strtolower(trim($u->username)) => $u->name]))
            : collect();

        return array_map(function (array $doc) use ($companies, $names) {
            $requester = $doc['requester'] ?? '';
            $requester = strtolower($requester) === 'system' ? '' : ($names[strtolower($requester)] ?? $requester);

            try {
                $date = !empty($doc['date']) ? Carbon::parse($doc['date'])->format('d M Y') : '';
            } catch (\Throwable $e) {
                $date = '';
            }

            $rows = [
                'Company'    => $companies[$doc['cpny'] ?? ''] ?? ($doc['cpny'] ?? ''),
                'Department' => $doc['department'] ?? '',
                'Unit'       => $doc['unit'] ?? '',
                'Requester'  => $requester,
                'Doc date'   => $date,
            ];

            return [
                'type'    => $doc['type'] ?? '',
                'subject' => \Illuminate\Support\Str::limit(trim(strip_tags($doc['subject'] ?? '')), 200),
                'details' => collect($rows)->filter(fn ($v) => $v !== '')
                    ->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values()->all(),
            ];
        }, $matched);
    }
}
