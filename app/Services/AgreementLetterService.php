<?php

namespace App\Services;

use App\Models\TrAgreement;
use App\Models\TrAgreementLetter;
use Carbon\Carbon;
use Illuminate\Database\QueryException;

/**
 * Data behind the OFFICE (OLA) Surat 1 / Surat 2 letters: the running letter
 * number, the document the letter is about (one per follow-up), and the unit text.
 */
class AgreementLetterService
{
    public const SRT1 = 'SRT1';
    public const SRT2 = 'SRT2';

    protected const ORDINALS = [
        1 => 'Pertama', 2 => 'Kedua', 3 => 'Ketiga', 4 => 'Keempat', 5 => 'Kelima',
        6 => 'Keenam', 7 => 'Ketujuh', 8 => 'Kedelapan', 9 => 'Kesembilan', 10 => 'Kesepuluh',
    ];

    protected const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    // Office (OLA) and Mall (PSM) agreements get their own numbered letter;
    // every other type keeps the generic one.
    public static function isOffice(TrAgreement $agreement): bool
    {
        return strtoupper(trim((string) $agreement->property_cd)) === 'OFF'
            || in_array($agreement->agreement_type, ['OLA', 'FU_OLA'], true);
    }

    public static function isMall(TrAgreement $agreement): bool
    {
        return strtoupper(trim((string) $agreement->property_cd)) === 'MALL'
            || in_array($agreement->agreement_type, ['PSM', 'FU_PSM'], true);
    }

    // 'office' | 'mall' | null (null = generic letter).
    public static function kind(TrAgreement $agreement): ?string
    {
        return match (true) {
            // Others has no letter of its own yet; it keeps the generic ones whatever its property.
            in_array($agreement->agreement_type, ['OTHERS', 'FU_OTHERS'], true) => null,
            self::isOffice($agreement) => 'office',
            self::isMall($agreement) => 'mall',
            default => null,
        };
    }

    public function profile(TrAgreement $agreement): array
    {
        $all = config('agreement_letters.'.self::kind($agreement), []);

        return array_replace_recursive($all['default'] ?? [], $all[$agreement->cpny_id] ?? []);
    }

    /**
     * The "dikirimkan kepada kami ke alamat" lines. A company with its own address in
     * config/agreement_letters.php uses it; every other one gets the Legal Department at
     * Gandaria 8, attention to the agreement's PIC Legal.
     *
     * @return array<int, array{text: string, bold?: bool}>
     */
    public function returnAddress(TrAgreement $agreement, string $companyName): array
    {
        if ($configured = $this->profile($agreement)['return_address'] ?? []) {
            return $configured;
        }

        $attention = TrAgreement::picDisplayNames($agreement->picLegalList());

        return [
            ['text' => $companyName, 'bold' => true],
            ['text' => 'Legal Department', 'bold' => true],
            ['text' => 'Gandaria 8 Office Tower, 32nd Floor'],
            ['text' => 'Jl. Sultan Iskandar Muda'],
            ['text' => 'Kebayoran Lama'],
            ['text' => 'Jakarta Selatan'],
            ['text' => 'Tel. 021-2900 8000'],
            ['text' => 'U.p.: '.($attention ?: '-')],
        ];
    }

    /**
     * The letter issued for this agreement's current follow-up cycle, created
     * on first use. Idempotent: a retry, the Surat 2 email re-printing Surat 1,
     * and the escalation email re-printing Surat 2 all get the same number.
     */
    public function letter(TrAgreement $agreement, string $type, $sentAt): TrAgreementLetter
    {
        $order = (float) $agreement->agreement_step_order;

        $find = fn () => TrAgreementLetter::query()
            ->where('agreement_id', $agreement->agreement_id)
            ->where('agreement_step_order', $order)
            ->where('letter_type', $type)
            ->first();

        if ($existing = $find()) {
            return $existing;
        }

        $sentAt = Carbon::parse($sentAt);
        $profile = $this->profile($agreement);

        // The unique indexes make a concurrent allocation fail instead of
        // duplicating a number; just take the next one.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $seq = max(
                (int) ($profile['seq_floor'] ?? 0),
                (int) TrAgreementLetter::query()
                    ->where('cpny_id', $agreement->cpny_id)
                    ->where('letter_year', $sentAt->year)
                    ->max('letter_seq')
            ) + 1;

            $segments = array_filter([
                'LGL-'.($profile['code'] ?: $agreement->cpny_id),
                $profile['property_code'] ?? null,
                self::ROMAN_MONTHS[$sentAt->month],
                $sentAt->year,
            ]);

            try {
                return TrAgreementLetter::create([
                    'agreement_id' => $agreement->agreement_id,
                    'agreement_step_order' => $order,
                    'letter_type' => $type,
                    'cpny_id' => $agreement->cpny_id,
                    'letter_year' => $sentAt->year,
                    'letter_seq' => $seq,
                    'letter_no' => $seq.'/'.implode('/', $segments),
                    'sent_at' => $sentAt,
                ]);
            } catch (QueryException $e) {
                if ($existing = $find()) {
                    return $existing;
                }

                if ($attempt === 4) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Could not allocate a letter number for '.$agreement->agreement_id);
    }

    /**
     * The document the letter is about, as its numbered list. A PSM/OLA and each of its
     * Addenda have their own follow-up (and so their own letter / email), so they are never
     * combined: a PSM/OLA lists only itself, an Addendum (or its follow-up, FU_ADDENDUM) only
     * itself, numbered by its place among the Addenda of the same PSM/OLA.
     *
     * @return array<int, array{label: string, no: string, date: ?Carbon}>
     */
    public function documents(TrAgreement $agreement): array
    {
        if (! in_array($agreement->agreement_type, ['ADDENDUM', 'FU_ADDENDUM'], true)) {
            return [$this->documentRow('Perjanjian Sewa Menyewa', $agreement)];
        }

        $n = 1;

        if ($agreement->parent_agreement_id) {
            $ids = $this->liveAgreements()
                ->where('parent_agreement_id', $agreement->parent_agreement_id)
                ->whereIn('agreement_type', ['ADDENDUM', 'FU_ADDENDUM'])
                ->orderBy('id')
                ->pluck('agreement_id')
                ->all();

            $n = max(1, array_search($agreement->agreement_id, $ids, true) + 1);
        }

        return [$this->documentRow('Addendum '.(self::ORDINALS[$n] ?? 'Ke-'.$n), $agreement)];
    }

    protected function liveAgreements()
    {
        return TrAgreement::query()
            ->where('status', '<>', 'X')
            ->whereNull('deleted_at');
    }

    protected function documentRow(string $label, TrAgreement $source): array
    {
        return [
            'label' => $label,
            'no' => filled($source->no_psm_or_addendum) ? $source->no_psm_or_addendum : '-',
            'date' => $source->psm_or_addendum_date ? Carbon::parse($source->psm_or_addendum_date) : null,
        ];
    }

    /**
     * "Lantai 15 Unit E, F, G, H" from Floor LOI / Unit LOI, each falling back to floor_id / unit_id
     * when blank. A fallback unit id ending in a letter range (OTBOAC150000E-H) prints just the letters.
     */
    public function unitText(TrAgreement $agreement): string
    {
        $unit = trim((string) $agreement->unit_id);

        if (preg_match('/([A-Z])-([A-Z])$/', $unit, $m) && $m[1] <= $m[2]) {
            $unit = implode(', ', range($m[1], $m[2]));
        }

        return $this->floorUnitText($agreement, $unit);
    }

    /**
     * "Lantai 3 Unit 208" from Floor LOI / Unit LOI, each falling back to floor_id / unit_id when blank.
     */
    public function mallUnitText(TrAgreement $agreement): string
    {
        return $this->floorUnitText($agreement, trim((string) $agreement->unit_id));
    }

    protected function floorUnitText(TrAgreement $agreement, string $fallbackUnit): string
    {
        $floor = trim((string) $agreement->floor_loi) ?: trim((string) $agreement->floor_id);
        $unit = trim((string) $agreement->unit_loi) ?: $fallbackUnit;

        $parts = [];

        // Legal types these freely, so "LANTAI 3" must not come out as "Lantai LANTAI 3".
        foreach (['Lantai' => $floor, 'Unit' => $unit] as $label => $value) {
            $value = preg_replace('/^'.$label.'\b\s*/i', '', $value);

            if ($value !== '') {
                $parts[] = $label.' '.$value;
            }
        }

        return implode(' ', $parts);
    }
}
