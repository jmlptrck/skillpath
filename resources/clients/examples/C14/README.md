# Kadayawan Co-op with Filament 5

Use a new exercise folder. This learning application depends on the Filament 5 practice autoloader. It uses separate fictional records, an independently generated key, file sessions and its own private SQLite file. Leave SkillPath's .env and database untouched. Never publish this local demonstration to a public network.

In the SkillPath folder check that storage\app\filament-check\vendor\autoload.php exists. If it is absent, prepare the isolated optional course dependencies as described in SkillPath's README. Then substitute your actual exercise directory below.

    $env:SKILLPATH_FILAMENT_AUTOLOAD = (Resolve-Path .\storage\app\filament-check\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Distributor practice'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8128 -t public server.php

Setup is for a new folder only. Enter a disposable practice passphrase visible at the terminal. Sign in at http://127.0.0.1:8128/desk as admin@example.test. Stop with Ctrl+C. Keep the private directory and skip setup when resuming. The public directory contains only the entry point and locally installed Filament assets.

## Inspect the solution

Two branches need one receiving desk. The regional administrator manages the shared category list, branches, users and catalog. The branch operator records deliveries and can see costs only for their own branch. The database stores the operator role as buyer. The regional administrator's assigned branch has no effect on their access.

1. In Users, create an operator for Digos. Use two browser profiles. Verify that only the administrator can open Users or Branches, modify the catalog or export the complete ledger. Try opening /receipts.csv directly. The export always covers all branches and dates.
2. Follow the branch foreign key from supplier to branch. Each product belongs to one supplier and each receipt to a product. This exercise treats suppliers and SKUs as branch-specific. The association controls are locked on edit to preserve receipt history. In a shared catalogue, introduce a branch-stock table instead.
3. Follow the three global scopes in desk.php. They limit the underlying query even when no filter is selected. Compare the policy on creating receipts with the saving hook that checks product visibility. A hidden menu alone would leave other entry points unprotected.
4. On Receipts, reconcile the regional total of 10 units against R01 with 7 units and R02 with 3. Filter by Tagum, then by December 1, 2026. Expect 3, then zero. Clear both filters. The Digos operator sees only 7 units and no Journal in Products. Try entering another Digos receipt with a positive quantity and recompute the expected sum.
5. Compare the dashboard total for all authorized dates with the filtered total and bars on Receipts. Both receipt widgets consume the same page query, including search and the business date. They summarize all matching rows across pages. Open a product as administrator to inspect the receipt relation manager.
6. Extend the design with append-only corrections and an audit trail before using it for real stock. Test access after any change of staff assignment.
