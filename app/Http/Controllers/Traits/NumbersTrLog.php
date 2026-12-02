<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Support\Facades\DB;

/** Document numbers of the TR Log screens: prefix + yymm + 5 digits, restarting each month (VIO261200001). */
trait NumbersTrLog
{
    /** Call inside the transaction that inserts the row; the lock keeps two saves from taking the same number. */
    protected function nextDocnbr(string $table, string $prefix): string
    {
        $head = $prefix . now()->format('ym');
        $last = DB::connection('mysql5')->table($table)->where('docnbr', 'like', $head . '%')->lockForUpdate()->max('docnbr');

        return $head . str_pad((string) ($last ? (int) substr($last, strlen($head)) + 1 : 1), 5, '0', STR_PAD_LEFT);
    }
}
