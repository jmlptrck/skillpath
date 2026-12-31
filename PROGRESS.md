# SkillPath development checklist

**Phase 1 — Application Foundation · Complete · 2026-12-22**

Scope: the approved 17-item Phase 1 brief. PROJECT_REQUIREMENTS.md was unavailable.

## Foundation

- [x] 01 Inspect the Laravel Livewire starter kit, existing routes, teams, Fortify, lockfiles and platform requirements.
- [x] 02 Configure local SQLite, verify the PDO driver and apply all eight migrations.
- [x] 03 Verify registration, email confirmation, login, logout, password recovery and existing two-factor tests. Retain team checks, settings and passkeys.
- [x] 04 Install locked dependencies and add Chart.js, local Plus Jakarta Sans and Simple Icons. Use Alpine from Livewire. Patch CommonMark to 2.11.1.
- [x] 05 Design shared learning paths, ordered lessons, personal progress, assessments and attempt history with foreign keys and uniqueness constraints.
- [x] 06 Implement migration, models, relationships, factories, controllers and repeatable curriculum seeding. Do not seed accounts.

## Learner experience

- [x] 07 Build responsive navigation, mobile drawer and user controls while retaining the team switcher and invitations.
- [x] 08 Build the dashboard with recommendations, path progress, interactive Chart.js completion ring and latest scores.
- [x] 09 Separate Laravel Web Development from Python for Business Analytics. Resume the most recently completed lesson's path first.
- [x] 10 Show the curriculum roadmap and individual path views with lesson order, durations and activity links.
- [x] 11 Save, reopen and review lessons. Enforce one progress row per learner and lesson, independent of teammates.
- [x] 12 Provide persistent dark and light modes plus system appearance in settings.
- [x] 13 Publish three Laravel lessons (routes, parameters, Blade) and three Python lessons (revenue, orders, CSV analysis).
- [x] 14 Grade a three-question Laravel quiz on the server with explanations, retries and saved scores.
- [x] 15 Provide a downloadable eight-order CSV and grade total revenue, North revenue and average order value.

## Documentation and checks

- [x] 16 Create version-controlled AGENTS.md conventions.
- [x] 17 Record Phase 1 scope, checks and handoff in PROGRESS.md. Document Windows setup and local email verification in README.md.
- [x] Run composer setup against the initialized workspace. Confirm the existing environment is unchanged, reseeding is safe and the production asset build succeeds.
- [x] Run composer ci:check: Pint passes, Larastan reports zero errors, 84 tests pass with 269 assertions including seven learning feature tests.
- [x] Run Composer and npm audits: no advisories reported at verification time.
- [x] Exercise registration, logged email verification, login, completion, quiz retry, CSV download, numeric grading, theme persistence and mobile navigation in Chrome.
- [x] Check desktop and phone layouts. Fix quiz wrapping and verify no horizontal overflow at 320px on dashboard, path, lesson, quiz and practice pages.
- [x] Verify that local environment, database and logs are ignored. Leave the working database with two paths, six lessons, two assessments and no test accounts.

## Phase 2 — Learning Engine and Progress Tracking

**Complete · 2026-12-22.** PROJECT_REQUIREMENTS.md was still absent. The user approved the detailed Phase 2 message as the scope. No Phase 3 work started.

- [x] Inspect the starter kit and review AGENTS.md and PROGRESS.md. Phase 1 baseline passed: frontend build, Pint, Larastan and 84 tests / 269 assertions.
- [x] 01 Lesson viewer: estimated duration, code copying, previous/next, completed indicators, saved reading position, resume, guided prerequisites and optional free study.
- [x] 02 My Notes: lesson-specific creation, autosave, Markdown preview and code blocks, search, edits and confirmed deletion.
- [x] 03 Bookmarks: add and remove lessons and assessments, list and filter by path.
- [x] 04 Search: module, topic, terminology and lesson text, relevance ranking, path and difficulty filters, empty state.
- [x] 05 Study goals: four presets, custom minutes, daily meter, active timer with focus/idle detection and bounded server credit.
- [x] 06 Manila calendar: current and longest streaks, active days, 26-week heatmap, monthly calendar and daily event history.
- [x] 07 Rewards: one-time lesson, quiz, perfect bonus, activity, dataset, module and capstone events. Level progress every 100 XP.
- [x] 08 Achievements: all 13 requested badges with persisted unlock dates and locked requirement progress.
- [x] 09 Analytics: overall and per-path completion, activity and lesson counts, quiz averages and history, hours, consistency, strongest/weakest topics, weekly and monthly Chart.js reports with accessible data tables.
- [x] 10 Review mistakes: original snapshots, answers, explanations, scoped retries, below-80% detection and related lesson and activity recommendations.
- [x] 11 Dashboard: resume, separate paths, daily target, streak, XP, recent activities, badges, recommendations, weak topics and milestones.
- [x] 12 UI: responsive navigation, light and dark modes, accessible controls, progress indicators, loading, empty, success and error states.
- [x] 13 SQLite: additive migration, per-user relationships, activity validation, unique constraints, historical reward restoration and local assets. Working database has 2 paths, 2 modules, 6 lessons and 4 assessments; no browser test accounts or fabricated learner records.
- [x] 14 Automated and manual verification completed. Fixed calendar compilation and test team scoping errors. See results below.
- [x] 15 Documented feature behavior, upgrade and run commands, reward rules, verification and limits in README.md and PROGRESS.md.

### Phase 2 verification

- [x] npm.cmd run build passed. Composer and npm audits reported no advisories at verification time.
- [x] composer ci:check passed: Pint, Larastan (zero errors), **99 tests / 485 assertions**. Includes 15 new Phase 2 tests and the original 84 tests with expanded curriculum checks.
- [x] Verified guided/free access, logout persistence, note ownership, bookmarks, search, goals, idle gaps, overlapping pulses, Manila midnight splitting, streak gaps, XP deduplication, legacy restoration, badges, analytics, retry isolation and the 80% threshold.
- [x] Used Chrome with a separate SQLite test database. Checked 17 pages at 320px in dark mode without horizontal page overflow, desktop light mode, mobile navigation, 59% scroll restoration, code copying, notes, bookmark filters, goal editing, quiz retry, chart rendering, capstone completion, month navigation and logout/login.
- [x] Observed the timer pause after 60 seconds idle and restart on pointer input without counting the gap. Verified git ignores environment, database and log files.

### Operational limits and handoff

- Local offline use requires the PHP server running. There is no disconnected write queue. Active time is estimated from browser focus and recent interaction, not eye tracking.
- The capstone grades specified snippets and expected results, not arbitrary projects. Historical study minutes before tracking started cannot be reconstructed.
- Phase 2 was verified before starting the approved Phase 3 brief.

## Phase 3 — Laravel Web Development Curriculum · 17 modules published

The user authorized the detailed Phase 3 brief in place of the missing PROJECT_REQUIREMENTS.md. Counts exclude the three original storefront lessons, three Python lessons and four starter activities.

### 3A — Web, HTML, CSS and lesson infrastructure

- [x] Module 1 · Web Development Fundamentals. Ten lessons from saving an HTML file through client/server requests and asset diagnosis.
- [x] Module 2 · HTML Fundamentals. Ten lessons on headings, text, lists, landmarks, images, tables, forms and native validation.
- [x] Module 3 · CSS and Tailwind CSS. Ten lessons on selectors, cascade, sizing, responsive layout, flex, grid, media queries and Tailwind compilation.
- [x] Thirty JSON units with explanations, objectives, prerequisites, two worked examples each, line commentary, local setup, common mistakes, guided practice, two independent exercises, debugging, a challenge and a recap.
- [x] Reader with topic diagrams, collapsible contents, copy controls, numbered syntax highlighting, sandboxed static previews where applicable, reading size, progress, navigation, notes, bookmarks and saved private drafts. Work is self-checked locally. Three hints and an attempt precede solution reveal.
- [x] 30 lesson checks with 300 original questions. Three 30-question module exams and one 50-question Level 1 exam add 140 separate questions. Practice offers immediate feedback. Graded rounds shuffle questions and choices, require 80%, store immutable answer snapshots and support retakes, history and mistake review.
- [x] Seed without resets. Keep existing keys, per-user progress, separate learning paths, free study, XP and topic analytics. Module and level exams unlock after the corresponding lessons in guided mode. Their results do not replace lesson mastery.
- [x] Automated checks cover malformed lessons, incomplete explanations, duplicate question IDs and prompts, answers, prerequisite order, exam coverage, progress calculations and missing project fields. No full projects have been published yet.
- [x] 2026-12-22 verification. Build passed. Pint and Larastan passed. Pest passed 115 tests with 1,492 assertions. Chrome and PHP checked 60 worked examples, including computed CSS and Tailwind styles, form submissions and HTTP responses. The 404 labs use lab.html without an index fallback after reproducing a PHP 8.5 behavior on Windows.
- [x] Isolated browser database. Checked guided unlocking, saved exercise drafts, staged hints, text size, ungraded practice, graded lesson and multi-select module exam, history, previews, code copying, desktop light and mobile dark layouts. No QA accounts were seeded into the working database.

### Modules and workshop

- [x] 3B · Module 4, Level 2 Beginner. Twelve JavaScript lessons from console output through DOM updates and click handling. 120 lesson questions, 36 new module questions and 60 exercises. Local Chrome checked 24 expected outputs and ran all 60 reference solutions without script errors. Checked mobile reader and exam at 320px.
- [x] 3B · Module 5, Level 2 Beginner. Twelve PHP lessons from terminal execution, variables and types through arrays, loops, functions, request data, server-side validation and HTML output. 120 lesson questions, 36 module questions, 60 exercises and 50 new cross-language Level 2 questions. Both Level 2 modules are published.
- [x] Isolated CLI and browser checks matched all 24 PHP outputs, ran 60 PHP reference solutions without runtime errors and submitted forms against a separate local PHP server. Checked rejection of out-of-range, missing, fractional and array input, preservation of a valid zero, and HTML encoding of tag-like text. Passed the full 50-question Level 2 exam in Chrome and inspected the PHP reader at 320px.
- [x] 3C · Level 3 Intermediate. Published Modules 6–8 covering object-oriented PHP, SQL with PDO and Git with a local simulation of GitHub review. Ten lessons, 20 worked examples, 50 activities, 100 quiz questions and 30 module questions per module. The Level 3 exam has 60 additional questions.
- [x] 3D · Level 4 Upper Intermediate. Published 31 Laravel 13 lessons on framework fundamentals, routing, controllers, Blade and components. Added 155 exercises, 310 quiz items, 93 module questions and a 62-question level exam. The additive seed installed 328 lessons and 373 assessments across both paths.
- [x] 3E · Level 5 Advanced. Eloquent, relationships and inventory CRUD. Verified 160 practice executions across 20 lessons in isolated processes using SQLite in memory.
- [x] 3F · Level 5 Advanced. Authentication, authorization, advanced Laravel and REST APIs. Added 20 lessons and an 80-question Level 5 exam across Modules 12–15. All 160 practice executions passed after correcting the scheduler example to parse local time explicitly in Asia/Manila.
- [x] 3G · Level 6 Real-World Application. Ten Filament 5 lessons, 50 exercises, 100 quiz items, 30 module items and a 50-question exam with a receiving desk practical. Verified 80 practice executions and the practical solution using an isolated Composer installation of Filament 5.12.7, Laravel 13.49.0 and Livewire 4.4.14. These tests inspect components in a CLI application. Browser login to a separate administration panel was not tested. The practical uses a local self-check rubric alongside the server-graded exam.
- [x] 3H · Level 7 Capstone and Mastery. Ten deployment and maintenance lessons include additive schema changes, isolated recovery, traffic decisions, worker checks and incident response. All 80 practice executions passed. Added 100 quiz items, 30 module questions and 50 level questions. All changes are simulated locally.
- [x] 3I · Published 15 progressive project briefs with data models, flow diagrams, implementation lessons, acceptance checks and self-assessment rubrics. Added 21 independent debugging cases with broken snippets, symptoms, hints, corrections and prevention advice. The searchable reference library covers the 175 numbered lessons and uses personal lesson bookmarks. Project references link to worked examples. Learners build the complete projects locally.
- [x] 3J · The catalog validates lesson, module and level question coverage, prerequisite order, project fields and links, and debugging case structure. Added feature tests for the workshop, bookmark filtering, practical reference gating and retakes. The browser checks visit the API, Filament, deployment and workshop pages in both themes. No deployment to a live server was attempted.

### Published counts

Installed 17/17 modules, 175 lessons, 175 lesson quizzes, 17 module exams, 7 level exams, 2,677 questions (1,750 lesson and 927 exam), 875 exercises including 175 debugging tasks and 350 worked examples. The 15 projects and 21 additional debugging cases are separate from the numbered exercises.

Latest run after Module 5 — production build, content checks, all three browser suites, Pint, Larastan and 115 Pest tests with 2,232 assertions passed. The local database now contains 60 lessons and 65 assessments including the legacy tracks. Working data was migrated in place, with no reset. The PHPStan command uses a 512 MB process limit because the installed PHP default of 128 MB exhausted memory during a full scan. No global PHP configuration was modified.

Phase 3C checks — PHP and Chrome verified 64 examples and 160 solutions covering Modules 5–7, including the isolated SQLite exercises. Git passed 80 checks using temporary local repositories. Only local copies were used. No hosted pull request was created. The targeted learning suite passed 34 tests with 3,642 assertions. After course:check and the additive seed, 297 lessons and 338 assessments were installed across both paths. Existing course identifiers and learner tables matched their pre-seed values. The working database had zero accounts and no foreign key violations.

### Publication and verification · 2026-12-29

- [x] The combined Modules 9–17 run passed 729 isolated PHP executions including the receiving exam reference. Restoring all 242 missing tokens in the Module 6–17 assessment prompts reproduced the corresponding worked examples exactly.
- [x] A coverage check found 41 early lessons without diagrams. Added those traces and moved 13 existing traces into their lesson files, preserving the original data. All 175 Laravel lesson diagrams now pass a required minimum of three nonempty steps in course:check.
- [x] Ran course:check before each publication with WebCourseSeeder. The installed database went from 328 to 388 lessons and from 373 to 442 assessments across both paths. Repeated publication kept counts stable. All 199 numbered Laravel assessments and 239 numbered Python assessments matched the source files. Verified original IDs and keys, all 13 learner-related tables and SQLite foreign keys. The working database had zero users. Automated history, reward and bookmark tests use isolated accounts.
- [x] Production build passed. The targeted Learning suite passed 34 tests with 3,642 assertions. Composer CI passed Pint, Larastan with zero errors, and 130 tests with 9,312 assertions.
- [x] Chrome on a temporary SQLite database passed at 1280px light and 320px dark. Checks included Livewire navigation, practical exam layout, workshop search, an expanded repair, a portable notebook download, charts, reporting ZIP and lab controls. A navigation race in the search test was fixed by waiting for the reference section before entering the query.

## Phase 4 — Python for Business Analytics · 18 modules published · 2026-12-29

The user requested Phase 4 before resuming Phase 3C. PROJECT_REQUIREMENTS.md is absent. The detailed Phase 4 brief in the conversation defines scope. The three starter Python lessons are independent of the numbered curriculum. Phase 5 practice sets are excluded.

### 4A — Foundations

| Published module | Lessons / quizzes | Activities | Lesson / module questions | Guided and independent notebook cases |
| --- | ---: | ---: | ---: | --- |
| 1 · Introduction to Business Analytics | 10 / 10 | 70 | 100 / 30 | Pasig permit desk, Iloilo shop returns |
| 2 · Python Fundamentals | 10 / 10 | 70 | 100 / 30 | Bohol room bookings, Davao employee expenses |
| 3 · Python Programming and Data Structures | 10 / 10 | 70 | 100 / 30 | Laguna stock movements, Cebu online orders |

- [x] Three modules, 30 lessons, 30 quizzes, three module exams, one 50-question Level 1 exam and one 10-item Cebu ferry laboratory examination. Total 450 questions. The 210 activities include 30 guided tasks, 90 independent exercises, 30 debugging challenges, 30 business decisions and 30 extensions.
- [x] Six notebook cases with raw and prepared CSVs, field definitions, decision records and three downloadable ZIPs. The ferry assessment has an additional CSV. The largest teaching export has 1,200 rows. The reader shows up to 15 rows per table with dimensions, declared field types, missing cells, duplicates and added values. Introductory examples use standard Python and CSV.
- [x] Local Python 3.12.10 verification passed for 60 worked examples, 210 reference activities, 90 output questions, ferry controls and six clean-kernel notebook executions. The verifier checked CSV previews and ZIP contents. Google Colab was not tested. Grading tests submit the answer keys to verify scoring. They do not independently prove every conceptual answer.
- [x] Which Method Should I Use? includes 26 situations. Selection is checked and the learner compares their written explanation with feedback. The searchable reference and debugging index covers the published lessons. Exercise drafts and self-checks are private. The lab scores specified results and three exact Python expressions with one point each. No learner code executes on the server.
- [x] Chrome with separate test data passed on the path, first lesson, toolkit, files lesson, ferry lab and knowledge check at 1280px light and 320px dark. Checked Livewire navigation, table switching, search and horizontal overflow. The use of the local Laravel development router fixed a login timeout in the browser harness.
- [x] Ran course:check before seeding. Working SQLite grew from 60 to 90 lessons and 65 to 100 assessments. No learner accounts, attempts or progress existed there. Verified the 54 numbered Laravel bodies against original files. A repeat seed touched lesson timestamps until the course flag was cast to boolean. Fixed that and prevented the starter seeder from replacing numbered path summaries. Follow-up comparison showed unchanged records in all tracked tables and no foreign key violations.

### 4B — Quantitative foundations

| Published module | Lessons / quizzes | Activities | Lesson / module questions | Guided and independent notebook cases |
| --- | ---: | ---: | ---: | --- |
| 4 · Mathematics and Statistics | 12 / 12 | 84 | 120 / 36 | Bacolod meal prices, Cagayan de Oro dispatch |
| 5 · NumPy | 11 / 11 | 77 | 110 / 33 | Batangas solar monitoring, Quezon City supermarket |

- [x] Manual calculations, formula components and limitations for descriptive statistics, probability, the normal model, skewness, kurtosis, association, sampling, t intervals and an exact one-sided sign test. NumPy covers arrays, dimensions, views, reshape, vectorization, broadcasting, reductions, Boolean selection, stable ranking, seeded simulation and missing readings.
- [x] A separate 52-question Level 2 exam covers all 23 lessons. Replaced 106 repeated practice traces across both levels with scenario and interpretation questions while retaining stable item IDs.
- [x] Verified locally with CPython 3.12.10, NumPy 2.3.5, nbformat 5.11.1, nbclient 0.11.0 and ipykernel 7.4.0. The final run checked 106 examples, 371 exercise solutions, 53 deliberately broken programs or incorrect results, 53 output questions, all ferry controls and 10 clean-kernel notebooks. Checked each archived CSV, preview dimensions and all exported rows against the executed notebooks. Jupyter logged a Windows event-loop fallback and a local kernel transport warning. Colab remains untested.
- [x] npm.cmd run build and course:check passed. Targeted Pest passed 27 tests with 1,017 assertions. composer ci:check passed Pint, Larastan and 120 tests with 2,942 assertions. Isolated Chrome passed nine pages at 1280px light and 320px dark including the statistics, NumPy and Level 2 exam pages. A final seed comparison found no changed records across both paths, 113 lessons, 126 assessments and learner tables. SQLite foreign key check passed.

### 4C — Pandas and data profiling

- [x] Module 6 · Pandas Fundamentals. Published 14 lessons and quizzes, 98 activities, 140 lesson questions, 42 exam questions, 28 worked examples and 14 input CSVs with before/after DataFrames. Added an attendance audit and restaurant queue case with two notebooks, dictionaries, prepared outputs and a ZIP. Used pandas 2.3.3 and openpyxl 3.1.5. Ran all 12 notebooks in separate clean kernels. Verified 134 examples, 469 solutions, 67 error demonstrations, 67 output questions, 14 lesson previews and ferry controls.
- [x] Production build, course:check, targeted Pest (28 tests, 1,235 assertions), Pint, Larastan and full Pest (121 tests, 3,160 assertions) passed. Chrome passed 11 pages at 1280px light and 320px dark, including Pandas table switching. Seeded after course:check. SQLite now has 127 lessons and 141 assessments. Comparison found no changed pre-existing rows in the tracked tables or foreign key violations.

- [x] Module 7 · Data Understanding and Profiling. Published 10 lessons and quizzes, 70 activities, 100 lesson questions, 30 module questions and a separate 50-question Level 3 exam spanning all 24 lessons in Modules 6 and 7. Includes 20 worked examples, 10 downloadable input CSVs and comparisons, a Taguig training center score release review and a Laguna broadband churn case. Both cases have paired CSVs, a dictionary, notebook, reference calculation and decision.
- [x] Production build and course:check passed. Final targeted Pest passed 28 tests with 1,394 assertions. composer ci:check passed Pint, Larastan and 121 tests with 3,319 assertions. Chrome passed 13 pages at 1280px light and 320px dark, including Livewire navigation, toolkit search, duplicate highlighting, before/after selection and the Level 3 exam. No horizontal page overflow was observed on the tested pages. Reseeding after course:check grew SQLite from 127 to 137 lessons and 141 to 153 assessments. Verified prior rows were unchanged across 13 tables including learner records, paths, lessons, modules and assessments. SQLite foreign key checks passed.
- [x] Python 3.12.10 passed all 154 published examples, 539 reference activities, 77 debugging demonstrations, 77 executable quiz items, 24 DataFrame comparisons with input CSVs and the ferry assessment controls. The verifier compared archived notebook inputs and previews, then checked every prepared row and displayed control against clean-kernel execution. All 14 published notebooks passed. The same Jupyter event loop and local transport warnings appeared. Colab and independent manual review of every conceptual question remain unverified.

### 4D — Data cleaning, published

- [x] Published all 27 lessons from py-raw-copy through py-cleaning-log, 27 quizzes, 270 lesson questions, 58 new exam questions and 189 exercises. Released both notebook cases, Cebu bookstore loyalty outage and Antipolo depot recount. Each example comparison highlights removed labels, changes, gaps and repeats when present. Reviewed imputation limitations, time and group boundaries, duplicate approvals, signs and currency, dates, quartiles, population Z-scores, reconciled corrections and handoff evidence.
- [x] Python 3.12.10 and pandas 2.3.3 passed 54 worked examples, 189 solutions, 27 debugging checks, 50 executable quiz items and 27 before/after snapshots with input CSVs. Rechecked the ferry controls. Three faulty solutions initially produced identical displayed results to the fixes. Added discriminating output for their flags, quantities and unobserved adjustments.
- [x] Production build and course:check passed. Targeted learning suite passed 29 tests / 1,782 assertions. CI passed Pint, Larastan and 122 tests / 3,707 assertions. Isolated Chrome at 1280px light and 320px dark passed navigation, preview labels and toggles, toolkit and layout checks after opening the collapsed module and waiting for Alpine updates. Seeded after validation, 137 to 164 lessons and 153 to 181 assessments. No original rows changed across 13 tracked tables. SQLite foreign keys passed.

### 4E — Transformation and integration

- [x] Module 9 · Data Transformation and Feature Engineering. Published 13 lessons and quizzes, 130 lesson and 39 exam questions, 91 activities, 26 verified examples and 13 CSV comparisons. Added the Makati stall profitability and Mandaluyong membership cases. Running the stall example exposed an incorrect draft total. Verified ₱640 listed expenses, ₱220 contribution and a 25.58% contribution margin. Scikit-learn 1.7.2 examples use training-only encoders and scalers. Added a comparison chart for the four transformations and a table separating class labels, nominal flags and ordinal ranks.
- [x] Module 10 · Data Integration and Aggregation. Published 10 lessons and quizzes, 100 lesson and 30 exam questions, 70 activities, 20 verified examples and 10 CSV comparisons. The Pasay cases link customers, products, orders, order details and payments. Totals are ₱530 due, ₱430 matched payments, ₱100 outstanding and ₱20 in orphan payments. The unsafe item-to-payment join inflates matched payments to ₱580. Added 50 original Level 4 exam questions covering each lesson in Modules 8–10.
- [x] Verified both new modules with isolated Python processes, including 161 solutions, 23 debugging demonstrations, 46 executable quiz items and 23 DataFrame previews. All 20 notebooks passed fresh local kernels from ZIPs. Checked original and prepared tables, related files and calculated controls. Same Windows selector and unencrypted local kernel transport warnings as earlier runs. No Colab testing.
- [x] npm.cmd run build passed, targeted Pest passed 30 tests with 2,153 assertions. composer ci:check passed Pint, Larastan and all 123 tests with 4,078 assertions. Chrome passed the isolated navigation, download, chart switch and layout run at 1280px light and 320px dark. Ran course:check before each seed. After Module 10 the working SQLite file contains 187 lessons and 207 assessments across all paths. Compared all original rows across 13 tables before and after the two additions with no changes or foreign key violations. No active learner accounts existed in the working file. Automated learner tests use a separate database.

### 4F — Exploration and communication, published

- [x] Module 11 · Exploratory Data Analysis. Ten lessons and quizzes, 100 lesson questions, 30 module exam questions, 70 activities, 20 examples and ten input comparisons. Cagayan de Oro delivery mix and Caloocan outreach cases examine 180 jobs and 4,000 eligible shoppers. Verified both cases and all 22 notebooks at that milestone.
- [x] Module 12 · Data Visualization. Ten lessons and quizzes, 100 lesson questions, 30 module questions, a 50-question Level 5 exam across all 20 lessons, 70 activities, 20 examples, ten input comparisons and ten rendered figures. Added explanations, equivalent text, protected PNGs and a sandboxed interactive Plotly chart with local JavaScript. Iloilo parcel waits and Baguio weekend sales include executable chart cells.
- [x] Python 3.12.10 verified both modules in isolation, 40 worked examples, 140 solutions, 20 debugging demonstrations, 40 executable questions and 20 frame comparisons. All nine PNGs matched fresh pixels and the standalone Plotly output matched a fresh render. All 24 notebooks passed fresh local kernels from ZIPs, including PNG output checks for both chart notebooks. Windows selector and local Jupyter transport warnings continue. Colab remains untested.
- [x] Production build, course:check and targeted Pest passed (31 tests, 2,483 assertions). CI passed Pint, Larastan and 124 Pest tests (4,408 assertions). Isolated Chrome passed light at 1280px and dark at 320px, including image rendering, Plotly legend changes, Livewire navigation, download, search and Level 5 exam layout. The working database has 207 lessons and 230 assessments across all paths after seeding. The Module 11 repeat seed and Module 12 seed left existing rows unchanged across 13 tables. Foreign key checks passed.

### 4G — Machine learning and predictive modeling, published

- [x] Module 13 · Machine Learning Fundamentals. Ten lessons and quizzes, 100 lesson and 30 module questions, 70 activities, 20 worked examples and ten CSV comparisons. The Dumaguete courier case uses 90 training trips and 30 later trips. Training-only imputation and regression give 1.58 minutes MAE against 10.53 for the benchmark. Bacolod memberships include a deliberately leaky confirmation field and 240 members. Verified 49 of 60 correct versus a 32-correct baseline. Updated the verifier to read multiline exception headers.
- [x] Module 14 · Regression and Classification. Ten lessons and quizzes, 100 lesson questions, 30 module questions, a 50-question Level 6 exam with all 20 lessons, 70 activities, 20 worked examples and ten CSV comparisons. Tagaytay bakery demand and Iloilo subscriptions use distinct training, validation and test partitions. Final regression MAE 2.823. The selected subscription model has 87 true negatives, four false positives, four misses and 25 true positives.
- [x] Verified both modules' 40 examples, 140 solutions, 20 debugging checks, 40 output questions and 20 comparisons with scikit-learn 1.7.2. All 28 notebooks passed clean local kernels from ZIPs with the previously reported Jupyter warnings. Production build, course:check, targeted Pest (32 tests, 2,804 assertions), Pint, Larastan and full Pest (125 tests, 4,729 assertions) passed. Chrome passed light 1280px and dark 320px including the confusion table and new level exam. Checked existing records before and after both seeds with zero original rows changed in 13 tables. Foreign keys passed. The working database has 227 lessons and 253 assessments.

### 4H — Clustering and anomaly detection, published

- [x] Module 15 · Clustering Methods. Ten lessons and quizzes, 100 questions, 30 module exam items, 70 activities, 20 examples and ten comparisons. Four illustrated algorithms with independent ten-item laboratory exams on retail stores, pickup zones, product hierarchies and purchasing behavior. Verified each reference answer against its CSV. Added the Pasig shopper and Bataan energy notebooks. DIANA uses maximum cluster diameter, an initial maximum-average-distance seed and repeated positive average dissimilarity differences. Hand checks cover each split, tied points, invalid inputs, nested cuts and unequal cluster sizes.
- [x] The initial Module 15 seed rolled back on an existing lesson and scope uniqueness rule. Each laboratory is now attached to the matching lesson, with duplicate placement checked in the catalog before seeding. Verified all four downloads, locked access, hidden references, server grading and roadmap links. Fixed static analysis of the lab filename allowlist.
- [x] Module 16 · Anomaly Detection. Ten lessons and quizzes, 100 questions, 30 module questions, 50 Level 7 items, 70 activities, 20 examples and ten CSV comparisons. Batangas stock reconciliation and Lucena refrigeration cases distinguish size, relative load, confirmed events and pending investigations. Python checks passed for both modules including 40 examples, 140 solutions, 20 errors, 40 output questions, four plots, 20 comparisons and all lab reference programs. All 32 notebooks passed clean local kernels. One connection-reset warning from a Jupyter process appeared in the run alongside the Windows event loop and local transport warnings. Repeat during final validation.
- [x] Production build, course:check, targeted Pest (33 tests, 3,184 assertions), Pint, Larastan and full Pest (126 tests, 5,109 assertions) passed. Chrome passed at both sizes including the DIANA image, exam download and Level 7 layout. Compared 13 tables at both successful seeds with no changes to prior rows. SQLite now has 247 lessons and 280 assessments including the independent earlier paths. Foreign keys passed.

### 4I — Advanced business analytics

- [x] Module 17 runs from py-rfm-profiles to py-kpi-contract. Ten lessons, ten quizzes with 100 questions, a 30-question module exam, 70 activities, 20 examples and ten CSV comparisons cover RFM, retention, churn, discounted customer value, baskets, Apriori, forecasting, inventory, profit, campaign lift and KPI definitions.
- [x] Marikina checkout baskets and Naga demand cases include raw and prepared files, notebooks and a ZIP. The basket rule has support 0.5, confidence 0.833 and lift 1.389. The weekly forecast validation MAE is 1 against 5.673 for the moving average. Test MAE is 1. The reorder comparison puts 47 packs against a 60-pack trigger.

### 4J — Complete data preparation and reporting

- [x] Module 18 runs from py-report-intake to py-executive-brief. Ten lessons, ten quizzes with 100 questions, 30 module questions, 50 Level 8 questions across Modules 17–18, 70 activities, 20 examples and ten CSV comparisons.
- [x] Laguna dispatch reconciles ₱900 posted and ₱100 pending against a ₱1,000 target. Quezon City packing separates 75 training, 15 validation, 15 test and 15 open cases. Validation MAE in minutes is 3.867 for the baseline and 0.965 for the pipeline, with a final test MAE of 0.932. Both notebooks create separate relative export folders, reload their Excel and CSV outputs and leave the input intact.
- [x] Visayas monthly release is an independent ten-point capstone after the final lesson. The deterministic generator, control calculations and reference program are checked against the exam file. Learners submit control answers for grading and compare their own files and executive brief against the reference after submission.

### 4K — Cross-module validation and publication

**Local validation and editorial review complete · 2026-12-30**
Hosted Google Colab verification awaits the learner's results file.

| Published Python materials | Count |
| --- | ---: |
| Modules / levels | 18 / 8 |
| Lessons / lesson quizzes / quiz questions | 207 / 207 / 2,070 |
| Module exams / level exams / laboratory exams | 18 / 8 / 6 |
| Module / level / laboratory questions | 598 / 402 / 60 |
| All graded questions | 3,130 |
| Worked examples / activities | 414 / 1,449 |
| Independent exercises / guided / debugging / business / extension | 621 / 207 / 207 / 207 / 207 |
| Lesson CSV comparisons / rendered charts | 154 / 14 |
| Synthetic business cases / notebooks / offline ZIP packages | 36 / 36 / 18 |
| Method scenarios / function reference entries | 26 / 230 |

- [x] The 36 cases each have raw and prepared files. Module 10 adds three related tables. Six laboratory CSVs are separate. No Phase 5 practice sets are included.
- [x] Verified course:check before publication and repeated the seed without resetting the database. Compared existing rows across 13 tables, with no changes to prior rows. The earlier installation contained 267 lessons and 304 assessments across all tracks. Foreign key checks passed. The working database contained no learner accounts. History and repeat rewards are exercised in isolated test databases.
- [x] The original storefront and starter Python paths remain independent. The earlier numbered Laravel catalog had 54 lessons, 540 quiz questions, seven exams with 262 questions, 270 exercises and 108 examples.
- [x] Local checks include executable answers, broken examples, task solutions, rendered figures, before and after tables, independent statistical controls, DIANA splits, lab controls and notebooks extracted from ZIPs. All 1,141 short text keys fit the single-line answer field.

### 2026-12-29 verification

- [x] Reviewed the 100 introductory quiz prompts. Revised 34 quiz items and all 30 Module 1 exam questions with decision scenarios, plausible alternatives and explanations. Preserved every ID and answer key. Added worked calculations to all ten Module 1 lessons. The Pasig experiment uses the prepared records. It keeps P04 visibly missing while the learner compares measured and hypothetical outcomes against three targets.
- [x] Verified the current catalog with php artisan course:check before republishing the revised course via WebCourseSeeder. All 239 Python assessments in SQLite match their files. Compared learner tables, lessons, modules, quiz identifiers and keys before and after publication. No differences in those checks or foreign key violations.
- [x] Python 3.12 local Run All passed in fresh kernels for all 36 notebooks extracted from the 18 ZIPs. All six laboratory solutions passed. Jupyter logged Windows event loop support and unencrypted local transport warnings. The earlier connection reset did not recur in the final checks.
- [x] The final audit passed 207 lessons, 414 worked examples, 1,449 activity solutions, 207 debugging cases, 333 executable question answers, 154 CSV comparisons and 14 rendered charts. Checked 1,755 choice, 234 multiple selection and 1,141 text keys. Checked the permit calculations against the prepared CSV, the statistical controls against NumPy and SciPy and the DIANA implementation against known splits. The regression debugging example triggers a scikit-learn feature-name warning.
- [x] npm.cmd run build succeeded. php artisan test --filter=Learning passed 34 tests with 3,534 assertions. composer ci:check passed Pint, Larastan with zero errors and 127 tests with 5,459 assertions.
- [x] Isolated Chrome checks passed in 1280px light and 320px dark mode. Coverage includes Livewire navigation, permit outcomes, scrolling comparisons, Plotly controls, clustering and reporting downloads, search and layout. The final lab hides the reference through an incomplete submission and reveals it after a graded submission.

### Scope and follow-up

- [x] All 18 modules and 8 levels are installed. Local cross-module audit passed 207 lessons, 414 examples, 154 previews, 1,449 solutions, 207 debugging cases, 333 executable question answers and 14 charts. Expanded the assessment audit with 59 independent recalculations and checks for blank explanations, duplicate options and multi-select questions with no incorrect alternative. All passed. All 36 ZIP notebooks passed a fresh Run All again. The local Jupyter transport and event-loop warnings and the scikit-learn feature-name warning remain nonfatal.
- [x] The second assessment review now covers all 18 modules. See the final local checks below.
- Exercise drafts, written reasoning and report files are self-reviewed. Laboratory control answers are server graded. Laravel never executes learner Python.

Reviewed Module 2 setup, lesson and exam questions. Revised 25 questions and added a Windows file check and a notebook state demonstration. Added a portable download for each of the 36 investigations with the necessary raw inputs embedded. Both the 36 ZIP notebooks and the 36 portable copies passed fresh local kernels. The portable checks start in empty folders and compare every input and prepared row. The audit passed all modules. Hosted Colab remains unverified.

Reviewed Python programming, statistics and NumPy questions, including branching, zero versus omitted arguments, sampling assumptions, axis orientation, Boolean negation and reproducibility. Revised 130 items in five batches across the curriculum. Other edits address cleaning, time comparisons, model selection under capacity constraints, deployment coverage, clustering and reporting. Replaced unrelated distractors and added worked reasoning while keeping the IDs and answer keys stable.

### 2026-12-30 final local checks

- [x] Reviewed the remaining 2,049 conceptual questions in Modules 6–18, including related exam and laboratory items. Revised 280 prompts, explanations or sets of alternatives. Added missing case figures, clarified comparison groups and cutoffs, and explained calculations. Lab questions retain the separate briefs and source data. The full assessment bank has 2,797 conceptual items and 333 executable output items. Editorial review and automated calculation checks provide different kinds of evidence.
- [x] Extended audit.py to detect repeated IDs and prompts, check assessment sizes and independently recalculate 118 numeric answers. The audit passed all 3,130 answer formats, 207 lessons, 414 examples, 1,449 solutions, 207 debugging demonstrations, 333 executable answers, 154 DataFrame comparisons and 14 charts. Statistical controls and DIANA checks passed. All six laboratory references passed verify.py --labs.
- [x] Ran all 36 ZIP notebooks and all 36 portable copies in separate fresh local kernels on Python 3.12.10. The single SkillPath-Colab-check.ipynb also passed 36/36 locally in one fresh kernel with a separate folder per case. It checks raw files, prepared rows, printed results, PNG rendering and report exports. Reproduce with verify.py --runtime-check. The Windows Jupyter event loop and unencrypted local transport warnings and the scikit-learn feature-name warning in the debugging example remain nonfatal.
- [x] Ran php artisan course:check before WebCourseSeeder. All 239 Python and 199 Laravel assessment files match the installed questions. Verified original identifiers, keys, foreign keys and unchanged contents across 13 learner-related tables. SQLite contains 388 lessons and 442 assessments across all tracks. There were no accounts or attempts in the working database. The numbered Laravel track passed validation with 175 lessons, 1,750 quiz questions, 24 exams with 927 questions, 875 exercises and 350 examples.
- [x] npm.cmd run build passed. The targeted Learning suite passed 35 tests with 3,685 assertions. composer ci:check passed Pint, Larastan with zero errors and all 131 tests with 9,355 assertions. Isolated Chrome checks passed at 1280px in light mode and 320px in dark mode, including the new authenticated notebook download, Livewire navigation, Python previews, assessment flow and Laravel materials.
- [ ] Hosted verification remains open. The learner chose to run the single combined notebook in Google Colab. Review the new skillpath-results-…json from a hosted Run all against the 36 case names in cases.py. Record the runtime versions and each outcome. Investigate and rerun any failures before confirming hosted compatibility. The combined test covers the case code in a shared kernel. It does not establish 36 independent hosted runs.

## Phase 5 — Business Analytics Practice Lab · 2026-12-30

Read PHASE_5_REQUIREMENTS.md for the full scope and README.md for PowerShell setup. Restored worktree PatJamx/skkillpath at 09d6137 had uncommitted Phase 4 files, README and progress edits. PROJECT_REQUIREMENTS.md was absent from the restored tree and local main. Reviewed AGENTS.md, progress, models, migrations, learner routes and course catalogs. The Laravel and Python course validator passed before implementation. No reset, seed, commit or push was needed. The additive practice migration ran in batch 5.

- 5A · Practice dashboard, sidebar, guided and independent browse modes, search, pagination, topic and difficulty filters, active time and Manila practice streak, history, private submissions, mistakes and bookmarks are implemented. Charts use the existing local Chart.js setup. The original sales practice link is retained. Keep specialized destinations out of the menu until functional.
- 5B · Generator supports 15 industry profiles, sizes 50–50,000, six difficulty options including random, explicit seeds and 18 issue controls. Local Python verification passed all profiles, seeded replay, issue injection, business arithmetic, linked records, Excel, the notebook in a fresh kernel, a 50,000-row ZIP and the separate clean source and change log. Each profile uses an operations ledger with distinct products, rates, units and questions. Generated work is self-reviewed. The workstation runtime was provisioned offline in ignored storage/app/practice-venv using the installed Python 3.12 packages.
- 5C · B01–B25 published. 25 separate cases, 2,137 raw rows, 200 tasks, 25 learner ZIPs, 25 instructor ZIPs, 25 starters and 25 reference notebooks. Each pair passed fresh local kernels and answer and exported-row comparisons before publication. B23 and B24 also checked inline PNG rendering. B01 was exercised end to end before publishing B02. Windows Jupyter logs nonfatal event-loop and unencrypted local kernel warnings. No hosted execution claimed.
- 5K and 5L · Server grading compares objective controls, required headers, key sets, source and derived values, numeric tolerance, restricted fields and specified order. A first pass at 80 earns 50 XP once per learner and activity. Dataset Explorer, daily study goals and learner records use the existing learning engine. Uploaded Python and notebooks are private attachments only. Subjective reasoning and chart quality remain ungraded. The introductory rubric assigns 60 points to answers and 40 to the table. The configurable subject rubrics and manual marking workflow are still required.
- 5D · I01–I10 published after independent checks. The ten intermediate activities add 7,997 source rows, 150 tasks, ten learner ZIPs, ten reference ZIPs and twenty notebooks. Each requires a working table, independent code, written interpretation and recommendation. These files are private. Code receives structural checks only. Interpretations and recommendations remain for self-review.
- I01–I05 cover confirmed CRM replays and permission to contact, unsigned supermarket returns and voids, missing and overnight attendance, unsettled service fees and superseded shopping snapshots. I06–I10 cover structural missingness in queues, out-of-sample imputation error, conflicting booking date conventions, signed supplier rebates and channel aliases that depend on team. All ten have deterministic source-side calculations, issue logs, solution commentary, an export check and a stretch investigation.
- 5K and 5L follow-up · Captured 350 task results with step previews, actual row indexes and types from trusted examples. Reference previews load only for submitted attempts. The grader displays up to five mismatched values by key. Failed table checks cap the verified score at 79 even when all question responses are correct. Added tests for immutability after submission, alternate row order, notebook validation, protected chart files and the mastery cap. Generator self-review and graded attempts remain separate.
- Remaining · 5D I11–I30, 5E A01–A25, 5F R01–R15 and 5G five capstones, 5H interactive cleaning simulator, 5I clustering workbench, 5J timed mock examination, 5K specialized rubrics, assessment of alternative cleaning methods beyond the specified output contracts, cluster label equivalence, and 5L cross-feature analytics and final release checks. The dashboard still needs the mock exam action once that mode exists. Current upload limits cover beginner and intermediate data only.
- Next task · Author I11 Outlier Detection Using IQR in resources/practice/intermediate.py. Include at least 500 records with independently verified quartile fences, legitimate high-value purchases and documented errors. Require investigation before exclusion. Publish with build.py --new, verify previews and both kernels, test the grading rules and continue I12 Z-score and I13 invalid transactions. Keep older version directories intact.

### Phase 5 verification at I10

- Catalog audit passed for 35 distinct titles, scenarios, objectives, seeds, source CSVs and task sets. Total 10,134 source records and 350 tasks. All related lesson slugs resolve to local lesson files. Every ZIP passed integrity checks. Learner and instructor materials remain separate.
- Python 3.12 local validation passed for all 35 starters and 35 reference notebooks in clean kernels. Every reference answer and exported row matched the independent controls. Preflight passed 350 task results and step previews. Both chart cases rendered inline in Jupyter. Headless preflight warns about the noninteractive canvas. Local kernel transport warnings remain. Generator replay, the additional generated starter, all 15 profiles, 18 issue controls and the 50,000-row archive passed. The application workbook reader passed 35 XLSX round trips and rejected formulas, extra sheets, excess rows and excess columns.
- npm.cmd run build passed. Isolated Chrome passed desktop light and 320px dark navigation, drafts through hints, grading, mismatches, step tables, generator, Python and Laravel flows. The targeted Learning suite passed 43 tests and 4,305 assertions. php artisan course:check passed 175 numbered Laravel and 207 Python lessons. Read-only SQLite review found 388 lessons, 442 assessments and no foreign key violations. No working learner records were created by the tests. No commits or pushes.
- Final composer ci:check passed Pint, Larastan with zero errors and 139 tests with 9,975 assertions. Local checks only. The updated GitHub Actions job has not run remotely.

## Phase 6 · Coding playground, adaptive learning and assessment modes · 2026-12-30

The supplied Downloads/PHASE_6_REQUIREMENTS.md was copied intact to the project root. PROJECT_REQUIREMENTS.md is still unavailable. Work continues on PatJamx/skkillpath, with existing uncommitted Phase 4 and 5 work preserved. Inspection confirmed 35 Phase 5 activities and no implemented Phase 5 exam timer, despite the nullable deadline column. The course validator passed before changes.

### 6A · Digos branch sales
- Implemented separately from Phase 5 counts. Private versioned drafts with optimistic revisions, saved notes, progressive hints, notebook and script export, original data, result upload, individual record checks, review and retry. Automatic evidence does not prove code authorship or execution and awards no quiz XP. Files include routes/web.php, bootstrap/app.php, the coding migration, User, CodingWorkspace, CodingCheck, CodingController, app/Coding, resources/coding, resources/views/coding, practice dashboard, sidebar, resources/js/app.js and coding.js and CSS. Added local CodeMirror 6 editor and language packages to package.json and its lockfile.
- npm.cmd run build passed. php artisan test --filter=CodingLearning passed 2 tests and 35 assertions. node tests/Browser/coding.mjs passed desktop light and narrow dark on an isolated seeded database with external requests blocked. Verified saved draft after refresh, missing-return feedback, correction, submit and reopening review. tests/Browser/digos.py checked exact trusted cells before running the downloaded reference notebook in a fresh local kernel. Tested false positive totals, reordering, cross-account access, stale revisions, invalid version and size. No secure runner installed. Continue 6B with local result previews, console diagnostics and exports.

### 6B · Offline editor and result workflow implemented, live execution pending
- CodeMirror uses bundled assets, line numbers, history, indentation, suggestions, sizing and theme changes. Added resizable brief, expandable workspace, narrow-screen tabs, local .py and .ipynb downloads, reset confirmation, stale-result warning, safe CSV export, browser-only notebook output parsing and bounded PNG preview in resources/js/notebook-output.js and coding view. HTML, SVG and widgets are ignored.
- npm.cmd run build and node tests/Browser/coding.mjs passed after the preview additions. Checked KeyError advice and the PNG tab. No verified disposable isolated runner exists. No Run/Stop/Restart or server-side execution. Runner containment, cancellation and resource testing remain pending. Next connect the practice, lesson and quiz contexts.

### 6C · Practice and course integration
- Linked the 35 available non-generator Practice Lab cases to private work per run ID and dataset version. Submissions, rubrics and XP stay with the existing Phase 5 validators. Added scratchpads to course exercises and assessment pages without quiz keys. Files include Exercises, CaseChecks, Results, course/exercise, activity, practice/show and coding views, and resources/coding/build_cases.py plus five published notebook references and cases.json. No additional Phase 5 completions.
- Ran python -B -X utf8 resources/coding/build_cases.py using the authoring environment. Five new trusted references passed fresh kernels, including a monthly PNG, DIANA from the course and a churn holdout. npm.cmd run build passed with a lazy editor chunk size warning. php artisan test --filter=CodingLearning passed 4 tests and 75 assertions, including relabelled segments, noise errors, alternate predictions and scoped access. Automatic checks cannot verify model fitting or interpret charts. Next build Laravel project files and CLI tests.

### 6D · Laravel project and editor verified locally · 2026-12-31
- Added a nine-file student directory project, editable source tree, keyboard file selection, ZIP export and local CLI checks in resources/coding/students.json, coding.js, Exercises and the coding view. Added fflate for local ZIP creation. Existing Laravel exercise links reuse their lesson-specific setup. The project covers routing, controllers, Blade, schemas, validation, Eloquent, CRUD and policy checks. It uses the Phase 3 standalone bootstrap and memory SQLite. The app never executes submitted code.
- php tests/Browser/students.php confirmed the initial missing schema and nine checks on the reviewed reference, including populated and empty routes. The first resumed Chrome run timed out waiting for a draft while a schema change was in progress. Repeating node tests/Browser/coding.mjs with a fresh isolated database passed both widths for Digos and the PHP project, file edits across navigation and ZIP inspection. Test reporting in SkillPath is explicitly self-reported. Next validate attempt history and grading.

### 6E · Evidence grading and private history
- CodingController, CodingCheck, coding/history, the workspace migration and coding.js now keep immutable check and submission snapshots across retry generations. Version and revision checks reject stale or duplicate submissions. Added private history, observed mismatches, signed return diagnostics and separate automatic, manual and unverified outcomes. For these training investigations only, 60 points cover table evidence, 20 code and 20 interpretation await review. No final grade, mastery or reward is inferred. Phase 5 rubrics and Phase 2 quiz records are unchanged. Manual adjudication remains unavailable.
- npm.cmd run build passed. php artisan test --filter=CodingLearning passed 6 tests and 93 assertions. php tests/Browser/students.php passed again. Next implement transparent adaptive practice from finalized evidence.

### 6F · Adaptive study plan
- Added StudyNext, StudyNextController, config/adaptive.php, next and weekly views, and links on the sidebar and dashboard. Scored Phase 2 attempts and finalized Phase 5 scores are grouped separately by assessment or practice topic. Coding checks and drafts suggest practice without entering means. Latest five, minimum three, 80 percent and 1/3/7/14 day intervals are configurable. Weekly sets draw from unlocked material and are ungraded practice. No AI or remote dependency.
- npm.cmd run build passed. php artisan test --filter=CodingLearning passed 8 tests and 123 assertions, covering no history, limited evidence, rolling averages, 80 percent, local date rollover, pending work, weekly results, path separation and a corrected individual retry. Next add timed exam mode. No Phase 5 timer exists to reuse.

### 6G · Assessment modes on the six Phase 6 Python investigations
- Added per-mode drafts and hints, explicit exam start/resume, 30-minute UTC deadlines, read-only expiry, separate retry generations and gated reviews in CodingController, Exercises, routes/web.php, coding/show, coding.js and CodingLearningTest. There was no working Phase 5 timer policy. Preserve the last saved draft at timeout and archive it on retry. No grading on timeout. These are local practice assessments. Previously downloaded materials cannot be revoked. Unsupported scratchpads stay linked to their original submission pages.
- npm.cmd run build passed. php artisan test --filter=CodingLearning passed 9 tests and 153 assertions including repeated starts, restricted hints, early checks, mode changes, timeout, stale revisions, duplicate submissions and fresh retry. Next recheck browser timing, full CI, the working upgrade, notebook replays and Windows instructions.

### 6H · Local workflow verified, isolated execution pending

- The worktree contained both staged and unstaged changes on resumption. Left the index as found. Ran only php artisan migrate --path=database/migrations/2026_12_30_000002_create_coding_workspaces.php --force on the working SQLite file. Pre/post counts retained 388 lessons, 442 assessments and zero working accounts, attempts, rewards or practice runs. No foreign key violations. The test fixture uses synthetic accounts and existing progress. No working reset or reseed.
- Added Windows setup, startup, disk guidance, troubleshooting and a five-minute path in README.md. node tests/Browser/coding.mjs now migrates a separate pre-Phase 6 database, creates synthetic history and verifies the upgrade plus repeat seed preserve accounts, lesson progress, quiz attempts, practice records, rewards and achievements. Both 1280px light and 320px dark passed in Chrome with external browser requests blocked. Verified the Digos notebook, manual correction, hints, output and chart preview, multi-file PHP ZIP, weekly review navigation and exam reload. A run exposed early editor interaction during dynamic language loading. The fix keeps the workspace inert until initialized. Repeated tests passed. node tests/Browser/python.mjs separately passed both themes and widths on the existing Practice Lab, Python lessons and Laravel workshop.
- Python 3.12 checks passed for resources/coding/build_cases.py --check (five additional references run in fresh kernels and compared to stored cells and outputs), resources/practice/preflight.py (350 checks and previews), resources/practice/check_generator.py (15 profiles, 18 issues, 50,000 rows and a fresh starter kernel) and resources/practice/check_workbook.py (35 round trips and invalid inputs). tests/Browser/digos.py validated the downloaded Digos reference in another fresh kernel. No learner code was executed. Existing Jupyter event-loop and local TCP warnings and headless plotting warnings remain. php artisan course:check and npm.cmd run build passed. Lazy language imports reduced the main editor chunk below 500 kB.
- Final `composer ci:check` passed Pint, Larastan with zero errors and 148 tests with 10,128 assertions. The separate `php artisan test --filter=Learning` run passed 52 tests with 4,458 assertions. `php tests/Browser/students.php` confirmed that the unfinished starter failed as expected and all nine worked checks passed. Both `git diff --check` and `git diff --cached --check` passed.
- Verified Python environment used CPython 3.12.10, pandas 2.3.3, NumPy 2.3.5, Matplotlib 3.10.8, scikit-learn 1.7.2, nbclient 0.11.0 and ipykernel 7.4.0.
- Phase 6 remains partial. Chrome blocked browser requests outside loopback. The entire Windows machine was not disconnected. The six investigations verify up to 60 points from uploaded results. The other 40 points require review of code and interpretation. No final pass or XP is granted for partial results. Phase 5 still has 35 activities and no standalone mock exam system. No Phase 7 work started.

### 6E and 6F follow-up · Private manual reviews (31 December 2026)

- Implemented voluntary review for submitted Python investigations. See app/Coding/ReviewRubric.php, CodingReviewController, CodingController, CodingCheck, CodingReview, LearningRewards, StudyNext, config/adaptive.php, routes/web.php, resources/views/coding, the app sidebar and resources/js/coding.js. No new dependencies. README.md documents the local setup. No reviewer was designated on this installation.
- Applied only `php artisan migrate --path=database/migrations/2026_12_31_000001_create_coding_reviews.php --force`. Before and after, SQLite had 388 lessons, 442 assessments and zero users, attempts, practice runs, rewards, achievements, coding workspaces or checks. Foreign key checks passed. The separate browser upgrade fixture covers existing synthetic learner records.
- History exposes a private, unsaved self-check. A signed, expiring consent form can share one submitted snapshot with a separate configured verified teammate. A pending request can be withdrawn. Team membership, reviewer identity and exam restrictions are enforced on access. Finalization closes reviewer access and preserves the grade across retries. Reviewers read escaped text only. No sharing or final grading by default.
- Server combines automatic points with four human decisions (10, 5 or 0 each), requires written feedback and retains the 80% threshold. Chose 20 XP once per investigation on a first reviewed passing independent or exam attempt without hints. The event uses the original submission date. Guided reviews, pending requests and checks earn no XP. Final results enter Study next by investigation version. Active exams take priority over older review links.
- `php artisan test --filter="coding review"` passed 2 tests and 86 assertions after correcting the synthetic account's active team in the test fixture. The tests in tests/Feature/CodingLearningTest.php include withdrawal, new tickets, team separation, active exams, client score rejection, safe rendering, duplicate finalization, repeated mastery and path separation. `node tests/Browser/coding.mjs` passed the two-account review flow including a 320px reviewer window, both learner themes, the downloaded Digos notebook, PHP bundle and exam refresh.

### 6H follow-up · Local output checks

- Updated resources/js/notebook-output.js and coding.js to display the source line from a reported notebook frame, bound PNG dimensions and discard stale tables, charts and checks when a replacement upload fails. Added Chrome regressions to tests/Browser/coding.mjs. No in-app execution. `npm.cmd run build` passed. `python -B -X utf8 resources/coding/build_cases.py --check` passed all five trusted notebooks in the course-check environment after Windows permissions were granted for Jupyter's temporary files. Selector and loopback TCP warnings persist.
- No Docker or Podman command was found. `wsl --list --verbose` confirmed no installed distributions. No host commands, queue workers or dataset scripts were used to execute learner code.
- Final `composer ci:check` passed Pint and Larastan (zero errors) and 150 tests with 10,214 assertions. `php artisan test --filter=Learning` passed 54 tests with 4,544 assertions. The repeat `node tests/Browser/coding.mjs` run after rebuilding assets passed at 1280px light and 320px dark with external browser requests blocked. It checked the notebook error line, oversized output rejection, clearing stale previews after a version mismatch, submitted feedback, independent accounts, the PHP bundle, weekly links and exam refresh. `git diff --check` and `git diff --cached --check` passed. No staging, commits or pushes.
- **Next task for 6B and 6H** — Provision a disposable runner outside Laravel in a controlled environment. Verify network and filesystem restrictions, denial of access to credentials and instructor data, user separation, CPU, memory, runtime, storage and output limits, cancellation and cleanup. Keep Run, Stop and Restart disabled until all checks pass. Use the notebook and result-upload workflow in the meantime.
