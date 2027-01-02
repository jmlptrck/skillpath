@echo off
setlocal
pushd "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File "%~dp0tools\SkillPath.ps1" -Action Backup
set "status=%ERRORLEVEL%"
popd
if not "%status%"=="0" pause
exit /b %status%
