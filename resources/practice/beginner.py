"""Trusted authoring inputs. No learner code is imported."""
from datetime import date, timedelta
from random import Random


def step(question, code, why, function, explanation, pitfall, alternative):
    return dict(question=question, code=code, why=why, function=function,
                explanation=explanation, pitfall=pitfall, alternative=alternative)


def deliveries():
    seed = 5101
    rng = Random(seed)
    rows = []
    for i in range(1, 85):
        desk = rng.choice(["Matina", "Toril", "Buhangin"])
        status = "Pending" if i % 11 == 0 else "Refund" if i % 9 == 0 else "Paid"
        value = rng.randint(3, 18) * 25 * (-1 if status == "Refund" else 1)
        rows.append([f"{i:05}", (date(2026, 6, 1) + timedelta(days=(i-1)//3)).isoformat(),
                     desk, status, value, rng.choice(["Bike", "Van"])])
    return dict(
        id="B01", title="Importing CSV Files", topic="Data preparation", seed=seed,
        minutes=35, lesson="py-raw-copy", prerequisite="Open Jupyter and run a code cell. No Pandas experience is needed.",
        scenario="A Davao delivery cooperative closes its June dispatch ledger. A spreadsheet has stripped zeros from receipt codes. Finance needs a replacement settlement file before paying the three desks.",
        objective="Import a comma-separated file without losing receipt identity. Determine whether posted receipts clear the ₱15,000 payout threshold.",
        description="One row is a ledger event, not a customer. A refund is already signed. Pending collections remain in the source but contribute zero to posted receipts.",
        dictionary=dict(receipt="Text · five digits including leading zeros. Unique event key.",
                        day="Date · local ledger day in YYYY-MM-DD format.", desk="Text · dispatch desk in Davao City.",
                        status="Text · Paid and Refund are posted. Pending awaits confirmation.",
                        amount_php="Whole pesos · signed event value including pending collections.",
                        vehicle="Text · Bike or Van used for the delivery."),
        example="Think of a CSV as a paper register. Commas separate the fields and the first line supplies the column names. Try pd.read_csv('raw_dataset.csv', nrows=2) to inspect two rows. Compare the first code against a text editor. A number loses its leading zeros. In dtype, pair the column name with 'string' to preserve the printed code.",
        rows=rows,
        tasks=[
            step("Read raw_dataset.csv with receipt stored as text. What is the first receipt code, including zeros?",
                 'df = pd.read_csv("raw_dataset.csv", dtype={"receipt": "string"})\nprint(df.iloc[0]["receipt"])',
                 "A receipt is a lookup key. Treating it as a quantity breaks matching to the bank file.",
                 "pd.read_csv with dtype, then iloc",
                 ["Load the file beside the notebook. The dtype dictionary assigns the string type to receipt. Other types are inferred.",
                  "Select row position zero, then its receipt. print displays the literal code."],
                 "Converting an inferred integer to text later does not restore its original width.",
                 "Read all columns as strings and convert the money field separately."),
            step("Check the dimensions. How many events arrived, excluding the header?",
                 'print(df.shape[0])', "Compare record count to the dispatch handover before trusting totals.", "DataFrame.shape",
                 ["shape is the pair (rows, columns). Position zero reports the row count."],
                 "Position one counts fields.", "len(df) also counts records."),
            step("How many distinct receipts are present?", 'print(df["receipt"].nunique())',
                 "A repeated identifier warrants investigation before payment.", "Series.nunique",
                 ["Select receipt and count distinct nonmissing codes. Compare this with the event count."],
                 "count() includes repeated codes.", "Check is_unique and inspect duplicated(keep=False)."),
            step("How many collections are still Pending?", 'print((df["status"] == "Pending").sum())',
                 "Open collections must be tracked separately.", "Series.eq and sum",
                 ["The comparison creates a True or False for each event. Summing counts True as one."],
                 "Status comparisons are case sensitive.", "Use value_counts and read the Pending row."),
            step("What is the signed total of refunds in pesos?",
                 'print(df.loc[df["status"] == "Refund", "amount_php"].sum())',
                 "Refunds lower the settlement even when many deliveries were paid.", "DataFrame.loc",
                 ["The condition before the comma selects refund rows. The column after it provides signed amounts to sum."],
                 "Taking absolute values would reverse their effect.", "Sum by status and read the Refund group."),
            step("Create posted_php. Count Pending as zero and keep all other signs. What is the posted total in pesos?",
                 'df["posted_php"] = df["amount_php"].where(df["status"] != "Pending", 0)\nprint(df["posted_php"].sum())',
                 "Keep the raw amount visible for later settlement review.", "Series.where",
                 ["where keeps the amount when the condition is true and substitutes zero otherwise. Assign the result to a new column.",
                  "Add the posted amounts once across all desks."],
                 "Excluding all negative values would overstate the payout.", "Multiply amount_php by a Boolean eligibility mask."),
            step("How many posted pesos belong to Toril?",
                 'print(df.loc[df["desk"] == "Toril", "posted_php"].sum())',
                 "The desk needs its own payout subtotal.", "DataFrame.loc with a column label",
                 ["Match the desk exactly and sum the new eligibility-adjusted column."],
                 "Summing amount_php may count pending cash.", "Group posted_php by desk."),
            step("Export all original columns plus posted_php to settlement.csv. Reopen it preserving codes. How many columns did you deliver?",
                 'df.to_csv("settlement.csv", index=False)\ncheck = pd.read_csv("settlement.csv", dtype={"receipt":"string"})\nprint(check.shape[1])',
                 "A round trip verifies the file Finance will receive.", "DataFrame.to_csv and pd.read_csv",
                 ["Use a new filename and omit the Pandas row index.", "Read the delivered file using the same receipt rule.", "Position one of shape counts the delivered fields."],
                 "index=True adds a field outside the contract.", "Inspect list(check.columns) and compare the names with the agreed schema.")
        ],
        key="receipt", target="posted_php", export="settlement.csv",
        result=[row + [0 if row[3] == "Pending" else row[4]] for row in rows],
        answers=[rows[0][0], len(rows), len(set(r[0] for r in rows)), sum(r[3]=="Pending" for r in rows),
                 sum(r[4] for r in rows if r[3]=="Refund"), sum(r[4] for r in rows if r[3]!="Pending"),
                 sum(r[4] for r in rows if r[3]!="Pending" and r[2]=="Toril"), 7],
        challenge="If every pending collection clears, how much headroom would there be above or below ₱15,000? Explain why this is a scenario.",
        interpretation="Posted receipts are ₱{5:,} after ₱{4:,} of signed refunds. Compare this to ₱15,000. Keep the {3} pending entries in a separate collection queue.",
        follow="Importing Excel Files", follow_lesson="py-raw-copy"
    )


ACTIVITIES = [deliveries]


def question(prompt, expression, reason, method, explain, warning, alternate):
    return step(prompt, f"print({expression})", reason, method, [explain], warning, alternate)


def assignment(prompt, column, expression, check, reason, method, explain, proof, warning, alternate):
    return step(prompt, f'df["{column}"] = {expression}\nprint({check})', reason, method,
                [explain, proof], warning, alternate)


def file_check(export, key):
    return step(f"Save all rows and the new column in {export}. Reopen it. How many distinct {key} values survived?",
                f'df.to_csv("{export}", index=False)\nsaved = pd.read_csv("{export}", dtype={{"{key}":"string"}})\nprint(saved["{key}"].nunique())',
                "Catch lost records and changed keys before handing the file over.", "to_csv, read_csv and nunique",
                ["Write a new file without the extra row index.", "Read back the key as text to preserve its exact form.",
                 "Count different nonempty keys in the file you just saved."],
                "The count alone cannot detect a replaced key. Also compare the key sets.",
                "Use len(set(saved[key])) when every key is present and key holds the column name.")


def workshops():
    rng = Random(5102)
    rows = []
    for i in range(72):
        booked = rng.randint(8, 22)
        rows.append([f"W{i+1:03}", ["Cebu","Mandaue","Talisay"][i%3], ["AM","PM"][i%2],
                     booked, booked-rng.randrange(6), rng.choice([150,200,250])])
    unused = [row[3]-row[4] for row in rows]
    cost = sum(u*r[-1] for r,u in zip(rows,unused))
    return dict(id="B02",title="Importing Excel Files",seed=5102,minutes=40,topic="Data preparation",
        lesson="py-excel-import",prerequisite="Read a table in Pandas. Install openpyxl from the learner requirements.",
        scenario="A Cebu training provider prepays meals by session. Instructors submit attendance in a workbook. Each empty seat leaves a nonrefundable meal charge.",
        objective="Check the first worksheet and quantify unused meals. Decide if a ₱12,000 reminder trial can break even by eliminating at most half the waste.",
        description="Each event is one completed workshop. Meal prices are per booked participant. All sessions have final attendance.",
        dictionary=dict(session="Unique workshop code",campus="Teaching site",slot="AM or PM session",
                        booked="Meals ordered",attended="People present",meal_php="Pesos per meal"),
        rows=rows, key="session",target="unused",export="meals.csv",
        example="A workbook is a cabinet of named sheets. pd.ExcelFile('raw_dataset.xlsx').sheet_names lists the folders. A worksheet number starts at zero. A name in quotes selects a specific tab.",
        tasks=[
            question("List the workbook tabs. What is the exact name of the first sheet?",'pd.ExcelFile("raw_dataset.xlsx").sheet_names[0]',
                     "A different tab could hold a summary or a previous period.","pd.ExcelFile and sheet_names",
                     "Open the workbook metadata and take the first name in its sheet list.","An index of 1 requests the second tab.","Inspect the tab names in a spreadsheet first."),
            step("Import the first worksheet and count the workshops held in Cebu.",'df = pd.read_excel("raw_dataset.xlsx", sheet_name=0)\nprint(df["campus"].eq("Cebu").sum())',
                 "Confirm the selected sheet includes the expected teaching site.","pd.read_excel",
                 ["Open the first tab using a zero-based position. The first row supplies headers.","Compare each campus to Cebu. Each True adds one."],
                 "sheet_name=None returns a dictionary of sheets.","Read the verified tab by its exact name."),
            question("How many meals were booked across all sites?",'df["booked"].sum()',"This is the volume invoiced.","sum",
                     "Sum the booked field down the column.","Counting sessions understates covers.","Add the three campus booking totals."),
            question("Count impossible sessions where attendance exceeds bookings.",'(df["attended"] > df["booked"]).sum()',
                     "A walk-in would invalidate the simple waste estimate.","A row-wise comparison and sum",
                     "Compare the two fields on the same rows. Count the violations.","Comparing totals can hide individual errors.","Filter the violations with loc and count rows."),
            assignment("Add unused as booked minus attended. How many meals were unused?", "unused",'df["booked"] - df["attended"]','df["unused"].sum()',
                       "Estimate the avoidable volume before assigning a price.","Column subtraction",
                       "Subtract attendance for the same event and retain both source columns.","Sum the unconsumed meals.",
                       "Reversing the subtraction gives negative waste.","Use booked.sub(attended) on the two Series."),
            question("What is the peso cost of unused meals at each session's own rate, summed across sessions?",'(df["unused"] * df["meal_php"]).sum()',
                     "A reminder system can only recover avoidable spending.","Multiply aligned Series",
                     "Multiply each unused count by its local price before summing.","A simple average price ignores the distribution of waste.","Group unused counts by meal price before multiplying."),
            question("If exactly half of this cost could be prevented, how many pesos remain after paying ₱12,000? Give a signed number.",
                     '(df["unused"] * df["meal_php"]).sum() / 2 - 12000',
                     "Test a plausible ceiling before commissioning the pilot.","Scalar division and subtraction",
                     "Halve total recoverable cost then deduct the single trial expense.","Do not halve the expense too.","Compare twice the fee with avoidable spending and halve the gap."),
            file_check("meals.csv","session")],
        answers=["Sheet1",24,sum(r[3] for r in rows),0,sum(unused),cost,cost/2-12000,72],
        result=[r+[u] for r,u in zip(rows,unused)],
        interpretation="Unused meals cost ₱{5:,}. At the proposed ceiling the net benefit is ₱{6:,.2f}. " +
                      ("Test reminders on randomly selected sessions before expanding." if cost>24000 else "Seek a lower fee before testing."),
        challenge="Would the result change if AM attendance improved but PM attendance did not?",follow="Understanding Dataset Structure")


def shipments():
    rng=Random(5103)
    rows=[[f"L{i+1:03}",f"P{i//3+1:03}",["Cacao","Coffee","Mango"][i%3],rng.randrange(2,9),rng.choice([2,4,5])] for i in range(96)]
    weights=[r[3]*r[4] for r in rows]
    return dict(id="B03",title="Understanding Dataset Structure",seed=5103,minutes=35,topic="Exploratory data analysis",
        lesson="py-first-look",prerequisite="Import a CSV and select a column.",
        scenario="A Bukidnon cooperative is dispatching mixed produce. A driver sees 96 lines and requests one pickup per line. Dispatch uses a single pickup for each pallet.",
        objective="Separate the line and pallet counts and decide if a 1,800 kg payload can take the whole shipment in one trip.",
        description="Each pallet holds one line per crop. Every crate on a given line has the same measured weight. The payload allowance already excludes the vehicle.",
        dictionary=dict(line="Unique line ID",pallet="Shared pickup key",crop="Produce variety",crates="Number of crates",kg_each="Measured kg per crate"),
        rows=rows,key="line",target="line_kg",export="dispatch.csv",
        example="A grocery receipt has one header and many purchases. Similarly a pallet code can repeat legitimately. Compare df.shape and df.head(3) to see the difference between dimensions and row content.",
        tasks=[
            step("Read the CSV. How many fields describe each line?",'df = pd.read_csv("raw_dataset.csv")\nprint(df.shape[1])',
                 "Check whether the manifest has enough fields to calculate payload.","read_csv and shape",
                 ["Read one record per line.","Select the second dimension of the table."],"shape[0] reports rows.","Use len(df.columns)."),
            question("Report the number of distinct line keys.",'df["line"].nunique()',"The physical load is distributed across lines.","nunique",
                     "Count different line codes.","A pallet key is shared.","Compare the number of rows to a set of line codes."),
            question("How many pallet pickups are needed?",'df["pallet"].nunique()',"Assign a driver stop once per pallet.","nunique on pallet",
                     "Count each pallet just once.","Grouping by crop would count varieties.","Use the size of the pallet group index."),
            question("What is the maximum number of crop lines on one pallet?",'df.groupby("pallet").size().max()',
                     "Check whether the observed packing structure agrees with the brief.","groupby and size",
                     "Form groups by pallet, count rows in each and take the largest count.","Summing crates would measure a different unit.","Use pallet.value_counts().max()."),
            question("How many crates are on the manifest?",'df["crates"].sum()',"Porters need a crate count.","sum",
                     "Add the quantities from every line.","A line can hold several crates.","Sum pallet subtotals."),
            assignment("Add line_kg as crates times kg_each. What is the full load in kg?","line_kg",'df["crates"] * df["kg_each"]','df["line_kg"].sum()',
                       "Capacity is measured in kilograms.","Aligned Series multiplication","Create the weight of each line.","Sum line weights once.",
                       "Multiplying column totals creates unrelated cross products.","Multiply with Series.mul."),
            question("Give the spare payload in kg as capacity minus load.",'1800 - df["line_kg"].sum()',
                     "A negative value requires replanning.","sum and subtraction","Subtract the observed load from the 1,800 kg allowance.",
                     "Ratios do not report spare kg.","Subtract each pallet subtotal from the starting allowance."),
            file_check("dispatch.csv","line")],
        answers=[5,96,32,3,sum(r[3] for r in rows),sum(weights),1800-sum(weights),96],
        result=[r+[w] for r,w in zip(rows,weights)],interpretation="Book {2} pallet pickups for {5:,} kg. Signed headroom is {6} kg. "+
        ("One trip fits by weight. Verify space before loading." if sum(weights)<=1800 else "Split the route or arrange more capacity."),
        challenge="Identify the three heaviest pallets and propose a loading sequence.",follow="Identifying Data Types")


ACTIVITIES.extend([workshops, shipments])


def meters():
    rng=Random(5104)
    rows=[[f"M{i:03}",f"{(i%9)+1:02}",(date(2026,3,1)+timedelta(days=i%31)).isoformat(),
           rng.randint(65,360),rng.choice([10,12,14]),"Y" if i%7==0 else "N"] for i in range(90)]
    charges=[r[3]*r[4] for r in rows]
    return dict(id="B04",title="Identifying Data Types",seed=5104,minutes=40,topic="Data preparation",
        lesson="py-schema",prerequisite="Use shape and select a Series.",
        scenario="An Iloilo facilities analyst receives a utility allocation file. Site codes look numeric and estimated readings are marked Y or N. Only actual readings can be submitted for final reimbursement.",
        objective="Choose a type for each field and quantify the charges that must wait for a meter check.",
        description="One March meter reading per account. Dates indicate when staff recorded consumption. Site codes must keep two digits. Charges exclude tax.",
        dictionary=dict(meter="Meter identifier",site="Two-digit site code",read_day="ISO calendar date",kwh="Whole kilowatt-hours",
                        rate_php="Pesos per kWh",estimated="Y means estimate, N means actual"),
        rows=rows,key="meter",target="bill_php",export="meters.csv",
        example="A locker number identifies a locker. Adding locker numbers tells us nothing. Read codes as strings even if every character is a digit. For an actual measurement, multiplication must have a meaningful unit.",
        tasks=[
            step("Read the CSV, setting site to string. Report the first site code exactly.",
                 'df = pd.read_csv("raw_dataset.csv", dtype={"site":"string"})\nprint(df["site"].iloc[0])',
                 "One-digit codes may fail a future site lookup.","read_csv with dtype",
                 ["Read site as text and infer the other columns.","Select the first site without stripping zeros."],
                 "Specifying dtype after import may have lost the zero.","Use a text converter at import."),
            question("How many numeric columns did Pandas infer after protecting site?",'df.select_dtypes(include="number").shape[1]',
                     "Only kWh and the tariff are quantities here.","select_dtypes",
                     "Select number columns and count the remaining fields.","The site is a label.","Inspect df.dtypes one field at a time."),
            question("Parse read_day as a calendar date. What month number occurs first?",'pd.to_datetime(df["read_day"], format="%Y-%m-%d").dt.month.iloc[0]',
                     "Check that the dates match the billing period.","pd.to_datetime and dt.month",
                     "Parse year-month-day, extract the month and take the first observation.","A string has no dt accessor.","Pass parse_dates at import."),
            question("How many readings are estimates?",'df["estimated"].eq("Y").sum()',"Estimate flags must be interpreted explicitly.","eq and sum",
                     "Compare with Y to form a Boolean mask. Sum the True values.","astype(bool) treats both Y and N as True.","Map Y and N to True and False."),
            assignment("Compute bill_php as kwh times rate_php for every meter. Give the full total in pesos.","bill_php",'df["kwh"] * df["rate_php"]','df["bill_php"].sum()',
                       "A charge needs two numeric inputs.","Series multiplication","Multiply aligned quantities and unit prices.","Sum billed and provisional amounts together.",
                       "A text tariff may repeat characters when multiplied.","Use Series.mul after confirming numeric types."),
            question("How many pesos need verification because readings are estimated?",'df.loc[df["estimated"] == "Y", "bill_php"].sum()',
                     "Isolate exposure before submitting the claim.","loc on the estimate mask","Filter to Y and add the corresponding charge values.",
                     "A count of estimates has no currency unit.","Sum charges grouped by estimate status."),
            question("What total in pesos is ready for final reimbursement?",'df.loc[df["estimated"] == "N", "bill_php"].sum()',
                     "Separate supported reimbursement from exposure.","loc on the actual readings","Select N and sum bill_php.",
                     "The full amount includes estimates.","Subtract the estimate total from all charges."),
            file_check("meters.csv","meter")],
        answers=["01",2,3,13,sum(charges),sum(charges[::7]),sum(charges)-sum(charges[::7]),90],
        result=[r+[w] for r,w in zip(rows,charges)],interpretation="Release ₱{6:,} for reimbursement. Verify the {3} estimates representing ₱{5:,} before adding them to the claim.",
        challenge="Rank sites by provisional pesos and explain why the largest site may have a low estimate rate.",follow="Exploring Customer Information")


def shoppers():
    rng=Random(5105)
    rows=[]
    for i in range(120):
        orders=rng.randint(0,8)
        rows.append([f"A{i+1:04}",rng.choice(["Digos","Mati","Panabo"]),rng.choice(["Store","Web"]),
                     orders,orders*rng.randint(125,450),rng.choice(["Yes","No","Unknown"])])
    flags=[int(r[3]>=2 and r[5]=="Yes") for r in rows]
    reach=sum(flags)
    return dict(id="B05",title="Exploring Customer Information",seed=5105,minutes=45,topic="Exploratory data analysis",
        lesson="py-frequencies",prerequisite="Select fields and count values using Boolean conditions.",
        scenario="A Mindanao coffee roaster plans a tasting for returning buyers. Only customers who opted in and placed at least two orders may receive invitations. There are 25 seats.",
        objective="Build a defensible invitation pool and assess whether a waitlist is needed if every invitee accepts.",
        description="One pseudonymous account per row over the same 90 days. A zero means no purchases during that window. Unknown permission is unresolved.",
        dictionary=dict(account="Unique account",city="Service city",channel="Signup channel",orders="Orders in 90 days",
                        spend_php="Net paid pesos in 90 days",permission="Yes, No or Unknown for tasting invitations"),
        rows=rows,key="account",target="eligible",export="tasting.csv",
        example="An invitation requires both a repeat purchase and permission. Build two checklists separately. In Pandas use & between parenthesized comparisons to keep people on both lists.",
        tasks=[
            step("Import the account register. How many distinct customers appear?",'df = pd.read_csv("raw_dataset.csv")\nprint(df["account"].nunique())',
                 "Use customers as the denominator for invitation coverage.","read_csv and nunique",
                 ["Load all account records.","Count different account keys."],"Counting orders changes the population.","Inspect the length of the set of account codes."),
            question("How many customers registered online through Web?",'df["channel"].eq("Web").sum()',
                     "Signup channel describes acquisition.","eq","Count exact Web matches.","Signup channel is not permission.","Use channel frequencies."),
            question("How many accounts had no orders?",'df["orders"].eq(0).sum()',
                     "A registered account need not be a buyer.","eq(0)","Count the actual zeros in the order field.","A missing count and zero are different.","Read the zero row from value_counts."),
            question("How many buyers had at least two orders, regardless of permission?",'df["orders"].ge(2).sum()',
                     "Establish the behavior threshold independently of contact eligibility.","ge","Include both exactly two and larger values.",
                     "Using > excludes two-order buyers.","Filter orders >= 2 and count matching rows."),
            question("How many repeat buyers have Unknown permission?",'((df["orders"] >= 2) & (df["permission"] == "Unknown")).sum()',
                     "Unresolved consent is a separate follow-up group.","Boolean intersection","Count rows satisfying both conditions.",
                     "A nonempty string can still be Unknown.","Cross-tabulate permission against the repeat flag."),
            assignment("Add eligible as 1 for opted-in repeat buyers and 0 otherwise. Report the eligible count.","eligible",
                       '((df["orders"] >= 2) & (df["permission"] == "Yes")).astype(int)','df["eligible"].sum()',
                       "Apply the business rule to the complete register.","Boolean masks and astype",
                       "Convert the joint condition into zeros and ones.","Add the ones for the invitation count.",
                       "An OR condition would include people who did not opt in.","Select repeat buyers then check permission."),
            question("If everyone eligible accepts, how many people would need a waitlist beyond 25 seats?",'max(0, df["eligible"].sum() - 25)',
                     "Do not promise more seats than the venue holds.","max","Subtract capacity and use zero as a floor.",
                     "This is a capacity scenario, not a forecast of acceptance.","Count eligible records beyond the first 25."),
            file_check("tasting.csv","account")],
        answers=[len(rows),sum(r[2]=="Web" for r in rows),sum(r[3]==0 for r in rows),sum(r[3]>=2 for r in rows),
                 sum(r[3]>=2 and r[5]=="Unknown" for r in rows),reach,max(0,reach-25),120],
        result=[r+[flag] for r,flag in zip(rows,flags)],
        interpretation="Only {5} customers meet both rules. Plan for up to {6} waitlisted guests if all accept. Keep {4} repeat buyers with unknown permission out of the mailing list.",
        challenge="Compare eligibility rates across cities. Describe what the data cannot tell you about actual attendance.",follow="Selecting Rows and Columns")


ACTIVITIES.extend([meters, shoppers])


def intake(prompt, expression, purpose, note, warning, option):
    return step(prompt,'df = pd.read_csv("raw_dataset.csv")\nprint('+expression+')',
                purpose, "read_csv and column selection",["Load all fields from the original extract.",note],warning,option)


def routes():
    rng=Random(5106)
    rows=[[f"T{i:03}",rng.choice(["Red","Blue","Green"]),rng.choice(["Outbound","Inbound"]),
           rng.randint(8,28),rng.choice(["Local","Express"]),f"Badge-{i%14:02}"] for i in range(110)]
    selected=[[r[0],r[3],r[4]] for r in rows if r[1]=="Blue" and r[2]=="Inbound"]
    total=sum(r[1] for r in selected)
    return dict(id="B06",title="Selecting Rows and Columns",seed=5106,minutes=40,topic="Data preparation",
        lesson="py-labels",prerequisite="Read a CSV, compare strings and use a row filter.",
        scenario="A Baguio shuttle coordinator requests only Blue inbound trips for a seat audit. The council needs trip, riders and service. Staff identifiers must stay internal.",
        objective="Create a three-field extract and establish whether a proposed 20-seat vehicle can cover every observed trip.",
        description="One row per departure. Riders are counted at the busiest point of the trip. Driver codes are fictional.",
        dictionary=dict(trip="Departure key",route="Line color",direction="Travel direction",riders="Peak on board",service="Fare class",badge="Internal operator code"),
        rows=rows,key="trip",target="riders",export="blue.csv",output_columns=["trip","riders","service"],strict=True,
        example="Selecting rows chooses which trips belong. Selecting columns chooses which facts may leave the office. Try df.loc[df['route']=='Red', ['trip','service']] on a different line first.",
        tasks=[
            intake("Read the ledger. How many source fields are present?","len(df.columns)","Review the scope of the raw extract.","Count the column labels.","The number of rows measures departures.","Inspect shape[1]."),
            question("How many Blue departures are there in both directions?",'df["route"].eq("Blue").sum()',"Check the route before refining direction.","eq","Count exact matches to Blue.","Line color does not imply direction.","Use route frequencies."),
            question("Which field identifies staff? Enter the exact column name.",'df.columns[-1]',"Avoid disclosing staff details.","columns","Read the final field label and confirm it in the dictionary.","Do not rely on position in a revised delivery.","Read the dictionary without printing staff IDs."),
            step("Keep Blue inbound trips and only trip, riders, service. How many rows remain?",
                 'match = (df.route == "Blue") & (df.direction == "Inbound")\ndf = df.loc[match, ["trip","riders","service"]].copy()\nprint(len(df))',
                 "Enforce both eligibility and the release contract.","loc with a Boolean mask",
                 ["Build one joint mask.","Select the allowed names and copy the result.","Count the eligible departures."],
                 "An OR would admit other routes.","Apply two filters before projecting the same fields."),
            question("What is the sum of peak rider counts for these departures?",'df.riders.sum()',"Describe observed use without claiming unique travelers.","sum","Sum the rider column.","People can appear on several trips.","Sum the two service totals."),
            question("What is the maximum occupied seat count?",'df.riders.max()',"A replacement must handle peaks.","max","Return the largest observed count.","An average can conceal crowding.","Sort riders descending and take the first row."),
            question("How many selected trips exceed 20 seats?",'(df.riders > 20).sum()',"Quantify the exceptions.","gt","Count values strictly above 20.","Exactly 20 fits.","Subtract counts at or below capacity from total trips."),
            file_check("blue.csv","trip")],
        answers=[6,sum(r[1]=="Blue" for r in rows),"badge",len(selected),total,max(r[1] for r in selected),sum(r[1]>20 for r in selected),len(selected)],
        result=selected,interpretation="{6} of {3} departures exceed 20 seats. Keep larger vehicles on those runs and request departure times before assigning smaller units.",
        challenge="Compare overflow frequency by service without adding badge to the release.",follow="Filtering Sales Transactions")


def pharmacy():
    rng=Random(5107)
    rows=[[f"V{i:03}",rng.choice(["Walk-in","Delivery"]),rng.randrange(2,19)*100,
           rng.choice(["Paid","Paid","Pending","Void"]),rng.choice(["North","East"])] for i in range(100)]
    eligible=[r for r in rows if r[1]=="Delivery" and r[2]>=1000 and r[3]=="Paid"]
    return dict(id="B07",title="Filtering Sales Transactions",seed=5107,minutes=35,topic="Data transformation",
        lesson="py-filtering",prerequisite="Make a Boolean mask with multiple conditions.",
        scenario="A Davao home supply chain promises a ₱70 voucher on each paid delivery of at least ₱1,000. Finance set aside ₱1,500.",
        objective="Produce the eligible transaction list and determine whether the voucher fund covers the commitment.",
        description="Each event is one receipt. Amounts are before vouchers. Pending collections may later qualify.",
        dictionary=dict(receipt="Receipt code",channel="Delivery or Walk-in",gross_php="Receipt value in pesos",status="Payment state",zone="Sales territory"),
        rows=rows,key="receipt",target="gross_php",export="vouchers.csv",output_columns=["receipt","channel","gross_php","status","zone"],
        example="Think of three gates. A receipt has to pass all of them. Series.ge(1000) includes exactly ₱1,000. Test the boundary before combining conditions.",
        tasks=[
            intake("How many receipts are paid across both channels?",'df.status.eq("Paid").sum()',"Establish the paid population.","Count exact Paid statuses.","A pending receipt is not yet paid.","Use value_counts on status."),
            question("Count paid deliveries before the spending test.",'((df.status=="Paid") & (df.channel=="Delivery")).sum()',"Track the effect of each gate.","Boolean AND","Require both conditions.","Use & for Series, not Python and.","Filter channel first and then status."),
            question("How many paid deliveries are exactly at the ₱1,000 threshold?",'((df.status=="Paid") & (df.channel=="Delivery") & (df.gross_php==1000)).sum()',"A strict comparison would omit these customers.","eq","Count the intersection with exact equality.","Check before dropping the boundary.","Inspect the frequency of 1000 within paid deliveries."),
            question("Count pending deliveries worth at least ₱1,000.",'((df.status=="Pending") & (df.channel=="Delivery") & (df.gross_php>=1000)).sum()',"Estimate possible future liability.","ge","Keep only uncertain payments meeting the other conditions.","Void receipts cannot qualify.","Query the three conditions as one expression."),
            step("Retain paid deliveries of at least ₱1,000 with all source columns. How many vouchers are due?",
                 'df = df.loc[(df.status=="Paid") & (df.channel=="Delivery") & (df.gross_php>=1000)].copy()\nprint(len(df))',
                 "Pay only eligible transactions.","loc","Select records passing all three tests.|Count the filtered receipts.".split("|"),
                 "Do not compare strings to the numeric threshold.","Use query with fixed field names."),
            question("What total purchase value in pesos qualified?",'df.gross_php.sum()',"Measure sales touched by the offer.","sum","Sum only the retained gross amounts.","This is not the voucher liability.","Sum eligible amounts by zone then combine."),
            question("What signed amount in pesos remains after funding all due vouchers?",'1500 - 70 * len(df)',"Check whether reserves are adequate.","len and multiplication","Deduct one ₱70 voucher per qualifying receipt.","The benefit is fixed, not a percentage.","Calculate the commitment first."),
            file_check("vouchers.csv","receipt")],
        answers=[sum(r[3]=="Paid" for r in rows),sum(r[3]=="Paid" and r[1]=="Delivery" for r in rows),sum(r[2]==1000 for r in eligible),
                 sum(r[3]=="Pending" and r[1]=="Delivery" and r[2]>=1000 for r in rows),len(eligible),sum(r[2] for r in eligible),1500-70*len(eligible),len(eligible)],
        result=eligible,interpretation="Reserve ₱70 for each of {4} paid deliveries. Remaining budget is ₱{6:,}. Keep {3} pending deliveries on a separate watchlist.",
        challenge="Test the voucher reserve if all pending candidates pay.",follow="Sorting Product Records")


def shelves():
    rng=Random(5108)
    rows=[[f"S{i:03}",rng.choice(["Paint","Paper","Tools"]),rng.randrange(0,9),rng.randrange(1,15)] for i in range(90)]
    ordered=sorted(rows,key=lambda r:(r[2],-r[3],r[0]))
    return dict(id="B08",title="Sorting Product Records",seed=5108,minutes=35,topic="Data transformation",
        lesson="py-ordering",prerequisite="Read an inventory table and use positional indexing.",
        scenario="A Tagum school supply shop can inspect only ten items before opening. Prioritize the fewest units on hand, then the highest weekly sales, then SKU alphabetically.",
        objective="Create a reproducible restock queue. Decide if ten inspections cover all stockouts.",
        description="One row per SKU. Weekly sales describe last week. Stock is measured this morning.",
        dictionary=dict(sku="Unique product code",department="Shelf family",stock="Units on hand",sold="Units sold last week"),
        rows=rows,key="sku",target="stock",export="queue.csv",output_columns=["sku","department","stock","sold"],ordered=True,
        example="A queue needs a tie rule. sort_values(['stock','sku'], ascending=[True,True]) prioritizes low stock then code. Where would a demand tie breaker belong?",
        tasks=[
            intake("What is the smallest on-hand balance?",'df.stock.min()',"Identify the most urgent stock level.","Return the smallest inventory count.","The first file row need not be urgent.","Inspect the smallest sorted value."),
            question("How many products have no units left?",'df.stock.eq(0).sum()',"Count the stockout workload.","eq","Count the rows with zero balance.","Zero is a meaningful observation.","Use the stock frequency table."),
            question("How many different stock levels appear?",'df.stock.nunique()',"Few levels imply many ties.","nunique","Count distinct balances.","Counting rows does not count values.","Use a set of stock values."),
            step("Sort the entire table by the agreed three keys. Which SKU leads the queue?",
                 'df = df.sort_values(["stock","sold","sku"],ascending=[True,False,True])\nprint(df.sku.iloc[0])',
                 "Make tie handling deterministic.","sort_values and iloc",
                 ["Sort low stock first, high sales next and SKU ascending last.","Take the first SKU by position."],
                 "loc[0] may point to the old first row.","Use a composite sort key with negative sales."),
            question("How many units did the first SKU sell last week?",'df.sold.iloc[0]',"Check the priority explanation.","iloc","Read sales at the new first position.","Maximum sales overall can belong to a stocked item.","Read the first row with head."),
            question("Which SKU takes the tenth inspection slot?",'df.sku.iloc[9]',"Set a reproducible cutoff.","iloc","Position nine is the tenth record.","Position ten selects the eleventh.","Take the last SKU in head(10)."),
            question("How many stockouts fall outside the first ten inspections?",'df.iloc[10:].stock.eq(0).sum()',"Estimate unmet work.","iloc slice","Skip ten rows then count zeros.","Do not remove ten from the source.","Count stockouts in the unselected queue."),
            file_check("queue.csv","sku")],
        answers=[min(r[2] for r in rows),sum(r[2]==0 for r in rows),len(set(r[2] for r in rows)),ordered[0][0],ordered[0][3],ordered[9][0],sum(r[2]==0 for r in ordered[10:]),90],
        result=ordered,interpretation="Start with {3} and end this round at {5}. {6} stockouts remain outside the inspection list. Check supplier lead times before placing orders.",
        challenge="Compare the first ten if recent sales take priority over stock.",follow="Renaming Columns")


ACTIVITIES.extend([routes, pharmacy, shelves])


def reservations():
    rng=Random(5109)
    rows=[[f"H{i:03}",rng.choice(["Bohol","Panglao"]),rng.choice(["Direct","Agent"]),
           rng.randrange(1,6),rng.choice([1650,1850,2450])] for i in range(78)]
    return dict(id="B09",title="Renaming Columns",seed=5109,minutes=35,topic="Data transformation",
        lesson="py-edit-table",prerequisite="Read column names and select a field by its label.",
        scenario="A resort receives a legacy reservation file. Its dashboard rejects headers with spaces and assumes every rate is the total booking value. Repair the schema before reporting.",
        objective="Rename the fields to the exact reporting contract and distinguish booked nights from booking value.",
        description="One confirmed reservation per row. The legacy field Amt is the rate for one night. Rates exclude extras and are fixed throughout the stay.",
        dictionary={"Res #":"Reservation identifier","Property":"Property label","From":"Booking source","Qty":"Room nights","Amt":"Rate per night in PHP"},
        rows=rows,key="reservation_id",target="nightly_php",export="reservations.csv",
        output_columns=["reservation_id","property","channel","nights","nightly_php"],strict=True,
        example="Renaming changes the label on a box. The contents should stay the same. df.rename(columns={'Qty':'nights'}) returns a new table. Without assigning that result your old header remains.",
        tasks=[
            intake("Read the CSV. What is the exact original header of the nightly rate?",'df.columns[-1]',"Confirm meaning from the dictionary before mapping.","Read the last field label in this delivery.","The rate is not a booking total.","Inspect list(df.columns)."),
            question("How many original headers contain a space?",'df.columns.str.contains(" ").sum()',"Identify names that violate the import contract.","str.contains","Test each header for a literal space and count matches.","Check the header, not the cell values.","Use a comprehension over df.columns."),
            question("What is the original Qty total?",'df["Qty"].sum()',"Establish a room-night control before changing names.","sum","Add booked nights across all rows.","Counting reservations misses longer stays.","Use the sum of grouped Qty values."),
            step("Rename Res # to reservation_id, Property to property, From to channel, Qty to nights and Amt to nightly_php. How many distinct headers remain?",
                 'names = {"Res #":"reservation_id","Property":"property","From":"channel","Qty":"nights","Amt":"nightly_php"}\ndf = df.rename(columns=names, errors="raise")\nprint(df.columns.nunique())',
                 "Use stable, unambiguous names for the reporting contract.","rename with columns and errors",
                 ["Map existing headers to requested names.","Assign the returned table. A missing source label raises an error.","Count distinct labels to catch name collisions."],
                 "Reversing the mapping targets fields that do not exist.","Set the entire column list after checking the original field order."),
            question("After the rename, what is the difference between the new nights total and your original Qty total?",'df.nights.sum() - pd.read_csv("raw_dataset.csv")["Qty"].sum()',
                     "A rename must not change booked volume.","sum and subtraction","Compare the new measure to the untouched input.","A zero difference alone cannot verify each booking.","Compare nights by reservation ID."),
            question("How many nights came from Direct reservations?",'df.loc[df.channel=="Direct","nights"].sum()',
                     "The owner needs the volume sold without agents.","loc","Filter on channel and sum nights.","Counting rows would give bookings.","Group nights by channel."),
            question("What is full booking value in pesos before extras?",'(df.nights * df.nightly_php).sum()',
                     "Apply each rate to its actual stay length.","Series multiplication","Multiply per reservation, then sum all stays.","Adding nightly rates treats each stay as one night.","Group nights by rate, then weight by price."),
            file_check("reservations.csv","reservation_id")],
        answers=["Amt",1,sum(r[3] for r in rows),5,0,sum(r[3] for r in rows if r[2]=="Direct"),sum(r[3]*r[4] for r in rows),78],
        result=rows,interpretation="The mapping preserves {2} room nights with {5} sold directly. Use ₱{6:,} as the booked value before extras. Actual receipts require payment evidence.",
        challenge="Quantify the understatement caused by adding nightly rates without weighting by nights.",follow="Adding and Removing Columns")


def batches():
    rng=Random(5110)
    rows=[]
    for i in range(64):
        start=rng.randrange(75,140)
        rows.append([f"F{i:03}",rng.choice(["Guava","Mango","Pineapple"]),start,rng.randrange(1,10),f"line-{i%3+1}",i+101])
    output=[r[:4]+[r[2]-r[3]] for r in rows]
    return dict(id="B10",title="Adding and Removing Columns",seed=5110,minutes=40,topic="Data transformation",
        lesson="py-edit-table",prerequisite="Use a named column in an arithmetic expression.",
        scenario="A General Santos fruit processor must allocate saleable jars to a 6,300-jar order. The buyer needs the production bridge without the internal machine label or upload index.",
        objective="Derive the available quantity, remove internal fields from the export and assess whether the order can ship.",
        description="One quality-tested production batch per row. Units held for inspection cannot ship yet.",
        dictionary=dict(batch="Batch key",fruit="Flavour",packed="Jars sealed",hold="Jars awaiting clearance",machine="Internal equipment label",upload_row="Internal import position"),
        rows=rows,key="batch",target="available",export="release.csv",output_columns=["batch","fruit","packed","hold","available"],strict=True,
        example="Keep the arrival file unchanged. On a copy, df['review'] = df['hold'] > 0 adds a flag. df.drop(columns=['review']) returns a table without it. Neither step needs to overwrite the CSV.",
        tasks=[
            intake("How many jars were originally packed?",'df.packed.sum()',"Create the starting reconciliation total.","Add packed jars across all batches.","The upload row number is not a quantity.","Sum the fruit subtotals."),
            question("How many batches have hold greater than packed?",'(df.hold > df.packed).sum()',"A negative release volume would require investigation.","Boolean comparison","Check the constraint within each batch.","Checking only grand totals can miss violations.","Calculate the minimum packed-minus-hold difference."),
            question("How many jars are still awaiting inspection?",'df.hold.sum()',"Separate the unavailable inventory.","sum","Add all held quantities.","Held stock has not been confirmed as waste.","Sum by flavour first."),
            assignment("Create available as packed minus hold. What is the total available count?","available",'df.packed - df.hold','df.available.sum()',
                       "Count only cleared jars.","Series subtraction","Deduct held jars from the same batch.","Sum available jars across batches.",
                       "Dropping any batch with a hold would remove its cleared portion too.","Use packed.sub(hold) on Series."),
            question("How many jars over or under the order are available? Use available minus 6,300.",'df.available.sum() - 6300',
                     "A signed gap identifies the direction of the decision.","sum","Deduct the order quantity from confirmed supply.","Reversing the subtraction flips the interpretation.","Compare confirmed supply with the order in a one-row reconciliation."),
            step("Remove machine and upload_row from the working export. How many fields remain?",
                 'df = df.drop(columns=["machine","upload_row"])\nprint(df.shape[1])',
                 "Exclude internal labels while retaining the quantity bridge.","drop with columns",
                 ["Remove exactly the internal fields from the working table.","Count the retained fields."],
                 "Omitting columns can target rows instead.","Select only approved columns by name."),
            question("How many release rows fail packed = available + hold?",'(df.packed != df.available + df.hold).sum()',
                     "Check the release arithmetic even after projection.","Row comparison","Count rows whose parts fail to reconcile.","Equal grand totals can hide offsets.","Check residuals by batch."),
            file_check("release.csv","batch")],
        answers=[sum(r[2] for r in rows),0,sum(r[3] for r in rows),sum(r[4] for r in output),sum(r[4] for r in output)-6300,5,0,64],
        result=output,interpretation="The release contains {3:,} saleable jars. The signed gap is {4:,} jars. "+
        ("Confirm dispatch after checking the required flavour mix." if sum(r[4] for r in output)>=6300 else "Arrange another batch before promising full dispatch."),
        challenge="Can a customer requiring at least 2,100 jars of each flavour be served?",follow="Calculating Total Revenue")


ACTIVITIES.extend([reservations, batches])
