"""Synthetic source records, explicit decisions and independently checkable controls."""

SUPPORT = {
    "customers": dict(module=10, fields=["customer","region"], rows=[("C1","Manila"),("C2","Cebu"),("C3","Davao")],
                      description="Customer is the unique master key. Region is the assigned service area. Check the verified C1–C3 master against orders and retain unassigned orders."),
    "products": dict(module=10, fields=["sku","item","unit_php"], rows=[("S1","Rice",50),("S2","Bread",25),("S3","Tea",60)],
                     description="SKU is the unique product code. Item is a label. Unit_php is the contracted price in whole pesos for the entire order period. Verify every line has a price."),
    "order-details": dict(module=10, fields=["line","order","sku","qty"], rows=[("L1","O1","S1",2),("L2","O1","S2",2),("L3","O2","S1",4),("L4","O3","S3",2),("L5","O4","S3",1)],
                          description="Line is a unique item event. Order links to orders.csv. SKU links to products.csv. Qty is whole pieces. Price the lines and reconcile per order before attaching payments.")
}

CASES = [
    dict(module=1, name="service-desk", title="Pasig permit desk", goal="Should the supervisor trial a second desk if fewer than 75% of recorded visits finish within ten minutes?",
         fields={"ticket": "Unique visit code", "shift": "Assigned shift", "minutes": "Whole minutes to service. Blank means unknown."},
         rows=[("P01","AM",7),("P02","AM",8),("P03","PM",14),("P04","PM",None),("P05","PM",13),("P05","PM",13),("P06","AM",10)],
         policy="The export log confirms one replay of P05. Flag both copies for inspection and count the first once. Retain P04 as unknown and report its effect on coverage.",
         code="""seen = set()
prepared = []
for row in raw:
    key = row["ticket"]
    if key in seen:
        continue
    seen.add(key)
    value = row["minutes"]
    result = "Unknown" if not value else ("On time" if int(value) <= 10 else "Late")
    prepared.append({**row, "result": result})
known = [r for r in prepared if r["result"] != "Unknown"]
on_time = sum(r["result"] == "On time" for r in known)
print(len(prepared), len(known), on_time, round(100 * on_time / len(known), 1))""",
         output="6 5 3 60.0", explanation="The set records tickets already counted. Each prepared row copies a record and adds a classification. Only known durations enter the denominator. The final values are visits, measured visits, on-time visits and the percentage.",
         question="If the missing ticket was on time, could the office meet 75%? What if it was late?",
         decision="Three of five measured tickets met the limit. One is missing. Even the favorable case is only 4/6 or 66.7%. Try an extra desk for one comparable shift and measure again before a permanent hire.", challenge="Compare AM and PM coverage. Explain why the small PM sample limits the conclusion."),
    dict(module=1, name="shop-returns", title="Iloilo shop returns", goal="Which branch has the higher net receipts once confirmed refunds are included?",
         fields={"receipt":"Unique payment event", "branch":"Outlet that recorded the event", "pesos":"Signed whole pesos, negative for approved refund"},
         rows=[("A1","City",800),("A2","City",450),("A3","City",-500),("B1","Port",600),("B2","Port",420),("B3","Port",-70)],
         policy="Accounting confirmed both reversals against original orders. Keep their signs. A payment event is not necessarily a new customer.",
         code="""prepared = []
totals = {}
for row in raw:
    value = int(row["pesos"])
    branch = row["branch"]
    totals[branch] = totals.get(branch, 0) + value
    prepared.append({**row, "kind": "Refund" if value < 0 else "Sale"})
print(totals["City"], totals["Port"], sum(totals.values()))""",
         output="750 950 1700", explanation="Each signed amount updates only its branch. get supplies zero for a new branch. The three figures are City, Port and their combined receipts in pesos.",
         question="Who would lead if the two refunds disappeared? Reconcile gross receipts, refunds and net receipts.",
         decision="City leads gross receipts by ₱230 but trails net receipts by ₱200. The combined ₱2,270 less ₱570 reconciles to ₱1,700. Investigate return reasons before changing incentives.", challenge="Would removing negative entries reverse your recommendation? Explain that risk in one sentence."),
    dict(module=2, name="room-revenue", title="Bohol room bookings", goal="How much realized room revenue belongs in this week’s management summary?",
         fields={"stay":"Booking reference, including cancellations", "state":"stayed or cancelled", "nights":"Reserved nights", "rate":"Pesos per night before fees"},
         rows=[("H01","stayed",2,1800),("H02","cancelled",3,1200),("H03","stayed",1,2000),("H04","stayed",2,1500)],
         policy="No cancellation fee was collected. Keep cancelled bookings in the source, with zero realized revenue. Taxes are outside this exercise.",
         code="""prepared = []
for row in raw:
    reserved = int(row["nights"]) * int(row["rate"])
    amount = reserved if row["state"] == "stayed" else 0
    prepared.append({**row, "earned": amount})
print(sum(r["earned"] for r in prepared))""",
         output="8600", explanation="CSV fields arrive as strings. int converts nights and rate before multiplication. Only completed stays contribute earned pesos. The new column leaves the original booking intact.",
         question="Which booking explains the gap between reserved and earned revenue? Is this a cash balance?",
         decision="Report ₱8,600 in earned room revenue. Counting H02 would add ₱3,600 for unused nights. Check the payments ledger separately before making cash commitments.", challenge="Estimate how a documented one-night cancellation fee would change the total."),
    dict(module=2, name="travel-claims", title="Davao employee expenses", goal="Which transport claims need a supervisor’s review before reimbursement?",
         fields={"claim":"Unique expense claim", "mode":"Transport category", "amount":"Whole pesos claimed", "receipt":"yes or no"},
         rows=[("C01","Taxi",450,"yes"),("C02","Bus",90,"no"),("C03","Taxi",500,"no"),("C04","Taxi",800,"yes"),("C05","Bus",60,"yes")],
         policy="Claims at or above ₱500 need a receipt. A review flag delays the decision. It does not prove misconduct or erase the cost.",
         code="""prepared = []
for row in raw:
    value = int(row["amount"])
    review = value >= 500 and row["receipt"] == "no"
    prepared.append({**row, "review": review})
held = [r for r in prepared if r["review"]]
print(len(held), sum(int(r["amount"]) for r in held))""",
         output="1 500", explanation="The boolean requires both a high enough amount and absent evidence. The last line reports how many claims are held and their combined pesos.",
         question="Explain the difference in treatment between C02, C03 and C04.",
         decision="Request the C03 receipt for ₱500. The unreceipted ₱90 trip is below the threshold and C04 already has evidence. Keep the original claims available for audit.", challenge="Test a stricter rule requiring receipts for all journeys. Explain which trip changes status."),
    dict(module=3, name="warehouse", title="Laguna stock movements", goal="Which items fall below a reorder trigger of five units at closing?",
         fields={"event":"Movement ID in posting order", "sku":"Item code", "delta":"Signed change in pieces, including opening count"},
         rows=[("E1","Tea",12),("E2","Rice",10),("E3","Tea",-9),("E4","Rice",-4),("E5","Tea",1),("E6","Rice",-1)],
         policy="The first entry for each item is its opening balance. Later negatives are verified releases. Preserve posting order and all signed movements.",
         code="""balances = {}
prepared = []
for row in raw:
    code = row["sku"]
    balances[code] = balances.get(code, 0) + int(row["delta"])
    prepared.append({**row, "balance": balances[code]})
print(balances["Tea"], balances["Rice"])
print(sorted(k for k in balances if balances[k] < 5))""",
         output="4 5\n['Tea']", explanation="A separate running total for each item prevents cross-item offsets. The comparison applies to closing balances only. sorted creates a stable list of names.",
         question="Does the item closing at exactly five belong on the reorder list? Trace each Tea posting.",
         decision="Tea closes at 4 and Rice at 5. Request a Tea count before ordering. The rule is strictly below five, so Rice does not trigger it.", challenge="Identify the first posting where Tea crossed the trigger and compare with its final state."),
    dict(module=3, name="online-orders", title="Cebu online shop", goal="Which channel supplied more fulfilled sales across the export?",
         fields={"order":"Unique order ID", "channel":"App or Web", "units":"Items ordered", "unit_php":"Pesos per item", "state":"sent or void"},
         rows=[(f"O{i:04}", "Web" if i % 2 else "App", 1 + i % 4, 75 + 25 * (i % 5), "void" if i % 10 == 0 else "sent") for i in range(1,1201)],
         policy="A void order is retained with zero fulfilled value. One row is one order for a single item type. The sequence is deterministic teaching data.",
         code="""def earned(row):
    if row["state"] == "void":
        return 0
    return int(row["units"]) * int(row["unit_php"])

prepared = [{**r, "earned": earned(r)} for r in raw]
for channel in ["App", "Web"]:
    print(channel, sum(r["earned"] for r in prepared if r["channel"] == channel))
print(sum(r["earned"] for r in prepared))""",
         output="App 132000\nWeb 225000\n357000", explanation="The function isolates the fulfillment policy. A comprehension creates copies with a new peso field. The loop reports channel totals, then the last sum reconciles them.",
         question="Is the channel difference evidence that the website causes larger baskets? Examine how units and status were generated.",
         decision="Report Web ahead in fulfilled pesos. Examine item mix and void rates before investing in the website. The generation pattern links order numbers to basket size and channel.", challenge="Aggregate sent order counts as well as sales to calculate revenue per fulfilled order."),
    dict(module=4, name="meal-prices", title="Bacolod canteen prices",
         goal="Which mean pesos per meal should guide the next purchase order if stall volumes remain comparable?",
         fields={"stall":"Stall code for this trading day","meals":"Number of meals sold","mean_php":"Mean pesos per meal reported by that stall"},
         rows=[("A",2,100),("B",8,150),("C",5,120),("D",5,160)],
         policy="Each stall represents a different number of sales. All four prices are exact in this teaching ledger. Preserve each volume and price. Exclude no stall.",
         code="""prepared = []
for row in raw:
    amount = int(row["meals"]) * int(row["mean_php"])
    prepared.append({**row, "gross_php": amount})
volume = sum(int(row["meals"]) for row in prepared)
gross = sum(row["gross_php"] for row in prepared)
print(volume, gross, gross / volume)
print(sum(int(row["mean_php"]) for row in raw) / len(raw))""",
         output="20 2800 140.0\n132.5",
         explanation="Recover each stall total by multiplying its exact mean by its volume. Sum pesos and meals separately. Compare their ratio with an equal vote per stall.",
         question="What shortfall would you get if you predicted total receipts using the average of the four posted means?",
         decision="Use ₱140 per meal under the observed mix. Using ₱132.50 for twenty meals predicts ₱2,650 and understates receipts by ₱150. Revisit the weights if stall traffic changes.",
         challenge="Forecast receipts if stall A gains three meals while B loses three. Keep the other two stalls unchanged."),
    dict(module=4, name="dispatch-times", title="Cagayan de Oro dispatch audit",
         goal="Estimate the mean dispatch time and decide whether the manager can confidently promise an average below eleven minutes.",
         fields={"job":"Randomly sampled dispatch ID","minutes":"Whole minutes from release to departure"},
         rows=[("J21",8),("J08",10),("J45",12)],
         policy="Dispatch confirms distinct randomly chosen jobs, independent times and an approximately normal process based on longer records. Keep all observations. This small exercise does not validate those assumptions.",
         code="""from statistics import mean, stdev
times = [int(row["minutes"]) for row in raw]
center = mean(times)
prepared = [{**r, "deviation": int(r["minutes"]) - center} for r in raw]
assert len(times) == 3
margin = 4.303 * stdev(times) / len(times)**0.5
print(center, stdev(times))
print(round(center-margin, 2), round(center+margin, 2))""",
         output="10 2.0\n5.03 14.97",
         explanation="Use a two-sided 95% t interval for the population mean. The supplied table multiplier 4.303 belongs to two degrees of freedom. The assertion prevents reusing it after a sample-size change. Subtract the mean to obtain each signed difference.",
         question="Which figures estimate the typical duration, the variation among jobs and the uncertainty around the mean?",
         decision="The mean is ten minutes, but the interval extends above eleven. Gather more representative jobs before committing to a target. This is an interval for the mean, not a limit on individual waits.",
         challenge="At the same sample size use the supplied 90% multiplier 2.920. Explain why the interval narrows and why the confidence level must be chosen before seeing results."),
    dict(module=5, name="solar-output", title="Batangas rooftop solar monitoring",
         goal="Can the facilities team certify that two buildings each generated at least 20 kWh across three one-hour slots?",
         fields={"record":"Unique meter slot","building":"Roof identifier","hour":"Local starting hour in 24-hour time","kwh":"Energy in the next hour, blank when the logger disconnected"},
         rows=[("S1","West",9,6),("S2","West",10,None),("S3","West",11,9),("S4","East",9,0),("S5","East",10,10),("S6","East",11,12)],
         policy="The technician confirmed that S4 is a real zero during maintenance and S2 is unobserved. Do not estimate S2 for certification. The data is ordered by building and then hour.",
         code="""import numpy as np
assert [(r["building"], r["hour"]) for r in raw] == [
    (b, h) for b in ["West", "East"] for h in ["9", "10", "11"]
]
grid = np.array([float(r["kwh"]) if r["kwh"] else np.nan for r in raw]).reshape(2, 3)
known = np.logical_not(np.isnan(grid))
prepared = [{**r, "observed": bool(flag)} for r, flag in zip(raw, known.flatten(), strict=True)]
for i, name in enumerate(["West", "East"]):
    values = grid[i, known[i]]
    print(name, values.size, values.sum() if values.size else "Unknown")""",
         output="West 2 15.0\nEast 3 22.0",
         explanation="Check all six labels before reshaping. The mask keeps the confirmed zero. Flatten it in source order to attach an observation flag per row. Strict pairing raises an error if lengths differ. Count and add only the observed cells within each building.",
         question="How many additional kWh would the missing interval have to contain for West to reach the target? How would replacing that blank with zero change your conclusion?",
         decision="East meets the target with 22 kWh and complete coverage. West has 15 known kWh and needs at least 5 more. Recover the disconnected reading before assessing compliance.",
         challenge="Estimate West’s total under 0, 4 and 8 kWh scenarios for the missing slot. Keep these scenarios separate from observed readings."),
    dict(module=5, name="supermarket-lines", title="Quezon City supermarket audit",
         goal="Can the controller accept a settlement claim of ₱315,280 after voids?",
         fields={"line":"Unique till line in export order","pieces":"Units on this line","unit_php":"Selling price per piece in whole pesos","status":"posted or void, confirmed by the till journal"},
         rows=[(f"T{i:04}", 1+(i*7)%5, 25+((i*13)%9)*5, "void" if i%37==0 else "posted") for i in range(1,2401)],
         policy="Voids are verified cancelled lines. Preserve them with zero settled value. Multiple purchases of identical products at the same price are expected. Do not deduplicate by quantity and price.",
         code="""import numpy as np
units = np.array([r["pieces"] for r in raw], dtype=int)
prices = np.array([r["unit_php"] for r in raw], dtype=int)
states = np.array([r["status"] for r in raw])
assert set(states.tolist()) == {"posted", "void"}
gross = units * prices
settled = gross * (states == "posted")
prepared = [{**row, "settled_php": int(value)} for row, value in zip(raw, settled, strict=True)]
print(gross.size, np.sum(states == "void"))
print(gross.sum(), settled.sum(), settled.sum() - 315280)""",
         output="2400 64\n324060 315280 0",
         explanation="Build arrays from the same source sequence. After checking the allowed statuses, multiplication by True keeps the line value and multiplication by False yields zero. Pair each result with the original line and compare the net sum with the controller’s claim.",
         question="How much value is voided, how many lines explain the difference, and does a balanced report establish that every individual price is correct?",
         decision="The 64 voids account for ₱8,780 of ₱324,060 gross line value. The settlement matches. Check a sample against shelf prices because offsetting errors can still balance.",
         challenge="Reconcile posted and void subtotals by unit price. Report the group that contributes the most voided pesos."),
    dict(module=6, name="attendance", title="Pasig support desk attendance",
         goal="Compare the 08:00 staffing plan with observed arrivals. Can the scheduler confirm four staff present by opening?",
         fields={"shift":"Unique shift code","staff":"Employee code with leading zeros","team":"Support queue","arrival":"Local 24-hour clock on the roster date, blank if unconfirmed","status":"Recorded, pending audit or approved leave"},
         rows=[("A1","003","Billing","07:45","recorded"),("A2","008","Orders","08:00","recorded"),
               ("A3","012","Billing",None,"pending"),("A4","021","Orders","08:03","recorded"),
               ("A5","025","Orders","07:59","recorded"),("A6","026","Billing",None,"leave")],
         policy="HR verified one shift per person and zero-padded times on a single day. Leave is approved. The pending badge reader needs an audit. Preserve both blank times and distinguish their meanings.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype="string")
assert df["staff"].nunique() == len(df)
status = df["status"].copy()
recorded = status == "recorded"
assert df["arrival"].notna().equals(recorded.astype(bool))
status.loc[recorded] = "late"
status.loc[recorded & (df["arrival"] <= "08:00")] = "on time"
prepared = [{**r, "opening": flag} for r, flag in zip(raw, status, strict=True)]
print(df["staff"].iloc[0], len(df))
print((status == "on time").sum(), (status == "pending").sum())""",
         output="003 6\n3 1",
         explanation="Read codes as strings so 003 survives. Test whether every recorded shift has a time and every other shift has a blank. Start a separate status column. For recorded rows, replace the default late flag when the time meets the inclusive cutoff. Fixed-width HH:MM text sorts in clock order on one date. Pair labels with original records in input order.",
         question="Which two shifts lack times? Which one could still change the staffing decision? Predict the effect of using a strict cutoff.",
         decision="Three arrivals are confirmed by opening. A3 could bring the total to four. Check the backup attendance log before reporting a shortfall. A strict cutoff would also exclude the 08:00 arrival.",
         challenge="Produce a separate list of recorded late arrivals and the pending audit queue. Explain why neither list alone shows the number of absences."),
    dict(module=6, name="restaurant-lines", title="Iloilo restaurant kitchen queue",
         goal="Select the two highest-value unserved dishes for a manager to check against the kitchen display. How much is waiting across all open lines?",
         fields={"line":"Unique kitchen line","ticket":"Order number, may span dishes","dish":"Menu label","qty":"Portions ordered","unit_php":"Whole pesos per portion","state":"Open, served or cancelled"},
         rows=[("K01","0021","Pancit",2,115,"open"),("K02","0021","Tea",2,45,"served"),
               ("K03","0022","Batchoy",3,90,"open"),("K04","0023","Pancit",2,115,"open"),
               ("K05","0024","Chicken",5,140,"cancelled"),("K06","0025","Tea",1,45,"open"),
               ("K07","0026","Batchoy",1,90,"served")],
         policy="The kitchen confirms distinct ticket lines. Identical dishes can be separate orders. Rank only open lines by their extended price. For ties use the earlier line code. Cancelled lines remain in the audit file. This queue is separate from the sales ledger.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"ticket": "string"})
assert df["line"].nunique() == len(df)
assert df["state"].isin(["open", "served", "cancelled"]).all()
df["value_php"] = df["qty"] * df["unit_php"]
waiting = df.loc[df["state"] == "open"]
ranked = waiting.sort_values(["value_php", "line"], ascending=[False, True])
prepared = [{**r, "value_php": int(v)} for r, v in zip(raw, df["value_php"], strict=True)]
print(ranked.head(2)["line"].tolist())
print(len(waiting), waiting["value_php"].sum())""",
         output="['K03', 'K01']\n4 775",
         explanation="Keep ticket zeros, check the line key and require every status to be known. Multiply portions by price for all lines. Select open work, sort the result in two directions and take the first two codes. Attach full values in source order and total the entire open subset.",
         question="Which open lines tie? Would dropping repeats of dish, quantity and price understate the queue? How much would the largest cancelled line add if misclassified?",
         decision="Inspect K03 and K01. Four open lines represent ₱775 of work. Discarding K04 would hide ₱230. The ₱700 cancellation is outside the queue. Ask for order times before using value alone to prioritize customers.",
         challenge="Include every line tied at second place. Compare the selected pesos with the original two-line selection and state which policy you would use with one manager."),
    dict(module=7, name="student-marks", title="Taguig training center score release",
         goal="Decide whether a final certificate list can be issued for this assessment session. Prepare an exceptions log for the registrar.",
         fields={"record":"Unique roster entry","student":"Synthetic learner key for this session","state":"tested or withdrew","score":"Exam points from 0 through 100 inclusive, required for tested learners only"},
         rows=[("R1","001","tested",73),("R2","002","tested",0),("R3","003","withdrew",None),
               ("R4","004","tested",None),("R5","005","tested",109),("R6","006","tested",86),
               ("R7","007","tested",100),("R8","008","withdrew",None)],
         policy="The roster covers one exam with eight distinct enrollments. The registrar confirms no make-up sessions or bonus points. Zero is a valid score. Escalate any missing required or out-of-range mark before releasing the list.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"student":"string"})
assert len(df) == df["student"].nunique() == 8
assert df["state"].isin(["tested","withdrew"]).all()
tested = df["state"] == "tested"
issue = pd.Series("ok", index=df.index)
issue.loc[df["state"] == "withdrew"] = "exempt"
issue.loc[tested & df["score"].isna()] = "recover"
issue.loc[tested & ((df["score"] < 0) | (df["score"] > 100))] = "verify"
prepared = [{**r, "action": a} for r, a in zip(raw, issue, strict=True)]
print(tested.sum(), df["score"].isna().sum())
print(df.loc[issue.isin(["recover","verify"]), "record"].tolist())""",
         output="6 3\n['R4', 'R5']",
         explanation="Confirm roster coverage, unique student keys and known enrollment states. Start with one review label per row. Mark withdrawals exempt. Within tested records, flag missing or impossible marks. The vertical bar combines alternative violations. Keep the original scores and attach the corresponding action.",
         question="Compare raw blanks with required blanks. What fraction of tested records need intervention? Which valid score might be mistaken for missing?",
         decision="Hold release. R4 needs a score and R5 exceeds the permitted maximum. Two of six tested learners need follow-up. A blanket deletion would hide the missing result and leave the impossible one. Keep R2 at zero.",
         challenge="Write a second report that also flags any withdrawn learner with a recorded score. Test it by changing a working copy of R3 and verify that the source remains untouched."),
    dict(module=7, name="churn-snapshot", title="Laguna broadband retention study",
         goal="Assess whether the June 1 customer snapshot can support a study of departures through June 30. Report how many outcomes can be trusted before modeling.",
         fields={"row":"Export record in received order","account":"Service account expected once on June 1","may_tickets":"Support tickets posted by May 31","left_june":"1 for departure by June 30, 0 for retained, blank for unresolved","closure":"Exit reason entered after cancellation, otherwise blank"},
         rows=[("L1","071",1,0,None),("L2","072",4,1,"move"),("L3","073",2,0,None),
               ("L4","074",0,None,None),("L5","075",3,1,"price"),("L6","073",2,1,"move"),
               ("L7","076",0,0,None),("L8","077",2,0,None),("L9","078",1,1,"service")],
         policy="Eight accounts were eligible. The billing owner requires one definitive June outcome per account. Hold all conflicting versions for reconciliation. A missing exit reason for a retained account is expected. Keep account and closure for audit only.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"account":"string"})
assert df["account"].nunique() == 8
repeat = df.duplicated(["account"], keep=False)
known = df["left_june"].isin([0,1])
usable = (repeat == False) & known
prepared = [{**r, "usable": bool(v)} for r, v in zip(raw, usable, strict=True)]
print(len(df), repeat.sum(), known.sum())
print(usable.sum(), int(df.loc[usable, "left_june"].sum()))
print(df.loc[usable == False, "row"].tolist())""",
         output="9 2 8\n6 3\n['L3', 'L4', 'L6']",
         explanation="Compare unique account coverage to the billing register. Flag both versions of a repeated key. Require one of the two allowed labels. Mark usable records without deleting anything. Count observed exits only for this subset and return the unresolved source references.",
         question="How many accounts have reliable outcomes? What percentage of that subset departed? Which available columns could give away the outcome on June 1?",
         decision="Three of six resolved accounts departed. Do not extend 50% to all eight. Billing must reconcile L3 with L6 and resolve L4. Only May tickets qualify as a candidate predictor. Exclude later closure information and the outcome itself. This sample is too small for dependable modeling.",
         challenge="Bound the departure rate if the two unresolved accounts either both stayed or both departed. Explain why keeping the last duplicate would make an unsupported assumption."),
    dict(module=8, name="bookstore-checkout", title="Cebu bookstore loyalty outage",
         goal="Check a ₱2,000 daily target and quantify card capture failures without deleting paid receipts.",
         fields={"receipt":"Unique till event","Customer_ID":"Verified loyalty ID when present","checkout":"card, guest or failed scan","php":"Settled sale in whole pesos"},
         rows=[("B01","008","card",230),("B02",None,"guest",570),("B03",None,"failed",120),
               ("B04","014","card",450),("B05",None,"guest",280),("B06","008","card",360),
               ("B07",None,"failed",90),("B08",None,"guest",110)],
         policy="The cashier confirms eight different settled sales and no returns. Guests have no card obligation. Failed scans must be reviewed with the till owner. Card 008 made two distinct purchases. Never attribute a guest or outage receipt to that member.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"Customer_ID":"string"})
assert df["receipt"].nunique() == len(df) == 8
assert df["checkout"].isin(["card","guest","failed"]).all()
assert df["Customer_ID"].notna().equals(df["checkout"] == "card")
linked = df.dropna(subset=["Customer_ID"])
review = df["checkout"] == "failed"
expected = df["checkout"] != "guest"
prepared = [{**r, "recover": bool(flag)} for r, flag in zip(raw, review, strict=True)]
print(df["php"].sum(), linked["php"].sum())
print(review.sum(), expected.sum(), df.loc[review,"php"].sum())
print(df["php"].sum()-2000, linked["php"].sum()-2000)""",
         output="2210 1040\n2 5 210\n210 -960",
         explanation="Read card codes as strings. Check receipt keys, known categories and agreement between checkout mode and observed IDs. Use dropna only to produce the linked subset. The review flag represents two failed scans. Count attempts separately and attach flags to every original receipt before comparing both views to target.",
         question="Which rows need recovery? What percent of attempted links failed? How much of the total is missing from the linked view, including guests?",
         decision="The full ledger exceeds target by ₱210. The linked view omits ₱1,170 and would wrongly show a shortfall. Request recovery for B03 and B07. Two of five attempts failed, so 40% of expected links need checking. Keep the ₱960 guest subtotal outside member reporting.",
         challenge="Compare the overall ID blank percentage with the failed-scan percentage and the percentage of eligible pesos affected. Explain why they differ."),
    dict(module=8, name="depot-recount", title="Antipolo distribution center recount",
         goal="Reconcile a daily stock export to signed recounts and decide whether it supports a complete replenishment order.",
         fields={"bin":"Unique location for one SKU on the reporting date","units":"Recorded pieces on hand, blank if the counter was unavailable","slip":"Authorized recount reference, blank if none","confirmed":"Signed replacement quantity in pieces when a slip is supplied"},
         rows=[("A1",38,None,None),("A2",140,"S11",14),("B1",0,None,None),
               ("B2",None,None,None),("C1",210,None,None),("C2",19,"S12",21)],
         policy="The warehouse owner verified both slips and the empty B1 bin. C1 holds a wholesale pallet. B2 has no observed quantity or signed recount. Retain it as unresolved. All quantities refer to the same product and time.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"units":"Int64","confirmed":"Int64"})
assert df["bin"].nunique() == len(df)
authorized = df["slip"].isin(["S11","S12"])
assert authorized.equals(df["confirmed"].notna())
work = df.copy()
work.loc[authorized,"units"] = df.loc[authorized,"confirmed"]
prepared = [{**r, "reviewed": "" if pd.isna(q) else int(q)} for r, q in zip(raw, work["units"], strict=True)]
print(df["units"].sum(), work["units"].sum())
print(work.loc[work["units"].isna(),"bin"].tolist())
print((work["units"]-df["units"]).sum())""",
         output="407 283\n['B2']\n-124",
         explanation="Read whole pieces as nullable integers. Require unique bins and match authorized slip flags against supplied recounts. Copy the table, update only the two approved bins and preserve a blank for an unresolved count. Reconcile changes by bin against the observed subtotal.",
         question="What signed adjustments explain the change? How would a rule that removed every quantity above 100 affect the verified pallet?",
         decision="Hold the full replenishment decision and recount B2. A2 falls by 126 and C2 rises by 2, reducing the observed total by 124 pieces. The five known bins now hold 283 pieces. Removing C1 would hide 210 real pieces.",
         challenge="Construct a change log with bin, supplied count, verified count, signed difference and slip. Confirm the signed differences sum to the subtotal change and that B1 still holds zero."),
    dict(module=9, name="market-stalls", title="Makati weekend market ticket economics",
         goal="Reconcile weekend proceeds and identify a loss-making ticket before repeating a promotion.",
         fields={"ticket":"Unique sale at one stall","stall":"Product family","qty":"Whole pieces on ticket","php":"Price per piece before discount","off":"Discount in percentage points","cost":"Production cost per piece","pack":"Packaging cost per ticket in pesos"},
         rows=[("M1","bread",3,60,0,30,10),("M2","tea",2,80,25,55,15),("M3","rice",4,100,10,65,20),("M4","bread",2,60,0,30,10),("M5","tea",1,80,0,55,10)],
         policy="The till confirms one line per ticket. All five tickets settled and the discounts apply to every piece. Packaging is paid once per ticket. These figures exclude rent, salaries and tax. A negative contribution may reveal promotion design.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df["ticket"].is_unique and df["off"].between(0,100).all()
gross = df["qty"] * df["php"]
discount = gross * df["off"]
assert (discount % 100 == 0).all()
net = gross - discount // 100
expenses = df["qty"] * df["cost"] + df["pack"]
profit = net - expenses
prepared = [{**r, "contribution_php": int(v)} for r, v in zip(raw, profit, strict=True)]
print(gross.sum(), net.sum(), expenses.sum(), profit.sum())
print(round(100 * profit.sum() / net.sum(), 2))
print(df.loc[profit < 0, "ticket"].tolist())""",
         output="940 860 640 220\n25.58\n['M2']",
         explanation="Build the list-price total and check each discount is an exact whole peso before using integer division. Subtract per-piece costs and one packaging fee. Compare total contribution to total net sales, then isolate negative tickets for review. Actual fractional discounts require a separate rounding policy.",
         question="What is M2’s break-even selling price per ticket? Does a positive overall contribution justify giving the same discount to every tea buyer?",
         decision="M2 nets ₱120 against ₱125 in listed costs. Review the promotion before repeating it. All five tickets contribute ₱220 on ₱860 of net sales, before overhead. Keep M2 in the results.",
         challenge="Recalculate M2 with a 15% discount. Explain what else you would need to know before forecasting how many customers would purchase."),
    dict(module=9, name="memberships", title="Mandaluyong fitness club scoring rehearsal",
         goal="Build a reproducible visit feature for a later cohort and report whether new observations exceed training support.",
         fields={"account":"Synthetic member ID","cohort":"train or later, assigned by enrollment period","visits":"Check-ins in the first complete month","tier":"Membership level at signup","renew":"Outcome observed after the first month for historical accounts only"},
         rows=[("A01","train",2,"Basic",0),("A02","train",4,"Plus",1),("A03","train",8,"Basic",1),("A04","train",10,"Plus",0),("A05","later",14,"Elite",None),("A06","later",6,"Basic",None)],
         policy="Each row represents one member. Blank later outcomes are pending. Compare only visits from complete first months. Fit the scaler with historical customers only. Keep account IDs for audit. Elite was unavailable when training cohorts enrolled.",
         code="""import pandas as pd
from sklearn.preprocessing import MinMaxScaler
df = pd.read_csv(source)
train = df.loc[df["cohort"] == "train"]
later = df.loc[df["cohort"] == "later"]
assert train["renew"].notna().all() and later["renew"].isna().all()
scaler = MinMaxScaler().fit(train[["visits"]])
values = scaler.transform(df[["visits"]])[:,0]
prepared = [{**r, "scaled_visits": float(v)} for r, v in zip(raw, values, strict=True)]
print(scaler.data_min_[0], scaler.data_max_[0])
print(values.tolist())
print(sorted(set(later["tier"]) - set(train["tier"])))""",
         output="2.0 10.0\n[0.0, 0.25, 0.75, 1.0, 1.5, 0.5]\n['Elite']",
         explanation="Select the earlier rows before fitting. Verify which labels are known. Fit once using a single numeric column, then apply those same bounds to the full table in original order. Inspect the difference between later and earlier category sets.",
         question="Which account exceeds the original visit range? Which outcome fields must stay out of the feature matrix and why?",
         decision="A05 has 14 visits against training bounds 2 to 10. Its score is 1.5 and its tier is new. Check deployment coverage before using a model for Elite accounts. Verify later outcomes before evaluating predictions.",
         challenge="Create one-hot columns using only earlier levels. Show what an unknown membership tier would look like under an ignore policy and explain how to count unseen levels separately."),
    dict(module=10, name="orders", title="Pasay marketplace order reconciliation",
         goal="Rebuild order revenue from item quantities and prices, then reconcile regional reporting without losing unmatched customers.",
         fields={"order":"Distinct order identifier","customer":"Customer master reference at checkout","due":"Order amount in whole pesos before receipts"},
         rows=[("O1","C1",150),("O2","C2",200),("O3","C1",120),("O4","C9",60)],
         policy="Prices are fixed for this batch. The merchant confirms all four orders. C9 is absent from the current master. Its region must stay unresolved. A customer without orders is legitimate.",
         code="""import pandas as pd
orders = pd.read_csv(source)
customers = pd.read_csv("customers.csv")
lines = pd.read_csv("order-details.csv")
products = pd.read_csv("products.csv")
assert lines["line"].is_unique and products["sku"].notna().all()
priced = lines.merge(products, on="sku", how="left", validate="many_to_one")
assert len(priced) == len(lines) and priced["unit_php"].notna().all()
priced["amount"] = priced["qty"] * priced["unit_php"]
totals = priced.groupby("order", as_index=False)["amount"].sum()
audit = orders.merge(totals, on="order", how="outer", validate="one_to_one")
assert (audit["amount"] == audit["due"]).all()
report = orders.merge(customers, on="customer", how="left", validate="many_to_one")
assert report["order"].tolist() == orders["order"].tolist()
prepared = [{**r, "region": v} for r, v in zip(raw, report["region"].fillna("Review"), strict=True)]
print(priced["amount"].sum(), orders["due"].sum(), report["due"].sum())
print(report.loc[report["region"].isna(), "order"].tolist())
print(report.groupby("region")["due"].sum().to_dict())""",
         output="530 530 530\n['O4']\n{'Cebu': 200, 'Manila': 270}",
         explanation="Check unique lines and price key coverage. Price every line using a many-to-one match. Sum once per order and compare both sides using an outer join so unmatched orders fail the equality check. Use a separate left join to preserve order sequence and mark unresolved regions. The final group totals include only known regions.",
         question="Which customer lacks a region? How much is missing from a report that sums only known regions? Why can C3 have no orders?",
         decision="Five priced lines agree with four orders at ₱530. Manila and Cebu sum to ₱470. Report the ₱60 order O4 separately and ask the customer master owner to verify C9. Never discard that sale to force a region match.",
         challenge="Use a cross-tabulation to count orders by region including Review. Compare product quantities with the top product by revenue and explain why the rankings can differ."),
    dict(module=10, name="payments", title="Pasay marketplace payment settlement",
         goal="Find outstanding order value, identify orphan payments and demonstrate why joining orders at line and installment grain inflates cash.",
         fields={"payment":"Unique payment event","order":"Submitted order reference","paid":"Confirmed amount received in whole pesos"},
         rows=[("P1","O1",100),("P2","O1",50),("P3","O2",200),("P4","O3",80),("P5","O5",20)],
         policy="The processor confirms all five payments, including both installments for O1. O5 is outside the supplied orders. O4 has no receipt in this complete batch. Treat its recorded receipts as zero only for this reconciliation. An orphan payment cannot reduce the balance owed on a different order.",
         code="""import pandas as pd
payments = pd.read_csv(source)
orders = pd.read_csv("orders.csv")
lines = pd.read_csv("order-details.csv")
assert payments["payment"].is_unique and payments["order"].notna().all()
receipts = payments.groupby("order", as_index=False)["paid"].sum()
audit = orders.merge(receipts, on="order", how="outer", validate="one_to_one", indicator=True)
accepted = audit.loc[audit["_merge"] != "right_only"].copy()
accepted["balance"] = accepted["due"] - accepted["paid"].fillna(0)
known = payments["order"].isin(orders["order"])
prepared = [{**r, "matched": bool(flag)} for r, flag in zip(raw, known, strict=True)]
unsafe = lines.merge(payments, on="order", how="inner")
print(payments["paid"].sum(), payments.loc[known,"paid"].sum(), payments.loc[~known,"paid"].sum())
print(int(accepted["balance"].sum()), unsafe["paid"].sum())
print(accepted.loc[accepted["balance"] > 0, "order"].tolist())""",
         output="450 430 20\n100 580\n['O3', 'O4']",
         explanation="Check payment identities and aggregate installments by order. Join the two unique summaries and separate processor-only keys. Compute balances for the order register. The tilde flips a Boolean mask to count unmatched receipts. Reproduce a naive item-to-payment join only to measure its error.",
         question="Which order is partly paid? Why do total orders minus all payments and the sum of order balances disagree?",
         decision="O3 owes ₱40 and O4 owes ₱60. Investigate ₱20 against unknown O5 separately. The unsafe join repeats O1’s ₱150 across its two lines and shows ₱580 instead of the matched ₱430. Follow up ₱100 in balances, not the net file difference of ₱80.",
         challenge="Prepare a three-column ledger of order, expected and received pesos. Retain the orphan as a separate exception. Reconcile each order, then total the columns independently."),
    dict(module=11, name="delivery-mix", title="Cagayan de Oro delivery contract",
         goal="Compare punctuality across carriers and advise the depot which provider to pilot on an even mix of easy and difficult routes.",
         fields={"job":"Unique delivery within the reviewed month","carrier":"Provider A or B","route":"Dispatch difficulty assigned before shipping","minutes":"Delay relative to promised time, zero means exactly on time"},
         rows=[(f"{carrier}{route[0]}{i:03}",carrier,route,-(i*3%9) if i<=met else 1+i*5%17)
               for carrier,route,n,met in [("A","easy",10,9),("A","hard",80,48),("B","easy",80,64),("B","hard",10,5)] for i in range(1,n+1)],
         policy="Both carriers use the same promised-time rule. Negative delays represent early deliveries. Verify one row per job and preserve difficult routes. The roster is a synthetic complete month and providers were not randomly assigned.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df["job"].is_unique and df["minutes"].notna().all()
df["on_time"] = df["minutes"] <= 0
rates = df.pivot_table(index="carrier", columns="route", values="on_time", aggfunc="mean")
assert rates.notna().all().all()
prepared = [{**r, "on_time": bool(v)} for r, v in zip(raw, df["on_time"], strict=True)]
print(df.groupby("carrier")["on_time"].sum().to_dict())
print((100 * rates["easy"]).round(1).to_dict())
print((100 * rates["hard"]).round(1).to_dict())
print((100 * rates.mean(axis=1)).round(1).to_dict())""",
         output="{'A': 57, 'B': 69}\n{'A': 90.0, 'B': 80.0}\n{'A': 60.0, 'B': 50.0}\n{'A': 75.0, 'B': 65.0}",
         explanation="Flag jobs at or ahead of the promise. The average of Boolean values is a rate. Keep difficulty in the pivot and verify both providers served both classes. Average the two percentages equally for the proposed 50/50 assignment.",
         question="Which carrier leads on observed counts? How do route assignments change that comparison? Name one other variable you would request before awarding the contract.",
         decision="B leads pooled counts with 69 of 90. A leads both route classes and reaches 75% on an even mix versus 65% for B. Pilot A on matched work before switching. Geography and weather could still explain differences.",
         challenge="Use 70% difficult and 30% easy routes. Calculate the expected punctuality for each carrier and compare the conclusion with an unadjusted ranking."),
    dict(module=11, name="campaign-reach", title="Caloocan voucher campaign review",
         goal="Decide whether a voucher test looks promising after outreach costs, then recommend a follow-up evaluation.",
         fields={"recipient":"Unique synthetic eligible shopper","arm":"Comparison group or voucher group","purchased":"At least one purchase during the complete measurement window, 1 for yes and 0 for no","contribution_php":"Contribution after variable product costs and any discount, before contact expense"},
         rows=[(f"U{i:04}","voucher" if i%2 else "comparison",int((i//2*37)%100 < (5 if i%2 else 4)),
                60 if (i//2*37)%100 < (5 if i%2 else 4) else 0) for i in range(4000)],
         policy="Include eligible nonbuyers. All outcomes are observed. Every voucher recipient costs ₱2 to contact. The comparison group costs nothing. These constructed cohorts illustrate descriptive differences and provide no proof that assignment was random.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df["recipient"].is_unique and df["purchased"].isin([0,1]).all()
assert df["arm"].isin(["voucher","comparison"]).all()
fee = (df["arm"] == "voucher").astype(int) * 2
df["net"] = df["contribution_php"] - fee
prepared = [{**r, "net_php": int(v)} for r, v in zip(raw, df["net"], strict=True)]
print(df.groupby("arm").size().to_dict())
print((100 * df.groupby("arm")["purchased"].mean()).to_dict())
print(df.groupby("arm")["net"].sum().to_dict())""",
         output="{'comparison': 2000, 'voucher': 2000}\n{'comparison': 4.0, 'voucher': 5.0}\n{'comparison': 4800, 'voucher': 2000}",
         explanation="Check recipient uniqueness and valid outcomes. Charge all contacted recipients, including those who did not purchase. Compare the proportion buying and the sum of contribution after contact costs separately for each equally sized group.",
         question="What is the percentage point gap? How many additional purchases appear in the voucher group and how much additional contribution do they represent before outreach?",
         decision="The voucher group has 100 buyers versus 80. Twenty additional buyers correspond to ₱1,200 more contribution before contact costs of ₱4,000. Net contribution is ₱2,800 lower. Test a cheaper channel with randomized assignment before expanding.",
         challenge="Estimate the maximum contact cost per eligible voucher recipient that would break even under the observed purchase gap. State why that gap may change in another cohort."),
    dict(module=12, name="service-queues", title="Iloilo parcel counter queues",
         goal="Show the branch supervisor which counter to observe first during the next lunch period. Draw a box plot and check how often waits exceeded ten minutes.",
         fields={"ticket":"One completed service visit on the same Monday between noon and 1 pm","desk":"Counter where service began","minutes":"Whole minutes from check-in to service"},
         rows=[(f"{desk}{i:02}",desk,m) for desk,values in
               [("East",[2,4,4,5,5,5,6,6,8,18]),("West",[5,6,7,8,9,9,11,11,13,14])]
               for i,m in enumerate(values,1)],
         policy="A ten-minute wait meets the service target. The East supervisor verified the 18-minute ticket involved a bulky parcel. Keep it. The export includes served customers only. People who left early have no measured wait.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df.ticket.is_unique and df.minutes.ge(0).all()
df["late"] = df.minutes > 10
prepared = [{**r, "late": bool(v)} for r,v in zip(raw,df.late,strict=True)]
by_desk = df.groupby("desk")
print(by_desk.size().to_dict())
print(by_desk.minutes.median().to_dict())
print(by_desk.late.sum().to_dict())""",
         plot="""import matplotlib.pyplot as plt
import seaborn as sns
fig, ax = plt.subplots(figsize=(7,4), layout="constrained")
sns.boxplot(data=df, x="desk", y="minutes", order=["East","West"], color="#9cc6f0", ax=ax)
ax.axhline(10, linestyle="--", color="#85281a", label="10-minute limit")
ax.set(xlabel="Parcel counter", ylabel="Wait (minutes)", title="Lunch queues on Monday")
ax.legend()
plt.show()""",
         output="{'East': 10, 'West': 10}\n{'East': 5.0, 'West': 9.0}\n{'East': 1, 'West': 4}",
         explanation="Check the ticket keys and valid times before comparing desks. Flag only waits over ten. Compare the count, median and number over the limit in that order. In the plot, locate each median line and compare its height with the dashed limit. Use the raw counts for exact exceedances.",
         question="Which counter has the single longest wait? Does it also have the higher typical wait? Write a one-sentence title for the chart.",
         decision="Observe West first. Four of ten served customers there exceeded the limit, compared with one of ten at East. West also had the higher median at nine minutes. Check parcel types and abandonment across more days.",
         challenge="Add individual points using sns.stripplot with jitter=False. Count overlapping observations in the CSV. Explain what a manager would miss by looking only at the dots."),
    dict(module=12, name="weekly-brief", title="Baguio weekend stall performance",
         goal="Draw a two-panel weekly brief showing total sales and revenue per open hour. Decide whether to extend trading hours.",
         fields={"week":"Consecutive weekend number in a six-week pilot","hours":"Total open hours across both days","php":"Net sales in pesos for the weekend after refunds"},
         rows=[(1,10,8000),(2,10,8500),(3,12,9600),(4,12,9000),(5,16,11200),(6,16,10400)],
         policy="Each weekend is complete. Trading hours changed twice. All shifts are confirmed. Keep refunds in net sales and record costs separately. Check for gaps, repeated weeks and zero hours before calculating rates.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df.week.tolist() == list(range(1,7)) and df.hours.gt(0).all()
df["per_hour"] = df.php / df.hours
prepared = [{**r, "php_per_hour": float(v)} for r,v in zip(raw,df.per_hour,strict=True)]
print(df.php.sum(), df.hours.sum())
print(df.per_hour.tolist())
print(int(df.loc[df.php.idxmax(),"week"]), int(df.loc[df.per_hour.idxmax(),"week"]))""",
         plot="""import matplotlib.pyplot as plt
fig, (sales, rate) = plt.subplots(2, 1, sharex=True, figsize=(7,6), layout="constrained")
sales.bar(df.week, df.php, color="#175db7")
sales.set(ylabel="Sales (PHP)", title="Weekend stall sales")
rate.plot(df.week, df.per_hour, marker="o", color="#15755e")
rate.set(xlabel="Pilot weekend", ylabel="PHP per open hour", ylim=(0,1000))
plt.show()""",
         output="56700 76\n[800.0, 850.0, 800.0, 750.0, 700.0, 650.0]\n5 2",
         explanation="Validate chronological order and hours. Divide each weekend's net sales by its own open hours. Use idxmax to find the first row label at each maximum. Read the bar and the point for that same weekend on their own labeled scales.",
         question="Which weekend leads by pesos and which by sales per hour? Design a comparison with separate units and shared week labels before reading the reference.",
         decision="Sales peak in week five at ₱11,200. Hourly yield peaked in week two at ₱850 and fell to ₱650 by week six. Measure contribution during the extra hours and compare similar weekends before extending the pilot.",
         challenge="Calculate the six-week hourly yield from totals. Compare it with the unweighted mean of the six rates and explain which weeks have greater influence."),
    dict(module=13, name="parcel-times", title="Dumaguete courier planning",
         goal="Decide whether to pilot a route-duration forecast against a historical median. Freeze the forecasting rule before opening the last 30 dispatches.",
         fields={"job":"Unique parcel in dispatch order","km":"Route kilometers known at booking","stops":"Planned drop-offs, occasionally missing after a sync fault","minutes":"Completed trip duration observed after delivery"},
         rows=[(f"D{i:03}", 1+(7*i)%19, None if i%13==0 else 1+(5*i)%7, 8+2*(1+(7*i)%19)+3*(1+(5*i)%7)+(i%5)-2) for i in range(120)],
         policy="Use rows 0 through 89 for training. Only analyze rows 90 through 119 after fixing the rule. All earlier trips finish before the later batch begins. Missing stop counts reflect sync failures, never zero stops. Keep a flag in the source audit. Avoid ID and final duration as inputs.",
         code="""import pandas as pd
from sklearn.pipeline import Pipeline
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error
df = pd.read_csv(source)
assert df.job.is_unique and df.job.is_monotonic_increasing
train, test = df.iloc[:90], df.iloc[90:]
fields = ["km","stops"]
model = Pipeline([("fill", SimpleImputer(strategy="median")), ("time", LinearRegression())])
model.fit(train[fields], train.minutes)
prediction = model.predict(test[fields])
baseline = [train.minutes.median()] * len(test)
prepared = [{**r, "role": "train" if i<90 else "test"} for i,r in enumerate(raw)]
print(len(train),len(test),int(test.stops.isna().sum()))
print(model.named_steps["fill"].statistics_.tolist())
print(round(mean_absolute_error(test.minutes,baseline),2),round(mean_absolute_error(test.minutes,prediction),2))""",
         output="90 30 3\n[10.0, 4.0]\n10.53 1.58",
         explanation="Verify the order of dispatch IDs. The first 90 trips teach the imputation medians and straight-line relationship in one fit. Predict on the last 30 without refitting. Compare mean absolute errors in minutes for the constant plan first and the fitted procedure second. Preserve the split in the prepared export.",
         question="Would supplying actual trip minutes improve dispatch decisions? Which rows need estimated stop counts? Choose the model only if it saves at least two minutes of average absolute error.",
         decision="The training medians are 10 km and four stops. Three later jobs have missing stop counts. MAE drops from 10.53 to 1.58 minutes, comfortably clearing the two-minute improvement rule. Pilot with monitoring because these synthetic relationships may change during busy periods.",
         challenge="Compare error on trips with and without missing stop counts. Report each group size and explain why any change to the procedure requires a new test period."),
    dict(module=13, name="renewal-cohort", title="Bacolod membership renewal review",
         goal="Evaluate a proposed renewal classifier for independent members. Compare it with always forecasting the most common class and inspect the missed renewals.",
         fields={"member":"Synthetic member key, one row per person","visits":"Prior month visits known at renewal offer","complaints":"Open support requests at offer time","renewed":"One for renewal within 30 days, otherwise zero","receipt_sent":"Confirmation sent after renewal, recorded after the cutoff"},
         rows=[(f"M{i:03}",(i*7)%15,(i//5)%4,int((i*7)%15-2*((i//5)%4)+i%7>=8),int((i*7)%15-2*((i//5)%4)+i%7>=8)) for i in range(240)],
         policy="All members have a complete outcome window. Receipt status is available only after the decision. Record it for audit and exclude it from all fitting. Each account belongs to one member. Use a 25% stratified test share and seed 19. Evaluate this fixed depth-two tree once.",
         code="""import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.tree import DecisionTreeClassifier
from sklearn.dummy import DummyClassifier
df = pd.read_csv(source)
assert df.member.is_unique and df.renewed.isin([0,1]).all()
train,test = train_test_split(df, test_size=.25, stratify=df.renewed, random_state=19)
assert set(train.member).isdisjoint(test.member)
fields = ["visits","complaints"]
model = DecisionTreeClassifier(max_depth=2, random_state=19).fit(train[fields],train.renewed)
baseline = DummyClassifier(strategy="most_frequent").fit(train[fields],train.renewed)
forecast = model.predict(test[fields])
prepared = [{**r, "role":"test" if i in test.index else "train"} for i,r in enumerate(raw)]
print(len(train),len(test),test.renewed.sum())
print((baseline.predict(test[fields])==test.renewed).sum(), (forecast==test.renewed).sum())
print(((forecast==0) & (test.renewed==1)).sum(), ((forecast==1) & (test.renewed==0)).sum())""",
         output="180 60 28\n32 49\n9 2",
         explanation="Split whole records once, preserving the renewal proportions as closely as possible. Train a tree that makes at most two successive decisions and a constant classifier. Print sample sizes and actual renewals, then correct guesses for the baseline and tree. Finally count missed renewals and false positive forecasts in that order.",
         question="Choose the available features and write your own comparison first. Would the group predicted to leave be a sensible starting point for a reminder trial? Which type of mistake wastes a message?",
         decision="The baseline gets 32 of 60 right and the tree gets 49. Nine actual renewers would receive an unnecessary reminder and two nonrenewers would be missed. Pilot reminders with a randomized comparison. Existing renewal likelihood cannot establish whether a message causes renewal.",
         challenge="Calculate accuracy for both approaches from the correct counts. Estimate the cost of the tree's mistakes if an unnecessary reminder costs ₱3 and an overlooked nonrenewal costs ₱40. Explain why targeting still needs an intervention test."),
    dict(module=14, name="bakery-demand", title="Tagaytay bakery production plan",
         goal="Choose a model for next-day bread production using validation MAE, then assess the frozen choice once on a later month.",
         fields={"day":"Consecutive business day","groups":"Tour groups booked at the planning cutoff","weekend":"Calendar flag known before baking","demand":"Requested loaves including unfilled orders recorded at the till"},
         rows=[(i, (i*11)%13, int(i%7 in (6,0)), 40+3*((i*11)%13)+18*int(i%7 in (6,0))+((i*17)%11)-5) for i in range(1,151)],
         policy="One complete record per day. Use the first 90 days for fitting, the next 30 to choose inputs and the final 30 for a single evaluation. The bakery records unmet requests. Verify this before interpreting sales as demand on any new file.",
         code="""import pandas as pd
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error, mean_squared_error, root_mean_squared_error, r2_score
df = pd.read_csv(source)
assert df.day.tolist() == list(range(1,151)) and df.demand.ge(0).all()
train, valid, test = df.iloc[:90], df.iloc[90:120], df.iloc[120:]
options = [["groups"], ["groups","weekend"]]
loss = []
for fields in options:
    candidate = LinearRegression().fit(train[fields], train.demand)
    loss.append(mean_absolute_error(valid.demand, candidate.predict(valid[fields])))
chosen = options[loss.index(min(loss))]
dev = df.iloc[:120]
model = LinearRegression().fit(dev[chosen],dev.demand)
prediction = model.predict(test[chosen])
metrics = [mean_absolute_error,mean_squared_error,root_mean_squared_error,r2_score]
prepared = [{**r,"role":"train" if i<90 else "validation" if i<120 else "test"} for i,r in enumerate(raw)]
print([round(float(v),3) for v in loss],chosen)
print([round(float(metric(test.demand,prediction)),3) for metric in metrics])
print(int((prediction < test.demand).sum()),len(test))""",
         output="[7.66, 2.701] ['groups', 'weekend']\n[2.823, 10.25, 3.202, 0.961]\n15 30",
         explanation="Train a one-input and a two-input regression. Choose the smaller validation MAE without rounding, then refit on all 120 development observations. Print both validation errors, the chosen columns and the final MAE, MSE, RMSE and R-squared. Count days the unrounded forecast falls below requests.",
         question="What would a forecast based solely on tour bookings miss? Identify which error measure remains in squared units. Decide how to report demand shortfalls to the production supervisor.",
         decision="The weekend feature reduces validation MAE from 7.66 to 2.701 loaves. The selected model misses by 2.823 loaves on average and undershoots on 15 of 30 test days. Compare a waste and shortage budget before setting the final batch size.",
         challenge="Price an unsold loaf at ₱12 and a lost order at ₱25. Using development data only, design a validation comparison of fixed production buffers for a future trial. Keep a fresh period for testing."),
    dict(module=14, name="subscription-risk", title="Iloilo subscription rescue desk",
         goal="Compare a logistic classifier with a small forest for predicting churn. Choose by validation F1 and test how many actual churners the chosen model misses.",
         fields={"account":"One independent synthetic subscriber","inactive":"Days without activity at contact cutoff","tickets":"Prior unresolved support requests","churn":"No renewal within the next 30 days, 1 for churn and 0 for renewal"},
         rows=[(f"A{i:04}",(i*17)%31,(i*3)%5,int((i*17)%31+4*((i*3)%5)+(i*19)%13>37)) for i in range(600)],
         policy="Every account has a completed follow-up window. Use stratified 60/20/20 partitions and a default class decision threshold. Keep account IDs only for matching. Evaluate the frozen choice on the final set once. A positive class means no renewal.",
         code="""import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.linear_model import LogisticRegression
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import accuracy_score,precision_score,recall_score,f1_score,confusion_matrix
df = pd.read_csv(source)
assert df.account.is_unique and df.churn.isin([0,1]).all()
dev,test = train_test_split(df,test_size=.2,stratify=df.churn,random_state=9)
train,valid = train_test_split(dev,test_size=.25,stratify=dev.churn,random_state=15)
features = ["inactive","tickets"]
candidates = {"logistic":Pipeline([("scale",StandardScaler()),("classify",LogisticRegression())]),
              "forest":RandomForestClassifier(n_estimators=50,max_depth=4,random_state=11)}
scores = {}
for name,model in candidates.items():
    model.fit(train[features],train.churn)
    scores[name] = f1_score(valid.churn,model.predict(valid[features]))
winner = max(scores,key=scores.get)
model = candidates[winner].fit(dev[features],dev.churn)
forecast = model.predict(test[features])
metrics = [accuracy_score,precision_score,recall_score,f1_score]
prepared = [{**r,"role":"train" if i in train.index else "validation" if i in valid.index else "test"} for i,r in enumerate(raw)]
print(len(train),len(valid),len(test))
print({k:round(float(v),3) for k,v in scores.items()},winner)
print(confusion_matrix(test.churn,forecast,labels=[0,1]).tolist())
print([round(float(metric(test.churn,forecast)),3) for metric in metrics])""",
         output="360 120 120\n{'logistic': 0.759, 'forest': 0.746} logistic\n[[87, 4], [4, 25]]\n[0.933, 0.862, 0.862, 0.862]",
         explanation="Reserve a fifth, then reserve one quarter of the remaining four fifths for validation. Fit scaling inside the logistic pipeline. Choose the largest positive-class F1 before rounding, using logistic first in a tie. Refit on development data. Read the final matrix by actual rows and predicted columns. Metrics follow in order of accuracy, precision, recall and F1.",
         question="Rebuild the comparison before viewing the solution. How many accounts would be contacted? What fraction of observed nonrenewals would be missed? Decide whether the desk can handle the alerts in 40 available calls.",
         decision="Logistic regression narrowly leads on validation F1. The final table shows 25 true alerts and four false alarms, so 29 calls fit the 40 slots. Four of 29 churners are missed. Pilot the policy against a comparison group before claiming saved subscriptions.",
         challenge="Recompute precision and recall by hand from the four matrix cells. Propose a future validation plan for tuning a contact cutoff against available staffing. Explain why the test sample cannot be reused to select that cutoff."),
    dict(module=15, name="customer-groups", title="Pasig marketplace shopper profiles",
         goal="Review two frequency and basket value segments for a refill reminder pilot. Compare two profile methods without relying on label order.",
         fields={"account":"Unique fictional e-commerce customer","orders":"Completed orders over 90 days","basket_php":"Average amount per order in pesos","churn":"Subsequent 60 days without purchase, one for inactive"},
         rows=[(f"P{i:03}", 1+i%3 if i<50 else 8+i%4, 150+(i*7)%110 if i<50 else 650+(i*11)%170,
                int(i%5<2) if i<50 else int(i%10==0)) for i in range(100)],
         policy="Use the same 90-day activity window and confirmed purchases for all accounts. Exclude account and later churn from similarity. Use churn only to describe the resulting profiles. Keep each original record.",
         code="""import pandas as pd
from sklearn.preprocessing import StandardScaler
from sklearn.cluster import KMeans,AgglomerativeClustering
from sklearn.metrics import silhouette_score,adjusted_rand_score
df = pd.read_csv(source)
assert df.account.is_unique and df.orders.gt(0).all()
X = StandardScaler().fit_transform(df[["orders","basket_php"]])
labels = KMeans(n_clusters=2,n_init=10,random_state=13).fit_predict(X)
other = AgglomerativeClustering(n_clusters=2,linkage="ward").fit_predict(X)
profile = df.groupby(labels).agg({"orders":"mean","basket_php":"mean","churn":"mean"}).sort_values("orders")
names = {profile.index[0]:"Occasional",profile.index[1]:"Frequent"}
prepared = [{**r, "profile":names[k]} for r,k in zip(raw,labels,strict=True)]
print(profile.round(2).values.tolist())
print(round(float(silhouette_score(X,labels)),3),adjusted_rand_score(labels,other))
print(df.groupby(labels).size().sort_values().tolist())""",
         plot="""import matplotlib.pyplot as plt
fig, ax = plt.subplots(figsize=(7,4), layout="constrained")
for label, name in names.items():
    rows = df.loc[labels==label]
    ax.scatter(rows.orders,rows.basket_php,label=name,alpha=.65)
ax.set(xlabel="Orders in 90 days",ylabel="Mean basket (PHP)",title="Two shopper profiles")
ax.legend()
plt.show()""",
         output="[[1.98, 202.7, 0.4], [9.54, 731.7, 0.1]]\n0.866 1.0\n[50, 50]",
         explanation="Standardize orders and average spend. Compare K-Means with Ward agglomeration on exactly these rows. The mean silhouette summarizes separation. Adjusted Rand compares co-membership beyond chance, allowing a label swap. One indicates complete agreement. Sort the profile means in original order-count units before naming groups.",
         question="Which shoppers have the higher subsequent inactivity share? Would replacing customer IDs with larger numbers change the result? Explain why the churn field is excluded from fitting.",
         decision="The two methods agree on this deliberately separated cohort. Each profile has 50 shoppers. Later inactivity is 40% among occasional buyers and 10% among frequent buyers. Randomize reminders within both groups and compare contribution after sending costs.",
         challenge="Refit K-Means with three centers on the same standardized table. Report profile sizes, separation and whether a third message could justify its cost."),
    dict(module=15, name="power-groups", title="Bataan cold storage load review",
         goal="Compare DIANA cuts and DBSCAN neighborhoods on metered daily energy. Decide which facility needs a separate engineering review.",
         fields={"facility":"Synthetic warehouse code","kwh":"Verified electricity consumption on one full operating day in kilowatt hours"},
         rows=[(f"W{i:02}",v) for i,v in enumerate([40,41,43,44,90,91,92,95,190],1)],
         policy="Meters and full-day coverage have been checked. The final warehouse handled a special shipment. Keep the observation, compare two and three DIANA groups, and use a DBSCAN radius of 4 kWh with minimum three including self. Do not use facility number in the distance calculation.",
         code="""import pandas as pd
from sklearn.cluster import DBSCAN
import numpy as np
def diana(X, k):
    X = np.asarray(X, dtype=float)
    if X.ndim != 2 or not X.shape[1] or not np.isfinite(X).all():
        raise ValueError("Supply a finite feature matrix")
    if not isinstance(k, int) or not 1 <= k <= len(X):
        raise ValueError("Check the requested cluster count")
    D = np.linalg.norm(X[:, None, :] - X[None, :, :], axis=2)
    groups = [list(range(len(X)))]
    history = []
    def diameter(g):
        return D[np.ix_(g, g)].max()
    def average(i, g):
        return D[i, [j for j in g if j != i]].mean()
    while len(groups) < k:
        old = max((g for g in groups if len(g) > 1), key=diameter)
        groups.remove(old)
        start = max(old, key=lambda i: average(i, old))
        splinter = [start]
        old.remove(start)
        while len(old) > 1:
            gains = [average(i, old) - average(i, splinter) for i in old]
            if max(gains) <= 0:
                break
            splinter.append(old.pop(int(np.argmax(gains))))
        groups.extend([old, sorted(splinter)])
        groups.sort(key=min)
        history.append([g.copy() for g in groups])
    labels = np.empty(len(X), dtype=int)
    for label, group in enumerate(groups):
        labels[group] = label
    return labels, history
df = pd.read_csv(source)
assert df.facility.is_unique and df.kwh.gt(0).all()
X = df[["kwh"]]
labels, history = diana(X,3)
density = DBSCAN(eps=4,min_samples=3).fit_predict(X)
prepared = [{**r,"diana":int(k)} for r,k in zip(raw,labels,strict=True)]
print(history)
print(df.groupby(labels).kwh.mean().sort_values().tolist())
print(df.loc[density==-1,"facility"].tolist())""",
         plot="""import matplotlib.pyplot as plt
fig, axes = plt.subplots(2,1,sharex=True,figsize=(7,4),layout="constrained")
for ax, result, title in zip(axes,[labels,density],["DIANA cut","DBSCAN (−1 means noise)"]):
    ax.scatter(df.kwh,result)
    ax.set(title=title,ylabel="Group ID",yticks=sorted(set(result)))
axes[1].set_xlabel("Daily energy (kWh)")
plt.show()""",
         output="[[[0, 1, 2, 3, 4, 5, 6, 7], [8]], [[0, 1, 2, 3], [4, 5, 6, 7], [8]]]\n[42.0, 92.0, 190.0]\n['W09']",
         explanation="Compute Euclidean distances once. At each split use the largest diameter, seed the highest mean dissimilarity and move only the strongest positive gain until no candidate improves. Print row positions in each successive cut, then group means in kWh. DBSCAN uses the physical radius directly. Compare membership instead of label magnitude.",
         question="What happens to the highest-load site in each method? Can its energy use alone support a finding of waste? Show the intermediate membership before naming groups.",
         decision="W09 is isolated at 190 kWh by the first DIANA split and labeled noise by DBSCAN. The other groups average 42 and 92 kWh. Compare W09 with other special-shipment days and check operating demand before changing storage procedures.",
         challenge="Compare a radius of one with the original radius. Count core and border facilities under both choices. Request storage volume, operating hours and temperature before evaluating efficiency."),
    dict(module=16, name="recount-audit", title="Batangas spare parts recount",
         goal="Compare stock movement checks with a size-based alert and give the warehouse lead a prioritized review queue.",
         fields={"item":"Stock card in pieces","opening":"Confirmed opening balance","received":"Receipts in the audit window","issued":"Issued pieces within the same cutoff","counted":"Physical closing count","unit_php":"Reference cost per piece in pesos"},
         rows=[("B01",100,50,135,15,10),("B02",30,4,5,26,300),("B03",40,10,7,46,80),("B04",120,0,11,109,50),("B05",38,2,10,30,40),("B06",50,5,12,43,70)],
         policy="A signed requisition confirms the large issue on B01. Two counts differ from the stock cards. No correction is authorized yet. Do not net shortages against excess or mix pesos and pieces.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df.item.is_unique and df.unit_php.gt(0).all()
df["gap"] = df.counted - (df.opening + df.received - df.issued)
q1,q3 = df.issued.quantile([.25,.75])
large = df.issued > q3 + 1.5*(q3-q1)
exposure = df.gap.abs()*df.unit_php
prepared = [{**r,"gap_pieces":int(g)} for r,g in zip(raw,df.gap,strict=True)]
print(df.loc[large,"item"].tolist())
print(df.gap.sum(),df.gap.abs().sum(),exposure.sum())
print(df.loc[exposure.sort_values(ascending=False).index[:2],"item"].tolist())""",
         output="['B01']\n0 6 1140\n['B02', 'B03']",
         explanation="Compute counted minus expected units. For contrast, screen issued quantities above the upper IQR fence. Report net pieces, gross absolute pieces and gross peso exposure separately. Sort absolute exposure and use the row labels to recover item codes.",
         question="Which card has the largest movement? Which card deserves the first recount by gross peso exposure? Can a net quantity check detect offsetting gaps?",
         decision="Preserve B01's authorized issue. B02 is three short at ₱300 and B03 is three over at ₱80. Review ₱900 and ₱240 respectively. The zero net piece gap hides six disputed pieces. Exposure measures the amount under review. Loss remains unconfirmed.",
         challenge="Add a column for the required evidence on each flagged card. Quantify the overstatement of ending inventory if B01's issue were erased."),
    dict(module=16, name="meter-review", title="Lucena grocery refrigeration alerts",
         goal="Compare a pooled outlier detector and an engineering threshold on one meter. Explain which events need investigation and how shift context changes the ranking.",
         fields={"interval":"Sequential one-hour reading ID","mode":"Operating mode recorded at start of hour","kwh":"Measured consumption for this interval","expected":"Historical reference kWh for the mode"},
         rows=[(f"T{i:03}","day" if 7<=i%24<19 else "night",
                60 if i==50 else 160 if i==83 else (90 if 7<=i%24<19 else 20)+i%5-2,
                90 if 7<=i%24<19 else 20) for i in range(120)],
         policy="The site engineer requests review of ratios strictly above 1.5. T050 coincides with a confirmed overnight delivery. T083 has no explanation yet. Do not remove either reading. The pooled Isolation Forest is a retrospective comparison only.",
         code="""import pandas as pd
from sklearn.ensemble import IsolationForest
df = pd.read_csv(source)
assert df.interval.is_unique and df.expected.gt(0).all()
ratio = df.kwh/df.expected
rule = ratio > 1.5
forest = IsolationForest(n_estimators=100,contamination=.02,random_state=8)
unusual = forest.fit_predict(df[["kwh"]]) == -1
prepared = [{**r,"relative_load":round(float(v),3)} for r,v in zip(raw,ratio,strict=True)]
print(df.loc[rule,"interval"].tolist())
print(df.loc[unusual,"interval"].tolist())
print((df.kwh-df.expected)[rule].sum(),df.kwh.sum())""",
         output="['T050', 'T083']\n['T050', 'T083']\n110 6711",
         explanation="Compare every measurement with the approved reference mode before rounding. Fit a pooled detector using consumption alone. Print both lists in source order. Sum the excess over matched reference for rule alerts, then reconcile all recorded energy.",
         question="Which reading has the largest relative load and which has the larger absolute excess? Classify each event as explained or pending based on the log.",
         decision="T050 reaches three times its night reference and is explained by the delivery. T083 exceeds its day reference by 70 kWh. Request compressor and maintenance logs for T083. Both remain in the energy total. An isolation flag by itself cannot confirm a fault.",
         challenge="Recalculate excess energy using the night reference for every row to demonstrate the distortion. Restore the correct mode-specific basis before reporting."),
    dict(module=17, name="basket-pilot", title="Marikina grocery association study",
         goal="Discover frequent product combinations with Apriori. Assess whether bread shoppers buy milk more often than expected before proposing a bundle experiment.",
         fields={"basket":"One completed checkout, unique across the sample","bread":"Bread present, 0 or 1","milk":"Milk present, 0 or 1","eggs":"Eggs present, 0 or 1","jam":"Jam present, 0 or 1"},
         rows=[(f"T{i:03}",int(i%10<6),int(i%10 in (0,1,2,3,4,7)),int(i%10 in (0,1,2,6,9)),int(i%10==2)) for i in range(100)],
         policy="Each receipt contributes at most one presence per product. Other products are outside the selected assortment, so retain baskets with four zeros. Use minimum basket support of 30% throughout the search.",
         code="""import pandas as pd
from itertools import combinations
df = pd.read_csv(source)
X = df.drop(columns=["basket"])
assert df.basket.is_unique and X.isin([0,1]).all().all()
support = {(name,):float(X[name].mean()) for name in sorted(X) if X[name].mean() >= .3}
level = set(support)
size = 2
while level:
    candidates = {tuple(sorted(set(a+b))) for a,b in combinations(sorted(level),2) if a[:-1]==b[:-1]}
    following = set()
    for items in sorted(candidates):
        if all(subset in level for subset in combinations(items,size-1)):
            rate = float(X[list(items)].all(axis=1).mean())
            if rate >= .3:
                support[items] = rate
                following.add(items)
    level = following
    size += 1
joint = support[("bread","milk")]
confidence = joint/support[("bread",)]
lift = confidence/support[("milk",)]
prepared = [{**r,"bread_milk":int(r["bread"]=="1" and r["milk"]=="1")} for r in raw]
print(sorted(support))
print(round(joint,3),round(confidence,3),round(lift,3))
print(int(X.all(axis=1).sum()))""",
         output="[('bread',), ('bread', 'eggs'), ('bread', 'eggs', 'milk'), ('bread', 'milk'), ('eggs',), ('eggs', 'milk'), ('milk',)]\n0.5 0.833 1.389\n10",
         explanation="Start with supported singletons. Join tuples sharing all but their last product. Check every immediate subset before scanning the basket rows. Count only rows where all requested flags are true. Increase the itemset size until no survivors remain. Divide pair support by bread support for confidence and then by milk prevalence for lift.",
         question="Which products are frequent individually? Can a product absent from the first level appear in a frequent triple? What does the last printed count tell you about a four-product offer?",
         decision="Bread and milk co-occur in 50% of baskets. Among bread baskets milk appears in 83.3% versus 60% overall. Lift near 1.39 supports a trial. Jam appears in only ten baskets, so no bundle containing it reaches the minimum.",
         challenge="Recalculate the rules at 40% minimum support. Test display placement using matched store days and measure incremental gross profit after merchandising costs."),
    dict(module=17, name="stock-plan", title="Naga weekend replenishment review",
         goal="Choose between a trailing average and a seasonal demand forecast on historical data. Test on later weeks and determine whether to reorder now.",
         fields={"day":"Consecutive trading day starting on Monday","demand":"Requested packs, including logged unmet requests","weekend":"One on Saturday or Sunday"},
         rows=[(i,20+int(i%7 in (6,0))*15+(i-1)//7,int(i%7 in (6,0))) for i in range(1,43)],
         policy="Demand is complete even on stockout days. Compare one-day-ahead forecasts on days 8 through 28, then test the frozen choice on days 29 through 42. The next two days have a two-day lead time. On hand 40, confirmed inbound 12, backlog 5 and buffer 10, all in packs.",
         code="""import pandas as pd
df = pd.read_csv(source)
assert df.day.tolist()==list(range(1,43)) and df.demand.ge(0).all()
forecast = pd.DataFrame({"smooth":df.demand.shift(1).rolling(7).mean(),"weekly":df.demand.shift(7)})
errors = forecast.sub(df.demand,axis=0).abs()
validation = errors.iloc[7:28].mean()
chosen = validation.idxmin()
test_mae = errors[chosen].iloc[28:].mean()
assert chosen=="weekly"
need = df.demand.iloc[-7:-5].sum()
trigger = need+10
position = 40+12-5
prepared = [{**r,"prior_week":"unavailable" if pd.isna(v) else str(int(v))} for r,v in zip(raw,forecast.weekly,strict=True)]
print(validation.round(3).to_dict())
print(chosen,round(float(test_mae),3))
print(need,trigger,position,position-trigger)""",
         output="{'smooth': 5.673, 'weekly': 1.0}\nweekly 1.0\n50 60 47 -13",
         explanation="Use shift to enforce forecast timing. Compare both forecasts on common validation days. Select lower MAE and inspect later outcomes without retuning. For two future dates, look up the previous matching Monday and Tuesday. Compute a buffer-adjusted trigger and compare it with inventory position.",
         question="Does the average hide the weekend surge? Which policy wins on validation? Present the later error and stock decision before consulting the reference.",
         decision="Weekly MAE is one pack on both validation and test. Forecast 50 packs over the coming two days and compare the 60-pack trigger with position 47. Review replenishment now with a gap of 13 packs and verify inbound dates before ordering.",
         challenge="Use a four-day lead time with the same buffer. Estimate the corresponding position gap. Explain how a late inbound shipment changes stockout risk before arrival."),
    dict(module=18, name="dispatch-report", title="Laguna desk sales release",
         goal="Deliver an auditable June statement to the finance lead. Reconcile posted sales, assign territories and advise whether to approve longer shifts. The target is ₱500 per desk.",
         fields={"event":"Unique text key with significant leading zeros","desk":"Ledger desk as originally entered","status":"Posted for realized sales or pending for unsettled events","php":"Signed integer amount, refunds negative"},
         rows=[("001","North","posted",300),("002"," north ","posted",250),("003","North","posted",-50),("004","South","posted",400),("005","South","pending",100)],
         policy="Revision 1 is a complete June event export. Preserve the original. Finance confirms all five event keys, the signed refund and the spaced North alias. Controls are ₱900 posted and ₱100 pending. Approved routing is North to Luzon and South to Visayas. Reject any unknown mapping or status. Use only the two supplied target amounts.",
         code="""import pandas as pd
df = pd.read_csv(source, dtype={"event":str}, keep_default_na=False)
assert df.event.is_unique and df.event.str.fullmatch(r"[0-9]{3}").all()
assert len(df)==5 and df.status.isin(["posted","pending"]).all()
clean = df.copy()
clean["desk"] = clean.desk.replace({" north ":"North"})
audit = df.loc[df.desk!=clean.desk,["event","desk"]].copy()
audit["approved_desk"] = clean.loc[audit.index,"desk"]
audit["reason"] = "Finance confirmed alias"
routing = pd.DataFrame({"desk":["North","South"],"region":["Luzon","Visayas"],"target":[500,500]})
details = clean.merge(routing[["desk","region"]],how="left",on="desk",validate="many_to_one")
assert details.region.notna().all() and details.event.tolist()==df.event.tolist()
assert details.php.sum()==df.php.sum()
details["posted_php"] = details.php.where(details.status=="posted",0)
details["pending_php"] = details.php - details.posted_php
summary = details.groupby("desk",as_index=False)[["posted_php","pending_php"]].sum()
summary = summary.merge(routing,on="desk",validate="one_to_one")
assert set(summary.desk)==set(routing.desk)
summary["gap"] = summary.posted_php-summary.target
assert summary.posted_php.sum()==900 and summary.pending_php.sum()==100
prepared = [{**r,"desk":desk,"posted_php":int(amount)} for r,desk,amount in zip(raw,details.desk,details.posted_php,strict=True)]
print(audit.event.tolist())
print(summary[["desk","posted_php","pending_php","gap"]].values.tolist())
print(summary.posted_php.sum(), summary.target.sum(), summary.gap.sum())""",
         output="['002']\n[['North', 500, 0, 0], ['South', 400, 100, -100]]\n900 1000 -100",
         release="""from tempfile import mkdtemp
output = Path(mkdtemp(prefix="june-release-",dir="."))
details.to_csv(output/"clean-events.csv",index=False,encoding="utf-8")
with pd.ExcelWriter(output/"desk-report.xlsx",engine="openpyxl") as writer:
    summary.to_excel(writer,sheet_name="Summary",index=False)
    audit.to_excel(writer,sheet_name="Changes",index=False)
    df.dtypes.astype(str).rename("type").to_excel(writer,sheet_name="Schema")
reopened = pd.read_csv(output/"clean-events.csv",dtype={"event":str})
pd.testing.assert_frame_equal(reopened,details)
book = pd.read_excel(output/"desk-report.xlsx",sheet_name=None,dtype={"event":str})
pd.testing.assert_frame_equal(book["Summary"],summary)
assert book["Changes"].event.tolist()==["002"]
assert set(book)=={"Summary","Changes","Schema"}
print(output, "Release checks passed")""",
         explanation="Use text event codes and verify the five-row control. Compare the normalized copy to the source to log one change. Merge the routing dimension after checking cardinality. Keep pending and posted amounts separate. Attach each target once at desk grain. Compare both totals with Finance before creating any release.",
         question="Write an intake note with revision, unit, status policy and required controls. Identify the desk requiring follow-up. Explain why adding a target to each event before summing would distort the comparison.",
         decision="Release the controlled statement. June posted ₱900 against ₱1,000. South is ₱100 below goal with ₱100 pending. Finance should resolve event 005 before the next close. Defer permanent staffing changes and test additional hours against comparable shifts.",
         challenge="In a copy of the source introduce an unrecognized territory and show that a quality check stops the release. Write a three-sentence summary for a manager who asks whether all unresolved funds will settle."),
    dict(module=18, name="packing-handoff", title="Quezon City packing handoff",
         goal="Deliver an independent, reproducible packing report, a leakage-safe model input file, a validation comparison and a separate queue for pending jobs. Management wants average errors under four minutes.",
         fields={"job":"Unique synthetic booking key","batch":"Chronological batch number, each batch closes before the next begins","items":"Item count available at booking","kg":"Package weight at booking, missing after a scanner fault","minutes":"Eventual elapsed packing time, blank for open jobs","closed":"One only after completion"},
         rows=[(f"J{i:03}",i//15+1,1+i%8,None if i%17==0 else 1+(i*7)%11,
                4+2*(1+i%8)+(1+(i*7)%11)+i%3 if i<105 else None,int(i<105)) for i in range(120)],
         policy="One booking per row. Keep the 15 open jobs for future scoring. Development uses batches 1 to 5, validation batch 6 and final test batch 7. Benchmark the declared median-imputation and regression pipeline against a constant training median. Compare on validation before reporting test results. No later status, job key or duration may enter the inputs.",
         code="""import pandas as pd
from sklearn.pipeline import Pipeline
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error
df = pd.read_csv(source)
assert df.job.is_unique and len(df)==120 and df.batch.is_monotonic_increasing
assert df.minutes.notna().equals(df.closed.eq(1))
assert df.closed.eq(1).equals(df.batch.le(7))
role = df.batch.map({1:"train",2:"train",3:"train",4:"train",5:"train",6:"validation",7:"test",8:"open"})
assert role.notna().all()
fields = ["items","kg"]
train,valid,test = [df.loc[role==r] for r in ["train","validation","test"]]
model = Pipeline([("median",SimpleImputer(strategy="median")),("time",LinearRegression())])
model.fit(train[fields],train.minutes)
typical = train.minutes.median()
constant_error = mean_absolute_error(valid.minutes,[typical]*len(valid))
model_error = mean_absolute_error(valid.minutes,model.predict(valid[fields]))
assert model_error < constant_error
dev = df.loc[df.batch<=6]
model.fit(dev[fields],dev.minutes)
test_error = mean_absolute_error(test.minutes,model.predict(test[fields]))
prepared = [{**r,"role":rname} for r,rname in zip(raw,role,strict=True)]
print(len(train),len(valid),len(test),int((role=="open").sum()))
print(round(constant_error,3),round(model_error,3),round(test_error,3))
print(df.kg.isna().sum(),model.named_steps["median"].statistics_.tolist())""",
         release="""from tempfile import mkdtemp
output = Path(mkdtemp(prefix="packing-release-",dir="."))
labeled = df.loc[df.minutes.notna(),["job",*fields,"minutes"]].copy()
labeled["role"] = role.loc[labeled.index]
queue = df.loc[role=="open",["job",*fields]].copy()
queue["forecast"] = model.predict(queue[fields]).round(2)
labeled.to_csv(output/"development-and-test.csv",index=False)
queue.to_csv(output/"open-jobs.csv",index=False)
quality = df.isna().sum().rename("missing")
scores = pd.DataFrame({"method":["median validation","model validation","frozen test"],
                       "mae_minutes":[constant_error,model_error,test_error]})
with pd.ExcelWriter(output/"packing-review.xlsx",engine="openpyxl") as writer:
    quality.to_excel(writer,sheet_name="Quality")
    scores.to_excel(writer,sheet_name="Evaluation",index=False)
    queue.to_excel(writer,sheet_name="Operations",index=False)
a = pd.read_csv(output/"development-and-test.csv")
b = pd.read_csv(output/"open-jobs.csv")
assert set(a.job).isdisjoint(b.job) and set(a.job).union(b.job)==set(df.job)
pd.testing.assert_frame_equal(a,labeled.reset_index(drop=True))
pd.testing.assert_frame_equal(b,queue.reset_index(drop=True))
pd.testing.assert_frame_equal(pd.read_excel(output/"packing-review.xlsx",sheet_name="Evaluation"),scores)
print(output,"Release checks passed")""",
         output="75 15 15 15\n3.867 0.965 0.932\n8 [4.0, 6.0]",
         explanation="Validate the grain, cutoff and outcome coverage. Keep an explicit role per row. Compare the benchmark and proposed pipeline using only earlier batches and validation. The better validation rule is refitted with the first six batches before a single test. Keep raw gaps in the model input files so the pipeline learns imputation inside each new fit.",
         question="Before seeing the reference, write an intake checklist, data dictionary, quality audit and release criteria. Build the report in your own notebook. Describe why the pending jobs and closed flag require different treatment.",
         decision="The validation MAE drops from 3.867 to 0.965 minutes. The final 15 jobs average 0.932 minutes absolute error, below the four-minute target. Pilot the forecast for the 15 open jobs. Check scanner outages and compare the next completed batch before using the times for guarantees.",
         challenge="Prepare a one-minute supervisor briefing with observed error, workload, one limitation, a named owner and a date for checking realized errors. Design a separate monitoring table for missing weights and delayed outcomes.")
]
