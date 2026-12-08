<?php

namespace Tests\Unit;

use App\Services\YearEndScoring;
use PHPUnit\Framework\TestCase;

class YearEndScoringTest extends TestCase
{
    public function test_it_uses_legacy_weighted_kpi_and_average_competency(): void
    {
        $ratings = collect([(object) ['score' => 100, 'rating' => 3, 'description' => 'Good'], (object) ['score' => 180, 'rating' => 5, 'description' => 'Excellent'], (object) ['score' => 80, 'rating' => 2, 'description' => 'Fair']]);
        $kpis = collect([(object) ['target' => 100, 'value_pct' => 60], (object) ['target' => 50, 'value_pct' => 40]]);
        $competencies = collect([(object) [], (object) []]);
        $input = ['kpis' => [['actual' => 100], ['actual' => 100]], 'competencies' => [['actual' => 80], ['actual' => 100]]];
        $result = (new YearEndScoring)->calculate($kpis, $competencies, $input, $ratings);
        $this->assertEquals(1.8, $result['performance'][0]['value_score']);
        $this->assertEquals(2, $result['performance'][1]['value_score']);
        $this->assertEquals(3.8, $result['performanceScore']);
        $this->assertEquals(2.5, $result['competencyScore']);
        $this->assertEquals(3.54, $result['total']);
    }

    public function test_empty_draft_keeps_missing_ratings_empty(): void
    {
        $result = (new YearEndScoring)->calculate(collect([(object) ['target' => 100, 'value_pct' => 100]]), collect([(object) []]), ['kpis' => [['actual' => null]], 'competencies' => [['actual' => null]]], collect());
        $this->assertNull($result['performance'][0]['rating_value']);
        $this->assertNull($result['competency'][0]['rating_value']);
    }
}
