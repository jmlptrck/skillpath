# Interactive sales desk

Extract the whole reference ZIP in a new private exercise folder. Start PowerShell at the SkillPath root. Replace the example exercise path with your own path. This desk uses its own SQLite file, a manager account and employee accounts. All sales, payments and refunds are simulated.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Sales study\desk'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8129 -t public

Enter a disposable passphrase at setup. Input is visible at your own terminal. Open http://127.0.0.1:8129 and sign in as manager. Create a fictional employee. Ctrl+C stops the server. Retain the private directory and skip setup on later visits. Do not serve the parent directory or use this training application publicly.

1. Begin with the opening balance of ten units of A, ₱60 cost and ₱100 price. The statement starts with zero orders and an undefined gross margin.
2. Sign in as the employee. Record three units of A at a 10% discount under reference S001. The original paid unit price is generated from the list price in centavos and discount in basis points. Check the ₱270 payment.
3. Open the transaction and return one resalable unit under R001. Review the negative payment, positive stock movement and reverse cost calculation in workflow.php and schema.sql. Try returning three more units and inspect the unchanged report.
4. Download a complete Python snapshot. In a second PowerShell window open this desk folder and run the following against the actual downloaded file.

    python -B analyze.py "$HOME\Downloads\snapshot.json"

5. Refresh the desk. The ranked products appear only for the matching snapshot. The analyzer validates signed inventory movements, original quantities and discounts, sales, costs and payments. The PHP view checks the source digest, net and cost against the stored ledger. After another sale a fresh export is required. The application never executes uploaded code.
6. Filter the transaction report by date or reference. CSV values are in centavos. The inventory and Python rankings cover the whole ledger. The web exercise posts single-product orders with whole percentage discounts and resalable returns. The longer ledger in the parent folder demonstrates multi-line tickets, rolling forecast and RFM. Keep those two datasets separate.

## Operator exchange

Only the owner of the fictional exercise directory should use this utility. It writes to the exercise database directly. Stop the desk first, close any spreadsheet using the files and run from the desk folder with the course Python 3.12 environment and openpyxl installed. Use only your own reviewed workbook or CSV. No uploaded program is executed on the server.

    python -B exchange.py template products.xlsx
    python -B exchange.py catalog products.xlsx
    python -B exchange.py sales report.xlsx
    python -B exchange.py sales report.csv

The same template and import accept .csv. The sample has one new product, PEN-1, under two existing parents. Cost and price use integer centavos. Use one sheet with the seven named columns in order. Do not enter formulas. A bad price, unknown supplier or repeated SKU aborts the batch. Try a duplicate import, restart the desk and confirm only one pen appears. New products have no stock until a manager posts an adjustment. Report paths must be new. Match the net and cost columns against the unfiltered statement.
