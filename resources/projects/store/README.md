# Pickup shop

Use fictional identities and a fresh exercise folder. Payments are simulated and no card details are collected. In PowerShell start in SkillPath's installation directory and substitute the actual extraction path below.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Pickup shop'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8127 -t public

Choose a disposable manager passphrase visible only at your terminal. Open http://127.0.0.1:8127 and sign in as manager. Ctrl+C stops the local server. Retain private for later use. Skip setup on subsequent visits. Do not deploy this exercise publicly.

1. Create two customers and a fulfillment clerk. Set their fictional pickup aliases. Add a Stationery category and a pen at 500 centavos with three units on hand. Check which roles can set a price, update a profile or move an order to the next state.
2. Sign in as the first customer and put two pens in the cart. Zero units removes a product. The cart is persisted, but it does not reserve inventory. Each change rotates a server-generated checkout key.
3. Simulate checkout. Verify a single order for ₱10 and one remaining unit. Replaying the same checkout key returns without reposting. The unique constraint backs up the request check. Each order item stores the name and price at purchase.
4. Change the price in a second session. A prior purchase stays at its original price. An old cart submission must be reviewed if the quoted total differs from the current server calculation. A failure rolls back every line including earlier stock deductions.
5. Inspect another customer's order URL. Scope the query before looking up the ID. Only staff can see all orders. A clerk can pack an order and mark it collected. A stale action must never skip a step. Reconcile the manager's CSV in centavos to the sum of paid, packed and collected orders. Exclude carts from sales.
6. Inspect the database transaction in public/index.php and the guarded stock decrement in workflow.php. Discuss how external payment callbacks would change the design. Keep this exercise offline and simulated.
