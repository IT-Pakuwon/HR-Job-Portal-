# WPS (tenant side) QA only. TEST DATABASE ONLY. Run from anywhere:
#   powershell -File qa/tenancy/wps-only.ps1
# Result: qa/tenancy/out/wps.xml and a PASS/FAIL list in this window. QA documents (tag QA-<date>) stay in the DB;
# run.ps1 removes them at the end of its back-office phase.
param([string]$WpsPath = 'C:\Users\IT\Documents\Project IT\WPS-Working-Permit-System')
$out = Join-Path $PSScriptRoot 'out'
New-Item -ItemType Directory -Force $out | Out-Null
$env:QA_OUT = $out
Push-Location $WpsPath
php vendor/bin/phpunit (Join-Path $PSScriptRoot 'wps\TenantPortalQaTest.php') --testdox --log-junit (Join-Path $out 'wps.xml')
Pop-Location
