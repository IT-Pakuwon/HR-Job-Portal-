<?php

namespace App\Http\Controllers\Traits;

use Vinkla\Hashids\Facades\Hashids;

/**
 * Job List of the Daily reports (Parking / Housekeeping / Security): the days whose report was Rejected and have no live
 * report since, so the user can create the report again. Used by the three Daily controllers (they define JOB_TABLE,
 * DEPARTMENTS and the helpers used below).
 */
trait RejectedJobList
{
    public function jobs()
    {
        $this->authorizeAccess();
        $dept = array_key_first(self::DEPARTMENTS);
        $ok = $this->withMasters();
        $companies = $this->companies()->filter(fn ($c) => in_array($c->cpny_id, $ok, true))->keyBy('cpny_id');
        if ($companies->isEmpty() || ! $this->canFill()) {
            return response()->json(['jobs' => []]);
        }

        $t = self::JOB_TABLE;
        $q = $this->db()->table($t.' as r')->where('r.department_id', $dept)->where('r.status', 'R')
            ->whereIn('r.cpny_id', $companies->keys()->all())->where('r.report_date', '<=', $this->maxDate())
            ->whereNotExists(fn ($s) => $s->from($t.' as l')->whereColumn('l.cpny_id', 'r.cpny_id')->whereColumn('l.department_id', 'r.department_id')
                ->whereColumn('l.report_date', 'r.report_date')->whereNotIn('l.status', ['X', 'R']))
            ->orderBy('r.report_date')->orderByDesc('r.id');

        $jobs = $q->get(['r.id', 'r.doc_no', 'r.cpny_id', 'r.report_date'])
            ->unique(fn ($r) => $r->cpny_id.'|'.$r->report_date)   // several rejections of one day: the latest one
            ->map(function ($r) use ($companies) {
                $note = $this->lastNote($r->doc_no, 'R');

                return [
                    'cpny_id' => $r->cpny_id, 'cpny_name' => $companies[$r->cpny_id]->cpny_name ?? '',
                    'date' => substr((string) $r->report_date, 0, 10), 'doc_no' => $r->doc_no, 'eid' => Hashids::encode($r->id),
                    'reason' => $note['text'] ?? null, 'by' => $note['by'] ?? null,
                ];
            })->values();

        return response()->json(['jobs' => $jobs]);
    }

    /** A day with a Rejected report may always be created (and edited) again: the edit period does not apply to it. */
    private function replacesRejected(string $cpny, string $dept, string $date): bool
    {
        return $this->db()->table(self::JOB_TABLE)->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date, 'status' => 'R'])->exists();
    }

    /** ?date= of the Add page (from the Job List): used only when it is a day the report may still be created for. */
    private function startDate(?string $date): ?string
    {
        if (! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            return null;
        }
        if ($date > $this->maxDate()) {
            return null;
        }
        $deadline = $this->editDeadline();
        $open = ! $deadline || $date >= $deadline || $this->companies()->contains(fn ($c) => $this->replacesRejected($c->cpny_id, array_key_first(self::DEPARTMENTS), $date));

        return $open ? $date : null;
    }
}
