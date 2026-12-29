function New-SkillPathPractice {
    $folder = Join-Path ([IO.Path]::GetTempPath()) ("skillpath-" + [guid]::NewGuid())
    New-Item -ItemType Directory -Path $folder -ErrorAction Stop | Out-Null
    Set-Location -LiteralPath $folder -ErrorAction Stop
    git init --quiet -b main
    if ($LASTEXITCODE -ne 0) { throw 'Practice repository unavailable' }
    git config --local user.name "Practice"
    git config --local user.email "practice@example.invalid"
    git config --local commit.gpgsign false
    git config --local core.autocrlf false
    Set-Content -Encoding ascii menu.txt Tea
    git add -- menu.txt
    git commit --quiet -m "Open kiosk"
    if ($LASTEXITCODE -ne 0) { throw 'Check Git installation' }
}
