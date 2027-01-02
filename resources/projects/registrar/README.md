# Student Information System

A loopback-only Laravel framework exercise for fictional school records. It loads the Composer library autoloader and has its own container, routing, database, views and session. No SkillPath accounts or .env files are needed.

From the installed SkillPath folder run the following in PowerShell. Replace the example exercise path with your own new, private directory containing the extracted reference.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Campus study'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8124 -t public

The one-time setup accepts a new practice-only passphrase in the terminal. Input is visible. Never reuse a real password. It stores only the hash. Visit http://127.0.0.1:8124 and use the registrar account. Stop the exercise with Ctrl+C. Keep its private directory for your next session and skip setup when returning. Never expose this development server publicly.

## Trace the design

1. Read bootstrap.php. A fresh container points at private/campus.sqlite. Serve the public directory alone. The SQL schema enforces a single profile per student login, one course per subject and one registration per student, subject and term.
2. Register a fictional student. A database transaction writes the credential and profile together. A missing name rolls both changes back. The public action assigns the student role on the server. Only a registrar can create a lecturer. Compare a student login, a read-only lecturer and the registrar.
3. Open Manage catalog, create Computing, then add two subjects. Renaming keeps the same keys. In the directory open the student's profile, enroll them twice in distinct subjects and try to add the same subject again. A composite key rejects the duplicate even with simultaneous submissions. Repeat in another term and check the original term.
4. Trace the dashboard queries in public/index.php. Apply the student filter before fetching records or building CSV. Two rows on the same student mean two occupied seats but one learner. The directory uses pages of ten with a stable tie-breaker. Term totals cover the entire permitted roster. Search and status filters affect the directory only.
5. Correct a name and make the student inactive. Prior grades and registrations should never be erased by an administrative change. New enrollment requires active status. Reconcile downloaded rows with the on-screen census.
6. Inspect the session token check, role guard, escaped Blade output and allowlisted write actions. Test a missing token, an unprivileged POST, a repeated registration and a second student's view. Use local training data only. A production service would also need rate limits, verified identities, password recovery, audit history and a proper web server.
