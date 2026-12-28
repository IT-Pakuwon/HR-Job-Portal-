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
        if ($companies->isEmpty()) {
            return response()->json(['jobs' => []]);
        }

        $t = self::JOB_TABLE;
        $q = $this->db()->table($t.' as r')->where('r.department_id', $dept)->where('r.status', 'R')
            ->whereIn('r.cpny_id', $companies->keys()->all())->where('r.report_date', '<=', $this->maxDate())
            // a day past the edit period can no longer be created, so it is not a job
            ->when($this->editDeadline(), fn ($q, $d) => $q->where('r.report_date', '>=', $d))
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

    /** ?date= of the Add page (from the Job List): used only when it is a day the report may still be created for. */
    private function startDate(?string $date): ?string
    {
        if (! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            return null;
        }
        $deadline = $this->editDeadline();

        return ($date <= $this->maxDate() && (! $deadline || $date >= $deadline)) ? $date : null;
    }
}
