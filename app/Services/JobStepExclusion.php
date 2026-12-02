<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Sub Grading "Exclude Job Step": the job's level (hr_trx_jobposting.job_level, stored as the
 * sub grade NAME) is matched to hr_ms_sto_subgrading, whose exclude_job_step lists step ids
 * ("WPT, PT, MCU") that applicants of that level must not go through.
 *
 * Excluded steps are set to 'X' (Skipped) on the applicant's step rows, which the approval
 * flow already treats as "not a pending step" — so the user simply moves on to the next one.
 * Only still-pending ('P') rows are touched; approved/rejected history is never changed.
 */
class JobStepExclusion
{
    /** @return string[] step ids excluded for this job posting's level */
    public static function excludedStepIds($jobposting): array
    {
        $level = trim((string) ($jobposting->job_level ?? ''));
        if ($level === '') {
            return [];
        }

        try {
            $rows = DB::connection('pgsql3')->table('hr_ms_sto_subgrading')
                ->where('group_cpny_id', $jobposting->group_cpny_id)
                ->where('status', 'A')
                ->whereRaw('LOWER(subgrade_name) = ?', [mb_strtolower($level)])
                ->whereNotNull('exclude_job_step')
                ->pluck('exclude_job_step');
        } catch (\Throwable $e) {
            // Sub grading lookup must never block the approval flow.
            \Log::warning('JobStepExclusion lookup failed: '.$e->getMessage());
            return [];
        }

        $ids = [];
        foreach ($rows as $csv) {
            foreach (explode(',', (string) $csv) as $id) {
                $id = trim($id);
                if ($id !== '') {
                    $ids[$id] = true;
                }
            }
        }

        return array_keys($ids);
    }

    /** Marks the applicant's pending excluded steps as skipped. Idempotent. */
    public static function sync($career, $jobposting): void
    {
        if (!$career || !$jobposting || in_array($career->status, ['T', 'X'], true)) {
            return;
        }

        $ids = self::excludedStepIds($jobposting);

        $base = fn () => DB::connection('mysql3')->table('hr_trx_job_apply_step')
            ->where('docid', $career->docid)
            ->where('jobid', $jobposting->docid)
            ->where('group_cpny_id', $career->group_cpny_id);

        // Restore steps this logic skipped earlier but that are no longer excluded.
        $restore = $base()->where('status', 'X')->where('updated_user', 'SUBGRADE');
        if ($ids) {
            $restore->whereNotIn('step_id', $ids);
        }
        $restore->update(['status' => 'P', 'updated_user' => 'SUBGRADE', 'updated_at' => now()]);

        if (!$ids) {
            return;
        }

        $base()->where('status', 'P')->whereIn('step_id', $ids)
            ->update([
                'status' => 'X',
                'updated_user' => 'SUBGRADE',
                'updated_at' => now(),
            ]);
    }
}
