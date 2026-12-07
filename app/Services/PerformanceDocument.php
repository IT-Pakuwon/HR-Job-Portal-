<?php

namespace App\Services;

class PerformanceDocument
{
    public static function monitoring(string $docid): string
    {
        return preg_match('/^[0-9]+$/', $docid) ? 'MNR'.$docid : $docid;
    }

    public static function yearEnd(string $docid): string
    {
        if (preg_match('/^(?:MNR)?([0-9]+)$/', $docid, $matches)) return 'YER'.$matches[1];
        return $docid;
    }

    public static function monitoringQuery($query)
    {
        return $query->where(fn ($q) => $q->where('docid', 'like', 'MNR%')->orWhereRaw("docid ~ '^[0-9]+$'"));
    }
}
