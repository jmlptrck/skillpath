param(
    [ValidateSet('Start','Stop','Setup','Backup','Shortcut','Schedule')] [string]$Action='Start',
    [switch]$NoBrowser
)
$ErrorActionPreference='Stop'
$root=Split-Path $PSScriptRoot -Parent
Set-Location -LiteralPath $root
$state=Join-Path $root 'storage\app\launcher.json'
$php=(Get-Command php.exe -ErrorAction Stop).Source
function Invoke-CheckedCommand([string]$program,[string[]]$arguments) {
    & $program @arguments
    if ($LASTEXITCODE -ne 0) { throw "$program failed. Review the preceding output." }
}
function Get-LocalSettings {
    $value=& $php tools/local.php
    if ($LASTEXITCODE -ne 0) { throw 'Unable to load the database. Run Setup-SkillPath.bat and check .env.' }
    return ($value | ConvertFrom-Json)
}
function Get-OwnedProcess($record) {
    $proc=Get-Process -Id $record.id -ErrorAction SilentlyContinue
    if (!$proc -or $proc.StartTime.ToUniversalTime().Ticks.ToString() -ne $record.started -or $proc.Path -ne $php) {return $null}
    $info=Get-CimInstance Win32_Process -Filter "ProcessId=$($proc.Id)"
    if ($record.tag -notmatch '^[a-f0-9]{32}$' -or !$info.CommandLine.Contains("skillpath.instance=$($record.tag)")) {throw 'Process identity mismatch. Nothing stopped.'}
    return $proc
}
function Start-OwnedService([string]$command,[string]$directory,[string]$name) {
    $tag=[guid]::NewGuid().ToString('N')
    $proc=Start-Process -FilePath $php -WorkingDirectory $directory -ArgumentList "-d skillpath.instance=$tag $command" -PassThru -WindowStyle Hidden -RedirectStandardError (Join-Path $root "storage\logs\$name-error.log") -RedirectStandardOutput (Join-Path $root "storage\logs\$name.log")
    return @{id=$proc.Id;started=$proc.StartTime.ToUniversalTime().Ticks.ToString();tag=$tag}
}
function Test-LocalReady($url) {
    try {return (Invoke-WebRequest "$url/up" -UseBasicParsing -TimeoutSec 2 -MaximumRedirection 0).StatusCode -eq 200} catch {return $false}
}
if ($Action -eq 'Setup') {
    foreach ($tool in 'composer','node','npm.cmd','python') {if (!(Get-Command $tool -ErrorAction SilentlyContinue)) {throw "Install $tool and reopen PowerShell."}}
    Invoke-CheckedCommand $php @('-r',"exit(PHP_VERSION_ID >= 80500 && !array_diff(['pdo_sqlite','sqlite3','mbstring','openssl','fileinfo','zip','intl'],get_loaded_extensions()) ? 0 : 1);")
    Invoke-CheckedCommand 'python' @('-c','import sys; assert sys.version_info[:2]==(3,12)')
    Invoke-CheckedCommand 'node' @('-e','if(parseInt(process.versions.node)<22)process.exit(1)')
    $fresh=!(Test-Path -LiteralPath '.env')
    if ($fresh) {
        if ((Test-Path -LiteralPath 'database/database.sqlite') -and (Get-Item -LiteralPath 'database/database.sqlite').Length -gt 0) {
            throw 'Existing SQLite file without .env. Restore the original private configuration and key before setup.'
        }
        $template=[IO.File]::ReadAllText((Join-Path $root '.env.example')).Replace('APP_DEBUG=true','APP_DEBUG=false')
        [IO.File]::WriteAllText((Join-Path $root '.env'),$template,[Text.UTF8Encoding]::new($false))
    }
    Invoke-CheckedCommand 'composer' @('install','--no-interaction','--prefer-dist')
    if ($fresh) {Invoke-CheckedCommand $php @('artisan','key:generate')}
    if (!(Test-Path database/database.sqlite)) {New-Item -ItemType File -Path database/database.sqlite | Out-Null}
    Invoke-CheckedCommand 'npm.cmd' @('ci','--ignore-scripts')
    Invoke-CheckedCommand 'npm.cmd' @('run','build')
    foreach ($set in 'practice','course') {
        $directory="storage/app/$set-venv"
        $requirements=if ($set -eq 'course') {'resources/courses/python/requirements.txt'}else{'resources/practice/requirements.txt'}
        if (!(Test-Path "$directory/Scripts/python.exe")) {Invoke-CheckedCommand 'python' @('-m','venv',$directory)}
        Invoke-CheckedCommand "$directory/Scripts/python.exe" @('-m','pip','install','-r',$requirements)
    }
    Invoke-CheckedCommand $php @('artisan','migrate','--force')
    Invoke-CheckedCommand $php @('artisan','course:check')
    if ((Get-LocalSettings).lessons -eq 0) {Invoke-CheckedCommand $php @('artisan','db:seed','--force')}
    Write-Output 'Setup complete. Start with Start-SkillPath.bat.'
    exit 0
}
if ($Action -eq 'Shortcut') {
    $shell=New-Object -ComObject WScript.Shell
    $shortcut=Join-Path ([Environment]::GetFolderPath('Desktop')) 'SkillPath.lnk'
    if (Test-Path -LiteralPath $shortcut) {throw 'A SkillPath shortcut already exists. Check its target before replacing it.'}
    $link=$shell.CreateShortcut($shortcut)
    $link.TargetPath=Join-Path $root 'Start-SkillPath.bat'
    $link.WorkingDirectory=$root
    $link.Save()
    exit 0
}
if ($Action -eq 'Schedule') {
    $task=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -File ""$PSCommandPath"" -Action Backup" -WorkingDirectory $root
    Register-ScheduledTask -Action $task -Trigger (New-ScheduledTaskTrigger -Daily -At '20:00') -TaskName "SkillPath local backup" -Description 'Local signed archive while signed in' -ErrorAction Stop
    exit 0
}
if ($Action -eq 'Backup') {
    Invoke-CheckedCommand 'python' @('-B','tools/backup.py','create')
    exit 0
}
$lockPath=Join-Path $root 'storage\app\launcher.lock'
$guard=[IO.File]::Open($lockPath,'OpenOrCreate','ReadWrite','None')
try {
    $prior=if(Test-Path -LiteralPath $state){Get-Content -Raw -LiteralPath $state | ConvertFrom-Json}
    if ($Action -eq 'Stop') {
        if(!$prior){ Write-Output 'No services started by this launcher.';exit 0 }
        foreach($row in @($prior.worker,$prior.web)){
            if($row){
                $owned=Get-OwnedProcess $row
                if($owned){Stop-Process -InputObject $owned -ErrorAction Stop; $owned.WaitForExit(5000) | Out-Null}
            }
        }
        Remove-Item -LiteralPath $state
        Write-Output 'Stopped SkillPath services.'
        exit 0
    }
    if (!(Test-Path vendor/autoload.php) -or !(Test-Path public/build/manifest.json) -or !(Test-Path .env) -or (Test-Path public/hot)) {throw 'Missing setup files or Vite dev mode enabled. See README and Setup-SkillPath.bat.'}
    $cfg=Get-LocalSettings
    if ($cfg.pending.Count -or !$cfg.lessons) {throw 'Pending migrations or missing curriculum. Run Setup-SkillPath.bat.'}
    if (!(Test-Path -LiteralPath $cfg.python)) {throw 'Missing Practice Lab worker. Run Setup-SkillPath.bat.'}
    Invoke-CheckedCommand $cfg.python @('-I','-B','-c','import openpyxl,defusedxml')
    if (!(Test-Path -LiteralPath $cfg.analytics)) {throw 'Missing analytics environment. Run Setup-SkillPath.bat.'}
    Invoke-CheckedCommand $cfg.analytics @('-I','-B','-c','from importlib.util import find_spec; import sys; sys.exit(any(find_spec(p) is None for p in sys.argv[1:]))','pandas','numpy','scipy','sklearn','openpyxl')
    if (!(Test-Path storage/app/course-venv/Scripts/jupyter-lab.exe)) {Write-Warning 'For local notebooks install the course environment with Setup-SkillPath.bat.'}
    $worker=$null
    $web=$null
    if ($prior) {
        if (Get-OwnedProcess $prior.web) {$web=$prior.web;$port=[int]$prior.port}
        if ($prior.worker -and (Get-OwnedProcess $prior.worker)) {$worker=$prior.worker}
    }
    if (!$web){
        $port=8000
        while ($true) {
            $listener=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,$port)
            try {$listener.ExclusiveAddressUse=$true;$listener.Start();break} catch {if(++$port -gt 8050){throw 'No available loopback port between 8000 and 8050.'}} finally {$listener.Stop()}
        }
        $env:APP_URL="http://127.0.0.1:$port"
        $web=Start-OwnedService "-S 127.0.0.1:$port ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" (Join-Path $root 'public') 'skillpath-web'
    }
    $url="http://127.0.0.1:$port"
    $env:APP_URL=$url
    @{port=$port;web=$web;worker=$worker} | ConvertTo-Json | Set-Content -LiteralPath $state
    if (!$worker -and $cfg.queue -eq 'database'){
        $worker=Start-OwnedService 'artisan queue:work database --sleep=3 --tries=2 --timeout=60' $root 'skillpath-worker'
        @{port=$port;web=$web;worker=$worker} | ConvertTo-Json | Set-Content -LiteralPath $state
    }
    for ($i=0;$i -lt 20;$i++) {
        if (Test-LocalReady $url) {break}
        Start-Sleep -Milliseconds 400
    }
    if ($i -eq 20 -or !(Get-OwnedProcess $web) -or ($worker -and !(Get-OwnedProcess $worker))) {throw 'Startup failed. Check storage/logs/skillpath-*-error.log, then use Stop-SkillPath.bat.'}
    Write-Output "SkillPath ready at $url"
    if (!$NoBrowser) {Start-Process -FilePath $url}
} finally {
    $guard.Dispose()
}
