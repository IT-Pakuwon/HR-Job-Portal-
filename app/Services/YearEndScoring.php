<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class YearEndScoring
{
    public function calculate($kpis, $competencies, array $input, Collection $ratings): array
    {
        $map = $ratings->filter(fn ($row) => $row->score !== null && (float) $row->score === (float) (int) $row->score)->keyBy(fn ($row) => (string) (int) $row->score);
        $lookup = function ($score) use ($map) {
            $key = (string) (int) round($score);
            $rating = $map->get($key);
            if (!$rating) throw ValidationException::withMessages(['rating' => 'Rating untuk pencapaian '.$key.' tidak ditemukan di master rating.']);
            return $rating;
        };
        $performance = []; $competency = [];
        foreach ($kpis as $i => $row) {
            $actual = $input['kpis'][$i]['actual'] ?? null;
            if ($actual === null || $actual === '') { $performance[] = ['actual' => null, 'rating_value' => null, 'rating_value_desc' => null, 'score' => null, 'value_score' => null]; continue; }
            $score = (float) $row->target > 0 ? min(180, round((float) $actual / (float) $row->target * 100)) : 0;
            $rating = $lookup($score);
            $performance[] = ['actual' => $actual, 'rating_value' => $rating->rating, 'rating_value_desc' => $rating->description, 'score' => $actual, 'value_score' => round((float) $row->value_pct * (float) $rating->rating / 100, 2)];
        }
        foreach ($competencies as $i => $row) {
            $actual = $input['competencies'][$i]['actual'] ?? null;
            if ($actual === null || $actual === '') { $competency[] = ['pencapaian_actual_value' => null, 'rating_value' => null, 'rating_value_desc' => null, 'value_score' => null]; continue; }
            $rating = $lookup((float) $actual);
            $competency[] = ['pencapaian_actual_value' => $actual, 'rating_value' => $rating->rating, 'rating_value_desc' => $rating->description, 'value_score' => round(0.2 * (float) $rating->rating, 2)];
        }
        $performanceScore = round(collect($performance)->sum('value_score'), 2);
        $competencyScore = round(collect($competency)->whereNotNull('rating_value')->avg('rating_value') ?? 0, 2);
        $total = round(0.8 * $performanceScore + 0.2 * $competencyScore, 2);
        $description = $total > 0 ? $ratings->sortBy(fn ($r) => abs((float) $r->rating - $total))->first()?->description : null;
        return compact('performance', 'competency', 'performanceScore', 'competencyScore', 'total', 'description');
    }
}
