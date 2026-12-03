<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** WhatsApp group per company for WOs transferred from a complaint (separate from the ticket groups in ms_wa_setting). */
class MsWoWaSetting extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_wo_wa_setting';

    protected $fillable = ['cpny_id', 'chat_id', 'status', 'created_by', 'updated_by'];

    /** The company's active group, else the 'ALL' group, else null. */
    public static function chatIdFor(string $cpnyId): ?string
    {
        $rows = static::query()->where('status', 'A')->whereIn('cpny_id', [$cpnyId, 'ALL'])->pluck('chat_id', 'cpny_id');

        return $rows[$cpnyId] ?? $rows['ALL'] ?? null;
    }
}
