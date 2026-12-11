# Tenancy QA: login as tenant, SIK, SIA, SIMKB, Complaint (tenant side = WPS app, back-office side = this app).
#
#   powershell -File qa/tenancy/run.ps1                 run everything, remove the QA documents at the end
#   powershell -File qa/tenancy/run.ps1 -Keep           keep the QA documents (to look at them in the apps)
#
# TEST DATABASE ONLY (dbtenancytest). Mail is never sent (MAIL_MAILER=array in both phpunit.xml files).
# Needs the QA tenant user (tenant.leko / Tenant@12345, tenant WARUNG LEKO) - see README.md.
param(
    [switch]$Keep,
    [string]$WpsPath = 'C:\Users\IT\Documents\Project IT\WPS-Working-Permit-System'
)

$ErrorActionPreference = 'Stop'
$here = $PSScriptRoot
$root = (Resolve-Path (Join-Path $here '..\..')).Path
$out = Join-Path $here 'out'
New-Item -ItemType Directory -Force $out | Out-Null
Remove-Item (Join-Path $out '*.xml'), (Join-Path $out 'state.json') -ErrorAction SilentlyContinue
$env:QA_OUT = $out
if ($Keep) { $env:QA_KEEP = '1' } else { Remove-Item Env:QA_KEEP -ErrorAction SilentlyContinue }

Write-Host '== 1/3 Tenant side (WPS): login, SIK, SIA, SIMKB, Complaint' -ForegroundColor Cyan
Push-Location $WpsPath
php vendor/bin/phpunit (Join-Path $here 'wps\TenantPortalQaTest.php') --log-junit (Join-Path $out 'wps.xml')
Pop-Location

Write-Host '== 2/3 Back-office side (this app) + database health' -ForegroundColor Cyan
Push-Location $root
php vendor/bin/phpunit (Join-Path $here 'backoffice\BackofficeQaTest.php') --log-junit (Join-Path $out 'backoffice.xml')

Write-Host '== 3/3 Report' -ForegroundColor Cyan
php (Join-Path $here 'report.php') | Out-Null
Pop-Location
Write-Host "Report: $(Join-Path $out 'report.md')" -ForegroundColor Green
