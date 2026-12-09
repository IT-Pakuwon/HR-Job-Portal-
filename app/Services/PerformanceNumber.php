<?php

namespace App\Services;

use App\Models\Autonbr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerformanceNumber
{
    /** The caller holds a pgsql2 transaction through the document write. */
    public function next(string $doctype, int $year, string $username, callable $isUsed): string
    {
        if (!in_array($doctype, ['PLN', 'PM'], true)) throw new \InvalidArgumentException('Unsupported performance document type.');
        $db = DB::connection('pgsql2');
        if (!$db->transactionLevel()) throw new \LogicException('Performance numbering requires a pgsql2 transaction.');
        $db->select('select pg_advisory_xact_lock(hashtext(?))', ['performance_'.strtolower($doctype).'_autonbr_'.$year]);
        $rows = Autonbr::where('doctype', $doctype)->where('year', $year)->where('status', 'A')->lockForUpdate()->get();
        if ($rows->count() > 1) throw ValidationException::withMessages(['number' => "Pengaturan nomor {$doctype} untuk tahun {$year} tidak unik. Hubungi administrator."]);
        $counter = $rows->first() ?: Autonbr::create(['doctype' => $doctype, 'doctype_descr' => $doctype === 'PLN' ? 'Performance Planning' : 'Performance Management', 'year' => $year, 'month' => '00', 'number' => 0, 'status' => 'A', 'created_by' => $username, 'updated_by' => $username]);
        $number = (int) $counter->number;
        do {
            if (++$number > 99999) throw ValidationException::withMessages(['number' => "Nomor {$doctype} tahun {$year} sudah penuh."]);
            $id = ($doctype === 'PLN' ? 'PLN' : '').substr((string) $year, -2).str_pad((string) $number, 5, '0', STR_PAD_LEFT);
        } while ($isUsed($id));
        $counter->number = $number;
        $counter->updated_by = $username;
        $counter->save();
        return $id;
    }
}
