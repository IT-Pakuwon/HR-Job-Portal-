<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Action Plan > Import / Export (used by OpNonTeknikActionPlanController).
 * Sheet "Action Plan": No | Target / Activity | PIC | Planned dates. "No" is the outline (1, 1.1, 1.2, 2 ...): the parent of 1.2 is 1.
 * Only the lowest items carry dates (several allowed, separated by ; or a new line). Import is two steps: preview (nothing saved,
 * every row checked) and commit (same file again, all rows re-checked, then saved in one transaction). Rows that already exist
 * (same name under the same parent) are not duplicated: only their new dates are added.
 * The departments' own yearly planner sheet is accepted too (see ActionPlanPlannerSheet).
 */
trait ActionPlanImport
{
    use ActionPlanPlannerSheet;

    /** The import page: pick company / department / year, download the template, upload, review. */
    public function importPage()
    {
        abort_unless(Auth::check(), 403);
        $edit = $this->editableDepartments();
        abort_if(! $edit, 403, 'You have no access to import an action plan.');
        $all = $this->departments();
        $departments = collect($edit)->filter(fn ($id) => isset($all[$id]))->map(fn ($id) => ['id' => $id, 'name' => $all[$id]])->values();

        return view('pages.opnonteknik.action-plan-import', [
            'companies' => $this->companies(), 'departments' => $departments, 'year' => (int) now()->format('Y'),
            'today' => now()->toDateString(), 'maxDepth' => self::MAX_DEPTH,
        ]);
    }

    /** cpny / dept / year of a request, checked against the user's scope. */
    private function importScope(Request $request, bool $needEdit = true): array
    {
        abort_unless(Auth::check(), 403);
        $cpny = (string) $request->input('cpny_id', $request->query('cpny_id'));
        $dept = (string) $request->input('department_id', $request->query('department_id'));
        $year = (int) ($request->input('year', $request->query('year')) ?: now()->format('Y'));
        abort_unless($year >= 2000 && $year <= 2100, 422, 'Invalid year.');
        $this->abortUnlessScope($cpny, $dept);
        if ($needEdit) {
            abort_unless($this->canEdit($dept), 403, 'You have no access to change this department\'s action plan.');
        }

        return [$cpny, $dept, $year];
    }

    private function headStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('334155');
    }

    /** Outline numbers of the whole tree: [num, depth, item]. */
    private function outline(string $cpny, string $dept, int $year): array
    {
        $items = $this->planItems($cpny, $dept, $year);
        $kids = $items->groupBy(fn ($i) => $i['parent_id'] ?? 0);
        $out = [];
        $walk = function ($parent, $prefix, $depth) use (&$walk, &$out, $kids) {
            foreach ($kids->get($parent, collect())->values() as $idx => $i) {
                $num = $prefix ? $prefix.'.'.($idx + 1) : (string) ($idx + 1);
                $out[] = [$num, $depth, $i];
                $walk($i['id'], $num, $depth + 1);
            }
        };
        $walk(0, '', 1);

        return $out;
    }

    private function planWorkbook(string $cpny, string $dept, int $year, bool $withData): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Action Plan');
        $heads = array_merge(['No', 'Target / Activity', 'PIC (username)', 'Planned dates'], $withData ? ['Status (info only)', 'Done (info only)'] : []);
        $sheet->fromArray($heads, null, 'A1');
        $this->headStyle($sheet, 'A1:'.chr(64 + count($heads)).'1');
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode('@');
        foreach (['A' => 8, 'B' => 52, 'C' => 20, 'D' => 46, 'E' => 18, 'F' => 14] as $c => $w) {
            $sheet->getColumnDimension($c)->setWidth($w);
        }
        $sheet->freezePane('A2');
        $sheet->getStyle('D:D')->getAlignment()->setWrapText(true);

        if ($withData) {
            $r = 2;
            foreach ($this->outline($cpny, $dept, $year) as [$num, $depth, $i]) {
                $dates = $i['leaf'] ? collect($i['dates'])->pluck('plan_date')->map(fn ($d) => date('d/m/Y', strtotime($d)))->implode('; ') : '';
                $done = $i['leaf'] ? collect($i['dates'])->where('state', 'done')->count().'/'.count($i['dates']) : '';
                $sheet->setCellValueExplicit("A$r", $num, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("B$r", str_repeat('    ', $depth - 1).$i['name']);
                $sheet->setCellValue("C$r", $i['pic'] ?? '');
                $sheet->setCellValueExplicit("D$r", $dates, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("E$r", $i['leaf'] ? $i['state'] : '');
                $sheet->setCellValue("F$r", $done);
                if (! $i['leaf']) {
                    $sheet->getStyle("A$r:D$r")->getFont()->setBold(true);
                }
                $r++;
            }
        }

        // PIC list of this company + department (the PIC cell must hold one of these usernames)
        $pic = $book->createSheet()->setTitle('PIC list');
        $pic->fromArray(['Username', 'Name'], null, 'A1');
        $this->headStyle($pic, 'A1:B1');
        $r = 2;
        foreach ($this->picUsers($cpny, $dept) as $u) {
            $pic->setCellValueExplicit("A$r", $u['username'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $pic->setCellValue("B$r", $u['name']);
            $r++;
        }
        $pic->getColumnDimension('A')->setWidth(22);
        $pic->getColumnDimension('B')->setWidth(40);

        $help = $book->createSheet()->setTitle('How to fill');
        $lines = [
            ['Action Plan '.$year.' · '.($this->departments()[$dept] ?? $dept).' · '.$cpny],
            [''],
            ['Column', 'What to write'],
            ['No', 'The outline number. 1 is a target, 1.1 and 1.2 are its activities, 1.1.1 is below 1.1 (up to '.self::MAX_DEPTH.' levels). The parent of 1.2 is 1, so a parent must come before its children.'],
            ['Target / Activity', 'The name. Required.'],
            ['PIC (username)', 'Optional. One username from the "PIC list" sheet (or the exact name).'],
            ['Planned dates', 'Only for the lowest items (an item with sub items does not get dates). One or more dates, separated by ; or a new line. Format dd/mm/yyyy (05/03/2026) or yyyy-mm-dd. Every date must be in '.$year.'.'],
            [''],
            ['Example'],
            ['No', 'Target / Activity', 'PIC (username)', 'Planned dates'],
            ['1', 'Improve cleanliness of public toilets'],
            ['1.1', 'Deep cleaning of all toilets', 'username.one', '05/01/2026; 05/04/2026; 05/07/2026; 05/10/2026'],
            ['1.2', 'Replace worn-out supplies', 'username.two', '20/02/2026'],
            ['2', 'Staff training'],
            ['2.1', 'Basic cleaning standards', 'username.one', '10/03/2026'],
            [''],
            ['Rules'],
            ['• Importing adds to the plan. An item with the same name under the same parent is not duplicated: only its new dates are added.'],
            ['• Nothing is saved until you have reviewed the preview and pressed Import.'],
            ['• Delete nothing in the header row; columns after D are ignored.'],
        ];
        $help->fromArray($lines, null, 'A1');
        $help->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        foreach (['A3:B3', 'A10:D10'] as $rng) {
            $this->headStyle($help, $rng);
        }
        $help->getStyle('A9')->getFont()->setBold(true);
        $help->getStyle('A17')->getFont()->setBold(true);
        $help->getColumnDimension('A')->setWidth(22);
        $help->getColumnDimension('B')->setWidth(95);
        $help->getColumnDimension('C')->setWidth(18);
        $help->getColumnDimension('D')->setWidth(46);
        $help->getStyle('B4:B7')->getAlignment()->setWrapText(true);
        $help->getStyle('A4:B7')->getAlignment()->setVertical('top');
        $help->getStyle('A11:A15')->getNumberFormat()->setFormatCode('@');
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function sendWorkbook(Spreadsheet $book, string $name)
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Empty template (header + PIC list + how to fill). */
    public function importTemplate(Request $request)
    {
        [$cpny, $dept, $year] = $this->importScope($request);

        return $this->sendWorkbook($this->planWorkbook($cpny, $dept, $year, false), "action_plan_template_{$dept}_{$year}.xlsx");
    }

    /** The current plan in the same layout (can be edited and imported again). Everybody who can see the plan may export it. */
    public function export(Request $request)
    {
        [$cpny, $dept, $year] = $this->importScope($request, false);

        return $this->sendWorkbook($this->planWorkbook($cpny, $dept, $year, true), "action_plan_{$dept}_{$year}.xlsx");
    }

    /** One date cell part -> Y-m-d, or null when it is not a date. */
    private function parseDate(string $s): ?string
    {
        $s = trim($s);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $s, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }

    /** Raw rows of the first sheet that has the header "No | Target / Activity": [line => [no, name, pic, datesText]]. */
    private function readSheet($file, int $year): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(false);
        $book = $reader->load($file->getRealPath());
        $sheet = $book->getSheetByName('Action Plan') ?? $book->getSheet(0);
        // not the template (no "No" header): maybe the department's planner sheet
        if (strcasecmp(trim((string) $sheet->getCell('A1')->getValue()), 'No') !== 0 && ($planner = $this->readPlannerSheet($book, $year)) !== null) {
            return $planner;
        }
        $out = [];
        $max = min($sheet->getHighestDataRow(), 2001);
        for ($r = 2; $r <= $max; $r++) {
            $cell = fn ($c) => $sheet->getCell($c.$r);
            $dates = [];
            $d = $cell('D');
            if (is_numeric($d->getValue()) && XlDate::isDateTime($d)) {
                $dates[] = XlDate::excelToDateTimeObject($d->getValue())->format('Y-m-d');
            } else {
                foreach (preg_split('/[;,\r\n]+/', trim((string) $d->getFormattedValue())) as $p) {
                    if (trim($p) !== '') {
                        $dates[] = trim($p);
                    }
                }
            }
            $no = trim((string) $cell('A')->getFormattedValue());
            $name = trim(preg_replace('/\s+/', ' ', (string) $cell('B')->getFormattedValue()));
            $pic = trim((string) $cell('C')->getFormattedValue());
            if ($no === '' && $name === '' && $pic === '' && ! $dates) {
                continue;
            }
            $out[] = ['line' => $r, 'no' => $no, 'name' => $name, 'pic' => $pic, 'dates' => $dates];
        }

        return $out;
    }

    /**
     * Check every row against the plan as it is now. Returns rows (in file order) with status new | exists | error,
     * their errors / warnings and their dates (new: true when the date will be added).
     */
    private function analyse(array $raw, string $cpny, string $dept, int $year): array
    {
        $pics = collect($this->picUsers($cpny, $dept));
        $existing = $this->planItems($cpny, $dept, $year);
        // existing items by parent id + lowercase name
        $byKey = [];
        foreach ($existing as $i) {
            $byKey[($i['parent_id'] ?? 0).'|'.mb_strtolower(trim($i['name']))] = $i;
        }
        $rows = [];
        $byNo = [];
        $childOf = [];
        $seen = []; // parent no|name => first line
        foreach ($raw as $x) {
            if (preg_match('/^\d+(\.\d+)*$/', $x['no'])) {
                $parts = explode('.', $x['no']);
                array_pop($parts);
                if ($parts) {
                    $childOf[implode('.', $parts)] = true;
                }
            }
        }
        foreach ($raw as $x) {
            $err = [];
            $warn = $x['warn'] ?? [];
            $no = $x['no'];
            $depth = 0;
            $parentNo = null;
            $parentRow = null;
            if ($no === '') {
                $err[] = 'No is empty.';
            } elseif (! preg_match('/^\d+(\.\d+)*$/', $no)) {
                $err[] = 'No "'.$no.'" is not an outline number (1, 1.1, 1.2.1 ...).';
            } else {
                $parts = explode('.', $no);
                $depth = count($parts);
                if (isset($byNo[$no])) {
                    $err[] = 'No '.$no.' is used twice (first on line '.$byNo[$no]['line'].').';
                }
                if ($depth > self::MAX_DEPTH) {
                    $err[] = 'Too deep: at most '.self::MAX_DEPTH.' levels.';
                }
                if ($depth > 1) {
                    array_pop($parts);
                    $parentNo = implode('.', $parts);
                    $parentRow = $byNo[$parentNo] ?? null;
                    if (! $parentRow) {
                        $err[] = 'Its parent '.$parentNo.' is not above it in the file.';
                    }
                }
            }
            if ($x['name'] === '') {
                $err[] = 'The name is empty.';
            } elseif (mb_strlen($x['name']) > 250) {
                $err[] = 'The name is longer than 250 characters.';
            }
            // PIC: username, or the exact name
            $pic = null;
            $picName = null;
            if ($x['pic'] !== '') {
                $u = $pics->first(fn ($p) => strcasecmp($p['username'], $x['pic']) === 0) ?? $pics->first(fn ($p) => strcasecmp(trim($p['name']), $x['pic']) === 0);
                if ($u) {
                    [$pic, $picName] = [$u['username'], $u['name']];
                } else {
                    $err[] = 'PIC "'.$x['pic'].'" is not a person of this company and department (see the "PIC list" sheet).';
                }
            }
            // dates
            $dates = [];
            foreach ($x['dates'] as $t) {
                $d = $this->parseDate($t);
                if (! $d) {
                    $err[] = 'The date "'.$t.'" is not valid (use dd/mm/yyyy).';
                } elseif ((int) substr($d, 0, 4) !== $year) {
                    $err[] = 'The date '.$t.' is not in '.$year.'.';
                } elseif (in_array($d, $dates, true)) {
                    $warn[] = 'The date '.$t.' is listed twice.';
                } else {
                    $dates[] = $d;
                }
            }
            sort($dates);
            $hasKids = isset($childOf[$no]);
            if ($hasKids && $dates) {
                $warn[] = 'It has sub items, so its dates are ignored (put the dates on the lowest items).';
                $dates = [];
            }
            // already in the plan? (same name under the same parent; a new parent has no existing children)
            $ex = null;
            if ($x['name'] !== '' && $depth) {
                $pid = $depth > 1 ? ($parentRow['exists_id'] ?? null) : 0;
                if ($pid !== null) {
                    $ex = $byKey[$pid.'|'.mb_strtolower($x['name'])] ?? null;
                }
            }
            if ($x['name'] !== '' && $depth) {
                $key = $parentNo.'|'.mb_strtolower($x['name']);
                // (two items that already exist with one name may stay, so an export can be imported again)
                if (isset($seen[$key]) && ! $ex) {
                    $err[] = 'The same name is already on line '.$seen[$key].' under the same parent.';
                }
                $seen[$key] ??= $x['line'];
            }
            $oldDates = [];
            $newDates = $dates;
            if ($ex) {
                if ($ex['leaf']) {
                    $oldDates = collect($ex['dates'])->pluck('plan_date')->all();
                    $newDates = array_values(array_diff($dates, $oldDates));
                    if ($hasKids && $oldDates) {
                        $err[] = 'It already has dates in the plan, so it cannot get sub items from this file.';
                    }
                } elseif ($dates) {
                    $err[] = 'It is a parent item in the plan, so it cannot get dates.';
                }
            }
            $picNew = $ex && $pic && ! ($ex['pic'] ?? null);
            $row = [
                'line' => $x['line'], 'no' => $no, 'depth' => max($depth, 1), 'parent_no' => $parentNo, 'name' => $x['name'], 'pic' => $pic, 'pic_name' => $picName,
                'leaf' => ! $hasKids, 'exists_id' => $ex ? $ex['id'] : null,
                'dates' => array_map(fn ($d) => ['date' => $d, 'new' => in_array($d, $newDates, true)], array_values(array_unique(array_merge($dates, $oldDates)))),
                'errors' => $err, 'warnings' => $warn,
                'status' => $err ? 'error' : ($ex ? ($newDates || $picNew ? 'update' : 'exists') : 'new'),
            ];
            if ($no !== '' && ! isset($byNo[$no])) {
                $byNo[$no] = $row;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private function summary(array $rows): array
    {
        $c = fn ($s) => count(array_filter($rows, fn ($r) => $r['status'] === $s));

        return [
            'rows' => count($rows), 'new' => $c('new'), 'update' => $c('update'), 'exists' => $c('exists'), 'errors' => $c('error'),
            'dates' => array_sum(array_map(fn ($r) => count(array_filter($r['dates'], fn ($d) => $d['new'])), $rows)),
        ];
    }

    private function importFile(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120'], ['file.required' => 'Please choose the Excel file.', 'file.mimes' => 'The file must be an Excel file (.xlsx).', 'file.max' => 'The file may be 5 MB at most.']);

        return $request->file('file');
    }

    /** Dates corrected on the review screen ("dates" = JSON {outline no: [Y-m-d]}) replace the ones in the file. */
    private function applyDateEdits(array $raw, Request $request): array
    {
        $edits = (array) json_decode((string) $request->input('dates'), true);
        foreach ($raw as &$x) {
            if (is_array($edits[$x['no']] ?? null)) {
                $x['dates'] = array_values(array_filter($edits[$x['no']], 'is_string'));
            }
        }
        unset($x);

        return $raw;
    }

    /** Step 1: read and check the file, save nothing. */
    public function importPreview(Request $request): JsonResponse
    {
        [$cpny, $dept, $year] = $this->importScope($request);
        $file = $this->importFile($request);
        try {
            $raw = $this->readSheet($file, $year);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'The file could not be read. Please use the template (.xlsx).'], 422);
        }
        if (! $raw) {
            return response()->json(['message' => 'The sheet has no rows. Fill the template from row 2 (row 1 is the header).'], 422);
        }
        if (count($raw) > 2000) {
            return response()->json(['message' => 'At most 2000 rows can be imported at once.'], 422);
        }
        $rows = $this->analyse($this->applyDateEdits($raw, $request), $cpny, $dept, $year);

        return response()->json([
            'rows' => $rows, 'summary' => $this->summary($rows), 'holidays' => $this->holidays($year),
        ]);
    }

    /**
     * Save checked rows. Items go in one by one (children need the parent's id); dates and history go in batches, because a
     * yearly plan has hundreds of dates and one query each runs past PHP's time limit.
     */
    private function saveImport(array $rows, string $cpny, string $dept, int $year): void
    {
        $db = $this->db();
        $user = Auth::user()->username;
        $now = now();
        $log = fn (int $planId, string $action, ?string $new = null, ?string $remark = null, ?int $dateId = null) => [
            'plan_id' => $planId, 'date_id' => $dateId, 'action' => $action, 'old_date' => null, 'new_date' => $new,
            'remark' => $remark, 'attachments' => null, 'created_by' => $user, 'created_at' => $now,
        ];
        $ids = [];   // outline no => item id
        $seq = [];   // parent id (0 = top) => last seq_no used
        $fresh = []; // ids created now: they have no children or dates yet
        $dates = [];
        $logs = [];

        foreach ($rows as $r) {
            $parent = $r['parent_no'] !== null ? ($ids[$r['parent_no']] ?? null) : null;
            if ($r['exists_id']) {
                $id = (int) $r['exists_id'];
                if ($r['pic'] && ! $db->table('tr_action_plan')->where('id', $id)->value('pic')) {
                    $db->table('tr_action_plan')->where('id', $id)->update(['pic' => $r['pic'], 'updated_by' => $user, 'updated_at' => $now]);
                }
            } else {
                $key = $parent ?? 0;
                if (! isset($seq[$key])) {
                    $seq[$key] = 0;
                    if (! isset($fresh[$key])) {
                        // an item already in the plan gets its first child: its own open dates are dropped
                        if ($parent && ! $this->hasChildren($parent)) {
                            $db->table('tr_action_plan_date')->where('plan_id', $parent)->where('status', 'O')->update(['status' => 'X', 'updated_by' => $user, 'updated_at' => $now]);
                        }
                        $seq[$key] = (int) $db->table('tr_action_plan')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'plan_year' => $year])
                            ->when($parent, fn ($q) => $q->where('parent_id', $parent), fn ($q) => $q->whereNull('parent_id'))->max('seq_no');
                    }
                }
                $id = $db->table('tr_action_plan')->insertGetId([
                    'cpny_id' => $cpny, 'department_id' => $dept, 'plan_year' => $year, 'parent_id' => $parent, 'seq_no' => ++$seq[$key],
                    'name' => $r['name'], 'pic' => $r['pic'], 'status' => 'O', 'created_by' => $user, 'created_at' => $now,
                ]);
                $fresh[$id] = true;
                $logs[] = $log($id, 'CREATE', null, 'Imported from Excel');
            }
            $ids[$r['no']] = $id;
            foreach ($r['dates'] as $d) {
                if ($d['new']) {
                    $dates[] = ['plan_id' => $id, 'plan_date' => $d['date'], 'orig_date' => $d['date'], 'status' => 'O', 'created_by' => $user, 'created_at' => $now];
                }
            }
        }

        foreach (array_chunk($dates, 500) as $chunk) {
            $chunk = array_map(function ($row) {
                ksort($row); // same column order in the SQL and the bindings, as insert() does

                return $row;
            }, $chunk);
            $q = $db->table('tr_action_plan_date');
            $sql = $q->getGrammar()->compileInsert($q, $chunk).' returning id, plan_id, plan_date';
            $bindings = [];
            foreach ($chunk as $row) {
                array_push($bindings, ...array_values($row));
            }
            foreach ($db->select($sql, $db->prepareBindings($bindings), false) as $d) {
                $logs[] = $log((int) $d->plan_id, 'SCHEDULE', substr((string) $d->plan_date, 0, 10), null, (int) $d->id);
            }
        }
        foreach (array_chunk($logs, 500) as $chunk) {
            $db->table('tr_action_plan_log')->insert($chunk);
        }
    }

    /** Step 2: the same file again; all rows are checked once more and saved in one transaction. */
    public function importCommit(Request $request): JsonResponse
    {
        [$cpny, $dept, $year] = $this->importScope($request);
        $file = $this->importFile($request);
        try {
            $raw = $this->readSheet($file, $year);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'The file could not be read.'], 422);
        }
        abort_if(count($raw) > 2000, 422, 'At most 2000 rows can be imported at once.');
        $rows = $this->analyse($this->applyDateEdits($raw, $request), $cpny, $dept, $year);
        abort_if(! $rows, 422, 'The sheet has no rows.');
        abort_if(count(array_filter($rows, fn ($r) => $r['status'] === 'error')) > 0, 422, 'The file still has errors. Fix them and upload it again.');

        set_time_limit(300);
        $this->db()->transaction(fn () => $this->saveImport($rows, $cpny, $dept, $year));
        $s = $this->summary($rows);

        return response()->json(['success' => true, 'summary' => $s]);
    }
}
