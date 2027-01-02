# SkillPath

A personal learning dashboard for Laravel Web Development and Python for Business Analytics. The numbered web curriculum starts with a plain text file. The original storefront and Python tracks remain available separately.

## Daily use on Windows

Use `Start-SkillPath.bat` in the app folder. It checks the installation, starts a local server and the database queue worker if selected, waits for health checks and opens the default browser. It reuses its own services. Expect `http://127.0.0.1:8000` or the next free port through 8050. Use the URL it prints. Run `Stop-SkillPath.bat` before updates or recovery. Only the launcher's tagged processes are stopped. Keep Vite dev mode and other servers off for daily use. The trusted dataset tools run on demand. Learner code stays on your own notebook computer, outside the app.

### Personal learning on Windows

After setup, open `Start-SkillPath.bat` and sign in. Choose **Diagnostic assessments** for either path or skip straight to **Study plan**. Select your availability in Manila time, save and start **Today’s session**. A checked schedule block records study only. Finish the lesson and its quiz to progress through prerequisites.

**Learning Assistant** in numbered lessons uses local examples. Select a supported term to see its definition. In **Independence progress**, each assistance level has its own draft. **Skill mastery** shows which results have practical review evidence. A designated second reviewer is required for independent verification.

**Business simulator** provides synthetic CSV, Excel and notebook files. Extract each ZIP into its own practice folder. Submit a cleaned CSV, notebook, PNG and report to compare your results. **Client projects** are built separately from SkillPath. Keep passwords, private data and application configuration out of handovers. **Interview preparation** supports optional timers and written self-review.

After a **Client projects** handover, download the reference application ZIP. Extract it into a fresh folder outside SkillPath and follow the enclosed README.md. Each example has its own private SQLite database. C01 through C13 and C15 use the installed Laravel libraries and local practice accounts with generated passwords. C14 uses the optional isolated Filament 5 dependencies described below. These examples teach individual client workflows. They are intended for fictional local exercises.

For any of the 39 skills, open **Skills mastery → Observed practicals and reviewer inbox**. Use the existing `CODING_REVIEWER_ID` setup described below. Both members select the same team. Request a skill, agree on a time and open the new brief with the reviewer present. Submit your local results as text and disclose help. The reviewer checks the live demonstration and asks for an unannounced change. Only the designated reviewer can finalize the criteria. Withdrawing ends access to an open request. Final feedback stays in the learner's history. Without a reviewer, study, practice and quizzes remain available.

For local verification after the installation steps below, run the following from the project folder.

```powershell
npm.cmd run build
php artisan test --filter=Learning
composer ci:check
& .\storage\app\course-venv\Scripts\python.exe -B -X utf8 tests\personal_materials.py
python -B -X utf8 tests\client_projects.py
node tests\Browser\distributor.mjs --branches
node tests\Browser\personal.mjs
```

The browser check needs Chrome and uses a separate temporary SQLite database. Only curriculum authors need to regenerate the simulator ZIPs. Running `resources\simulations\build.py --verify` with the course interpreter rebuilds the published files and executes their notebooks in fresh kernels.

### Installation and updates

1. Install PHP 8.5 CLI with SQLite, PDO SQLite, mbstring, OpenSSL, fileinfo, zip and intl, Composer 2, Node 22.12+ with npm, and Python 3.12 with pip and venv. Put their commands on PATH, reopen PowerShell and check `php -m`, `composer --version`, `node -v`, `npm.cmd -v` and `python --version`. Windows PowerShell and the Windows CIM service must be available.
2. For an existing installation, stop it, make and verify a backup and secure a separate copy of .env first. Keep the original APP_KEY. Check for stale absolute DB_DATABASE, PRACTICE_PYTHON and SKILLPATH_ANALYTICS paths when relocating. Keep DB_CONNECTION=sqlite, use a local file and set APP_DEBUG=false for normal use.
3. For a stable installation, extract a reviewed source release into a **new**, empty private folder such as `C:\Learning\SkillPath`. Include the course material, ZIPs, tools, dotfiles, storage scaffolding and both lockfiles. A Git archive omits uncommitted work. Leave the original worktree intact. Never copy virtual environments, cached config, logs, launcher state or running database files. To carry existing work into that empty folder, stop all writers first and copy the original private .env, SQLite file (after clean shutdown with no sidecar journals), and storage\app\private together. Retain backups separately. Confirm no configuration points to the old installation.
4. Run `Setup-SkillPath.bat` once with internet or prepared package caches. It installs locked PHP and frontend dependencies, compiles assets, creates course and practice environments under storage\app, applies migrations, checks the courses and seeds an empty curriculum. A fresh .env gets a new key only on first setup. Resolve errors before starting. Updates use the same procedure with reviewed application files only. Never mirror-delete an installation or replace its configuration, database, backups or learner storage. After an upgrade verify your previous history before retiring the old copy.
5. Start the app and register locally on a fresh install. For Jupyter run `.\storage\app\course-venv\Scripts\jupyter-lab.exe` and open an extracted starter in a separate practice directory. Trust only reviewed notebook cells. Installation, updates, Colab, remote documentation, GitHub and external mail may need internet. The local study routes use bundled assets. See [the verification report](PHASE_7_REPORT.md) for coverage and open work.

Optional commands from the installation folder create a desktop link or register a daily 20:00 backup task under the current Windows account. Use Task Scheduler to change the trigger or remove it. Keep the user signed in for this schedule.

```powershell
powershell.exe -NoProfile -File .\tools\SkillPath.ps1 -Action Shortcut
powershell.exe -NoProfile -File .\tools\SkillPath.ps1 -Action Schedule
```

### Working on capstones

Use Projects in the sidebar. Record your own first milestone before opening the comparison materials. Extract each reference into a separate, empty, private directory. Use the instructions in that ZIP. The local projects never need your SkillPath .env, account password, work database or uploads. Practice accounts and passphrases in the exercises must be fictional. No real payments or sensitive case records belong in the exercises.

For the optional Filament exercises, prepare the separate course dependency folder once. The main app uses its own locked Composer tree. From the SkillPath root the commands below install the practice libraries locally. They require internet on a fresh system. Keep the practice lockfile for repeat installations.

```powershell
$desk = Join-Path (Get-Location) 'storage\app\filament-check'
New-Item -ItemType Directory -Path $desk -Force | Out-Null
if (!(Test-Path (Join-Path $desk 'composer.json'))) {
    Copy-Item -LiteralPath '.\resources\courses\laravel\setups\filament.json' -Destination (Join-Path $desk 'composer.json')
}
composer install --working-dir="$desk" --no-interaction --no-plugins --no-scripts
$env:SKILLPATH_FILAMENT_AUTOLOAD = (Resolve-Path (Join-Path $desk 'vendor\autoload.php')).Path
```

When returning to the other practice exercises open a new shell to keep the Filament autoloader separate.

### Local backup and recovery

Close active edits and stop the app for a consistent database and upload set. Double-click `Backup-SkillPath.bat` or use the commands below. The signed ZIP covers SQLite and private files, including submissions, drafts stored in the database and portfolio attachments. It excludes .env, so keep a secure separate copy of the configuration including the key. ZIP contents are **unencrypted** and contain private account data. Keep files on protected storage outside public folders. Only the local operator should have access. Set Windows environment variables `SKILLPATH_BACKUPS` (default storage\app\backups) and `SKILLPATH_KEEP` (default 10) before launching to change directory and retention review threshold. The threshold flags older files for manual review. There is no automatic removal. Use a folder on the database and private files' volume for restore.

```powershell
.\Stop-SkillPath.bat
.\Backup-SkillPath.bat
python -B tools/backup.py list
$name = Read-Host 'Exact ZIP filename from list'
python -B tools/backup.py verify $name
python -B tools/backup.py restore $name --preview
```

Use `python -B tools/backup.py copy $name --to 'D:\Private\skillpath-copy.zip'` for a verified copy to a **new** private file. To recover, use the same installation key and migration history. Close other SQLite clients and manual workers. Never remove a live journal. Verify the preview counts, filename and available disk space. Only if you intend to replace the current state, run `python -B tools/backup.py restore $name` and enter `RESTORE` followed by one space and that exact filename. A recovery archive is created first and the old files are retained in a separate directory. Restart and inspect progress and downloads. A pre-upgrade archive requires the matching older application schema before applying upgrades again. To rehearse without touching working records use `python -B tests/backup_rehearsal.py`.

The following older instructions are for manual development.

## Windows PowerShell

This workspace is already set up. Start the server:

```powershell
Set-Location 'C:\Users\patri\orca\workspaces\skillpath\skkillpath'
php artisan serve --host=localhost --port=8000
```

Open http://localhost:8000, select **Start learning** and register. The seeder does not create login credentials.

**Local email verification** uses `storage/logs/laravel.log` with the default `MAIL_MAILER=log`. After registering on the address shown at startup, open PowerShell in your app folder.

```powershell
Set-Location 'C:\Users\patri\orca\workspaces\skillpath\skkillpath'
$verification = Select-String -Path .\storage\logs\laravel.log -Pattern 'http://(?:localhost|127\.0\.0\.1):80[0-5][0-9]/email/verify/\d+/[a-f0-9]+\?expires=\d+&signature=[a-f0-9]+' | Select-Object -Last 1
$verification.Matches.Value
```

Open your own link in the browser where you registered. Keep the link private. If needed, use **Resend verification email** and repeat. With a real mail transport use your inbox instead.

## Fresh checkout

Use PHP 8.5 with PDO SQLite, Composer 2 and Node 24 with npm (the tested Windows toolchain). From the repository root:

```powershell
composer setup
php artisan serve --host=localhost --port=8000
```

Setup installs packages, initializes local settings, applies outstanding migrations, seeds the curriculum and builds static assets. Check that an existing `.env` points at your intended local database before setup. For the default SQLite file leave `DB_DATABASE` unset. Do not regenerate an existing key. For live styling changes run `npm.cmd run dev` in another terminal; otherwise `npm.cmd run build` is sufficient.

## Upgrading an earlier checkout

This workspace is already migrated and built. On a separate existing checkout, back up the SQLite file while the server is stopped, check the local database settings and run the following commands.

```powershell
composer install
npm.cmd ci
php artisan migrate
php artisan course:check
php artisan db:seed
npm.cmd run build
php artisan serve --host=localhost --port=8000
```

The additive migration preserves lesson and attempt IDs. The curriculum seeder adds module and search metadata, restores rewards for prior completions and matching original assessments, and never invents historical study time. Do not run a database reset.

## Numbered curriculum

Open **Curriculum roadmap → Laravel Web Development**. Level 1 covers web fundamentals, HTML, CSS and Tailwind. Level 2 covers JavaScript and PHP. Complete the knowledge check with at least 80%, return to the lesson and select **Mark as complete**. Each module ends with its own exam. Guided study unlocks the exam after its last lesson. Free study bypasses order but still requires a passing lesson check for completion. The original storefront quiz retains its two-thirds threshold.

For JavaScript use the supplied index.html and app.js in your practice folder. For PHP start with the command-line examples and then use the included form.html for the last three lessons. See the PHP manual on [type declarations](https://www.php.net/manual/en/language.types.declarations.php), [GET parameters](https://www.php.net/manual/en/reserved.variables.get.php), [filter_var](https://www.php.net/manual/en/function.filter-var.php) and [htmlspecialchars](https://www.php.net/manual/en/function.htmlspecialchars.php). The optional example tests execute version-controlled curriculum files on your computer. Review changes to those files before testing. The web app never executes learner submissions.

Level 3 starts with [PHP classes](https://www.php.net/manual/en/language.oop5.basic.php) and moves to [SQLite queries](https://www.sqlite.org/lang_select.html) and [prepared statements](https://www.php.net/manual/en/pdo.prepare.php). Each SQL example creates a new database in memory. Keep that connection unchanged. Module 8 uses Git for Windows and a PowerShell function that creates a temporary repository per exercise. Practise [reviewing staged changes](https://git-scm.com/docs/git-diff) and [pull request preparation](https://docs.github.com/en/pull-requests/collaborating-with-pull-requests/proposing-changes-to-your-work-with-pull-requests/about-pull-requests) without publishing anything.

Run `node tests/Browser/php-examples.mjs` and `powershell.exe -NoProfile -File tests/Browser/git-examples.ps1` to verify the reviewed files locally. The Git check restricts transports to local files and uses disposable repositories.

Ungraded practice gives feedback one question at a time and does not grant XP. Graded attempts save a score and the questions as they appeared at submission. Use **Score history** to review past answers. Exercise drafts are private text. Run each example outside the app in a practice folder, compare with the acceptance check and mark your own work as verified.

Content lives in `resources/courses/laravel`. The manifest orders the lessons and exams. Run `php artisan course:check` to validate it and `php artisan db:seed` to publish updates. The seeder preserves learner history by reusing stable identifiers. For a new checkout or an upgrade use `php artisan migrate --seed`.

The browser tests use local Chrome, a temporary folder and port 8081. Stop your practice listener before testing. The first Tailwind exercise needs npm access to download packages. The installation and layout lessons follow the [Tailwind CLI guide](https://tailwindcss.com/docs/installation/tailwind-cli) and [responsive design guide](https://tailwindcss.com/docs/responsive-design). The request lessons use the [MDN HTTP overview](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Overview).

### Laravel framework practice and workshop

Level 4 covers [Laravel 13 routing](https://laravel.com/docs/13.x/routing), controllers and [Blade](https://laravel.com/docs/13.x/blade). Level 5 covers Eloquent relationships, inventory CRUD, authentication, authorization, background jobs and [API resources](https://laravel.com/docs/13.x/eloquent-resources). Each lesson includes its own PowerShell setup. Save one example per file and run it outside the website. Each process uses a new in-memory database.

Level 6 uses a separate Composer directory for [Filament 5](https://filamentphp.com/docs/5.x/introduction/installation). The exercises inspect component configuration in a CLI application. The receiving desk practical has a local rubric and a reference after submission. Only the 50 exam answers affect the recorded grade. Level 7 covers [deployment](https://laravel.com/docs/13.x/deployment), restore rehearsals, monitoring and recovery in isolation.

From the project root, use the following commands for the full framework example check. Use PHP 8.5 with intl and SQLite. Composer needs network access for missing packages. Keep the generated practice directory and lockfile for repeat runs. To check one module, append its number to the Node command.

```powershell
$work = Join-Path $env:TEMP ("filament-practice-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $work
Copy-Item .\resources\courses\laravel\setups\filament.json (Join-Path $work composer.json)
composer install --working-dir="$work" --no-plugins --no-scripts
$env:SKILLPATH_FILAMENT_AUTOLOAD = (Resolve-Path (Join-Path $work vendor\autoload.php)).Path
node tests/Browser/laravel-examples.mjs
```

Open **Laravel projects, debugging lab and reference library** on the Laravel path. Use the 15 project briefs in order. Test each project locally and compare your work with the rubric and linked implementations. The 21 standalone debugging cases have an optional hint and a separate repair. Search the reference library for a method or lesson and bookmark the lesson for later.

## Python for Business Analytics

Open **Curriculum roadmap → Python for Business Analytics → Introduction to Business Analytics**. Begin with the Pasig permit desk. Compare the Raw and Prepared tables, then decide whether an extra desk is worth testing. Continue through Python Fundamentals and Python Programming and Data Structures. In Level 2, work through Mathematics and Statistics on paper before checking the examples and moving to NumPy. The original three Python lessons retain their own progression.

In the first lesson, find **Could one missing wait change the decision?** Predict the answer before switching between the two possible outcomes for P04. Repeat at a 60% target. Explain what changed and why measured coverage stayed the same.

In Level 3, start with Pandas Fundamentals, then complete Data Understanding and Profiling. In the first worked example switch between Before, After and Both. The input CSV preserves row labels in the row_index column. Compare the source with the results, look for missing and duplicate indicators and check the new or changed cells. A changed row count can reflect the selection of a subset. Keep the original data for reconciliation.

Level 4 covers cleaning, transformation and integration. Review missing values and disputed records before correcting a copy. Compare feature scales using the payment chart. For the final reconciliation, extract the whole Module 10 ZIP. The notebooks use all five tables, including three supporting CSVs. Run the order investigation before the payment exercise.

In Level 5, compare route assignments and campaign costs before drawing conclusions from pooled totals. In Data Visualization, read the source table and predict the pattern before opening the explanation. Run the chart cell after its first worked example in the same notebook. The interactive sales chart includes Plotly locally. Select a branch in the legend to hide or restore it. The caption and table contain the values for keyboard and print use.

The chart examples use [Matplotlib subplots](https://matplotlib.org/stable/api/_as_gen/matplotlib.pyplot.subplots.html), [Seaborn statistical plots](https://seaborn.pydata.org/tutorial/distributions.html) and [Plotly HTML export](https://plotly.com/python/interactive-html-export/). To refresh a reviewed chart, regenerate the figures on the development machine and inspect all changed files. The normal verifier checks static pixels and the standalone interactive file against fresh renders.

In Level 6, identify what is known at prediction time. Fit the courier pipeline on training records only and evaluate the renewal cohort against a simple benchmark. In the next module, choose the bakery model and the subscription classifier on validation cases before testing. Use scikit-learn 1.7.2 for reproducibility. Consult [preprocessing pitfalls](https://scikit-learn.org/1.7/common_pitfalls.html), [cross-validation](https://scikit-learn.org/1.7/modules/cross_validation.html), [permutation importance](https://scikit-learn.org/1.7/modules/permutation_importance.html) and [evaluation metrics](https://scikit-learn.org/1.7/modules/model_evaluation.html).

Module 15 compares [K-Means, DBSCAN and agglomerative clustering](https://scikit-learn.org/1.7/modules/clustering.html) with the [DIANA splinter procedure](https://stat.ethz.ch/R-manual/R-devel/library/cluster/html/diana.html). Use the pinned SciPy version to reproduce the [linkage](https://docs.scipy.org/doc/scipy/reference/generated/scipy.cluster.hierarchy.linkage.html) heights. The DIANA lesson, energy notebook and practical reference each contain the complete small-sample algorithm. Run the separate retail, route, product and membership laboratory exams from the roadmap. Each uses a different local CSV. Submit results in the requested units to see the reference program.

Finish Level 7 with Module 16 on [anomaly detection](https://scikit-learn.org/1.7/modules/outlier_detection.html). In the Batangas stock and Lucena refrigeration cases, distinguish events that need investigation from confirmed errors. Keep the raw readings and document the evidence behind each decision.

Level 8 opens with Module 17. Use Marikina checkout baskets to test whether items occur together more often than expected. In the Naga demand case, choose a forecast on earlier weeks, test it on a later week and decide when to order. In Module 18, reconcile the Laguna dispatch statement and prepare the Quezon City packing model handoff. Reopen both exports and check them against the source.

After the executive brief lesson, try **Laboratory exam · Visayas monthly release**. Start in an empty folder with the exam CSV. Prepare your notebook, cleaned CSV, workbook and recommendation independently. Submit ten control answers in SkillPath. Eight correct answers pass. Use the reference after submission to review your local files and reasoning. They stay on your computer.

The module ZIP includes a guided notebook, independent practice, raw and prepared CSVs, requirements and setup instructions. Extract each ZIP into its own practice folder. Keep the original CSVs unchanged. Use a new empty folder for file-writing exercises that use exclusive creation. To start locally with Python 3.12, run the following commands in the extracted folder.

```powershell
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m jupyterlab
```

After installation only the last command is needed. The notebooks work with local files. Use **Restart Kernel and Run All Cells** before trusting results. For Colab, open the **Portable notebook with inputs** download by itself in a fresh runtime. Its setup cell restores the synthetic CSVs and stops if an existing file differs. Regular ZIP notebooks require their adjacent CSVs. Only use fictional data online. Both formats were tested locally with Python 3.12. Colab remains unverified.

For a single compatibility check, open the Python toolkit and expand **Check all 36 cases in Colab or Jupyter**. Download [SkillPath-Colab-check.ipynb](resources/courses/python/SkillPath-Colab-check.ipynb). This check contains reference calculations, so use the separate practice notebooks for independent work.

1. In [Google Colab](https://colab.research.google.com/), choose **File → Upload notebook** and select this one file. Start with a fresh CPU runtime. No ZIP, Drive mount or private dataset is needed.
2. Choose **Runtime → Run all**. Each case uses its own temporary folder in the same kernel. The check compares printed results, raw inputs and prepared rows. It also checks chart rendering and report exports where applicable.
3. Look for **36/36 passed**. If a case fails, expand its cell for details. Download the new `skillpath-results-…json` from the Files panel before disconnecting. Share only that file for review. It records software versions, the kernel module, case names and outcomes. A local run does not verify a hosted runtime.

The toolkit on the path page includes method selection and a searchable reference with links to debugging tasks. Compare your written reasoning with the feedback. The method check is ungraded. Complete each lesson check at 80% or higher before marking that lesson complete. The Cebu ferry exam opens after Module 3 in guided study. It scores ten submitted answers including three exact expressions. It never runs your code. Review the reference program after submitting.

To verify the repository materials, use a dedicated environment from the project root. Review the course files before running them locally. The build command regenerates the teaching cases from their definitions. The verifier runs trusted course examples in isolated folders, checks DataFrame snapshots and runs notebooks extracted from their ZIPs. Use the optional frames.py command only when deliberately refreshing lesson inputs and previews. Review those changes before publishing.

```powershell
$course = '.\resources\courses\python'
$envPath = Join-Path $env:LOCALAPPDATA 'SkillPath\course-check'
py -3.12 -m venv $envPath
$python = Join-Path $envPath 'Scripts\python.exe'
& $python -m pip install -r "$course\requirements.txt"
& $python -B -X utf8 "$course\build.py"
# & $python -B -X utf8 "$course\frames.py" --write
# & $python -B -X utf8 "$course\figures.py" --write
& $python -B -X utf8 "$course\verify.py"
& $python -B -X utf8 "$course\verify.py" --notebooks --portable
& $python -B -X utf8 "$course\verify.py" --runtime-check
& $python -B -X utf8 "$course\audit.py"
php artisan course:check
npm.cmd run build
node tests/Browser/python.mjs
```

Use `verify.py --notebooks` for the ZIP notebooks, `--labs` for the six laboratory solutions and `--runtime-check` for the combined notebook in a fresh local kernel. Rebuild just the combined notebook with `runtime_check.py` after changing portable materials. The full verifier also runs trusted lesson programs in separate processes. The audit checks question IDs, prompt uniqueness, assessment sizes, mathematical controls, examples, exercise solutions, debugging cases, executable questions and figures.

The browser check uses local Chrome, PHP on 127.0.0.1 port 8947 and a temporary SQLite file with a test account. It checks the configured test database before migrations. Use `frames.py --write --drafts` and `verify.py --lessons --drafts` for reviewed lessons outside the published manifest.

For Level 4 see the Pandas guides for [missing data](https://pandas.pydata.org/docs/user_guide/missing_data.html) and [joins and reshaping](https://pandas.pydata.org/docs/user_guide/merging.html). The encoding and scaling examples use [scikit-learn 1.7 preprocessing](https://scikit-learn.org/1.7/modules/preprocessing.html). Reinstall the bundled requirements when upgrading an earlier notebook environment.

Reference documentation includes [Python functions](https://docs.python.org/3.12/library/functions.html), [collections](https://docs.python.org/3.12/tutorial/datastructures.html), [CSV handling](https://docs.python.org/3.12/library/csv.html), [virtual environments](https://docs.python.org/3.12/tutorial/venv.html), [Jupyter installation](https://jupyter.org/install) and [Colab runtime behavior](https://research.google.com/colaboratory/faq.html).

For Level 2 see the [Python statistics module](https://docs.python.org/3.12/library/statistics.html), [NIST guidance on skewness and kurtosis](https://www.itl.nist.gov/div898/handbook/eda/section3/eda35b.htm), [confidence intervals](https://www.itl.nist.gov/div898/handbook/prc/section2/prc221.htm), [NumPy array basics](https://numpy.org/doc/2.3/user/absolute_beginners.html), [broadcasting](https://numpy.org/doc/2.3/user/basics.broadcasting.html) and [copies and views](https://numpy.org/doc/2.3/user/basics.copies.html). The included examples use NumPy 2.3.5.

Level 3 uses pandas 2.3.3 and openpyxl 3.1.5. The live Pandas reference for [file readers](https://pandas.pydata.org/docs/user_guide/io.html), [duplicate flags](https://pandas.pydata.org/docs/reference/api/pandas.DataFrame.duplicated.html), [numeric conversion](https://pandas.pydata.org/docs/reference/api/pandas.to_numeric.html) and [combining flags](https://pandas.pydata.org/docs/reference/api/pandas.DataFrame.any.html) may show a newer release. Use the pinned libraries to reproduce the displayed types and outputs.

## Learning engine

- Fortify manages authentication, email verification, passkeys and two-factor login. Team URLs still check membership. Learning records belong to the signed-in person, not the team.
- **Lessons:** Guided study requires all earlier lessons in the same path. Switch to free study on the roadmap or a locked page for any-order access. The dashboard resumes your last available unfinished lesson, including its saved scroll position. Each lesson shows estimated time, code copying, previous/next links and an explicit completion control. Reopening a lesson changes completion, not earned XP. Progress percentages count completed lessons, not page views or grades.
- **Notes:** Use Add note on a lesson or New note in My Notes. The editor autosaves after a short typing pause. Wait for Saved or use Save note before leaving. Use Markdown headings, lists, emphasis and fenced code blocks. Edit, search or delete notes in My Notes.
- **Bookmarks and search:** Bookmark lessons and individual activities, then filter by path. Global search matches all search terms against lesson text, module names, topics, activity names and programming vocabulary. Filter by path or difficulty.
- **Assessments:** Livewire grades on the server. The roadmap links to a Laravel quiz, storefront capstone, data cleaning exercise and sales dataset. Download the CSV from Practice lab. The capstone checks two specified code snippets and reported acceptance-test outputs; it does not execute arbitrary code or inspect a local project.
- **Daily goals:** In Study calendar choose 15, 30, 60, 120 or 1–1,440 custom minutes. Lesson, activity and note editor pages report focused time every ten seconds and on departure. The timer pauses in the background or after 60 seconds without interaction. The server limits credit by elapsed time, caps each report and splits sessions crossing midnight.
- **Streaks:** All study dates use Asia/Manila. Database timestamps stay UTC for compatibility. A day counts when study seconds, an attempt or a completion reward is recorded. Yesterday's streak remains current until today ends. Explore current and longest runs, total days, the 26-week heatmap, monthly navigation and daily history.
- **XP and achievements** — Lessons grant 10 XP, activities 40, datasets 50, modules 100 and capstones 500. A quiz pass grants 20, with 10 extra for a perfect score, even on a later attempt. Numbered course assessments require 80% and the original quiz requires two thirds. Other assessments require all checks correct. Each reward has a unique learner/event key. Repeated submissions and reopening lessons cannot farm XP. Every 100 XP gains one level. Achievements lists all 13 requirements and progress. Earned badges stay unlocked.
- **Analytics:** View lessons, distinct successful non-quiz activities, study hours, active days out of 30, seven days and six months of minutes and XP, and full quiz score history. Average quiz score includes full retakes. Topic accuracy counts each graded answer including retries. Below 80%, the dashboard and Analytics recommend lessons and practice. Review mistakes keeps the original question, answer and explanation; retries improve topic history without rewriting the original score or earning extra XP.
- After editing `database/seeders/CurriculumSeeder.php`, run `php artisan db:seed --class=CurriculumSeeder`. The seeder updates bundled content by slug without clearing learner history.

**Offline use:** Once packages are installed and assets built, local PHP, SQLite, scripts, fonts and charts work without an internet connection. The local Laravel server must remain available for autosave and timing. Browser-only offline writes are not queued. A closed tab, interrupted request or unavailable server can lose the most recent unsent interval.

## Checks

```powershell
npm.cmd run build
php artisan test --filter=Learning
php artisan course:check
npm.cmd run test:foundations
npm.cmd run test:javascript
npm.cmd run test:php-examples
composer ci:check
composer audit
npm.cmd audit
```

Tests use SQLite in memory. See `PROGRESS.md` for the checklist and `AGENTS.md` for conventions.

## Business Analytics Practice Lab

The new Practice Lab menu opens the practice dashboard, browse view, dataset generator and personal history. Store sales practice still opens the original exercise. On a restored checkout, keep the existing .env, APP_KEY, SQLite database and private files. Do not run a fresh migration or regenerate the key.

Run these commands in PowerShell at the repository root. PHP needs SQLite and the zip extension. The small local worker environment needs Python 3.12. To reuse an installed Python environment with the packages in resources/practice/requirements.txt, set PRACTICE_PYTHON in .env to its absolute python.exe path using forward slashes.

```powershell
py -3.12 -m venv storage/app/practice-venv
& .\storage\app\practice-venv\Scripts\python.exe -m pip install -r resources/practice/requirements.txt
php artisan migrate
npm.cmd run build
php artisan serve
```

Once installed, start the local server with php artisan serve. Browse a topic or search for B01. In guided mode use hints as needed. In independent mode work from the brief. Extract the learner ZIP into a new folder. Use your existing Jupyter environment with the ZIP's requirements installed. Run starter_notebook.ipynb beside the raw files. Keep your working copy separate. Use synthetic data only.

There are 25 beginner and 10 intermediate investigations. Start with B01 for CSV import or search for I01 to practice cleaning customer records. Intermediate tasks require a written decision supported by evidence.

Submit the objective answers and a UTF-8 CSV or single-sheet, value-only XLSX file up to 2 MB. Beginner code attachments are optional. Intermediate submissions require an interpretation, recommendation and a .py or .ipynb file up to 1 MB. SkillPath checks source format and the presence of code. Your written analysis and code quality remain for self-review. Attachments stay private. The application does not run them. Check all required values before submitting. A failed table check caps the verified score at 79. Open each solution step to inspect the DataFrame, including its index and types. Read the feedback after submitting, then extract the reference ZIP into a separate folder with a copy of the learner inputs. Practice history keeps attempts separate. For a new attempt use Retry activity. A first pass awards 50 XP once per activity across modes.

The generator saves the configuration, seed, version and preview. It rebuilds files on demand. The ZIP includes the ledger, account table, starter notebook, dictionary and instructions. Excel is a separate download. Rates are whole percentages rounded to rows with half rounded up. Each problem uses separate rows and two verified examples are reserved. Review the confirmed credit and exceptional bulk entry before deciding what to exclude. Submit findings to unlock the clean ledger, issue log and control totals. Generated cases are self-reviewed and excluded from catalog scores.

Practice runs, notes on generated cases and bookmarks live in SQLite. Submitted files stay on the private local disk under practice. Back up the database and private files together. Generated downloads use temporary files and are removed after transfer. Keep PHP upload and post limits at least 2 MB and 4 MB respectively. Allow time for the largest Excel exports. Everything runs locally after dependencies are installed.

### Practice authoring checks

Use the separate Python authoring environment described under Python for Business Analytics above. It includes Jupyter, Pandas and the plotting packages. Run the checks from the project root. Only run reviewed repository code with these utilities.

```powershell
$python = Join-Path $env:LOCALAPPDATA 'SkillPath\course-check\Scripts\python.exe'
& $python -B -X utf8 resources/practice/preflight.py
& $python -B -X utf8 resources/practice/build.py --check
& $python -B -X utf8 resources/practice/check_generator.py
& .\storage\app\practice-venv\Scripts\python.exe -B -X utf8 resources/practice/check_workbook.py
npm.cmd run build
php artisan test --filter=PracticeLearning
node tests/Browser/python.mjs
```

The authoring build validates each learner and reference notebook in separate kernels, compares exported rows to independently calculated answers and checks archived files and DataFrame previews. The workbook check runs on the smaller runtime environment. It sends each solution through the XLSX reader and exercises rejected inputs. Use build.py --new to publish newly authored activities after review. Keep existing version directories for old attempts. Use a new version for any revised teaching material.

## Phase 6 · Coding Playground on Windows

Keep the existing checkout, .env, APP_KEY, SQLite database and private storage. Back up the database and private storage together before an upgrade. Use PHP 8.5 with SQLite and ZIP, Composer, Node 22 or newer, npm, and Python 3.12. Allow several GB for the local Python environment, package caches and generated files. No container or second web application is needed for the notebook workflow.

### Setup and start

Use PowerShell in the SkillPath root. Install the Phase 5 worker as described above if needed. These commands install the locked dependencies and apply outstanding additive migrations. Review migration status first. Keep the existing key and accounts.

```powershell
composer install
npm.cmd install --ignore-scripts
npm.cmd run build
php artisan migrate:status
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

In a second PowerShell window at the repository root, reuse the course-check environment or create it once. The packages include Pandas 2.3.3, NumPy 2.3.5, Matplotlib 3.10.8 and scikit-learn 1.7.2.

```powershell
$envPath = Join-Path $env:LOCALAPPDATA 'SkillPath\course-check'
$python = Join-Path $envPath 'Scripts\python.exe'
if (!(Test-Path $python)) { py -3.12 -m venv $envPath }
& $python -m pip install -r resources/courses/python/requirements.txt
$work = Join-Path $env:USERPROFILE 'SkillPath exercises'
New-Item -ItemType Directory -Path $work -Force
Set-Location -LiteralPath $work
& $python -m jupyter lab --ip=127.0.0.1
```

Open [local SkillPath](http://127.0.0.1:8000), sign in and select **Coding playground**. Jupyter prints its own loopback address, usually on port 8888. Keep its sign-in token private. After installation start just the Laravel server and Jupyter from their respective folders. Stop each with Ctrl+C and confirm Jupyter shutdown. No isolated runner is configured. Run, Stop and Restart in SkillPath remain unavailable. Jupyter and local PHP have access to your Windows account. Only execute code you trust. Keep downloaded work outside the app and use synthetic data.

### Five-minute Digos walkthrough

1. Open Digos branch sales in guided mode. Read the raw rows and column definitions. On a phone switch between Brief, Editor and Results.
2. Edit the analysis in the playground. The exported notebook supplies the input as raw and includes a final export cell. Resolve duplicate events, set aside unpriced rows, keep signed returns and group by branch. Use the hints if needed. Explain one decision in the scratch area. Wait for Draft saved, then refresh to resume.
3. Download Notebook .ipynb to a new exercise folder under the Jupyter working directory. Open it in Jupyter and choose Restart Kernel and Run All Cells. Keep clean.csv and review.csv. The .py download also includes setup and export code. Use a fresh folder for each attempt because export writes fixed filenames.
4. Save the executed notebook with outputs to preview console text, diagnostics and PNG charts in Results. Upload result.json separately and select Check Results. Correct discrepancies in the editor and export a new notebook. If you edit in Jupyter, copy that analysis back to the playground before loading its results.
5. Submit for review when ready. Compare the saved source with the reference and start a fresh retry. History preserves earlier checks. No playground XP or final score is assigned for unverified work. For Phase 5 activities use Return to linked activity to submit your exported file and answers for existing official grading.

### Practice and assessment

Choose another exercise to work on joins, monthly performance, segmentation, churn or transaction review. Guided hints are progressive. Independent hints are tracked separately. Starting a 30-minute Python exam starts a server deadline. Switching modes is locked for that investigation until submission or expiry. Refreshing does not restart the clock. The last saved draft is read only after timeout. Previously downloaded work cannot be recalled. This is a practice assessment on a known fixture, not a proctored examination. In the Laravel project and quiz scratchpads use their linked local checks or original assessments instead.

Table checks use the specified output columns, stable keys and a numeric difference below 0.005. For the six investigations the automatic portion is 60 points. Code and interpretation each need 20 points of manual review. No automated final grade is assigned. **Study next** separates paths and explains limited evidence, missed questions, due dates and the latest five comparable results. The local options are in config/adaptive.php. The weekly practice check gives immediate feedback without changing the original grades.

### Optional review of Python investigations

Open **Coding playground → History** after submitting an investigation. Choose **Self-assess or request review** to compare your work with four criteria. The checklist stays on the page. You can keep learning alone with the 60 automatic points and reference solution. Unreviewed work stays out of grade averages.

To enable human review on this installation, the operator can designate one existing verified account. Both people must belong to the same team. Use a separate account for the reviewer. Confirm the account with its owner first. From PowerShell, run `php artisan tinker`, look up the account with `App\Models\User::where('email', 'replace-with-verified-address')->value('id')` and exit with `exit`. In the existing local `.env` set `CODING_REVIEWER_ID` to that numeric ID. Run `php artisan config:clear` and restart the local server. Leave the setting absent or set it to 0 to disable reviewer access. Keep the server bound to loopback.

1. **Learner** — Select the shared team, open one submission and confirm the displayed name before sharing. The request covers that snapshot only. The consent form expires after 30 minutes. Refresh the page to renew the form. Withdraw a pending request here if necessary. If the configured reviewer changes, withdraw and request again.
2. **Reviewer** — Sign in separately and open **Coding playground → History → Review requests** in that team. Inspect the source as text. Never run a submission. For each criterion choose demonstrated (10), partial (5) or missing (0). Explain the evidence and suggest a next step. Finalizing locks the grade and closes access. Active exams hide the matching topic from the reviewer.
3. **Learner** — Reopen History for the score and feedback. The first reviewed pass at 80% or above in independent or exam mode without hints earns 20 XP per investigation. Retries retain earlier reviews. Study next groups finalized results by investigation version. Course quizzes and Practice Lab grades stay separate.

### Laravel file practice

Choose Laravel · Student directory, edit a file in the tree and download Project ZIP. Starter ZIP always contains the original exercise. In PowerShell at the SkillPath root set the bootstrap path and extract to a new folder, adjusting the ZIP path if needed.

```powershell
$env:SKILLPATH_PRACTICE = (Resolve-Path .\resources\courses\laravel\setups\practice.php).Path
$env:SKILLPATH_FILAMENT_AUTOLOAD = $null
$work = Join-Path $env:TEMP ("student-lab-" + [guid]::NewGuid())
Expand-Archive -LiteralPath "$env:USERPROFILE\Downloads\students-edited.zip" -DestinationPath $work
Set-Location -LiteralPath $work
php -l StudentController.php
php verify.php
```

The CLI simulates GET /students, checks both empty and populated Blade pages and uses a separate in-memory database. The starter intentionally fails until you complete it. Fix the first failing check and rerun. Paste the output in Results for self-review. Never copy the example routes into SkillPath.

### Offline use and troubleshooting

Installed assets, checks, recommendations and notebook exports work with the local services running and no external internet. If syntax colors or the editor fail to load, rebuild the frontend and reload. If a newer draft exists, download your local copy before reloading. Keep one tab for editing. Use Ctrl+Z for undo and Ctrl+Shift+Z for redo. Press Escape then Tab to leave the editor. If a Python import fails, check the kernel environment against the course requirements. Use the correct dataset version and a result.json of at most 64,000 bytes. Notebook previews are browser-only, up to 4 MB with bounded text and four PNG images. HTML and widgets are ignored.

For developer verification, run these from the project root after setup. The coding browser test uses Chrome, a temporary SQLite database and reviewed reference code only. It blocks non-loopback browser requests.

```powershell
$env:SKILLPATH_TEST_PYTHON = Join-Path $env:LOCALAPPDATA 'SkillPath\course-check\Scripts\python.exe'
npm.cmd run build
php artisan course:check
php tests/Browser/students.php
& $env:SKILLPATH_TEST_PYTHON -B -X utf8 resources/coding/build_cases.py --check
php artisan test --filter=Learning
node tests/Browser/coding.mjs
node tests/Browser/python.mjs
composer ci:check
```
