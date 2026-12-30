<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetDetail extends Model
{
    protected $connection = 'pgsql';
    protected $table = "ms_budget";
    
    protected $fillable = [       
        'budget_id', 'perpost', 'cpny_id', 'business_unit_id', 'department_fin_id', 'account_id', 'activity_id', 
        'activity_descr', 'activity_detail', 'activity_type', 'qty_budget', 'unit_price_budget', 'totalbudget', 
        'period01_budget', 'period02_budget', 'period03_budget', 'period04_budget', 'period05_budget', 
        'period06_budget', 'period07_budget', 'period08_budget', 'period09_budget', 'period10_budget', 
        'period11_budget', 'period12_budget', 'totalbudget_add', 'period01_budget_add', 'period02_budget_add', 
        'period03_budget_add', 'period04_budget_add', 'period05_budget_add', 'period06_budget_add', 
        'period07_budget_add', 'period08_budget_add', 'period09_budget_add', 'period10_budget_add', 
        'period11_budget_add', 'period12_budget_add', 'total_reserve', 'period01_reserve', 'period02_reserve', 
        'period03_reserve', 'period04_reserve', 'period05_reserve', 'period06_reserve', 'period07_reserve', 
        'period08_reserve', 'period09_reserve', 'period10_reserve', 'period11_reserve', 'period12_reserve', 
        'total_used', 'period01_used', 'period02_used', 'period03_used', 'period04_used', 'period05_used', 
        'period06_used', 'period07_used', 'period08_used', 'period09_used', 'period10_used', 'period11_used', 
        'period12_used', 'status', 'created_by', 'created_at', 'updated_by', 'updated_at', 'deleted_by', 'deleted_at'
    ];

    /**
     * Activity Detail for the budget tooltip of a document line. Documents don't keep the id of the
     * budget line that was picked, so when several lines match, all their details are listed.
     */
    public static function detailText($line): string
    {
        static $cache = [];

        $where = [
            'cpny_id'           => $line->budget_cpny_id,
            'business_unit_id'  => $line->budget_business_unit_id,
            'department_fin_id' => $line->budget_department_fin_id,
            'account_id'        => $line->budget_account_id,
            'activity_descr'    => $line->budget_activity_descr,
            'perpost'           => $line->budget_perpost,
        ];

        if (in_array(null, $where, true)) {
            return '';
        }

        return $cache[implode('|', $where)] ??= (function () use ($where) {
            $details = static::query()->where('status', 'C')->where($where)->pluck('activity_detail')
                ->map(fn ($v) => trim((string) $v));
            $distinct = $details->filter()->unique()->values();

            if ($distinct->isEmpty()) {
                return '';
            }

            return $distinct->count() === 1 && $details->filter()->count() === $details->count()
                ? $distinct[0]
                : $details->count() . ' budget lines match: ' . $distinct->implode('; ');
        })();
    }

    public function coa()
    {
        return $this->belongsTo(
            MsCoa::class,
            'account_id',   // FK di ms_budget
            'account_id'    // PK di ms_coa
        )->whereColumn('ms_coa.cpny_id', 'ms_budget.cpny_id');
    }

    // 🔗 Join ke ms_activity
    public function activity()
    {
        return $this->belongsTo(
            MsActivity::class,
            'activity_id',  // FK di ms_budget
            'activity_id'   // PK di ms_activity
        )->whereColumn('ms_activity.cpny_id', 'ms_budget.cpny_id');
    }
   

}
