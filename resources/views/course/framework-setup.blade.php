<details id="start" open>
    <summary>Where to work</summary>
    <p>Open PowerShell in the SkillPath project folder with Composer dependencies installed. Confirm that Artisan reports Laravel 13. Run these commands once in that window. They locate the local framework and create a new practice folder outside the website.</p>
    <pre><code class="language-powershell">php artisan --version
$env:SKILLPATH_PRACTICE = (Resolve-Path .\resources\courses\laravel\setups\practice.php).Path
$work = Join-Path $env:TEMP ("laravel-practice-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $work
Set-Location -LiteralPath $work</code></pre>
    <p>Save one complete example at a time as lesson.php in that folder. Use the same PowerShell window.</p>
    <pre><code class="language-powershell">php -l lesson.php
php lesson.php</code></pre>
    <p>The first command checks syntax. The second starts an isolated Laravel application in memory. The setup exposes <code>$app</code> for services and <code>$router</code> for route examples. Each run starts with fresh configuration, an empty SQLite database and a simulated request. Views and compiled templates stay in the practice folder. Keep this practice code outside public and never paste it into SkillPath routes.</p>
</details>
