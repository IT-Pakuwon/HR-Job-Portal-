<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql5');
        $rules = [
            [500000, 2000000, 6],
            [2000000.01, 4000000, 12],
            [4000000.01, 8000000, 18],
            [8000000.01, null, 24],
        ];
        $db->transaction(function () use ($db, $rules) {
            foreach ($rules as [$start, $end, $months]) {
                $existing = $db->table('ms_lnd_ext_training_ikdin')->whereNull('deleted_at')->where('status', 'A')
                    ->where(function ($q) use ($end) {
                        if ($end !== null) $q->where('ikdin_cost_start', '<=', $end);
                    })->where(function ($q) use ($start) {
                        $q->whereNull('ikdin_cost_end')->orWhere('ikdin_cost_end', '>=', $start);
                    })->get();
                foreach ($existing as $row) {
                    $sameEnd = $end === null ? $row->ikdin_cost_end === null : (float) $row->ikdin_cost_end === (float) $end;
                    if ((float) $row->ikdin_cost_start !== (float) $start || !$sameEnd || (int) $row->ikdin_duration_month !== $months) {
                        throw new RuntimeException('Rentang ikatan dinas aktif bertumpuk dengan master yang sudah ada.');
                    }
                }
                if ($existing->isEmpty()) {
                    $db->table('ms_lnd_ext_training_ikdin')->insert([
                        'ikdin_cost_start' => $start, 'ikdin_cost_end' => $end,
                        'ikdin_duration_month' => $months, 'status' => 'A', 'created_by' => 'system', 'created_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Master data is retained on rollback.
    }
};
