# Distributor desk with Filament 5

Use a new exercise folder. This learning application depends on the Filament 5 practice autoloader. It uses separate fictional records, an independently generated key, file sessions and its own private SQLite file. Leave SkillPath's .env and database untouched. Never publish this local demonstration to a public network.

In the SkillPath folder check that storage\app\filament-check\vendor\autoload.php exists. If it is absent, prepare the isolated optional course dependencies as described in SkillPath's README. Then substitute your actual exercise directory below.

    $env:SKILLPATH_FILAMENT_AUTOLOAD = (Resolve-Path .\storage\app\filament-check\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Distributor practice'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8128 -t public server.php

Setup is for a new folder only. Enter a disposable practice passphrase visible at the terminal. Sign in at http://127.0.0.1:8128/desk as admin@example.test. Stop with Ctrl+C. Keep the private directory and skip setup when resuming. The public directory contains only the entry point and locally installed Filament assets.

## Inspect the solution

1. Trace boot.php into Desk in desk.php. The panel knows its login path and lists five resources. User implements the panel contract. This admits a role to the panel. Laravel policies separately control resource access and modification.
2. Create two fictional users with different passwords. A buyer manages supplier, product, category and receiving work. An auditor can read the catalog and download the full receipt CSV. Only the administrator can manage users. In separate browser profiles verify a buyer cannot access /desk/users or download the export by typing its URL.
3. Inspect the schema and model relationships. A product belongs to a category and a supplier. An individual receipt identifies a product, the signed-in user, quantity and business date. Open a product edit page and inspect its receipt relation manager.
4. Compare text, email and password controls, numeric cost and quantity inputs, related selects, active toggle, notes textarea and date picker. The database guards unique SKUs and receipt numbers. Cost is stored in centavos. Examine how the hashed password cast and blank edit handling protect credentials.
5. Search products, filter by supplier and sort by cost. On the Receipts page compare the two daily bars to 7 and 3 units. Apply a product filter and compare the chart to the rows. The chart reads the current list query. The dashboard counts all received units. The CSV explicitly covers all authorized receipts irrespective of temporary screen filters. Compare its five columns and reconcile the quantities before recommending a reorder.
6. Extend the case with immutable receiving records and compensating entries before using this design as a transactional stock ledger. The current system illustrates administrative resource editing with fictional records.
