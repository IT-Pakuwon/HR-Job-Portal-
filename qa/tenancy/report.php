<?php
// Merge the JUnit files in out/ into out/report.md:  php qa/tenancy/report.php
$out = __DIR__ . '/out';
$rows = [];
foreach (glob($out . '/*.xml') as $f) {
    $xml = simplexml_load_file($f);
    $suite = basename($f, '.xml');
    foreach ($xml->xpath('//testcase') as $t) {
        $status = 'PASS'; $msg = '';
        if (isset($t->failure)) { $status = 'FAIL'; $msg = trim((string) $t->failure); }
        elseif (isset($t->error)) { $status = 'ERROR'; $msg = trim((string) $t->error); }
        elseif (isset($t->skipped)) { $status = 'SKIP'; $msg = trim((string) $t->skipped); }
        $rows[] = ['suite' => $suite, 'class' => (string) $t['class'], 'name' => (string) $t['name'], 'status' => $status, 'msg' => $msg, 'time' => (float) $t['time']];
    }
}
$count = array_count_values(array_column($rows, 'status'));
$md = "# Tenancy QA report - " . date('Y-m-d H:i') . "\n\n";
$md .= 'PASS ' . ($count['PASS'] ?? 0) . ' | FAIL ' . ($count['FAIL'] ?? 0) . ' | ERROR ' . ($count['ERROR'] ?? 0) . ' | SKIP ' . ($count['SKIP'] ?? 0) . ' | total ' . count($rows) . "\n\n";
$md .= "| Suite | Test | Result |\n|---|---|---|\n";
foreach ($rows as $r) $md .= "| {$r['suite']} | " . str_replace('_', ' ', preg_replace('/^test_/', '', $r['name'])) . " | {$r['status']} |\n";
$bad = array_filter($rows, fn ($r) => $r['status'] !== 'PASS');
if ($bad) {
    $md .= "\n## Not passing\n";
    foreach ($bad as $r) $md .= "\n### [{$r['status']}] {$r['suite']} / {$r['name']}\n```\n" . substr(preg_replace('/\n#\d+ .*/', '', $r['msg']), 0, 700) . "\n```\n";
}
file_put_contents($out . '/report.md', $md);
echo $md;
