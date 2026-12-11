# Fit Out Log QA: menu + access, Mall Map (pins, deep links), Daily Report (list, checklist by type, validation, save / edit, PIC rule, export), Unit Checklist master, data health.
#
#   powershell -File qa/fitoutlog/run.ps1
#
# TEST DATABASES ONLY (dbtenancytest, db_opsys_test, db_iamsystem_test2, GCS test bucket). Mail is never sent (MAIL_MAILER=array).
# Every change a test makes (unit type / status, lease PIC FO, temporary roles, reports + photos, checklist matrix) is put back in tearDown.
$ErrorActionPreference = 'Stop'
$here = $PSScriptRoot
$root = (Resolve-Path (Join-Path $here '..\..')).Path
$out = Join-Path $here 'out'
New-Item -ItemType Directory -Force $out | Out-Null
Remove-Item (Join-Path $out '*.xml') -ErrorAction SilentlyContinue
Push-Location $root
php vendor/bin/phpunit (Join-Path $here 'FitOutLogQaTest.php') --log-junit (Join-Path $out 'fitoutlog.xml')
php (Join-Path $here 'report.php') | Out-Null
Pop-Location
Write-Host "Report: $(Join-Path $out 'report.md')" -ForegroundColor Green
