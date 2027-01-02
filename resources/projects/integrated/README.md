# Business Intelligence and Sales Management System

Use a fresh folder outside SkillPath. Record your solution before unlocking the worked files. Never run these fixtures on a learner database. This kit uses an in-memory database.

## Build sequence

1. Interview a clerk and an administrator. Separate permissions for posting a sale, refunding, adjusting stock, viewing costs, importing a file and approving a report. Make a denied action a test before adding its button.
2. Inspect schema.sql. Convert it into reversible migrations in an independent Laravel application. Create models and factories. The parent id of each REFERENCES clause is the one side of a one-to-many relationship. An Order belongs to a customer and an employee and has many lines and payments. A line belongs to a product and has many returns. Preserve unit cost and selling price at sale time even when the catalog changes. A category is independent of a supplier. Product turnover is not a property of either parent.
3. Use fixture.sql for in-memory analysis only. Monetary values are integer centavos. One basis point is 0.01 percent. Round the unit price once, then multiply by units. Never refund today's catalog price. Only resalable units increase stock and reverse cost of goods sold. Record an impairment policy separately for damaged goods.
4. Make movements and returns append-only. Use a transaction for the order, line snapshots, payments and movements. Reject duplicate import keys, invalid quantities and overdrafts before committing. The example triggers protect inserts. Prohibit update and delete paths for posted events. Reverse by posting a separate authorized entry.
5. Run the following from the extracted folder to inspect the sample without saving anything.

    python -c "import sqlite3,pathlib; db=sqlite3.connect(':memory:'); [db.executescript(pathlib.Path(n+'.sql').read_text()) for n in ('schema','fixture')]; print(db.execute('select * from stock').fetchall());print(db.execute('select * from lines').fetchall())"

6. Group returns to one row per item before joining. Aggregate payments separately per order to avoid multiplying totals. Test both CSV and XLSX with identical headers, explicit types, rejected rows and an import identifier. Compare payment balance, net line revenue and signed stock movements.
7. Produce a versioned JSON snapshot containing only business keys, dimensions and facts. Never include users, passwords or environment data. Use read-only exports and an immutable snapshot identifier. Import the returned JSON only after validating its schema and comparing control totals to SQL.
8. Build a report page that filters by date and branch. Recompute margin from summed profit and revenue. Use null when net sales are zero. Average order value uses unique orders. Distinguish unavailable operating expenses from zero. Forecast only with sufficient history. Request a longer export for customer segments, anomalies and trends instead of drawing conclusions from the sample.

## Integration alternatives

Use local JSON exchange first. For queued work, dispatch after database commit and pass only a server-generated snapshot ID. Have the job resolve that ID to an approved read-only export. A worker should invoke an installed fixed program with a timeout, validate its output and mark the snapshot ready once. Retrying the same ID must not publish twice. Keep the prior report if validation fails.

For an optional FastAPI service, bind to loopback, authenticate the service, require a fixed versioned input schema, accept bounded arrays of numeric fields and allow a fixed operation such as POST /v1/sales-summary. Reject unknown fields and file paths. Never take a Python expression, module name or command from the request. Return structured errors and distinguish a service outage from an empty dataset. The supplied offline example requires no API service.

## Longer ledger exercise

Design your own export first. Keep the January return fixture as a separate control and begin a new analysis window on Monday 5 January 2026. The fictional shop posts one two-product ticket daily for 26 full weeks. Use current inventory including opening stock, the earlier return and the subsequent receipt. A missing day needs investigation because the shop specifically confirms daily operation.

After attempting the analysis, extract the reference ZIP into a fresh folder and set SKILLPATH_PRACTICE as shown on the project page. In that folder run the commands below.

    php history.php | python -B history.py
    php history.php view

Open history.html. Compare the full period with its last 28 days. The dashboard reads a report created from a limited export, with no account credentials. PHP rebuilds the original records and checks the snapshot digest, inventory, payments, distinct order and customer counts, revenue and gross profit before rendering. The digest detects mismatched inputs. Keep the report file private since a digest alone does not authenticate a sender.

1. Compare the transaction and product grains. One payment covers two lines. Joining payments first would double receipts. Group by ticket before counting purchases or applying the upper IQR fence.
2. Examine history.py. Whitespace and SKU case are standardized before detecting collisions. The positive-integer rule holds only for this sale-only period. Process returns with the separate return ledger in the earlier exercise.
3. Trace one account through both periods. Recency counts days since the last observed order, frequency counts tickets and monetary value sums net sales. Define an outreach policy before assigning labels. Customers outside the selected period are absent from this report. To estimate retention start with an eligible cohort instead.
4. Compare SKU profitability and volume. A busy product may tie up cash. Inspect the high ticket and verify dispatch before interpreting it as repeatable demand.
5. For each of the last four weeks, predict from the previous four complete weeks, then compare absolute misses. Refit through the cutoff for the next week. Test a seasonal baseline against the same historical origins before adopting it. Adjust replenishment for lead time and confirmed incoming stock.
6. As a negative test in a disposable copy, change a revenue total in history.json and run the view step. Publication should fail. Use a fresh folder before rerunning successful exports so old reports remain intact.
