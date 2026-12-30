<?php

namespace App\Http\Controllers\Traits;

/**
 * Master rows of one Daily report (Parking / Housekeeping / Security). A row the report has figures for is always
 * listed, even when it was switched off in Master Setup afterwards, so saved values never disappear from the screen,
 * the PDF or the next save.
 */
trait DailySavedRows
{
    /**
     * Rows of a master matching $where: the ones the report uses ($savedIds) plus the active ones.
     * A submitted report (not Draft / Revise) does not pick up active rows added after it was created.
     */
    private function masterRows(string $table, array $where, $savedIds, ?object $report)
    {
        $ids = collect($savedIds)->filter()->unique()->values()->all();
        $asOf = $report && ! in_array($report->status, ['H', 'D'], true) ? $report->created_at : null;

        return $this->db()->table($table)->where($where)->where(fn ($q) => $q->whereIn('id', $ids)->orWhere(
            fn ($a) => $a->where('status', 'A')->when($asOf, fn ($b) => $b->where(fn ($c) => $c->whereNull('created_at')->orWhere('created_at', '<=', $asOf)))
        ));
    }
}
