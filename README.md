# SkillPath

A personal learning dashboard for Laravel Web Development and Python for Business Analytics. The numbered web curriculum starts with a plain text file. The original storefront and Python tracks remain available separately.

## Windows PowerShell

This workspace is already set up. Start the server:

```powershell
Set-Location 'C:\Users\patri\orca\workspaces\skillpath\skkillpath'
php artisan serve --host=localhost --port=8000
```

Open http://localhost:8000, select **Start learning** and register. The seeder does not create login credentials.

**Local email verification:** with the default `MAIL_MAILER=log`, Laravel writes the verification email to `storage/logs/laravel.log` rather than sending it. In a second PowerShell window, after registering on localhost:8000, run:

```powershell
Set-Location 'C:\Users\patri\orca\workspaces\skillpath\skkillpath'
$verification = Select-String -Path .\storage\logs\laravel.log -Pattern 'http://localhost:8000/email/verify/\d+/[a-f0-9]+\?expires=\d+&signature=[a-f0-9]+' | Select-Object -Last 1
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
