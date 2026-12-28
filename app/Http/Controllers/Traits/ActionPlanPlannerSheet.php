<?php

namespace App\Http\Controllers\Traits;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Reads the departments' own yearly planner sheet and turns it into the rows of the import template.
 * Layout: header row "Goals | Key Performance Indicator | Activity | Target Activity | <year>", below it the month names, then
 * week columns I..V. The text columns from "Goals" up to "Target Activity" are the outline, left to right; a number in a week
 * cell is the day of that month.
 */
trait ActionPlanPlannerSheet
{
    private const PLANNER_MONTHS = [
        'januari' => 1, 'january' => 1, 'februari' => 2, 'february' => 2, 'maret' => 3, 'march' => 3, 'april' => 4, 'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6, 'juli' => 7, 'july' => 7, 'agustus' => 8, 'august' => 8, 'september' => 9, 'oktober' => 10,
        'october' => 10, 'november' => 11, 'nopember' => 11, 'desember' => 12, 'december' => 12,
    ];

    /** Rows like readSheet() of the first planner sheet in the workbook, or null when there is none. */
    private function readPlannerSheet(Spreadsheet $book, int $year): ?array
    {
        foreach ($book->getAllSheets() as $sheet) {
            if ($layout = $this->plannerLayout($sheet, $year)) {
                return $this->plannerRows($sheet, $layout);
            }
        }

        return null;
    }

    private function plannerText(Worksheet $sheet, int $col, int $row): string
    {
        $a = Coordinate::stringFromColumnIndex($col).$row;

        return $sheet->cellExists($a) ? trim(preg_replace('/\s+/', ' ', (string) $sheet->getCell($a)->getValue())) : '';
    }

    /** Where the months, week columns and outline columns are, or null when the sheet is not a planner. */
    private function plannerLayout(Worksheet $sheet, int $year): ?array
    {
        $lastCol = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 200);
        $monthRow = null;
        $months = [];
        for ($r = 1; $r <= 25 && !$monthRow; ++$r) {
            $found = [];
            for ($c = 1; $c <= $lastCol; ++$c) {
                $m = self::PLANNER_MONTHS[mb_strtolower($this->plannerText($sheet, $c, $r))] ?? null;
                if ($m) {
                    $found[$c] = $m;
                }
            }
            if (count($found) >= 6) {
                [$monthRow, $months] = [$r, $found];
            }
        }
        if (!$monthRow) {
            return null;
        }

        // week columns: I, II ... below each month name
        $weekRow = null;
        for ($r = $monthRow + 1; $r <= $monthRow + 4 && !$weekRow; ++$r) {
            if ($this->plannerText($sheet, array_key_first($months), $r) === 'I') {
                $weekRow = $r;
            }
        }
        if (!$weekRow) {
            return null;
        }
        $weeks = [];
        foreach ($months as $start => $m) {
            for ($c = $start; $c < $start + 6 && preg_match('/^(I|II|III|IV|V|VI)$/', $this->plannerText($sheet, $c, $weekRow)); ++$c) {
                $weeks[$c] = $m;
            }
        }

        $goalCol = null;
        $targetCol = null;
        $yearFound = false;
        for ($r = 1; $r <= $monthRow; $r++) {
            for ($c = 1; $c < array_key_first($months); $c++) {
                $t = mb_strtolower($this->plannerText($sheet, $c, $r));
                if (str_starts_with($t, 'goals')) {
                    $goalCol ??= $c;
                }
                if (str_starts_with($t, 'target activity')) {
                    $targetCol ??= $c;
                }
            }
            // the sheet's year sits above the months; the first one found wins, so a stray number elsewhere in the header does not change it
            if ($r < $monthRow && ! $yearFound) {
                for ($c = array_key_first($months); $c <= $lastCol; $c++) {
                    if (preg_match('/^20\d\d$/', $this->plannerText($sheet, $c, $r))) {
                        $year = (int) $this->plannerText($sheet, $c, $r);
                        $yearFound = true;

                        break;
                    }
                }
            }
        }
        if (!$goalCol) {
            return null;
        }

        return [
            'from' => $weekRow + 1, 'goal' => $goalCol, 'end' => ($targetCol ?: array_key_first($months)) - 1,
            'weeks' => $weeks, 'year' => $year,
        ];
    }

    private function plannerRows(Worksheet $sheet, array $l): array
    {
        $tree = [];
        $stack = []; // column => name of the current outline
        $lastPath = [];
        $last = min($sheet->getHighestDataRow(), 3000);
        for ($r = $l['from']; $r <= $last; ++$r) {
            // A small detail table (NO | Item | Target Equipment) continues the outline: its header row is skipped (only the
            // text left of "NO" is read), and the numbers in its "NO" column are ignored like any number.
            $texts = [];
            $header = false;
            for ($c = $l['goal']; $c <= $l['end']; ++$c) {
                if ($innerFrom && $c >= $innerFrom) {
                    break;
                }
                $t = $this->plannerText($sheet, $c, $r);
                if (strcasecmp($t, 'NO') === 0) {
                    $header = true;

                    break;
                }
                if ($t !== '' && !is_numeric($t)) {
                    $texts[$c] = mb_substr($t, 0, 250);
                }
            }
            if ($innerFrom && !$header) {
                if (!$texts) {
                    continue; // a row of the detail table
                }
                $innerFrom = null; // the outline went on: read this row in full
                $texts = [];
                for ($c = $l['goal']; $c <= $l['end']; ++$c) {
                    $t = $this->plannerText($sheet, $c, $r);
                    if ($t !== '' && !is_numeric($t)) {
                        $texts[$c] = mb_substr($t, 0, 250);
                    }
                }
            }

            $dates = [];
            if (!$header) {
                foreach ($l['weeks'] as $c => $month) {
                    $a = Coordinate::stringFromColumnIndex($c).$r;
                    if (!$sheet->cellExists($a)) {
                        continue;
                    }
                    $cell = $sheet->getCell($a);
                    $v = trim((string) $cell->getCalculatedValue());
                    if ($v === '') {
                        continue;
                    }
                    if (is_numeric($v) && (float) $v > 31 && XlDate::isDateTime($cell)) {
                        $dates[] = XlDate::excelToDateTimeObject((float) $v)->format('Y-m-d'); // a real date cell
                    } else {
                        $dates[] = sprintf('%s/%02d/%d', ctype_digit($v) ? sprintf('%02d', $v) : $v, $month, $l['year']);
                    }
                }
            }
            if (! $texts) {
                // dates on a row without text (merged outline cells) belong to the item above; the user is told
                if ($dates && $lastPath) {
                    $node = &$tree;
                    foreach ($lastPath as $i => $name) {
                        if ($i === count($lastPath) - 1) {
                            $node[$name]['dates'] = array_merge($node[$name]['dates'], $dates);
                            $node[$name]['warn'][] = 'Line '.$r.' has dates but no text; they were added to this item. Please check.';
                        }
                        $node = &$node[$name]['kids'];
                    }
                    unset($node);
                }

                continue;
            }

            foreach ($texts as $c => $t) {
                $stack = array_filter($stack, fn ($k) => $k < $c, ARRAY_FILTER_USE_KEY);
                $stack[$c] = $t;
            }

            if ($header) {
                continue; // only the heading of a detail table: it is part of the path of the rows below, not an item itself
            }

            // the plan has MAX_DEPTH levels: join the middle headings of a deeper branch into one
            $path = array_values($stack);
            if (count($path) > self::MAX_DEPTH) {
                $keep = self::MAX_DEPTH - 2;
                $path = array_merge(
                    array_slice($path, 0, $keep),
                    [mb_substr(implode(' - ', array_slice($path, $keep, -1)), 0, 250)],
                    array_slice($path, -1)
                );
            }

            $lastPath = $path;
            $node = &$tree;
            foreach ($path as $i => $name) {
                $node[$name] ??= ['line' => $r, 'dates' => [], 'warn' => [], 'kids' => []];
                if ($i === count($path) - 1) {
                    $node[$name]['dates'] = array_merge($node[$name]['dates'], $dates);
                }
                $node = &$node[$name]['kids'];
            }
            unset($node);
        }

        $out = [];
        $walk = function (array $nodes, string $prefix) use (&$walk, &$out) {
            $n = 0;
            foreach ($nodes as $name => $x) {
                $no = $prefix === '' ? (string) ++$n : $prefix.'.'.++$n;
                $out[] = ['line' => $x['line'], 'no' => $no, 'name' => (string) $name, 'pic' => '', 'dates' => $x['dates'], 'warn' => $x['warn']];
                $walk($x['kids'], $no);
            }
        };
        $walk($tree, '');

        return $out;
    }
}
