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

## Phase 3 — Complete Laravel Web Development Curriculum · In progress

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

### Remaining curriculum

- [x] 3B · Module 4, Level 2 Beginner. Twelve JavaScript lessons from console output through DOM updates and click handling. 120 lesson questions, 36 new module questions and 60 exercises. Local Chrome checked 24 expected outputs and ran all 60 reference solutions without script errors. Checked mobile reader and exam at 320px.
- [x] 3B · Module 5, Level 2 Beginner. Twelve PHP lessons from terminal execution, variables and types through arrays, loops, functions, request data, server-side validation and HTML output. 120 lesson questions, 36 module questions, 60 exercises and 50 new cross-language Level 2 questions. Both Level 2 modules are published.
- [x] Isolated CLI and browser checks matched all 24 PHP outputs, ran 60 PHP reference solutions without runtime errors and submitted forms against a separate local PHP server. Checked rejection of out-of-range, missing, fractional and array input, preservation of a valid zero, and HTML encoding of tag-like text. Passed the full 50-question Level 2 exam in Chrome and inspected the PHP reader at 320px.
- [ ] 3C · Level 3 Intermediate. OOP, Database Management and SQL, Git, GitHub and development tools.
- [ ] 3D · Level 4 Upper Intermediate. Laravel 13 fundamentals, routing and controllers, Blade and components. Verify examples against official docs and the installed release.
- [ ] 3E · Level 5 Advanced. Eloquent, relationships and complete CRUD.
- [ ] 3F · Level 5 Advanced. Authentication, authorization, advanced Laravel and REST APIs.
- [ ] 3G · Level 6 Real-World Application. Filament 5 development and practical examination. Verify installation compatibility and examples against official Filament 5 docs in a separate practice app.
- [ ] 3H · Level 7 Capstone and Mastery. Deployment and maintenance.
- [ ] 3I · 15 progressive projects, 21 dedicated debugging cases, searchable and bookmarkable reference library. Lesson-level debugging does not count as a dedicated lab.
- [ ] 3J · Complete all remaining assessments, diagrams, coverage audits, integration tests and final review. Do not mark Phase 3 complete before all materials are implemented and verified.

### Published counts

5/17 modules, 54 lessons, 54 lesson quizzes, 5/17 module exams, 2/7 level exams, 802 questions (540 practice and 262 exam), 270 exercises including 54 debugging tasks, 0/15 projects, 0/21 dedicated debugging cases, 108/108 worked examples verified. Remaining minimum of 12 modules, 120 lessons, 600 exercises and 1,810 questions. Extra lessons in one module do not lower the minimum in another.

Latest run after Module 5 — production build, content checks, all three browser suites, Pint, Larastan and 115 Pest tests with 2,232 assertions passed. The local database now contains 60 lessons and 65 assessments including the legacy tracks. Working data was migrated in place, with no reset. The PHPStan command uses a 512 MB process limit because the installed PHP default of 128 MB exhausted memory during a full scan. No global PHP configuration was modified.

Next task — Phase 3C, Module 6. Write `resources/courses/laravel/lessons/oop-first-class.json` after `php-output`. Refactor the product array into a PHP class and introduce objects, properties and the -> operator before methods, constructors and visibility. Reuse the PHP setup and extend the trusted CLI test to cover the new module. Publish the completed module with its own exam before Module 7. Keep Level 3 open until Module 8 is finished.
