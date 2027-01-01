# SkillPath audit • 1 January 2027

Baseline 6218847, PatJamx/skkillpath in the skkillpath worktree. Main is a different worktree. No PROJECT_REQUIREMENTS.md present. Current Phase 7 instructions take priority over the earlier runner dependency.

| Feature | Expected | Observed at entry | Status | Problem and required improvement | Resolution and verification |
|---|---|---|---|---|---|
| 1 Account lifecycle | Register, verify, login, logout, profile | Fortify, team middleware, settings and passkeys | Requires verification | Check upgrade and session isolation | Auth, Teams and Settings suites |
| 1 Navigation | Responsive dashboard, local themes | Flux sidebar, bundled assets, dashboard | Requires verification | Test four widths and long content | Browser pass needed |
| 2 Learning | Lessons, tracking, personal notes, bookmarks and search | LearningController, LibraryController and scoped records | Requires verification | Check after logout | Learning suite |
| 2 Goals and evidence | Calendar, streaks, analytics, weak topics, XP, badges | StudyHistory, StudyNext and LearningRewards, Manila day boundaries | Requires verification | Check independent paths, unique rewards | Learning and Coding tests |
| 3 Web track | 17 modules with projects, exams and reference work | 175 lessons, 875 exercises, 1,750 lesson questions, 24 assessments with 927 items | Partially completed | Need browser and semantic review | course:check passed, tools/audit.py read all modules |
| 3 Filament | Version 5 examples | Separate Composer practice environment | Requires verification | Inspect component APIs and rendering | Compare [tables](https://filamentphp.com/docs/5.x/tables/overview), [inputs](https://filamentphp.com/docs/5.x/forms/text-input), [resources](https://filamentphp.com/docs/5.x/resources/overview) |
| 4 Analytics | 18 modules, examples, math, 36 educational cases | 207 lessons, 1,449 exercises, 2,070 lesson questions, 32 assessments with 1,060 items | Partially completed | Check calculations and teaching claims separately | course:check and audit.py passed, including 27 cleaning lessons |
| 4 Notebook verification | Fresh local kernels | Temporary environment missing nbclient package files | Broken | Rebuild isolated author environment | 72 material notebooks including portable variants, 235 CSV files including derived versions |
| 5 Practice and solutions | 100 activities | Catalog contains B01–25 and I01–10, 70 packaged notebooks | Partially completed | I11–30, A01–25, R01–15 and five case packages absent | Audited all ZIP integrity and task lists |
| 5 Generator | Configurable downloads and reproducibility | Trusted Python helper and 15 profiles | Requires verification | Retest restored Python environment | check_generator.py |
| 5 Simulator and clustering | Interactive operations, undo, four algorithms and plots | No dedicated routes | Missing | Build interactive labs | Existing notebook exercises cover only part of the requirement |
| 5 Mock exams | Timed practice cases | Only Phase 6 timed investigations | Missing | Add independent case modes | No equivalent Phase 5 implementation |
| 5 Grading and history | Private uploads, rubrics, attempts | PracticeController, validators, private storage | Partially completed | Coverage limited to published cases | PracticeLearningTest |
| 6 Editor | Drafts, previews, hints, errors, local code | CodeMirror, six investigations, student project, protected checks | Partially completed | Live runner unavailable | Keep notebook fallback. Never run learner code on host |
| 6 Recommendations | Evidence, spaced review and four modes | StudyNext, timed coding sessions and opt-in reviews | Requires verification | Recheck timers, history and grades | CodingLearningTest |
| 7 Projects, portfolio and finals | Dedicated workspace | Only legacy activities and course exams | Missing | Add separate versioned records | See PROGRESS.md for subsequent changes |
| 7 Operations | Local launcher and recovery | Manual start instructions | Missing | Verify isolated restore and owned-process shutdown | See PROGRESS.md |

Inventory uses published numbered manifests. It excludes the original six lessons and their assessments, plus duplicate representations such as portable notebook copies from unique case counts. The audit found zero repeated normalized prompts within each track's lesson bank and within each exam bank. Distinct prompts alone cannot validate meaning or prove answer accuracy.

## Resolution log

| Feature | Expected | Actual | Status | Problem | Improvement | Resolution | Verification |
|---|---|---|---|---|---|---|---|
| Account continuity | Same progress after logout | Registration through second login | Completed | First login verification previously assumed localhost:8000 in docs | Support launcher address | Updated log instructions | OfflineLearningTest passed |
| Web curriculum | Correct fixtures | Foundation, JS, PHP and framework examples executed | Partially completed | Prose descriptions were compared literally | Validate outputs and program errors independently | PHP example script repaired | 64 outputs and 160 solutions passed |
| Python runtime | Course and portable Run All | 36 pairs executed | Completed | Old author environment missing modules, one timeout | Rebuild environment, cap math threads for retry | All paired cases passed locally | Hosted Colab untested |
| Practice | 100 activities and specialist tools | 35 catalog activities plus 5 project cases | Partially completed | Coverage and dedicated mock lab gap | Expand remaining catalog | Added interactive cleaning and four-way comparison | 70 practice notebooks and four plots passed |
| Code editor and review | Drafts and safe evaluation | Notebook workflow and trusted operations | Partially completed | No isolated execution | Keep host runner disabled | Coding and resume tests | Chrome at two widths passed |
| Finals | Six randomized subjects and independent project | Six 50-item finals, practical and saved evidence | Partially completed | Reuse of pre-existing curated banks | Separate final-only pool | Server-owned timing, scoring and snapshots | Six-subject tests passed |
| Portfolio and projects | Private work and references | Portfolio, certificates, 11 project briefs | Partially completed | Some runnable references cover only the central business rule | Expand independent apps | Added milestone-gated materials | Browser, notebook and package tests in PHASE_7_REPORT.md |
| Recovery | Preserve progress and private files | Verified signed archives, preview and recovery backup | Completed | Destructive testing unsafe on live data | Temporary installation | Restored all 34 tables in separate migrated SQLite | Both private-file versions preserved |
| Daily launch | Local services without terminal commands | Four scripts with local preflight and tagged processes | Partially completed | Fresh installer and desktop interactions pending | Rehearse on clean Windows profile | Tested restart on occupied port | Launcher test passed twice with browser suppressed |
