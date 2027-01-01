# SkillPath system report · 1 January 2027

**Release decision — Phase 7 remains in progress.** This report describes the local working tree based on 6218847. No commit, push or relocation was performed. [Entry checklist](PHASE_7_AUDIT.md) records the initial gaps. [Windows instructions](README.md) cover installation, startup, recovery and separate copies.

## Verified inventory

| Population | Laravel | Python | Total |
|---|---:|---:|---:|
| Numbered modules | 17 | 18 | 35 |
| Numbered lessons | 175 | 207 | 382 |
| Numbered lesson questions | 1,750 | 2,070 | 3,820 |
| Numbered practical exercises | 875 | 1,449 | 2,324 |
| Examples | 350 | 414 | 764 |
| Module, level and lab assessments | 24 | 32 | 56 |
| Questions in those assessments | 927 | 1,060 | 1,987 |

The installed SQLite catalog includes six original lessons in addition to the numbered tracks. It has **388 lessons** and **442 assessments**. There are **3,833 lesson questions** across 386 quizzes, **1,123** module questions, **804** level questions and **60** laboratory questions. That makes **5,820 stored question entries**. The new finals reuse a subset. They do not add to this count. Source counts come from course:check and tools/audit.py. A read-only grouped SQLite count using json_array_length confirmed the installed question totals.

- **Practice Lab** has 35 published activities with 35 primary datasets, B01–25 and I01–10, and 350 task checks. It has 15 additional generator profiles and 18 selectable error types. Configurations are not counted as published activities.
- **Datasets** include 36 curriculum cases, 35 practice cases and five separate professional case studies, or 76 case datasets by that definition. Each professional case also has a lookup file. The Python materials folder has 235 CSV files including prepared versions, dependencies and exercises. Those files overlap the cases. The sales project uses separate SQL fixtures.
- **Notebook files** include 36 standard and 36 portable curriculum files, 70 packaged practice files and ten professional case files. All 152 representations ran locally. Portable copies duplicate the corresponding exercise. A combined runtime check for Colab also ran locally. On-demand exports and coding pack variants are excluded from the 152.
- **Projects** include five Laravel briefs, five analytics cases, one integrated project and a separate two-part practical exam. Eight stages support personal notes and progress for each. The five analytics reference cases have verified notebook and dataset packages. All five Laravel projects include separately tested web applications and smaller CLI examples. The integrated example covers the sales and reporting workflow. Full specification sign-off is outstanding.
- **Exams** include 35 module, 15 level and six laboratory assessments plus six new randomized final exam modes and a separately evaluated practical. The final papers draw 50 distinct prompts from at least 100 eligible curriculum questions per subject. Read-only counts of eligible distinct prompts in subject order were 420, 320, 910, 405, 918 and 540. All six pools contain easy, moderate and hard questions. The question banks are shared with existing content. Dedicated original final-only banks are outstanding.

## Implementation and remaining work

| Area | Delivered and checked | Remaining work |
|---|---|---|
| 1–2 | Existing login, teams, profile, course engine, XP, notes, bookmarks and recommendations have regression coverage. The new registration journey passes in memory. | Complete manual passkey, invitation, calendar and settings walkthroughs on the target laptop. |
| 3–4 | All numbered manifests and referenced questions structurally checked. Installed Laravel examples, Filament exercise environment, calculations, notebook outputs, DIANA and lab controls tested. | Independent line-by-line editorial and mathematical review, including all answer keys, explanations, terminology and external version claims. |
| 5 | Prior catalog, grading and history preserved. New simulator with 12 operations, decision history, undo, redo, exports and replay. Four-method cluster comparison with profiles and metrics. | I11–30, A01–25 and R01–15 still absent. The five new case studies live under Projects. The practice catalog remains 65 short of 100. Complete the distinct mock laboratory system, broader clustering controls, additional data sources and dendrograms. Export simulator decisions before leaving the session. |
| 6 | Local editor, drafts, static review, adaptive suggestions and notebook workflow retained. | No certified isolated runner. Learner Python and PHP remain outside Laravel execution. |
| 7A–B | Entry inspection, five project briefs, staged rubrics and gated references. All five applications use separate databases. The Filament receipt chart displayed [7, 3] units and changed to [7] for product A. The second supplier returned Journal. | The management examples are local teaching applications. Manual review of every editing flow remains. |
| 7C | Five analytics cases with raw data, dictionary, starter, cleaned data, executed reference, report and recommendations. Each has 10,959 source rows and 10,950 after confirmed replays. Clustering excludes the churn outcome. Demand uses chronological validation. | Coach review of subjective recommendations, independent marking and rubric calibration. |
| 7D | Manager and employee sales desk with a private SQLite ledger, payments, adjustments, resalable returns, search, date filters, pagination, printable statements, Python snapshot exchange and a separate 26-week report. Local CLI supports batch product import and sales export in CSV and XLSX. | Single-product sales in the live desk. Expand the live dashboard to include the long-history analyses. Complete multi-line checkout, broader catalog editing, Laravel migrations, factories, API and queued examples. |
| 7E | Timers with server deadlines, question navigation, flags, autosave, stale revision guard, history, threshold of 80%, explanations, topic breakdown and review links. The practical stays separate. | Author and validate the six final-only banks. Check every timer choice manually. |
| 7F | Private portfolio in seven categories, reflections, uploads, print-to-PDF, skills and completion certificates. Evidence uses the latest response per distinct final question. At least five observations are required before showing a percentage. Certificates require the full numbered path and identify SkillPath learning completion. | Validate print layout for very large portfolios. This is learning evidence only and carries no professional or university accreditation. |
| 7G–H | Improved PHP exercise harness, study mode, responsive pages, local assets and browser checks. | Full editorial and every-control review across both themes and all four widths. |
| 7I | Owner-only reusable generation cache and storage page with preview and confirmed removal of disposable ZIPs. Size readout includes the default backup folder only. | Wider query profiling, repeated timing samples, large portfolio and concurrent load tests. |
| 7J | Local signed SQLite snapshots, file checksums, verification, preview, recovery copy, manual retention review and optional scheduling. | All 34 tables in a temporary migrated installation matched after recovery. Interrupted restores and different Windows storage layouts need further rehearsal. |
| 7K–L | Batch launchers, loopback checks, selective stop, installation guide and isolated automated journeys. | Fresh Windows installation, desktop shortcut, scheduled trigger, browser handoff, physical network disconnect and restart matrix remain unverified. |

## Reconciliation and performance

The order for three units at ₱100 less 10% produced ₱270. Returning one resalable unit refunded ₱90. The normalized database, Python and rendered report agreed on **₱180 net, ₱120 cost, ₱60 gross profit, 33.33% margin and eight units**. Separate controls cover no sales, multiple products and customers, full return, invalid returns and quantities, missing customer, duplicate import and insufficient stock.

In the 182-day reference, PHP exports 364 lines. Two items form one ticket. The report calculates customer recency, frequency, spend, product profit, high order flags, monthly revenue, stock and next-week demand. The four-week rolling-origin evaluation gave mean absolute errors of 1.25 units for A and 1.0 unit for B. The next forecasts were 21.5 and 32 units. These are results for the fictional ledger only. A duplicate item was refused and a one-centavo edit blocked publication.

A single local 1,000-row CSV timing measured **230.59 ms** for generation and **18.23 ms** for the cached download. Additional runs are needed to estimate throughput. Default per-learner cache limit is 64 MiB. The storage page limits deletion to that learner's generated ZIPs. Original datasets, backups, attachments and submitted work remain protected.

## Data protection and operation

New project steps, portfolio files and exams use the existing authenticated, verified team routes and signed-in user relationships. The server owns question snapshots, score calculation and eligibility. Jobs use predefined operations. Uploaded code is never launched by the application. The verification scripts are for repository-owned examples only. Keep local services and Jupyter kernels bound to a trusted machine. Jupyter emitted a warning about unencrypted local kernel transport. No independent security certification is implied.

Before and after the additive migration a local backup was created and verified. No live restoration was attempted. The backup utility uses SQLite's snapshot API, integrity and foreign-key checks, a signed manifest, file sizes and checksums. Private ZIPs contain sensitive data without encryption. Preserve .env separately. Access, verify and copy them from the local operator account. Recovery requires the same key, compatible migration history, stopped writers, explicit confirmation and a safety backup. Use the procedure in README.md.

For normal use run Setup-SkillPath.bat once if dependencies or migrations are missing. Start-SkillPath.bat binds to 127.0.0.1 and finds an available port between 8000 and 8050. Stop-SkillPath.bat checks service identity before stopping anything. Backup-SkillPath.bat creates a verified local snapshot. No separate Python server is needed. For a manual offline rehearsal, install first, disconnect external networking, start twice, check the opened address, study and save work, generate and download data, stop, restart, sign back in and compare the records. Perform destructive restore testing only in an isolated copy.

## Test record

| Test identification number | Feature | Test scenario | Expected result | Actual result | Status | Issues identified | Resolution | Retest result |
|---|---|---|---|---|---|---|---|---|
| 7L-01 | New learner | Register, verify, sign in, complete a lesson and quiz, bookmark, save a note and relogin | Same user, XP and records | OfflineLearningTest passed 27 assertions | Passed | External delivery outside local scope | Simulated notifications with real signed verification route | Passed |
| 7L-02 | Laravel | Course, activity, quiz and milestone | Saved progress and working references | Course and Livewire tests, browser milestone and role-based student app passed | Passed | Initial PHP harness compared prose with console output | Added independent output, query and starter diagnostic assertions | Passed |
| 7L-03 | Python | Preview, download, submit and inspect feedback | Private results and correct outputs | Python, practice, coding tests and download checks passed across separate cases | Partially passed | Full sequence across every case untested | Independent controls and browser coverage | Partial |
| 7L-04 | Cleaning | Generate, clean, undo, redo, export and replay | 100 rows return on undo and 92 after redo | Fresh kernel reproduced the 92-row CSV and decision history | Passed | Only selected operations replayed through Chrome | Additional Python tests | Passed |
| 7L-05 | Clustering | Choose features and compare four algorithms | Four diagrams, appropriate metrics and noise handling | Four SVG plots, real assignments, undefined all-noise scores handled | Partially passed | One source fixture and limited controls | Validated feature allowlist, scaling and DIANA controls | Partial |
| 7L-06 | Exams | Save, flag, refresh, expire, submit, retake | Stable deadline, private results and history | Chrome and Pest passed across six subjects | Passed | Dedicated bank authoring remains | Preserved existing question snapshots | Passed |
| 7L-07 | Coding | Edit, save, reload and submit | Draft restored with feedback | Coding browser and feature tests passed using the notebook workflow | Passed | No isolated live runner | Kept host execution disabled | Passed |
| 7L-08 | Offline | Local assets and study workflows | Work with external network unavailable | Loopback-only browser routes worked | Partially passed | No physical disconnect with restart | Documented local test procedure | Pending |
| 7L-09 | Recovery | Signed snapshot, preview, reject tamper and restore | Synthetic progress and private file restored, newer state retained | Isolated SQLite rehearsal passed including recovery copy | Passed | Restore uses same-volume moves | Documented same-volume requirement | Passed |
| 7L-10 | Launcher | Occupied port and repeat startup, stop only owned services | Same worker and web PIDs, unrelated listener intact | Temporary SQLite run used 8001 twice and selective stop passed | Partially passed | NoBrowser used | Retested both environment checks | Service checks passed |
| 7G-01 | Curriculum | Verify packages and run trusted notebooks | Valid outputs and preserved sources | 207 units, 36 ordinary notebooks, 36 portable copies, six labs and local combined check passed | Passed | Missing nbclient in old environment and one 45-second timeout | Rebuilt environment and retried packing-handoff with one math thread | Passed |
| 7G-02 | Practice and projects | Compare raw data, reference outputs, notebooks and exports | Matching packages and independent controls | 35 practice pairs, 350 tasks and five project pairs passed | Passed | No hosted runtime check | Local fresh kernels | Passed |
| 7H-01 | Presentation | Chrome at 1440 light, 1200 dark, 768 light and 320 dark | No page overflow and printable output | Selected projects, exams, storage and portfolio passed. Course and coding pages also checked at 1280 and 320 | Partially passed | Incomplete combination matrix | Additional 360-pixel registrar test | Passed for tested views |
| 7K-01 | Fresh system | Install on another Windows account and test shortcut and schedule | No manual daily commands | No fresh-machine deployment attempted | Not tested | Requires separate installation and user-shell configuration | README procedure provided | Pending |
| 7B-01 | Web applications | Exercise the downloadable registrar, inventory, hearing, shop and Filament projects in temporary private folders | Working business rules and role restrictions | Registrar scopes and census passed. Two stockroom workers could not oversell. Hearing conflicts and private document checks passed. Shop replay created one order. All five Filament resource pages, a chart, receipt relationship, CSV and buyer denials passed | Passed | Filament login initially exceeded 12 seconds | Added a development router and longer browser startup allowance | Passed |
| 7J-02 | Recovery | Apply the actual Laravel migrations in temporary SQLite, create synthetic progress and files and restore | Application state identical to snapshot, recovery copy matches subsequent changes | Contents of all 34 tables and three private files matched | Passed | Uses synthetic data only | Guarded temporary database and matching paths | Passed |
| 7L-11 | Regression | Build frontend, run Pint, Larastan and Pest | No failures | Production build passed. Latest full CI run passed 157 tests and 10,456 assertions in Pest. The separate five-bundle feature test passed 51 assertions after the final mapping | Passed | Pint required another pass for two files | Reformatted and repackaged | Full suite passed before the last Filament route addition. Targeted retest passed after it |
| 7D-01 | Sales reconciliation | Employee posts the sample and resalable return, downloads JSON, runs local analysis, then records another sale | Database, Python and dashboard agree. Previous report is hidden when stale | Verified 270, 90, 180, 120, 60 pesos, 33.33% and eight units. Verified duplicate and insufficient stock guards | Passed | Live desk supports one item per order | Longer case uses two products per ticket | Passed |
| 7D-02 | Operator exchange | Import XLSX and CSV in a temporary desk, repeat one SKU, introduce an invalid second row and export sales | Roll back failed batches and match both reports | Duplicate rejected, first row rolled back after second failed, CSV and Excel agreed in centavos | Passed | Local owner CLI required | Instructions in desk/README.md | Passed |

## Run the checks again

From the installation root with both Python environments, optional Filament dependencies and Chrome available, the following commands exercise trusted source fixtures. Keep generated test databases separate from normal operation. A full course check can take many minutes. On Windows, limit OMP_NUM_THREADS and OPENBLAS_NUM_THREADS to 1 in the test shell if concurrent notebooks time out.

```powershell
npm.cmd run build
php artisan course:check
composer ci:check
python -B -X utf8 tools/audit.py
$course = (Resolve-Path .\storage\app\course-venv\Scripts\python.exe).Path
& $course -B -X utf8 resources/courses/python/audit.py
& $course -B -X utf8 resources/courses/python/verify.py
& $course -B -X utf8 resources/courses/python/verify.py --notebooks --portable
& $course -B -X utf8 resources/courses/python/verify.py --labs
& $course -B -X utf8 resources/courses/python/verify.py --runtime-check
& $course -B -X utf8 resources/practice/check_generator.py
& $course -B -X utf8 resources/practice/build.py --check
& $course -B -X utf8 tests/workbench.py
python -B -X utf8 tests/project_cases.py
python -B tests/integrated_sales.py
python -B tests/stockroom.py
& $course -B tests/exchange.py
python -B tests/backup_rehearsal.py
python -B tests/backup_installation.py
node tests/Browser/registrar.mjs
node tests/Browser/distributor.mjs
node tests/Browser/finals.mjs
powershell.exe -NoProfile -File tests/launcher.ps1
```

Stop the daily launcher and leave 8000 free for the launcher rehearsal. The test creates its own unrelated listener. The registrar, stockroom, hearing, shop and panel exercises run against separate fictional databases and are designed for local study only. Keep all installation keys, ZIPs containing backups and real submissions private. The printed exam and portfolio results represent learning evidence only.

**Final verification boundary.** After the last project packaging and Blade edits, the production build passed in 5.45 seconds and the six FinalLearning tests passed 218 assertions. All 17 project archives passed ZIP integrity, private-path and starter separation checks. The earlier 157-test result predates the Filament download mapping and interactive sales desk. Those later changes have focused tests and independent application checks. Next implement multi-item orders in the interactive sales desk with rollback and line-specific returns, as detailed in PROGRESS.md.
