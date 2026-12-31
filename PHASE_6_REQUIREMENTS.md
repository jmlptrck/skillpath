# SkillPath • Phase 6
## Interactive coding playground, adaptive learning and assessment modes

**Implementation prompt for Codex in Orca**

Continue the existing SkillPath Laravel application. Build a study session in which a learner can open an exercise, write code, inspect results, correct a mistake and get a useful next activity. Make both learning paths usable on Windows without a continuous internet connection after setup.

### Start in the recovered worktree

1. Read the repository instructions, PROJECT_REQUIREMENTS.md, PHASE_5_REQUIREMENTS.md and PROGRESS.md where available. Inspect the actual Git root, branch, worktrees, uncommitted changes, Laravel files, dependency lockfiles and existing tests. Confirm this is SkillPath. If a different worktree appears to hold the latest work, report the paths and avoid editing an unrelated checkout.
2. Inventory existing lessons, practice activities, notebooks, exam timers, validators, attempts, XP and progress tracking. Reuse them. Record missing Phase 5 dependencies honestly. Address prerequisites needed for the current feature and continue independent Phase 6 work. Do not assume the 100 activities already exist.
3. Preserve uncommitted work, local configuration, original datasets, all learner data and both learning paths. Use additive migrations and a separate test database. Never reset the learner database. Do not commit, push, publish, merge or recreate the project.
4. Start implementing 6A immediately. Continue in order, recording evidence in PROGRESS.md after each milestone. Keep these requirements intact for future sessions. Mark partial work explicitly and record the next executable task.

## 6A • Build one complete exercise first

Add **Open in Playground** to an eligible Practice Lab exercise and a **Coding Playground** navigation entry. Start with a small, repeatable exercise called **Digos branch sales**. Use an existing suitable exercise or create a separate Phase 6 tutorial that does not inflate Phase 5 completion counts.

The learner must find net sales by branch, explain one data-quality decision and export a clean CSV. In this fixture each transaction ID identifies exactly one event. A repeated identical event is an accidental duplicate. A negative quantity represents a legitimate return. Prices are in Philippine pesos. Blank prices must be set aside for review. Never treat an unknown price as zero revenue.

```csv
transaction_id,branch,quantity,unit_price
T01,Digos,2,125
T02," digos ",1,100
T02," digos ",1,100
T03,Davao,3,80
T04,Digos,-1,125
T05,Davao,2,
T06,Davao,1,60
```

Provide instructions, a read-only raw preview, starter code, a scratch area, a saved draft, progressive hints, an export action and a Check Results action. Include a small dictionary defining each column. Keep the following checks in the instructor reference and tests, outside learner starter files.

| Check | Expected result |
|---|---|
| Original data | 7 input rows preserved |
| Duplicate | One extra copy of T02 removed |
| Review | T05 kept separately with a missing-price reason |
| Valid transactions | 5 unique IDs including return T04 |
| Net sales by branch | Digos ₱225 and Davao ₱300 |
| Reconciliation | Combined total ₱525 |

Accept equivalent solutions and row orders. If the learner drops the return, give a targeted hint about signed quantities before revealing the correct total. Include one test in which a wrong solution happens to match the total and fails the row checks.

**First demonstration.** Save a draft, refresh, restore it, check a deliberately wrong result, correct it, submit and reopen the review. A second account must see none of the first learner's files or history. This workflow must function via notebook download and result upload even when the isolated runner is unavailable.

## 6B • Python workspace and execution

- Use the existing frontend stack. Choose one locally bundled editor such as CodeMirror or Monaco. Include syntax highlighting, line numbers, keyboard access, undo, redo, adjustable font, light and dark themes, and a visible save status. Use tabs on narrow screens.
- Show instructions and data alongside the editor. Give results separate Output, DataFrame, Charts and Checks tabs. Clearly distinguish a preview sample from the complete dataset. Support copying code and downloading .py, .ipynb and result CSV files. Reset requires confirmation and leaves the original dataset untouched.
- Provide Run, Stop and Restart for supported executions. Start with Python, Pandas, NumPy and Matplotlib. Document the supported package versions. Add other libraries only after verification. Show syntax and runtime errors with the relevant line, a plain-English explanation and a next step. Preserve drafts after a failed or cancelled run.
- Use a separate disposable execution environment designed for untrusted code. Restrict filesystem access, disable network access, keep secrets and application data out, isolate users, enforce CPU, memory, runtime, output and storage limits, and destroy temporary state after use. Mount only the designated input read-only and collect bounded outputs. Use a maintained isolation mechanism, document its requirements and verify that the limits work.
- Never run learner code in Laravel, a host shell, an ordinary queue worker or the trusted Phase 5 dataset generator. Do not rely on a list of blocked keywords. Treat returned HTML, filenames, notebook content, charts and logs as untrusted data. Render plain text or safe bounded previews. Keep reference solutions and scoring logic outside the runner.
- If isolation is absent or fails verification, disable in-app execution. Show a clear reason, downloadable starter notebook and dataset, local Jupyter instructions, and a validated result-upload path. Keep editing and progress available. Mark live execution as pending until tested. Do not simulate output or silently switch to host execution.

## 6C • Connect the Practice Lab

Support a representative set of existing exercises before expanding coverage. Link each exercise to its dataset version, starter, target skills, allowed outputs and validators. Store learner drafts separately by user, exercise, dataset version and attempt. Warn about stale results when code changes after a run.

Cover these tasks with working examples and instructor checks.

| Exercise | What the learner does | What to check |
|---|---|---|
| Retail cleaning | Normalize labels and investigate duplicates and returns | Keys, review rows, preserved returns and totals |
| Customer orders | Join customers to orders and explain unmatched records | Join cardinality, unmatched IDs and revenue reconciliation |
| Monthly performance | Aggregate sales and plot a trend | Correct months and underlying totals, with chart interpretation reviewed separately |
| Customer segmentation | Compare K-Means, DBSCAN, agglomerative and DIANA on a small dataset | Feature choice, valid assignments, noise handling and supported metrics |
| Customer churn | Split data and train a simple classifier | Appropriate split, training-only preprocessing and reported evaluation values |
| Unusual transactions | Flag records and explain what needs investigation | Supported flags, preserved raw records and documented interpretation |

Use actual DIANA where available. Flag unavailable methods and retain a verified notebook route where possible. Allow equivalent cluster labels and valid analytical alternatives. Use resource limits for expensive computations. Grade subjective recommendations separately from verifiable outputs. Never infer a correct implementation from a CSV alone.

## 6D • Laravel and PHP practice

Build a second editor mode for Laravel learners. Provide a file tree, editable starter files, expected browser behavior, relevant error messages, progressive hints, a downloadable starter bundle and local PowerShell verification instructions. Keep exercise files separate from the running SkillPath application.

Include exercises for routing, controllers, Blade templates, migrations, Eloquent relationships, form validation, CRUD and authorization. For example, ask the learner to create a /students page in a practice project, pass a list from a controller to Blade and show an empty state when no records exist. Include a test for both cases.

Offer a local test workflow for PHP projects. Only offer online or in-app execution if separately isolated and verified. Label self-reported results clearly. Never write learner snippets into live SkillPath routes, templates, migrations or configuration.

## 6E • Feedback and grading

- Keep Run, Check Results and Submit separate. Practice runs must not consume an exam attempt or award XP.
- For each failed check, explain the requirement, show the observed issue and suggest a next diagnostic step. In guided mode reveal a concept, a relevant operation, partial code and finally the worked solution in that order.
- Use the existing Phase 5 rubric and Phase 2 attempt history. Compare numbers with documented tolerances and verify relevant keys, units, groups and missing-value rules. Validate file size, schema, user access and dataset version.
- Separate automatic checks, self-assessment, manual review and unverified requirements. For example, show “42 of 50 automatic points earned, 50 points awaiting review.” Do not silently score pending criteria as zero or declare a final pass prematurely.
- Preserve the existing 80% mastery rule. Guard against duplicate submissions and repeated rewards. Keep learning history when a learner resets an editor or retries an exercise.

## 6F • Adaptive review

Create a **What should I practice next?** card that works locally without a paid AI service. Reuse the existing skill tags and topic analytics. Use transparent rules and show the evidence for each recommendation.

Suggested defaults, configurable in the application:

1. With no scored attempts, offer a short diagnostic or the first unfinished lesson in the selected track.
2. With fewer than three scored attempts for a skill, label the evidence limited. Offer a practice exercise without declaring the learner weak.
3. Use the latest five finalized, comparable attempts per skill. Give each a percentage score. If their mean is below 80%, suggest a relevant lesson and a different targeted exercise. Exclude pending, abandoned and duplicate submissions.
4. Schedule reviews at 1, 3, 7 and 14 days after successful independent attempts. After a missed concept, schedule a short retry for the following day. Use the learner's timezone, defaulting to Asia/Manila.
5. Offer a daily challenge and a weekly mixed assessment using due and weak skills. Avoid repeating an identical exercise when alternatives exist. Keep Laravel and Python progress independent, and preserve free study.

Example feedback for a learner who scored 60%, 70% and 80% on joins: “Your last three join exercises averaged 70%. Review one-to-many joins, then check whether merging order lines doubles your sales total.” Only name a particular mistake when the stored check results support it.

Provide Review Mistakes, due reviews, topic history and a direct action to start the recommended activity. Link only to published content. Explain how the recommendation changes after a successful retry.

## 6G • Assessment modes

| Mode | Learner experience |
|---|---|
| Guided | Worked examples, progressive hints and immediate feedback |
| Independent | Business brief, starter materials and optional hints tracked separately |
| Exam | Existing Phase 5 timer, saved drafts, delayed answers and no hints during the attempt |
| Review | Previous submission, feedback, reference solution and a fresh retry |

Reuse existing exam deadlines and scoring. Refreshing, opening a second tab or changing mode must not reset the timer, disclose answers early or duplicate a submission. Preserve drafts on timeout according to the existing exam policy. Do not expose instructor answers through learner downloads or page payloads before release. Show an honest unavailable state for unsupported exercises.

## 6H • Verification and handoff

Test each milestone as it is built. Record the exact commands, outcomes and skipped checks. Use synthetic records and an isolated test database.

- Verify fresh install and upgrade with existing progress, repeatable seeds, per-user access, draft restoration, cancellation and concurrent edits.
- Verify the Digos fixture, alternate correct solutions, incorrect totals, missing returns, duplicate IDs and mismatched dataset versions.
- Test runner unavailability, timeouts, oversized output, cleanup and data separation. In a controlled test environment confirm that a run has no access to app credentials, external network, instructor files or another user's artifacts.
- Verify real notebook exports by reopening them and running trusted reference notebooks from a clean kernel. Test Laravel starter bundles in a separate practice directory.
- Test adaptive recommendations with no attempts, limited evidence, a mean below 80%, a mean exactly at 80%, pending grades and a passed retry. Check date boundaries and repeated rewards.
- Run the repository's PHP tests, relevant Python tests, frontend build and browser checks. Disconnect external internet after setup and verify the local experience. Test both themes and narrow screens.
- Document Windows setup, disk requirements, locally installed packages, runner startup and shutdown, offline limitations, local URLs and a troubleshooting guide. Give the learner a five-minute walkthrough starting with the Digos exercise.

Update PROGRESS.md with finished, partial and unverified features. Include the changed files, results of each test group, any remaining blockers, and the next concrete task. Finish Phase 6 before starting the Phase 7 integrated capstone.
