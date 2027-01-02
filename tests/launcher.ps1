$ErrorActionPreference='Stop'
Set-Location -LiteralPath (Split-Path $PSScriptRoot -Parent)
if (Test-Path storage/app/launcher.json) {throw 'Stop the existing launcher before testing.'}
$env:APP_ENV='testing'
$env:APP_CONFIG_CACHE=Join-Path (Get-Location) "storage\app\settings-$([guid]::NewGuid()).php"
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=(New-Item -ItemType File -Path "storage/app/test launcher $([guid]::NewGuid()).sqlite").FullName
$env:QUEUE_CONNECTION='database'
$env:SESSION_DRIVER='array'
$env:CACHE_STORE='array'
$env:DB_URL=''
$root=(Get-Location).Path
$port=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,8000)
function Invoke-TestLauncher([string] $action) {
    & powershell.exe -NoProfile -File tools/SkillPath.ps1 -Action $action -NoBrowser
    if ($LASTEXITCODE -ne 0) {throw "Launcher failed $action"}
}
try {
    $port.Start()
    php tests/launcher-check.php
    if($LASTEXITCODE -ne 0){throw 'Unsafe test path'}
    php artisan migrate --force | Out-Null
    if ($LASTEXITCODE -ne 0) {throw 'Migration failed'}
    php artisan course:check | Out-Null
    if ($LASTEXITCODE -ne 0) {throw 'Catalog failed'}
    php artisan db:seed --force | Out-Null
    if ($LASTEXITCODE -ne 0) {throw 'Seed failed'}
    Invoke-TestLauncher 'Start'
    $first=Get-Content storage/app/launcher.json -Raw | ConvertFrom-Json
    if ($first.port -le 8000) {throw 'Occupied port reused'}
    Invoke-TestLauncher 'Start'
    $again=Get-Content storage/app/launcher.json -Raw | ConvertFrom-Json
    if($first.web.id -ne $again.web.id -or $first.worker.id -ne $again.worker.id){throw 'Duplicate launch'}
    Invoke-TestLauncher 'Stop'
    if ((Get-Process -Id $first.web.id,$first.worker.id -ErrorAction SilentlyContinue) -or !$port.Server.IsBound) {throw 'Unexpected process state'}
    Write-Output 'Occupied port, loopback readiness, repeat start and selective stop passed'
} finally {
    $port.Stop()
    if (Test-Path storage/app/launcher.json) {Invoke-TestLauncher 'Stop'}
    if ($env:DB_DATABASE.StartsWith("$root\storage\app\test launcher ")) {Remove-Item -LiteralPath $env:DB_DATABASE}
}
