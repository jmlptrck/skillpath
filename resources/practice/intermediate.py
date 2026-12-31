"""Intermediate investigations with independent source-side controls."""
from random import Random
from statistics import median
from beginner import step, question as q, assignment as derive, intake, file_check


def case(number, title, scenario, objective, description, fields, rows, result, columns,
         tasks, answers, issues, interpretation, decision, challenge, follow, *,
         topic="Data cleaning", lesson="validate-clean", target=None, minutes=75):
    key = columns[0]
    export = f"review-{number:02}.csv"
    assert len(tasks)==len(answers)==14
    assert len({r[0] for r in result})==len(result)
    assert len({i["issue"] for i in issues})>=2
    return dict(id=f"I{number:02}", title=title, topic=topic, seed=5200+number,
                minutes=minutes, lesson="py-"+lesson,
                prerequisite="Complete beginner CSV import, filtering, cleaning and export. Use a fresh working directory.",
                scenario=scenario,objective=objective,description=description,
                dictionary=fields,rows=rows,key=key,target=target or columns[-1],export=export,
                output_columns=columns,strict=True,result=result,
                tasks=tasks+[file_check(export,key)],answers=answers+[len(result)],
                example="Keep the source intact. Reconcile every excluded row to an approved rule and report any unresolved values. Export exactly these fields: "+", ".join(columns)+".",
                decision_prompt=decision+" Export "+export+" with only "+", ".join(columns)+".",
                issues=issues,interpretation=interpretation,challenge=challenge,follow=follow)


def customers():
    rng=Random(5201)
    rows=[]
    result=[]
    issues=[]
    for i in range(600):
        city=rng.choice(["Davao City","Digos","Tagum"])
        raw_city=city if i%7 else " "+city.upper()+" "
        status=rng.choice(["Yes","No","Yes"])
        consent="" if i%13==0 else status
        orders=rng.randint(0,12)
        paid=orders*rng.randint(120,640)
        active=int(orders>=3 and consent=="Yes")
        key=f"C{i:05}"
        rows.append([f"U{i:04}",key,raw_city,consent,orders,paid,"Original"])
        result.append([key,city,consent or "Unknown",orders,paid,active])
        if raw_city!=city:
            issues.append(dict(row=i,issue="City alias",action="Trim and standardize approved spelling"))
        if not consent:
            issues.append(dict(row=i,issue="Missing consent",action="Preserve as Unknown and exclude from contact"))
    for index in rng.sample(range(600),12):
        issues.append(dict(row=len(rows),issue="Confirmed retransmission",original=index))
        rows.append([f"U{len(rows):04}",*rows[index][1:-1],"Replay"])
    eligible=[r for r in result if r[-1]]
    total=sum(r[4] for r in result)
    value=sum(r[4] for r in eligible)
    return case(1,"Cleaning E-Commerce Customer Records",
        "A Davao online grocer is selecting households for delivery vouchers. The CRM team retransmitted one batch. A mailing vendor proposes contacting every frequent shopper.",
        "Reconcile the customer register and quantify the difference between frequent customers and those approved for contact.",
        "Each upload line represents an account snapshot over the same quarter. The owner confirmed Replay rows are retransmissions only when all five account facts match an Original. City labels are Davao City, Digos and Tagum. Only Yes permits contact. Blank means Unknown. A frequent shopper placed at least three orders.",
        dict(upload="Upload line identifier",customer="Stable account key",city="Delivery city",consent="Marketing permission or blank",
             orders="Quarterly order count",net_php="Quarterly spend in whole PHP",source="Original or Replay from the upload log"),
        rows,result,["customer","city","consent","orders","net_php","eligible"],[
            intake("How many lines arrived before reconciliation?","len(df)","Separate import traffic from account count.","Count every received record.","The header is already excluded.","Use shape."),
            q("How many distinct customer codes arrived?",'df.customer.nunique()',"Test the proposed account grain.","nunique","Count distinct keys.","The upload ID is a line key.","Count customer groups."),
            q("How many rows belong to repeated customer codes?",'df.customer.duplicated(keep=False).sum()',"Inspect originals alongside potential copies.","duplicated","Flag all members of each repeated key.","The default omits the first record.","Use group sizes."),
            q("How many Original rows repeat a customer after its first appearance?",'df.loc[df.source=="Original","customer"].duplicated().sum()',"Check uniqueness of the trusted side.","loc and duplicated","Count additional original records per customer.","A source flag alone cannot establish uniqueness.","Compare count to nunique on originals."),
            step("How many Replay records match an Original on all five account fields?",
                 'facts = ["customer","city","consent","orders","net_php"]\nreplays = df[df.source=="Replay"]\nmatched = replays.merge(df[df.source=="Original"],on=facts,validate="many_to_one")\nprint(len(matched))',
                 "Confirm data equivalence in addition to the source log.","merge with validate",
                 ["Identify the business facts.","Separate transmissions labeled as repeats.","Match exactly. Pandas also matches two blank consent fields here. The nonblank customer key is essential.","Count confirmed matches."],
                 "Never match on a blank consent field alone.","Compare all facts after aligning by verified customer key."),
            q("What excess net spend in PHP comes from those replays?",'matched.net_php.sum()',"Quantify the potential overstatement.","sum","Total only confirmed copies.","Do not subtract the originals too.","Subtract original spend from raw spend after validation."),
            step("After checking all replays, retain the originals. How many distinct raw city strings remain?",
                 'assert len(matched)==len(replays)\ndf = df.loc[df.source=="Original"].copy()\nprint(df.city.nunique())',
                 "Do not let retransmission frequency influence profiling.","loc and copy",
                 ["Stop if the evidence is incomplete.","Preserve one original per account.","Count exact city strings."],
                 "Do not rely on upload order for the survivor.","Exclude the matched upload IDs only."),
            step("Standardize the approved city aliases. How many customers belong to Davao City?",
                 'df["city"] = df.city.str.strip().str.title()\nprint(df.city.eq("Davao City").sum())',
                 "Define a consistent city rollup.","str.strip and str.title",
                 ["Normalize confirmed aliases.","Count the canonical Davao City label."],
                 "Do not collapse unrecognized towns into Davao City.","Use an explicit alias lookup."),
            q("How many unique accounts have no recorded permission?",'df.consent.isna().sum()',"Distinguish missing evidence from refusal.","isna","Count blanks after replay correction.","Do not impute a Yes.","Subtract nonempty permissions from account count."),
            step("Mark missing consent as Unknown. How many shoppers meet the order threshold before applying permission?",
                 'df["consent"] = df.consent.fillna("Unknown")\nprint(df.orders.ge(3).sum())',
                 "Measure the behavioral pool independently of authorization.","fillna and ge",
                 ["Label only the unrecorded permissions.","Count accounts with three or more orders."],
                 "An Unknown status cannot authorize outreach.","Group by whether orders reach three."),
            derive("Create eligible as 1 for frequent shoppers with Yes and 0 otherwise. How many can receive a voucher?",
                   "eligible",'(df.orders.ge(3) & df.consent.eq("Yes")).astype(int)','df.eligible.sum()',
                   "Apply both rules.","Boolean masks","Require both frequency and evidence of consent.","Count eligible accounts.",
                   "An OR condition could include people who declined.","Select frequent accounts and then retain Yes."),
            q("How many frequent shoppers must be excluded from outreach?",'((df.orders>=3) & (df.eligible==0)).sum()',"Measure the change from the vendor proposal.","Boolean intersection","Count frequent but ineligible accounts.","Do not include low-frequency shoppers.","Subtract eligible from frequent."),
            q("How much historical net spend in pesos belongs to the eligible pool?",'df.loc[df.eligible==1,"net_php"].sum()',"Measure historical scale.","loc","Sum eligible accounts once.","Historical spend is not incremental revenue.","Sum weighted by the binary eligibility flag."),
            step("Keep only the approved export fields. What is total net spend in PHP for all retained accounts?",
                 'df = df[["customer","city","consent","orders","net_php","eligible"]]\nprint(df.net_php.sum())',
                 "Retain every account for the internal audit.","Column selection",
                 ["Remove import metadata after reconciliation.","Sum the entire corrected ledger."],
                 "Do not filter the audit file down to contacts.","Reconcile raw spend minus confirmed replay spend.")
        ],[612,600,24,0,12,sum(r[5] for r in rows[600:]),len(set(r[2] for r in rows[:600])),
           sum(r[1]=="Davao City" for r in result),sum(r[2]=="Unknown" for r in result),
           sum(r[3]>=3 for r in result),len(eligible),sum(r[3]>=3 and not r[-1] for r in result),value,total],
        issues,"Exclude {11} frequent accounts under the contact policy. The remaining {10} eligible accounts spent ₱{12:,} historically. Send only approved contacts to the campaign team and measure incremental orders against a holdout.",
        "Should the grocer approve the vendor's proposal? Quantify overstatement, exclusions and the difference between historical spend and campaign impact.",
        "Compare eligible shares by city. Explain why a different mix need not imply a stronger campaign response.",
        "Cleaning Supermarket Transactions",lesson="duplicate-proof")


INTERMEDIATE=[customers]


def tills():
    rng=Random(5202)
    rows=[]
    issues=[]
    result=[]
    for i in range(760):
        key=f"S{i:04}"
        lane=rng.choice(["Lane A","Lane B","Lane C"])
        item,price=rng.choice([("Soap",40),("Rice",65),("Oil",120),("Milk",95)])
        count=rng.randint(1,6)
        event="Return" if i%17==0 else "Void" if i%11==0 else "Sale"
        gross=count*price
        reported=gross+25 if i%29==0 else gross
        if i%29==0:
            issues.append(dict(row=i,issue="Wrong extension",action="Use scanned quantity times verified unit price"))
        currency=f"₱{price}" if i%5==0 else str(price)
        if i%5==0:
            issues.append(dict(row=i,issue="Price as currency string",action="Remove approved peso prefix"))
        posted=gross*{"Return":-1,"Void":0,"Sale":1}[event]
        rows.append([key,lane,item,count,currency,event,reported])
        result.append([key,lane,item,count,price,event,reported,posted])
    corrections=[i for i,r in enumerate(result) if r[3]*r[4]!=r[6]]
    return case(2,"Cleaning Supermarket Transactions",
        "A General Santos supermarket's daily close is high. A replacement till mixed formatted prices with plain numbers and sometimes added ₱25 to the printed extension. Both returns and voids appear as positive print values.",
        "Reconstruct posted sales from scanner facts. Explain the gap between printed extensions and the final signed ledger.",
        "One row is a till event. The scanner quantity, verified unit price and event flag take precedence over the unsigned printed amount. Keep the printed amount unchanged for reconciliation. Voids have no sales effect and returns reverse value.",
        dict(event_id="Till key",lane="Checkout lane",product="Scanned product",units="Positive unit count",price="Verified price in PHP, sometimes prefixed with ₱",
             kind="Sale, Return or Void",printed="Untrusted line extension before sign in whole pesos"),
        rows,result,["event_id","lane","product","units","price","kind","printed","posted_php"],[
            intake("What is the total unsigned printed amount?",'df.printed.sum()',"Rebuild the amount that triggered the investigation.","Sum each ticket line once.","Keep non-sale events in the baseline.","Sum the lane reports."),
            q("How many different event codes appear?",'df.kind.nunique()',"Check the expected event vocabulary.","nunique","Count different event labels.","A distinct count cannot confirm the labels themselves.","Review value_counts."),
            q("How many events are returns?",'df.kind.eq("Return").sum()',"Assess the number of reversals.","eq","Count Return flags.","A positive printed number can be a return.","Group by kind."),
            q("How many zero-impact events should remain in the audit?",'df.kind.eq("Void").sum()',"Retain void documentation.","Boolean mask","Count Void classifications.","Zero impact does not mean a missing record.","Select the void subset and count keys."),
            q("How many verified prices have a peso prefix?",'df.price.str.startswith("₱").sum()',"Locate mixed representations.","str.startswith","Count values starting with the approved currency sign.","Coercing these prices directly could introduce missing values.","Use a literal prefix test on a sample first."),
            step("Convert price into whole pesos. What is the highest price?",
                 'df["price"] = pd.to_numeric(df.price.str.removeprefix("₱"),errors="raise")\nprint(df.price.max())',
                 "Use one measurement type before arithmetic.","to_numeric",
                 ["Remove only the known prefix and require valid digits.","Read the largest parsed value."],
                 "Do not replace failed conversions with zero.","Use a strictly validated integer parser."),
            step("Count mismatches between printed extensions and quantity times verified price.",
                 'base = df.units * df.price\nmismatch = base.ne(df.printed)\nprint(mismatch.sum())',
                 "Separate the arithmetic error from sign rules.","ne",
                 ["Calculate unsigned extensions.","Compare each to its printed counterpart.","Count discrepancies."],
                 "Signing returns before this comparison creates false mismatches.","Compare the absolute difference to a tolerance."),
            q("What is the summed printed excess before accounting for event types?",'(df.printed-base).sum()',"Explain the first correction.","Series subtraction","Subtract corrected extensions from the printed values and sum.","This is not yet the settlement difference.","Sum the differences by lane."),
            q("What unsigned value is tied to voids?",'base[df.kind=="Void"].sum()',"Remove voids from the financial total only.","Boolean selection","Sum recomputed charges on void rows.","The printed value may have a fee error.","Group the recomputed base by kind."),
            q("What unsigned amount is due back to customers?",'base[df.kind=="Return"].sum()',"Size the refund pool.","Boolean selection","Sum recomputed return magnitudes.","Refunds are still unsigned here.","Use base.where with the return condition."),
            derive("Add posted_php using the event rules. What is the net total?","posted_php",'base * df.kind.map({"Sale":1,"Return":-1,"Void":0})','df.posted_php.sum()',
                   "Apply the direction exactly once.","Series.map","Map event types to signed multipliers and apply to the verified extensions.","Sum all signed events.",
                   "Changing a positive return to a negative has twice its magnitude as an effect.","Apply separate masks and verify no unknown events remain."),
            q("What is Lane B's posted value?",'df.loc[df.lane=="Lane B","posted_php"].sum()',"Give the supervisor a lane-level control.","loc","Use the signed ledger for Lane B.","Do not group the printed values.","Read the group subtotal."),
            q("How many negative posted lines are valid?",'df.posted_php.lt(0).sum()',"Check that legitimate credits survived.","lt","Count signed negatives after applying the rules.","Do not remove negatives as errors.","Compare the negative count with the Return count."),
            q("Report printed total minus posted total.",'df.printed.sum()-df.posted_php.sum()',"Close the full reconciliation.","sum","Subtract the signed total from printed extensions.","Only subtracting the arithmetic mismatch omits voids and reversals.","Add extension excess, voids and twice the refund magnitude.")
        ],[sum(r[6] for r in rows),3,sum(r[5]=="Return" for r in rows),sum(r[5]=="Void" for r in rows),
           sum(r[4].startswith("₱") for r in rows),120,len(corrections),25*len(corrections),
           sum(r[3]*r[4] for r in result if r[5]=="Void"),-sum(r[-1] for r in result if r[-1]<0),sum(r[-1] for r in result),
           sum(r[-1] for r in result if r[1]=="Lane B"),sum(r[-1]<0 for r in result),sum(r[6]-r[-1] for r in result)],
        issues,"Post ₱{10:,} and preserve the {12} valid credits. The ₱{13:,} printed excess includes ₱{7:,} in arithmetic errors, ₱{8:,} in voids and twice the ₱{9:,} refund base. Ask the vendor to correct the print routine.",
        "Explain why the difference is larger than the extension errors alone. Recommend one daily till control.",
        "Identify which product has the highest ratio of return value to gross sale value.","Cleaning Employee Attendance",lesson="negative-values")


def attendance():
    rng=Random(5203)
    rows=[]
    result=[]
    issues=[]
    for i in range(630):
        key=f"T{i:04}"
        staff=f"W{i%30+1:03}"
        date=f"2026-04-{i//30+1:02}"
        shift=rng.choice(["Day","Night"])
        start=1320 if shift=="Night" else 480
        duration=rng.choice([420,450,480,510,540])
        if i%47==0:
            duration=1080
            issues.append(dict(row=i,issue="Over 12 hours",action="Refer to supervisor"))
        end=(start+duration)%1440
        if i%19==1:
            end=None
            issues.append(dict(row=i,issue="Missing clock out",action="Do not invent a zero"))
        clock=lambda minute:f"{minute//60:02}:{minute%60:02}"
        formatted=date if i%4 else date[8:]+"/04/2026"
        if i%4==0:
            issues.append(dict(row=i,issue="Day-first date",action="Convert using the source contract"))
        status="Missing" if end is None else "Review" if duration>720 else "Ready"
        row=[key,staff,formatted,shift,clock(start),clock(end) if end is not None else ""]
        rows.append(row)
        result.append([key,staff,date,shift,row[4],row[5],duration if status=="Ready" else "",status])
    duration=[r[6] for r in result if r[-1]=="Ready"]
    return case(3,"Cleaning Employee Attendance",
        "A Bohol hotel exports daily punches. Overnight shifts appear to end before they begin, some entries lack a clock-out, and several durations exceed the supervisor review threshold.",
        "Produce an attendance control file that keeps unresolved shifts visible while reporting only verified elapsed minutes.",
        "One shift per employee per start date. Slash dates mean day/month/year. Clock times are local 24-hour HH:MM. An earlier end crosses midnight once. Above 720 minutes requires Review. An absent end is Missing. Other rows are Ready. Keep elapsed minutes blank for unresolved cases. Do not infer pay.",
        dict(punch="Punch key",worker="Fictional employee ID",day="Date of shift start",shift="Day or Night",start="Clock in",end="Clock out or blank"),
        rows,result,["punch","worker","day","shift","start","end","verified_minutes","status"],[
            intake("How many workers appear?",'df.worker.nunique()',"Check roster size.","Count employee IDs.","Shifts and workers have different grain.","Group by worker."),
            q("How many start dates use slashes?",'df.day.str.contains("/",regex=False).sum()',"Spot the secondary format.","str.contains","Count literal slash separators.","Text sorting will mix date conventions.","Check the third character of each date."),
            step("Convert day to ISO format. How many different start dates remain?",
                 'df["day"] = pd.to_datetime(df.day.str.replace(r"^(\\d{2})/04/2026$",r"2026-04-\\1",regex=True),format="%Y-%m-%d").dt.strftime("%Y-%m-%d")\nprint(df.day.nunique())',
                 "Recover a common reporting calendar.","to_datetime",
                 ["Capture the two leading day digits in April slash dates. Move them after the ISO year and month before parsing both sources.","Count actual calendar days."],
                 "Assuming US date order changes the schedule.","Parse each source format with its own mask."),
            q("How many employee and start-date pairs repeat after the first occurrence?",'df.duplicated(["worker","day"]).sum()',"Verify the shift grain.","duplicated","Compare normalized dates within worker.","Date text differences can hide duplicate days.","Inspect group sizes."),
            q("How many shifts lack an end?",'df.end.isna().sum()',"Identify missing evidence.","isna","Count blank clock-outs.","Do not use midnight for a blank.","Subtract the end count from the shift count."),
            step("How many observed ends are earlier than the corresponding starts?",
                 'start = pd.to_datetime(df.start,format="%H:%M")\nend = pd.to_datetime(df.end,format="%H:%M")\nprint((end<start).sum())',
                 "Identify midnight rollovers.","to_datetime and comparison",
                 ["Parse the start clock against a common anchor.","Parse end clocks on the same anchor. Blanks stay missing.","Count earlier ends."],
                 "Do not treat all earlier ends as bad punches.","Compare times in minutes after midnight."),
            step("After resolving one midnight crossing, what is the longest observed shift in minutes?",
                 'elapsed = (end-start).dt.total_seconds()/60\nelapsed = elapsed.where(elapsed>=0,elapsed+1440)\nprint(int(elapsed.max()))',
                 "Distinguish ordinary nights from unusually long shifts.","Timedelta and where",
                 ["Calculate signed minutes.","Add one day to negative values. Missing durations stay missing.","Inspect the upper endpoint."],
                 "Taking an absolute value changes the overnight length.","Build full timestamps and advance the end date when needed."),
            q("How many durations exceed 720 minutes?",'elapsed.gt(720).sum()',"Size the review queue.","gt","Count observed lengths above the policy ceiling.","Exactly 720 is permitted.","Filter with a strict comparison."),
            step("Add verified_minutes for durations up to 720 only. How many minutes are verified?",
                 'df["verified_minutes"] = elapsed.where(elapsed<=720).astype("Int64")\nprint(df.verified_minutes.sum())',
                 "Keep uncertain time separate from observed work.","where and nullable Int64",
                 ["Exclude excessive durations from the verified field and retain missing cells.","Add only verified durations."],
                 "A missing duration is not a zero-length shift.","Assign values using the acceptable-duration mask."),
            step("Set status to Ready, Missing or Review. Count Ready rows.",
                 'df["status"]="Ready"\ndf.loc[df.end.isna(),"status"]="Missing"\ndf.loc[elapsed>720,"status"]="Review"\nprint(df.status.eq("Ready").sum())',
                 "Route exceptions to the right team.","loc assignment",
                 ["Start with normal shifts.","Label missing clock-outs.","Flag excessive durations.","Count verified shifts."],
                 "A blanket fill can hide missing punches.","Use mutually exclusive conditions with numpy.select."),
            q("What verified total belongs to nights?",'df.loc[df["shift"]=="Night","verified_minutes"].sum()',"Measure supported overnight workload.","loc","Sum verified minutes in Night shifts.","Never discard all rollover rows.","Sum by shift."),
            q("What is the median verified duration in minutes?",'float(df.verified_minutes.median())',"Give supervisors a typical shift length.","median","Use the observed middle length.","Do not impute this length to create a work record.","Use the 50th percentile of verified shifts."),
            q("How many distinct workers have unresolved shifts?",'df.loc[df.status!="Ready","worker"].nunique()',"Count people needing follow-up.","nunique","Select all unresolved records then count workers once.","An employee may have several issues.","Count distinct keys in the combined review queue."),
            q("How many unresolved rows still carry a numeric verified duration?",'df.loc[df.status!="Ready","verified_minutes"].notna().sum()',"Test the release rule.","notna","Count inappropriate values among exceptions.","A zero would fail this rule too.","Assert all unresolved values are null.")
        ],[30,158,21,0,sum(not r[5] for r in result),sum(bool(r[5]) and r[5]<r[4] for r in rows),1080,
           sum(r[-1]=="Review" for r in result),sum(duration),len(duration),sum(r[6] for r in result if r[3]=="Night" and r[-1]=="Ready"),
           float(median(duration)),len({r[1] for r in result if r[-1]!="Ready"}),0],
        issues,"Release {8:,} verified minutes for scheduling. Obtain evidence for {4} missing ends and {7} long shifts before drawing conclusions about those workers. The {5} earlier end times include ordinary night work.",
        "Explain why an earlier clock-out can be legitimate. Prioritize a follow-up queue and describe why verified time is incomplete.",
        "Compare unresolved shares by shift and assess whether totals alone are fair.","Cleaning Restaurant Orders",lesson="date-formats",minutes=90)


INTERMEDIATE.extend([tills,attendance])


def restaurant():
    rng=Random(5204)
    rows, result, issues=[], [], []
    for i in range(840):
        ticket=f"D{i:04}"
        service=rng.choice(["Dine-in","Takeaway","Delivery"])
        label={"Dine-in":" dine IN ","Delivery":"RIDER","Takeaway":"To Go"}[service] if i%7==0 else service
        state=rng.choices(["Closed","Open","Void"],weights=[80,12,8])[0]
        food=rng.randrange(10,160)*10
        fee=food//10 if service=="Dine-in" and state=="Closed" else 0
        charged=food//10 if i%13==0 else 0 if i%17==0 else fee
        if label!=service:
            issues.append(dict(row=i,issue="Till alias",action="Use the channel crosswalk"))
        if charged!=fee:
            issues.append(dict(row=i,issue="Service mismatch",action="Compare against closed dine-in policy"))
        rows.append([ticket,label,state,food,charged])
        result.append([ticket,service,state,food,charged,fee,charged-fee])
    return case(4,"Cleaning Restaurant Orders",
        "A Dumaguete restaurant replaced its order terminals. Management suspects that guests taking meals away have been charged a table service fee. Only closed tickets have settled.",
        "Build a ticket-level service audit and quantify settled overcharges separately from provisional charges and missed fees.",
        "Each ticket is unique. Map dine IN to Dine-in, To Go to Takeaway and RIDER to Delivery after trimming spaces. Only Closed Dine-in owes 10% of food. Record all other expected fees as zero. A positive variance is the listed fee above policy. Never issue refunds for unpaid orders.",
        dict(ticket="Ticket key",channel="Terminal service label",state="Open, Void or Closed",food="Food subtotal before service in PHP",listed="Fee printed in PHP, possibly provisional"),
        rows,result,["ticket","channel","state","food","listed","expected","variance"],[
            intake("How many labels did the terminals send?",'df.channel.nunique()',"Scope the crosswalk.","Count raw channel names.","Trimming first hides evidence of dirty labels.","Inspect value_counts."),
            q("How many labels contain outer spaces?",'df.channel.ne(df.channel.str.strip()).sum()',"Separate padding from spelling problems.","str.strip","Compare each value with its trimmed form.","Removing internal spaces can break names.","Match whitespace at either edge."),
            step("Standardize channel. How many tickets are Delivery?",
                 'df["channel"]=df.channel.str.strip().replace({"dine IN":"Dine-in","To Go":"Takeaway","RIDER":"Delivery"})\nprint(df.channel.eq("Delivery").sum())',
                 "Align policy with the underlying service.","replace",
                 ["Trim outer spaces, then translate only confirmed aliases.","Include deliveries from both terminal systems."],
                 "Title case alone cannot translate RIDER.","Create and join a channel mapping table."),
            q("How many rows fall outside the three approved services?",'(~df.channel.isin(["Dine-in","Delivery","Takeaway"])).sum()',"Validate mapping coverage.","isin","Negate membership and count exceptions.","A null label is also unresolved.","Compare unique labels with the approved set."),
            q("How many bills are still open?",'df.state.eq("Open").sum()',"Avoid treating estimates as payments.","eq","Count Open bills.","Void tickets do not await settlement.","Use the Open entry of value_counts."),
            q("How many settled tickets qualify for table service?",'((df.channel=="Dine-in") & (df.state=="Closed")).sum()',"Define eligibility.","Boolean intersection","Require both conditions.","An OR test includes deliveries.","Use a query with both rules."),
            step("Add expected in whole pesos. How much service is due?",
                 'eligible=(df.channel=="Dine-in") & (df.state=="Closed")\ndf["expected"]=(df.food//10).where(eligible,0)\nprint(df.expected.sum())',
                 "Rebuild the policy amount independently.","where",
                 ["Identify closed dine-in tickets.","Divide these multiples of ten by ten. Assign zero elsewhere.","Sum the policy entitlement."],
                 "Integer division loses centavos if other food amounts are introduced.","Use decimal arithmetic for general bills."),
            q("What is the listed amount across unpaid tickets?",'df.loc[df.state!="Closed","listed"].sum()',"Separate provisional entries from collections.","loc","Add printed fees for Open and Void.","Do not include these fees in the refund budget.","Sum the two unpaid state groups."),
            step("Create variance as listed less expected. Count settled tickets with a nonzero variance.",
                 'df["variance"]=df.listed-df.expected\npaid=df.loc[df.state=="Closed"]\nprint(paid.variance.ne(0).sum())',
                 "Direct the cashier to settled exceptions.","subtraction and ne",
                 ["Use a positive sign for a potential overcharge.","Keep settled tickets in a separate view.","Count mismatches of either sign."],
                 "Discarding nonsettled rows breaks the ticket trail.","Compare listed and expected directly."),
            q("What positive settled variance needs refund review?",'paid.variance.clip(lower=0).sum()',"Budget the gross customer exposure.","clip","Count only excess pesos.","Never offset one guest against another.","Sum positive settled variances."),
            q("How many closed Takeaway orders have positive variance?",'((paid.channel=="Takeaway") & (paid.variance>0)).sum()',"Test management’s suspicion.","Boolean mask","Restrict overcharges to takeaway.","Deliveries are a separate service.","Count positive exceptions by service."),
            q("What is the magnitude of uncollected fees on closed tickets?",'paid.variance.clip(upper=0).abs().sum()',"Measure missed fees separately.","clip and abs","Turn only shortfalls into positive amounts.","A shortfall is not an approved recovery.","Negate the sum of negative entries."),
            q("What signed variance remains across all closed tickets?",'paid.variance.sum()',"Reconcile the two exposures.","sum","Subtract missed fees from excess fees.","A small net can hide substantial errors.","Subtract policy total from settled listed total."),
            q("What food subtotal on void tickets must stay out of sales?",'df.loc[df.state=="Void","food"].sum()',"Protect the revenue ledger.","loc","Sum void subtotals.","Voids preserve an audit trail.","Use a subtotal by state.")
        ],[len({r[1] for r in rows}),sum(r[1]!=r[1].strip() for r in rows),sum(r[1]=="Delivery" for r in result),0,
           sum(r[2]=="Open" for r in rows),sum(r[5]>0 for r in result),sum(r[5] for r in result),sum(r[4] for r in rows if r[2]!="Closed"),
           sum(r[6]!=0 and r[2]=="Closed" for r in result),sum(max(0,r[6]) for r in result if r[2]=="Closed"),
           sum(r[1]=="Takeaway" and r[2]=="Closed" and r[6]>0 for r in result),sum(-min(0,r[6]) for r in result if r[2]=="Closed"),
           sum(r[6] for r in result if r[2]=="Closed"),sum(r[3] for r in rows if r[2]=="Void")],
        issues,"Review PHP {9:,} in settled overcharges, including {10} affected takeaway bills. PHP {11:,} in missed fees reduces the signed gap to PHP {12:,} but does not reduce the customer obligation. Check receipts before reimbursement.",
        "Explain which tickets require customer follow-up and which require a terminal fix. Reconcile the signed gap to both exposures.",
        "Compare overcharge rates per 100 settled orders for takeaway and delivery.","Cleaning Online Shopping Data",minutes=85)


INTERMEDIATE.append(restaurant)


def shopping():
    rng=Random(5205)
    rows, result, issues=[], [], []
    for i in range(540):
        key=f"W{i:04}"
        original=rng.randint(1,4)
        price=rng.choice([159,245,399,595,840])
        final=rng.choice(["Paid","Cancelled","Awaiting"])
        for version in [1,2]:
            status="Cart" if version==1 else final
            label="CXL" if status=="Cancelled" and i%3 else status
            quantity=original if version==1 or i%5 else original+1
            revision="v02" if version==2 and i%7==0 else str(version)
            rows.append([key,revision,label,quantity,price])
        result.append([key,2,final,quantity,price,quantity*price if final=="Paid" else 0])
    rng.shuffle(rows)
    for i,(_,revision,state,*_) in enumerate(rows):
        if revision=="v02":
            issues.append(dict(row=i,issue="Revision prefix",action="Normalize to integer two"))
        if state=="CXL":
            issues.append(dict(row=i,issue="Legacy status",action="Map to Cancelled"))
    naive=sum(r[3]*r[4] for r in rows)
    settled=sum(r[5] for r in result)
    return case(5,"Cleaning Online Shopping Data",
        "An Iloilo web shop exports a shuffled stream of cart revisions. The merchandising dashboard counts the original cart and checkout as separate orders. A legacy checkout app also sends coded cancellations.",
        "Construct a current-order file and reconcile the difference between the inflated cart dashboard and paid merchandise.",
        "Each record is a full replacement snapshot of one order. A higher revision supersedes the earlier one. v02 means 2 and CXL means Cancelled. Keep every latest state. Only Paid contributes to paid_php. Unit prices are fixed for each order. Cart value equals quantity times unit price.",
        dict(order_id="Web order key",revision="Snapshot sequence within order",state="Cart, Paid, Awaiting, Cancelled or CXL",quantity="Units at this revision",unit_php="Unit price in pesos"),
        rows,result,["order_id","revision","state","quantity","unit_php","paid_php"],[
            intake("How many orders are represented?",'df.order_id.nunique()',"Establish the final order count.","Count distinct order keys.","Orders emit multiple events.","Count groups by order."),
            q("What amount does the dashboard get from summing every snapshot?",'(df.quantity*df.unit_php).sum()',"Recreate the disputed report.","Series multiplication","Price each snapshot, then total all of them.","This includes provisional purchases.","Group by revision before adding subtotals."),
            q("How many version labels start with v?",'df.revision.str.startswith("v").sum()',"Identify the alternate sequence syntax.","str.startswith","Count prefixed revisions.","Text sort can put v02 after a later revision.","Inspect label counts."),
            step("Convert revisions to integers. Count repeated order and revision pairs after their first occurrence.",
                 'df["revision"]=pd.to_numeric(df.revision.str.removeprefix("v"),errors="raise")\nprint(df.duplicated(["order_id","revision"]).sum())',
                 "Detect ties before choosing a winner.","to_numeric and duplicated",
                 ["Remove the prefix and parse digits, including zero-padded sequences.","Compare both parts of the revision key."],
                 "Two different revisions are not duplicates.","Inspect group sizes for the composite key."),
            q("How many orders have different quantities across revisions?",'df.groupby("order_id").quantity.nunique().gt(1).sum()',"Measure actual basket edits.","groupby and nunique","Count orders with more than one distinct quantity.","Summing quantities treats snapshots as increments.","Compare minimum and maximum by order."),
            q("How many orders violate the fixed unit price rule?",'df.groupby("order_id").unit_php.nunique().gt(1).sum()',"Rule out price drift.","groupby","Count keys with multiple prices.","Price variation across different orders is expected.","Compare both prices within order."),
            q("If the last physical row won, how many carts would incorrectly survive?",'df.drop_duplicates("order_id",keep="last").state.eq("Cart").sum()',"Test a tempting shortcut.","drop_duplicates","Simulate the shortcut on a temporary frame.","File order carries no time guarantee.","Compare last-seen revisions with group maxima."),
            step("Keep only the highest revision per order. What is the remaining gross merchandise value across all states?",
                 'df=df.sort_values(["order_id","revision"]).drop_duplicates("order_id",keep="last").copy()\nprint((df.quantity*df.unit_php).sum())',
                 "Establish the current merchandise baseline.","sort_values and drop_duplicates",
                 ["After verifying unique revisions, sort ascending within order and retain its newest full replacement.","Sum current values regardless of settlement."],
                 "This rule fails for additive event logs.","Select each group’s idxmax on revision."),
            q("How many retained orders use CXL?",'df.state.eq("CXL").sum()',"Scope the legacy system.","eq","Count coded cancellations.","Awaiting means payment is unresolved.","Use a status frequency table."),
            step("Standardize CXL and count all cancelled orders.",
                 'df["state"]=df.state.replace({"CXL":"Cancelled"})\nprint(df.state.eq("Cancelled").sum())',
                 "Combine identical business outcomes.","replace",
                 ["Translate the legacy value without changing others.","Count both sources of cancellations."],
                 "An incomplete map can erase paid states.","Assign with loc for CXL only."),
            q("How many orders are paid?",'df.state.eq("Paid").sum()',"Compute settlement volume.","eq","Count paid orders after selecting latest revisions.","Cart creation is not a payment.","Count paid keys."),
            q("What merchandise value still awaits settlement?",'(df.quantity*df.unit_php).where(df.state=="Awaiting",0).sum()',"Separate the payment queue from lost orders.","where","Keep only awaiting values in this total.","Some awaiting orders may never settle.","Filter before multiplying."),
            step("Calculate paid_php on every current order. What amount can the shop report as paid?",
                 'df["paid_php"]=(df.quantity*df.unit_php).where(df.state=="Paid",0)\nprint(df.paid_php.sum())',
                 "Report realized orders without losing cancellation evidence.","where",
                 ["Retain full paid values and write zero for other orders.","Add settled merchandise."],
                 "A nonzero awaiting value overstates results.","Multiply by the paid indicator."),
            q("What is the dashboard overstatement in pesos?",'int(pd.read_csv("raw_dataset.csv").pipe(lambda raw: (raw.quantity*raw.unit_php).sum())-df.paid_php.sum())',"Quantify the reporting correction.","read_csv and subtraction","Rebuild the original total and subtract paid value.","The difference includes both stale and unpaid records.","Subtract the paid total from the baseline saved earlier.")
        ],[len(result),naive,sum(r[1]=="v02" for r in rows),0,len(range(0,540,5)),0,
           sum(s=="Cart" for s in {r[0]:r[2] for r in rows}.values()),sum(r[3]*r[4] for r in result),
           sum(r[2]=="CXL" for r in rows),sum(r[2]=="Cancelled" for r in result),sum(r[2]=="Paid" for r in result),
           sum(r[3]*r[4] for r in result if r[2]=="Awaiting"),settled,naive-settled],
        issues,"Replace the snapshot sum of PHP {1:,} with PHP {12:,} paid across {10} orders. Track PHP {11:,} in the payment queue separately. Physical order alone would have retained {6} stale carts.",
        "Explain which records are superseded and why. Show how the dashboard excess divides between old snapshots and unsettled merchandise.",
        "Propose a tie-breaking policy for two conflicting updates at the same revision.","Handling Multiple Missing Value Types",minutes=90)


INTERMEDIATE.append(shopping)


def queue():
    rng=Random(5206)
    rows, result, issues=[], [], []
    for i in range(720):
        visit=f"T{i:04}"
        site=rng.choice(["Cebu","Mandaue","Talisay"])
        kind=rng.choice(["Counter","Counter","Online"])
        code="SKIP" if kind=="Online" else rng.choices(["","?","-99","value"],[4,5,6,85])[0]
        if code=="value":
            code=str(rng.choice([0,2,3,5,7,10,15,20,35,55]))
        state={"SKIP":"Exempt","":"Blank","?":"Unknown","-99":"Offline"}.get(code,"Observed")
        if state not in ["Exempt","Observed"]:
            issues.append(dict(row=i,issue=state,action="Flag, leave minutes missing and retain visit"))
        rows.append([visit,site,kind,code])
        result.append([visit,site,kind,int(code) if state=="Observed" else "",state])
    observed=[r[3] for r in result if r[4]=="Observed"]
    return case(6,"Handling Multiple Missing Value Types",
        "A Cebu remittance chain is considering a queue guarantee. Online transfers bypass the counter. Branch software uses three different codes when waiting time cannot be measured, and instant service is possible.",
        "Publish a wait-time register with reason codes and determine how many counter visits the service claim can cover.",
        "One transfer per visit. SKIP belongs only to Online. Empty means Blank, ? means Unknown and -99 means Offline. Other entries are Observed whole minutes, including zero. Replace wait with nullable minutes and add reason. The guarantee covers waits of ten minutes or less.",
        dict(visit="Transfer visit key",site="Branch city",kind="Counter or Online",wait="Minutes or source code"),
        rows,result,["visit","site","kind","wait","reason"],[
            intake("How many waits appear missing under the default CSV import?",'df.wait.isna().sum()',"See what the parser detects unaided.","Count missing cells in wait.","Default parsing misses special tokens.","Compare count with total rows."),
            q("How many literal question marks are present?",'df.wait.eq("?").sum()',"Identify unknown responses.","eq","Match only the literal token.","A question mark has a special regex meaning.","Review counts including nulls."),
            q("How many visits used the offline code?",'df.wait.eq("-99").sum()',"Separate instrument failure from blank entries.","eq","Compare against the text sentinel.","This mixed column contains strings.","Use the label counts."),
            q("How many online visits are outside the guarantee?",'df.kind.eq("Online").sum()',"Define the population at risk of a queue.","eq","Count visits that bypass the desk.","Do not assign them instant service.","Subtract counter visits from all visits."),
            q("How many SKIP labels disagree with the online flag in either direction?",'df.wait.eq("SKIP").ne(df.kind.eq("Online")).sum()',"Test structural absence before accepting it.","ne","Compare both Boolean masks row by row.","Equal totals could hide swapped flags.","Cross-tabulate kind against SKIP membership."),
            derive("Set reason using the source contract. How many rows are Observed?","reason",
                'df.wait.fillna("").map({"SKIP":"Exempt","":"Blank","?":"Unknown","-99":"Offline"}).fillna("Observed")','df.reason.eq("Observed").sum()',
                "Retain the meaning of the gaps.","fillna and map","Map documented absences. Treat other values as candidates for strict conversion.","Count those candidates.","Unrecognized text still needs a conversion test.","Use a separate condition for each missing type."),
            derive("Convert wait to nullable whole minutes only where Observed. How many zeros remain?","wait",
                'pd.to_numeric(df.wait.where(df.reason=="Observed"),errors="raise").astype("Int64")','df.wait.eq(0).sum()',
                "Keep immediate service distinct from unknown times.","where and Int64","Blank all excluded codes, parse strictly and allow missing integers.","Count real zeros.","Coercing every token alone keeps -99 as a number.","Replace only approved tokens with pd.NA before conversion."),
            q("What is the minimum reported wait?",'df.wait.min()',"Check that the negative sentinel is gone.","min","Inspect the lower endpoint.","Filtering positive values removes instant service.","Sort observed times."),
            q("How many counter visits are missing a measurement?",'df.loc[df.kind=="Counter","wait"].isna().sum()',"Measure the unresolved population.","loc and isna","Count absent minutes only at counters.","Exempt online visits do not belong here.","Add Blank, Unknown and Offline counts."),
            q("What is the total observed wait in minutes?",'df.wait.sum()',"Report measured queue burden.","sum","Add confirmed minutes.","Unmeasured waits could increase total burden.","Add branch subtotals."),
            q("How many observed visits meet the guarantee?",'df.wait.le(10).sum()',"Find confirmed successes.","le","Include exactly ten minutes.","Missing outcomes are unresolved.","Subtract known failures from observed count."),
            q("How many measured breaches are there?",'df.wait.gt(10).sum()',"Quantify the known exceptions.","gt","Count strictly longer waits.","Do not classify outages as failures.","Count the tail of the distribution."),
            q("What is the largest possible count of successful counter visits if every unresolved visit qualified?",'df.wait.le(10).sum()+df.loc[df.kind=="Counter","wait"].isna().sum()',"Bound the effect of missingness.","sum and isna","Add unresolved counters to confirmed successes.","This is a ceiling, not an estimate.","Subtract measured breaches from total counter visits."),
            q("How many observed waits are recorded in Mandaue?",'df.loc[df.site=="Mandaue","wait"].count()',"Check the evidence base for one branch.","count","Count its nonmissing minutes.","size includes missing values.","Sum observed flags by branch.")
        ],[sum(r[4]==reason for r in result) for reason in ("Blank","Unknown","Offline","Exempt")]+
          [0,len(observed),observed.count(0),min(observed),sum(r[2]=="Counter" and r[3]=="" for r in result),
           sum(observed),sum(t<=10 for t in observed),sum(t>10 for t in observed),
           sum(r[2]=="Counter" and (r[3]=="" or r[3]<=10) for r in result),sum(r[1]=="Mandaue" and r[3]!="" for r in result)],
        issues,"Only {10} visits are confirmed on time. Even if all {8} unresolved counter visits qualified, at most {12} would meet the target. Exclude {3} online visits from the guarantee and investigate outages before advertising a rate.",
        "Give a lower and upper bound for compliance as percentages of all counter visits. Explain how a zero fill would change the claim.",
        "Compare the range of plausible compliance rates across branches.","Comparing Imputation Techniques",lesson="missing-audit")


INTERMEDIATE.append(queue)


def imputation():
    from statistics import mean
    rng=Random(5207)
    rows, issues=[], []
    for i in range(900):
        band=rng.choice(["Parcel","Pallet"])
        time=rng.choice([8,10,12,14,16] if band=="Parcel" else [32,36,40,44,48])
        if i%29==0:
            time+=120
        split="Audit" if i%5==0 else "Missing" if i%13==0 else "Fit"
        value=time if split=="Fit" else "" if split=="Audit" or i%2 else "?"
        rows.append([f"Q{i:04}",band,split,value,time if split=="Audit" else ""])
        if split!="Fit":
            issues.append(dict(row=i,issue="Masked for testing" if split=="Audit" else "Sensor gap" if value=="" else "Unknown marker",
                               action="Estimate without using audit_minutes"))
    fit=[r[3] for r in rows if r[2]=="Fit"]
    avg=round(mean(fit))
    mid=int(median(fit))
    groups={b:int(median([r[3] for r in rows if r[2]=="Fit" and r[1]==b])) for b in ["Parcel","Pallet"]}
    errors=[sum(abs(r[4]-f(r[1])) for r in rows if r[2]=="Audit") for f in (lambda b:avg,lambda b:mid,groups.get)]
    assert errors[2]<min(errors[:2])
    result=[r[:3]+[r[3] if r[2]=="Fit" else "",r[3] if r[2]=="Fit" else groups[r[1]]] for r in rows]
    return case(7,"Comparing Imputation Techniques",
        "A Laguna fulfillment hub estimates packing time after sensor failures. Pallets take longer than parcels. Genuine inspection delays create a long tail. An auditor has withheld some known durations to test the proposed estimates.",
        "Compare three rules on hidden durations, choose the smallest total absolute error and deliver planning minutes without treating estimates as observations.",
        "Each packing job is Fit (observed), Audit (hidden but independently timed) or Missing (no evidence). Treat ? and blank as absent. Estimate using Fit only. Round all candidate estimates to whole minutes. For each rule sum absolute errors on Audit only. Keep observed minutes unchanged, fill Audit and Missing with the winning rule and exclude the audit key column audit_minutes from the planning export.",
        dict(job="Job key",load="Parcel or Pallet",split="Fit, Audit or Missing",minutes="Sensor reading in whole minutes or absence marker",audit_minutes="Independent audit target, scoring only"),
        rows,result,["job","load","split","minutes","plan_minutes"],[
            intake("How many jobs are reserved for evaluation?",'df.split.eq("Audit").sum()',"Fix the evaluation population.","Count jobs tagged Audit.","Do not train on their held-out answers.","Count non-null audit targets."),
            q("How many missing readings use a question mark?",'df.minutes.eq("?").sum()',"Identify the device sentinel.","eq","Match the literal symbol.","A blank count misses the sentinel.","Inspect value counts with dropna=False."),
            derive("Parse minutes and leave absent readings null. How many observed jobs remain?","minutes",
                'pd.to_numeric(df.minutes.replace("?",pd.NA),errors="raise").astype("Int64")','df.minutes.count()',
                "Separate evidence from gaps.","replace and to_numeric","Convert the approved sentinel and preserve real zeros.","Count observed readings.","Never fill before fitting.","Declare ? as an NA marker at import."),
            step("How many Fit jobs lack minutes?",
                 'fit=df.loc[df.split=="Fit"]\naudit=df.loc[df.split=="Audit"]\nprint(fit.minutes.isna().sum())',
                 "Validate the training partition.","loc and isna",
                 ["Select only Fit jobs.","Reserve Audit for independent evaluation.","Count missing observations in Fit."],
                 "Missing jobs have no answer for scoring.","Compare observed and Fit key sets."),
            q("What is the longest observed job?",'fit.minutes.max()',"See the impact of genuine delays.","max","Inspect the upper endpoint of Fit.","A long delay is not proof of corruption.","Inspect the largest recorded jobs."),
            step("What is the global rounded mean of Fit minutes?",'avg=round(fit.minutes.mean())\nprint(avg)',
                 "Construct a pooled baseline.","mean and round",["Average the Fit readings and round once.","Display the constant estimate."],
                 "Rare delays can pull the mean upwards.","Divide observed total by count then round."),
            step("What is the global rounded median?",'mid=round(fit.minutes.median())\nprint(mid)',
                 "Try a baseline less sensitive to long waits.","median",["Find the midpoint of the ordered Fit values.","Display the second estimate."],
                 "A pooled midpoint still mixes job types.","Use quantile at 0.5."),
            step("Calculate rounded medians by load. What is the Parcel estimate?",
                 'rates=fit.groupby("load").minutes.median().round().astype(int)\nprint(rates["Parcel"])',
                 "Represent different packing processes.","groupby and median",
                 ["Calculate a separate typical duration for each observed load.","Read the parcel estimate by name."],
                 "Check that each required load has observations.","Filter each load before taking its median."),
            q("What is the Pallet estimate?",'rates["Pallet"]',"Compare expected work across loads.","Series indexing","Read the matching Pallet entry.","Index positions can change with sorting.","Select the pallet group by label."),
            q("What is the total absolute error of the rounded mean?",'int((audit.audit_minutes-avg).abs().sum())',"Measure missed minutes without cancellation.","abs and sum","Take absolute error for each audit job before adding.","Signed errors can cancel.","Sum absolute residuals in a loop."),
            q("What is the total absolute error of the global median?",'int((audit.audit_minutes-mid).abs().sum())',"Compare robust and ordinary pooled rules.","abs and sum","Score the same holdout using the median.","Changing rows invalidates comparisons.","Multiply mean absolute error by the audit count."),
            q("What is the total absolute error using the matching load median?",'int((audit.audit_minutes-audit.load.map(rates)).abs().sum())',"Assess whether load improves planning.","map and abs","Match by load and compare against withheld minutes.","Unseen groups need an explicit fallback.","Join a group lookup with many-to-one validation."),
            derive("Use the best candidate for absent minutes only. What is the total planned workload?","plan_minutes",
                'df.minutes.fillna(df.load.map(rates))','df.plan_minutes.sum()',
                "Prepare staffing inputs.","fillna","Fill only the gaps with the lower-error load estimate.","Add planned durations.","Do not overwrite Fit observations.","Assign only where minutes is null."),
            step("Exclude audit_minutes. How many jobs have planned but unobserved time?",
                 'df=df.drop(columns=["audit_minutes"])\nprint((df.minutes.isna() & df.plan_minutes.notna()).sum())',
                 "Prevent target leakage and disclose estimate coverage.","drop and isna",
                 ["Remove the evaluation outcome from the release.","Count rows supported only by estimates."],
                 "Estimated minutes are unsuitable for payroll.","Select the five approved fields explicitly.")
        ],[sum(r[2]=="Audit" for r in rows),sum(r[3]=="?" for r in rows),len(fit),0,max(fit),avg,mid,groups["Parcel"],groups["Pallet"],*errors,sum(r[4] for r in result),len(rows)-len(fit)],
        issues,"Load medians miss by {11:,} minutes across the audit, versus {9:,} for the mean and {10:,} for the pooled median. Use load medians for planning and flag the {13} estimates. Actual sensor failures may follow a different pattern from masked jobs.",
        "Justify the selected rule with total errors. Explain why the winner may still fail during long sensor outages.",
        "Compare the same rules under squared error and test whether the operational recommendation changes.","Correcting Mixed Date Formats",lesson="group-fill",minutes=105)


INTERMEDIATE.append(imputation)


def calendars():
    from datetime import date, timedelta
    rng=Random(5208)
    rows, result, issues=[], [], []
    for i in range(680):
        key=f"H{i:04}"
        source=rng.choice(["Desk","Partner","Portal"])
        booked=date(2026,2,1)+timedelta(days=rng.randrange(45))
        lag=rng.randrange(1,40)
        if i%23==0:
            lag=-2
        stay=booked+timedelta(days=lag)
        raw=stay.strftime({"Desk":"%d/%m/%Y","Partner":"%m/%d/%Y","Portal":"%Y-%m-%d"}[source])
        if i%37==0:
            raw={"Desk":"31/02/2026","Partner":"02/31/2026","Portal":"2026-02-31"}[source]
            stay=None
        flag="Invalid" if stay is None else "Reversed" if lag<0 else "Ready"
        if flag!="Ready":
            issues.append(dict(row=i,issue=flag,action="Ask booking owner for evidence before using in forecast"))
        rows.append([key,source,booked.isoformat(),raw])
        result.append(rows[-1]+[stay.isoformat() if stay else "",flag,lag if flag=="Ready" else ""])
    valid=[r for r in result if r[5]=="Ready"]
    return case(8,"Correcting Mixed Date Formats",
        "A Siargao inn sees an unexpected April peak. Its front desk and a foreign booking partner both send slash dates with opposite conventions. The portal uses ISO dates. Some arrivals are impossible or precede the reservation.",
        "Build an arrival register for staffing and measure lead time only where chronology is supported.",
        "One reservation per row. Desk uses DD/MM/YYYY, Partner uses MM/DD/YYYY and Portal uses YYYY-MM-DD. Append arrival in ISO format or blank if impossible. Mark Invalid for impossible dates, Reversed when arrival predates booking and Ready otherwise. Report lead_days only for Ready reservations.",
        dict(reservation="Reservation key",source="Desk, Partner or Portal",booked="Booking day in ISO format",raw_date="Arrival in source notation"),
        rows,result,["reservation","source","booked","raw_date","arrival","flag","lead_days"],[
            intake("How many reservations came from Partner?",'df.source.eq("Partner").sum()',"Identify the month-first population.","Count partner bookings.","Separators cannot identify the locale.","Use source frequencies."),
            q("How many raw arrivals contain slashes?",'df.raw_date.str.contains("/",regex=False).sum()',"Measure the exposed feeds.","str.contains","Count literal separators.","Do not infer locale from punctuation.","Sum Desk and Partner counts."),
            step("How many slash dates have two different leading numbers both at most 12?",
                 'parts=df.raw_date.str.extract(r"^([0-9]{2})/([0-9]{2})/").astype(float)\nprint((parts.le(12).all(axis=1) & parts[0].ne(parts[1])).sum())',
                 "Measure silent day-month swaps.","str.extract",
                 ["Capture the first two slash components. Nonmatches are absent.","Require both components within range and exclude identical pairs."],
                 "Some wrong parses still produce real dates.","Compare the two explicit parses where both succeed."),
            step("Parse using each source contract. How many dates are impossible?",
                 'formats={"Desk":"%d/%m/%Y","Partner":"%m/%d/%Y","Portal":"%Y-%m-%d"}\narrival=pd.Series(pd.NaT,index=df.index,dtype="datetime64[ns]")\nfor source,fmt in formats.items():\n    mask=df.source.eq(source)\n    arrival.loc[mask]=pd.to_datetime(df.loc[mask,"raw_date"],format=fmt,errors="coerce")\nprint(arrival.isna().sum())',
                 "Separate invalid calendar values from locale ambiguity.","to_datetime",
                 ["Declare the three source formats.","Reserve one output position per key.","Visit each contract.","Identify rows from that feed.","Parse with the exact pattern. Retain failures as NaT.","Count the dates needing repair."],
                 "A single dayfirst switch cannot handle both feeds.","Split by source and recombine by original index."),
            derive("Append arrival in ISO form. How many parseable arrivals fall in March, even if reversed?","arrival",
                'arrival.dt.strftime("%Y-%m-%d")','arrival.dt.month.eq(3).sum()',
                "Make the normalized calendar portable.","dt.strftime","Format valid timestamps without replacing the raw date.","Count March arrivals before chronology review.","A parsed date alone does not establish validity.","Filter the ISO month prefix."),
            step("How many bookings have negative lead time?",
                 'days=(arrival-pd.to_datetime(df.booked,format="%Y-%m-%d")).dt.days\nprint(days.lt(0).sum())',
                 "Identify chronology errors.","dt.days",["Subtract booking from arrival.","Count negative differences."],
                 "Do not take absolute values.","Compare the two dates directly."),
            step("Assign flag and count Ready bookings.",
                 'df["flag"]="Ready"\ndf.loc[arrival.isna(),"flag"]="Invalid"\ndf.loc[days<0,"flag"]="Reversed"\nprint(df.flag.eq("Ready").sum())',
                 "Keep exclusions auditable.","loc",["Initialize the status.","Mark calendar errors.","Label negative lead times.","Count the usable reservations."],
                 "Do not delete the exception register.","Create mutually exclusive masks."),
            derive("Set lead_days for Ready bookings. What is their maximum?","lead_days",
                'days.where(df.flag=="Ready").astype("Int64")','df.lead_days.max()',
                "Size the planning horizon.","where","Preserve nullable whole days.","Read the longest supported lead.","An invalid lead is not zero.","Filter valid differences first."),
            q("What is the median usable lead time?",'float(df.lead_days.median())',"Report a typical planning window.","median","Ignore unresolved durations.","The median cannot show peaks.","Use the 50th percentile."),
            q("How many Ready arrivals fall in April?",'((df.flag=="Ready") & arrival.dt.month.eq(4)).sum()',"Test the staffing signal.","dt.month","Limit April to Ready bookings.","Reservations are not room nights.","Group by month after filtering."),
            q("How many Ready April arrivals are from Partner?",'((df.flag=="Ready") & arrival.dt.month.eq(4) & df.source.eq("Partner")).sum()',"Check dependence on one channel.","Boolean intersection","Count the partner subset in April.","All partner orders span several months.","Cross-tabulate channel against valid month."),
            q("How many Ready arrivals fall on Saturday or Sunday?",'(df.flag.eq("Ready") & arrival.dt.dayofweek.ge(5)).sum()',"Plan weekend staffing.","dt.dayofweek","Monday is zero. Weekend starts at five.","Booking weekday answers a different question.","Count weekend day names."),
            q("How many Ready bookings have fewer than seven days of notice?",'df.lead_days.lt(7).sum()',"Estimate short-notice work.","lt","Count usable leads below seven.","Seven full days are excluded.","Count leads from zero through six."),
            q("How many exceptions still have a lead_days value?",'df.loc[df.flag!="Ready","lead_days"].count()',"Prevent unresolved dates from reaching staffing.","count","Count populated leads among excluded bookings.","size includes missing cells.","Assert that all excluded leads are null.")
        ],[sum(r[1]=="Partner" for r in rows),sum("/" in r[3] for r in rows),
           sum("/" in r[3] and max(int(r[3][:2]),int(r[3][3:5]))<=12 and r[3][:2]!=r[3][3:5] for r in rows),
           sum(not r[4] for r in result),sum(r[4].startswith("2026-03") for r in result),sum(r[5]=="Reversed" for r in result),
           len(valid),max(r[6] for r in valid),float(median(r[6] for r in valid)),sum(r[4].startswith("2026-04") for r in valid),
           sum(r[1]=="Partner" and r[4].startswith("2026-04") for r in valid),sum(date.fromisoformat(r[4]).weekday()>=5 for r in valid),sum(r[6]<7 for r in valid),0],
        issues,"Plan around {9} verified April arrivals, including {10} partner bookings. Follow up {3} calendar errors and {5} chronology errors. Compare with other months using equal coverage before claiming a peak.",
        "Explain why a plausible date can still be wrong. Identify what else the inn needs to translate arrivals into staffing.",
        "Quantify the April error from assuming day-first on every slash date.","Cleaning Currency and Percentages",lesson="date-formats",minutes=95)


INTERMEDIATE.append(calendars)


def rebates():
    rng=Random(5209)
    rows, result, issues=[], [], []
    for i in range(815):
        ref=f"N{i:04}"
        supplier=rng.choice(["Mindoro","Palawan","Romblon"])
        value=rng.randrange(5,200)*100
        rate=rng.choice([0,5,10,15,20])
        sign=-1 if i%11==0 else 1
        amount=f"₱{value:,}" if i%3 else str(value)
        if sign==-1:
            amount=f"({amount})"
        pct=f"{rate}%" if i%4 else f"{rate/100:.2f}"
        if "₱" in amount:
            issues.append(dict(row=i,issue="Peso display format",action="Remove currency symbol and grouping separators"))
        if "%" in pct:
            issues.append(dict(row=i,issue="Percentage suffix",action="Convert percentage points to fraction"))
        rebate=sign*value*rate//100
        rows.append([ref,supplier,amount,pct])
        result.append([ref,supplier,sign*value,rate,rebate,sign*value-rebate])
    return case(9,"Cleaning Currency and Percentages",
        "A Batangas distributor combines vendor statements for a rebate settlement. Credits use accounting parentheses, while some rebate rates arrive as fractions and others as percentages.",
        "Reconcile signed invoice amounts, contractual rebates and net payable without multiplying rates by one hundred twice.",
        "One statement line per document. Parentheses indicate a genuine supplier credit. Amounts are whole pesos. A percent suffix denotes percentage points. Bare rates are fractions. Export rate in whole percentage points. Signed rebate equals amount times rate divided by 100. Net equals signed amount less signed rebate.",
        dict(document="Document key",supplier="Supplier territory",amount="PHP text or accounting credit",rate="Contract rate in percent or fraction"),
        rows,result,["document","supplier","amount","rate","rebate","net"],[
            intake("How many documents use accounting parentheses?",'df.amount.str.startswith("(").sum()',"Locate credit conventions.","Count opening parentheses.","Removing punctuation first erases the sign.","Match trailing parentheses."),
            q("How many amount strings include grouping commas?",'df.amount.str.contains(",",regex=False).sum()',"Identify thousands separators.","str.contains","Check the parsed amount field.","Split on commas only with a CSV reader.","Count amounts that change after comma removal."),
            q("How many rates already have a percent sign?",'df.rate.str.endswith("%").sum()',"Separate the two scales.","str.endswith","Count percentage-point labels.","A bare 0.10 is ten percent.","Count the complement of bare rates."),
            step("Clean amount with its accounting sign. What is the total of positive documents?",
                 'credit=df.amount.str.startswith("(")\nbase=pd.to_numeric(df.amount.str.strip("()").str.replace("₱","",regex=False).str.replace(",","",regex=False))\ndf["amount"]=base.where(~credit,-base)\nprint(df.loc[~credit,"amount"].sum())',
                 "Recover full invoice values.","str.strip and where",
                 ["Save the credit mask first.","Remove only approved notation and parse whole pesos.","Negate credits.","Total positive invoices."],
                 "Removing all nondigits can change decimal amounts.","Convert parentheses to a leading minus before parsing."),
            q("What is the signed credit total before rebates?",'df.loc[credit,"amount"].sum()',"Verify that credits reduce exposure.","loc","Add negative lines using the saved mask.","Report a negative number.","Sum amounts below zero."),
            q("What is the signed total before rebates?",'df.amount.sum()',"Establish a reconciliation baseline.","sum","Combine invoices and credits once.","Subtracting a negative increases the total.","Add the positive and signed negative subtotals."),
            step("Express rate as whole percentage points. How many documents have a 15 percent rate?",
                 'percent=df.rate.str.endswith("%")\nr=pd.to_numeric(df.rate.str.removesuffix("%"))\ndf["rate"]=r.where(percent,r*100).round().astype(int)\nprint(df.rate.eq(15).sum())',
                 "Unify scale without double conversion.","where and round",
                 ["Remember the source scale.","Remove the suffix to permit conversion.","Scale fractions only and round the contracted whole points.","Count both encodings of fifteen percent."],
                 "Converting a fraction to int first loses its value.","Use fractions throughout, multiplying by 100 at export."),
            q("How many rates fall outside zero through twenty inclusive?",'(~df.rate.between(0,20)).sum()',"Catch scale errors.","between","Count values beyond the agreed range.","Passing a range check cannot prove each rate is correct.","Inspect sorted unique rates."),
            derive("Add signed rebate. What is the total rebate including reversals?","rebate",
                'df.amount*df.rate//100','df.rebate.sum()',"Calculate the contractual reduction.","integer arithmetic","These amounts are multiples of 100 so division is exact.","Add signed rebates.","A general ledger with centavos requires explicit rounding rules.","Use decimal arithmetic."),
            q("How much rebate is reversed on credits, as a positive magnitude?",'int(-df.loc[credit,"rebate"].sum())',"Avoid overclaiming benefits.","loc","Negate the signed rebate on credits.","Ignoring credit terms overstates the rebate.","Sum absolute credit rebates."),
            derive("Add net. What is the total amount payable?","net",'df.amount-df.rebate','df.net.sum()',
                "Translate terms into a settlement.","subtraction","Subtract signed rebates from signed base amounts.","Total the resulting obligation.","Credit rebates are themselves negative.","Multiply base amounts by the retained fraction."),
            q("How much is payable to Palawan suppliers?",'df.groupby("supplier").net.sum()["Palawan"]',"Check one payment batch.","groupby","Read the Palawan net subtotal.","A mean is not the payment amount.","Filter to Palawan and sum."),
            q("How many zero-rate documents changed value after rebate?",'(df.rate.eq(0) & df.amount.ne(df.net)).sum()',"Check the no-discount boundary.","ne","Look for any change when rate is zero.","Count invoices and credits alike.","Check absolute differences for zero rates."),
            q("What is the signed residual of total amount less total rebate less total net?",'df.amount.sum()-df.rebate.sum()-df.net.sum()',"Prove the totals reconcile.","sum and subtraction","Recompute the ledger identity.","Offsetting line errors may cancel.","Also compare the identity per document.")
        ],[sum(r[2]<0 for r in result),sum("," in r[2] for r in rows),sum("%" in r[3] for r in rows),
           sum(max(0,r[2]) for r in result),sum(min(0,r[2]) for r in result),sum(r[2] for r in result),sum(r[3]==15 for r in result),0,
           sum(r[4] for r in result),sum(-min(0,r[4]) for r in result),sum(r[5] for r in result),sum(r[5] for r in result if r[1]=="Palawan"),0,0],
        issues,"Settle PHP {10:,} after PHP {8:,} net rebates. The {0} credits reverse PHP {9:,} of rebates. Reconcile Palawan’s PHP {11:,} batch to supplier documents before releasing cash.",
        "Explain what happens if you strip parentheses or treat 0.15 as 0.15 percent. Recommend two settlement checks.",
        "Estimate the peso error from losing every credit sign.","Standardizing Categorical Data",lesson="percent-text",minutes=90)


INTERMEDIATE.append(rebates)


def channels():
    rng=Random(5210)
    rows, result, issues=[], [], []
    for i in range(960):
        key=f"C{i:04}"
        team=rng.choice(["Support","Sales"])
        outcome=rng.choice(["Resolved","Escalated","Open"])
        label=rng.choice(["Call","tel"," CHAT ","Live Chat","e-mail","Email","IN"," web form ",""])
        channel={"Call":"Phone","tel":"Phone"," CHAT ":"Chat","Live Chat":"Chat","e-mail":"Email","Email":"Email",
                 "IN":"Phone" if team=="Sales" else "Chat"," web form ":"Review","":"Missing"}[label]
        if not label or label.strip()=="web form" or label=="IN" or label.strip()!=label:
            issues.append(dict(row=i,issue="Blank" if not label else "Unlisted label" if label.strip()=="web form" else "Team-specific code" if label=="IN" else "Padding",
                               action="Classify as "+channel))
        rows.append([key,team,label,outcome])
        result.append(rows[-1]+[channel])
    return case(10,"Standardizing Categorical Data",
        "An Iloilo contact center combined two ticket platforms. Sales uses IN for inbound calls, but Support uses it for in-app chat. An unapproved web form has appeared in the export.",
        "Publish a channel register that retains the original label, separates blanks from unapproved channels and protects team comparisons.",
        "One ticket per row. Match after trimming and lowercasing. call and tel mean Phone, chat and live chat mean Chat, e-mail and email mean Email. Route IN by team. Assign Missing to a blank and Review to every other unknown. Add channel, preserving the original input fields exactly.",
        dict(ticket="Contact key",team="Support or Sales",label="Original platform code",outcome="Resolved, Escalated or Open"),
        rows,result,["ticket","team","label","outcome","channel"],[
            intake("How many distinct nonblank source labels are present?",'df.label.nunique()',"Estimate crosswalk scope.","Count raw text variants.","A blank is outside this count.","Inspect distinct non-null labels."),
            q("How many tickets arrived without a label?",'df.label.isna().sum()',"Separate absence from a taxonomy gap.","isna","Count null source labels.","Blank is not an unknown spelling.","Subtract observed label count from ticket count."),
            step("Trim and lowercase a working copy. How many entries required trimming?",
                 'trimmed=df.label.str.strip()\nnormalized=trimmed.str.lower()\nprint((df.label.notna() & trimmed.ne(df.label)).sum())',
                 "Identify padding without losing the original evidence.","str.strip and lower",
                 ["Remove outer spaces in a separate series.","Prepare case-insensitive keys.","Count real text changes, excluding null comparisons."],
                 "Comparing after lowercasing confounds two defects.","Compare non-null lengths before and after trimming."),
            q("How many tickets have the ambiguous IN code?",'normalized.eq("in").sum()',"Scope the policy exception.","eq","Count normalized in labels.","A global replacement loses team context.","Use frequencies of the working labels."),
            q("How many IN tickets belong to Support?",'(normalized.eq("in") & df.team.eq("Support")).sum()',"Measure potential calls wrongly attributed to phones.","Boolean intersection","Require both the ambiguous code and Support.","Supposing IN always means Phone inflates call volume.","Cross-tabulate normalized label and team."),
            step("Apply only team-independent aliases. How many tickets map at this stage?",
                 'aliases={"call":"Phone","tel":"Phone","chat":"Chat","live chat":"Chat","email":"Email","e-mail":"Email"}\ndf["channel"]=normalized.map(aliases)\nprint(df.channel.count())',
                 "Build a conservative first pass.","map",
                 ["Create the approved global dictionary.","Leave unresolved labels null in the derived column.","Count nonempty results."],
                 "replace would retain unmatched raw text.","Left-join a verified alias table."),
            step("Resolve IN by team. How many Phone tickets are now recorded?",
                 'ambiguous=normalized.eq("in")\ndf.loc[ambiguous,"channel"]=df.loc[ambiguous,"team"].map({"Sales":"Phone","Support":"Chat"})\nprint(df.channel.eq("Phone").sum())',
                 "Apply context only where required.","loc and map",
                 ["Select the ambiguous token.","Translate team to channel for that subset.","Count all confirmed phone contacts."],
                 "Overwriting every Support row as Chat loses emails.","Join a lookup keyed by both team and label."),
            step("Classify blanks as Missing and remaining gaps as Review. How many need Review?",
                 'df.loc[df.label.isna(),"channel"]="Missing"\ndf["channel"]=df.channel.fillna("Review")\nprint(df.channel.eq("Review").sum())',
                 "Separate capture gaps from unknown codes.","loc and fillna",
                 ["Classify true blanks first.","Flag remaining unmatched codes.","Size the taxonomy review."],
                 "Mapping all gaps to Missing hides new services.","Use an ordered set of rules with numpy.select."),
            q("How many distinct nonblank labels need approval?",'df.loc[df.channel=="Review","label"].nunique()',"Estimate the approval workload.","nunique","Count new source labels among flagged tickets.","Ticket volume differs from number of new mappings.","Inspect the review label set."),
            q("How many tickets can be assigned to a confirmed channel?",'df.channel.isin(["Phone","Email","Chat"]).sum()',"Fix the denominator for confirmed traffic.","isin","Count the three supported channels.","A nonempty Review flag is not a confirmed channel.","Subtract Missing and Review from all tickets."),
            q("How many Chat tickets were escalated?",'((df.channel=="Chat") & (df.outcome=="Escalated")).sum()',"Locate a possible training need.","Boolean intersection","Count only escalated chats.","A count alone cannot compare service quality.","Use a channel by outcome cross-tab."),
            q("How many Chat tickets provide the denominator for that escalation rate?",'df.channel.eq("Chat").sum()',"Match the denominator to the question.","eq","Include all outcomes for Chat.","All escalations would give a different ratio.","Sum the Chat row in a contingency table."),
            q("How many Sales contacts are confirmed Email?",'((df.team=="Sales") & (df.channel=="Email")).sum()',"Check the sales workload.","Boolean mask","Count the two email spellings after mapping.","Filtering only original Email misses e-mail.","Count team-channel combinations."),
            q("How many rows are outside the five approved output categories?",'(~df.channel.isin(["Phone","Chat","Email","Review","Missing"])).sum()',"Verify complete classification.","isin","Count null and unauthorized values.","Five unique labels alone cannot certify their spelling.","Compare the output vocabulary with the allowlist and check nulls.")
        ],[len({r[2] for r in rows if r[2]}),sum(not r[2] for r in rows),sum(r[2]!=r[2].strip() for r in rows),
           sum(r[2]=="IN" for r in rows),sum(r[2]=="IN" and r[1]=="Support" for r in rows),
           sum(r[2]!="IN" and r[4] not in ["Review","Missing"] for r in result),sum(r[4]=="Phone" for r in result),
           sum(r[4]=="Review" for r in result),len({r[2] for r in result if r[4]=="Review"}),sum(r[4] not in ["Review","Missing"] for r in result),
           sum(r[4]=="Chat" and r[3]=="Escalated" for r in result),sum(r[4]=="Chat" for r in result),sum(r[4]=="Email" and r[1]=="Sales" for r in result),0],
        issues,"Classify {9} tickets with confidence. A single IN rule for calls would misroute {4} Support chats. Send {7} tickets for taxonomy approval and investigate {1} blank entries separately. Chat had {10} escalations among {11} contacts.",
        "Explain why the mapping needs team context. Compute the Chat escalation rate and name a limitation before recommending staff changes.",
        "Build a two-key crosswalk and verify the output against your first implementation.","Outlier Detection Using IQR",lesson="category-repair",minutes=85)


INTERMEDIATE.append(channels)
