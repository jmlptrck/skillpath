# Local development only. These are reviewed files from the Git curriculum.
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path "$PSScriptRoot\..\..\resources\courses\laravel").Path
. "$root\setups\git.ps1"
$course = Get-Content "$root\course.json" -Raw -Encoding utf8 | ConvertFrom-Json
$unit = $course.modules | Where-Object slug -eq 'git-tools'
if ($unit.lessons.Count -lt 10) { throw 'Missing Git lessons' }
$count = 0
$previous = Get-Location
$oldTemp = $env:TEMP
$oldTmp = $env:TMP
$sandbox = Join-Path ([IO.Path]::GetTempPath()) ("skillpath-git-check-" + [guid]::NewGuid())
New-Item -Path $sandbox -ItemType Directory | Out-Null
try {
    $env:TEMP = $sandbox
    $env:TMP = $sandbox
    $env:GIT_CONFIG_GLOBAL = 'NUL'
    $env:GIT_CONFIG_NOSYSTEM = '1'
    $env:GIT_ALLOW_PROTOCOL = 'file'
    foreach ($slug in $unit.lessons) {
        if ($slug -notmatch '^git-[a-z]+$') { throw 'Unexpected lesson name' }
        $lesson = Get-Content "$root\lessons\$slug.json" -Raw -Encoding utf8 | ConvertFrom-Json
        $cases = @($lesson.examples)
        foreach ($name in 'guided','first','second','debug','challenge') {
            $task = $lesson.tasks.$name
            $cases += @{ code = $task.solution; output = $task.expected }
        }
        $cases += @{ code = $lesson.tasks.debug.starter; output = $lesson.tasks.debug.expected; broken = $true }
        foreach ($case in $cases) {
            if (-not $case.code.StartsWith("New-SkillPathPractice" + [char]10)) { throw $slug }
            $result = (& ([scriptblock]::Create($case.code))) -join "\n"
            if (($result -ceq $case.output) -eq [bool]$case.broken) {
                throw "$slug observed '$result', reference '$($case.output)' in $($case.code)"
            }
            $count++
        }
        Write-Output "$slug passed"
    }
    Write-Output "$count Git checks passed"
} finally {
    Set-Location -LiteralPath $previous
    $env:TEMP = $oldTemp
    $env:TMP = $oldTmp
    $resolved = (Resolve-Path -LiteralPath $sandbox).Path
    if ($resolved -eq $sandbox -and (Split-Path $resolved -Leaf) -match '^skillpath-git-check-[a-f0-9-]{36}$') {
        Remove-Item -LiteralPath $resolved -Recurse -Force
    }
}
