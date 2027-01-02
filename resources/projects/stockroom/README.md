# Cooperative stockroom

Practice with fictional records in a separate empty directory. From SkillPath's root run the following in Windows PowerShell, substituting your extracted ZIP folder.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Inventory study'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8125 -t public

Type a new disposable passphrase in setup. Input is visible. Use the manager account at http://127.0.0.1:8125 to create clerk and auditor accounts. Ctrl+C stops the exercise. Keep the private directory and skip setup when resuming. The Laravel container and Blade views share only the Composer libraries with SkillPath. This is a local lesson for a trusted laptop. Never serve the parent directory or expose this training app to a network.

## Walkthrough and acceptance checks

1. In Manage catalog add Stationery and a fictional supplier. Add product PEN-A with a cost of 250 centavos and reorder level 3. The product starts at zero. Updating its catalog entry cannot change inventory. schema.sql keeps product definitions and stock movements separate.
2. Sign in as a clerk. Receive 12 under reference R01. Attempt the receipt again. The unique reference rejects replay and Laravel rolls back the entire transaction including the balance increment. Check history for exactly one movement.
3. Issue 9 under S01. Three units remain. The alert threshold includes equality. Current cost valuation is 3 × ₱2.50 or ₱7.50. This is an operational estimate. Financial costing would require receipt lots and a cost-flow policy.
4. Attempt an issue of 4. Read the conditional update in workflow.php. The database checks the current balance when applying the signed change. If stock is insufficient, no row qualifies and an exception prevents the ledger insert. Two simultaneous issues of two from a balance of three can only succeed once. An initial read followed by an unconditional write would risk overselling.
5. Sign in as the auditor. Search for PEN-A and compare stock to the sum of signed movements. Download the valuation report and divide centavos by 100. The report follows the search while dashboard totals include all products. The valuation view checks ledger and balance before displaying figures. For a correction record an opposite movement under a new reference. Keep prior evidence intact.
6. Inspect the POST role checks and try requesting a catalog change as a clerk. Hidden controls cannot enforce access. The write handler denies that request independently. Compare the Blade output to the escaped names stored in the HTML page source.
