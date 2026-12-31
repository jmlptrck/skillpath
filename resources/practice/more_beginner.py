"""Business calculations, data quality and communication practice."""
from random import Random
from statistics import median
from beginner import step, question, assignment, intake, file_check


def study(number,title,topic,lesson,scenario,objective,description,example,fields,rows,column,values,
          export,questions,answers,conclusion,challenge,follow,**options):
    key=next(iter(fields))
    return dict(id=f"B{number:02}", title=title, topic=topic, lesson="py-"+lesson,
        seed=5100+number,minutes=45, prerequisite="Import a CSV and work with column labels, comparisons and arithmetic.",
        scenario=scenario,objective=objective,description=description,example=example,dictionary=fields,
        rows=rows,key=key,target=column,export=export,tasks=questions+[file_check(export,key)],
        answers=answers+[len(rows)],result=[r+[v] for r,v in zip(rows,values,strict=True)],
        interpretation=conclusion,challenge=challenge,follow=follow,**options)


def revenue():
    rng=Random(5111)
    rows=[[f"J{i:03}",rng.choice(["Counter","Reseller"]),rng.choice([70,95,110]),rng.randint(1,14),
           rng.randrange(2) if i%3==0 else 0] for i in range(105)]
    gross=sum(r[2]*r[3] for r in rows)
    net=[r[2]*(r[3]-r[4]) for r in rows]
    return study(11,"Calculating Total Revenue","Data transformation","line-economics",
        "A Digos juice bottler reports all shipments as sales. Resellers can return unopened bottles for a full credit.",
        "Reconstruct earned sales and compare the corrected figure with a ₱70,000 bonus threshold.",
        "One consignment per row. Price applies equally to shipments and returns. All returns refer to this same consignment.",
        "A delivery of ten bottles with two returned earns eight times the unit price. Multiply inside each row before adding up.",
        dict(load="Load ID",channel="Counter or Reseller",price="PHP per bottle",shipped="Bottles sent",returned="Bottles credited"),
        rows,"earned_php",net,"earned.csv",[
            intake("How many bottles were shipped?",'df.shipped.sum()',"Identify the gross quantity.","Sum shipped units.","A load can contain several bottles.","Sum by channel first."),
            question("How many loads had returns?",'df.returned.gt(0).sum()',"Measure the review queue.","gt","Count positive return quantities.","The number of units can differ from the number of loads.","Filter affected loads and take len."),
            question("How many bottles stayed with customers?",'(df.shipped - df.returned).sum()',"Only retained bottles earn sales.","Series subtraction","Subtract returns per load and add.","Return counts are positive magnitudes.","Subtract total returned from total shipped."),
            question("What are gross shipments worth in pesos?",'(df.price * df.shipped).sum()',"Rebuild the old bonus basis.","multiply then sum","Value each shipment at its own price.","Unweighted average price ignores lot size.","Sum quantities by price then weight."),
            assignment("Create earned_php after credits. Give the total.","earned_php",'df.price * (df.shipped - df.returned)','df.earned_php.sum()',
                       "Correct the revenue basis.","Column arithmetic","Multiply retained bottles by their price.","Total net pesos across loads.","Subtracting counts from pesos mixes units.","Value the credits and deduct them from gross."),
            question("How many pesos would be overstated without credits?",'(df.price * df.returned).sum()',"Quantify the old report error.","sum of products","Multiply returned units by their own price.","Using today's price can change the result.","Subtract earned from gross."),
            question("Give earned revenue minus the bonus threshold.",'df.earned_php.sum() - 70000',"Test eligibility.","sum","Subtract the threshold once.","Use signed variance.","Compare revenue and threshold in a two-line bridge.")],
        [sum(r[3] for r in rows),sum(r[4]>0 for r in rows),sum(r[3]-r[4] for r in rows),gross,sum(net),gross-sum(net),sum(net)-70000],
        "Credits remove ₱{5:,} from reported shipments. The bonus variance is ₱{6:,}. "+
        ("Release the bonus." if sum(net)>=70000 else "Withhold the bonus under the stated rule."),
        "Check whether one channel accounts for most credits after adjusting for volume.","Calculating Discounts")


def discounts():
    rng=Random(5112)
    rows=[[f"K{i:03}",rng.randrange(4,36)*100,rng.choice([0,5,10,15,20]),rng.choice(["Local","Online"])] for i in range(86)]
    uncapped=[r[1]*r[2]//100 for r in rows]
    discounts=[min(v,250) for v in uncapped]
    return study(12,"Calculating Discounts","Data transformation","shares",
        "A Cavite appliance outlet advertised percentage coupons capped at ₱250 per receipt. Accounting modeled the offer without the cap.",
        "Measure the cap's effect on customer savings and determine the correct cash collection.",
        "One completed purchase per row. Percent points apply to the full ticket before the cap.",
        "A 15% coupon on ₱2,000 first gives ₱300. Apply the ₱250 limit to that receipt before adding any others.",
        dict(ticket="Transaction ID",gross="Before discount, PHP",pct="Percent points, e.g. 5 means 5%",channel="Local or Online"),
        rows,"saving_php",discounts,"coupons.csv",[
            intake("What is the highest advertised percentage in points?",'df.pct.max()',"Identify the promotion ceiling.","Read the maximum offered rate.","The percentage and peso caps are different.","Sort pct descending."),
            question("How many receipts received no coupon?",'df.pct.eq(0).sum()',"Keep full-price receipts in collections.","eq","Count rate zero.","Zero is a known rate.","Read value_counts."),
            question("What would uncapped savings total in pesos?",'(df.gross * df.pct / 100).sum()',"Reconstruct the initial estimate.","Multiply and divide","Turn points into proportions and sum the per-ticket amounts.","A 5 in the source means 0.05.","Weight the rates by ticket size."),
            question("How many receipts exceed the cap before limiting?",'(df.gross * df.pct / 100 > 250).sum()',"Measure exposure to the rule.","Comparison and sum","Count strictly larger values.","A value equal to the cap is unchanged.","Count positive excess amounts."),
            assignment("Create saving_php with the cap. Give the actual savings total.","saving_php",'(df.gross * df.pct / 100).clip(upper=250).astype(int)','df.saving_php.sum()',
                       "Apply the receipt-level promise.","clip with upper","Cap each amount. Whole pesos are exact for these ticket multiples.","Sum savings across the ledger.","Capping the total applies the limit only once.","Use minimum of 250 and each amount."),
            question("How many pesos does the cap save the retailer?",'(df.gross * df.pct / 100 - df.saving_php).sum()',"Explain the reconciliation.","Series difference","Add the reductions in coupon cost.","Customer savings move in the opposite direction.","Subtract the two totals."),
            question("Give cash collected after valid coupons.",'(df.gross - df.saving_php).sum()',"Reconcile tills.","sum","Sum net ticket values.","Subtract the capped amount only once.","Subtract savings from total gross.")],
        [max(r[2] for r in rows),sum(r[2]==0 for r in rows),float(sum(uncapped)),sum(v>250 for v in uncapped),sum(discounts),float(sum(uncapped)-sum(discounts)),sum(r[1] for r in rows)-sum(discounts)],
        "Apply the receipt cap before reconciling ₱{6:,} in collections. The initial coupon estimate overstated expense by ₱{5:,}.",
        "Compare average effective savings rates for the two channels.","Calculating Employee Salaries")


def salaries():
    rng=Random(5113)
    rows=[[f"P{i:03}",rng.choice(["Sorting","Dispatch"]),rng.randrange(12,23),rng.choice([620,700,780]),rng.randrange(0,11)] for i in range(75)]
    gross=[r[2]*r[3]+r[4]*120 for r in rows]
    return study(13,"Calculating Employee Salaries","Data transformation","line-economics",
        "A fictional parcel operator budgets base pay and an additional ₱120 for each approved relief shift. A clerk added the shift premium on every workday.",
        "Reconcile the gross planning estimate and quantify the overstatement. This exercise uses a fictional internal budget rule.",
        "One employee per month. Relief shifts are already included in paid days. Ignore deductions and other benefits.",
        "A worker with 12 days at ₱700 and two relief shifts earns 12 × 700 + 2 × 120 under this exercise rule.",
        dict(staff="Fictional worker code",team="Assignment",days="Paid days",daily="PHP per day",relief="Eligible shifts"),
        rows,"gross_php",gross,"staff.csv",[
            intake("How many relief shifts are approved?",'df.relief.sum()',"Determine premium units.","Sum the approved shifts.","An employee can have several.","Sum the team totals."),
            question("How many people have relief shifts exceeding paid days?",'(df.relief > df.days).sum()',"Check the subset assumption.","Row comparison","Count records violating relief ≤ days.","The total check can hide errors.","Inspect negative days-minus-relief gaps."),
            question("What is the base payroll in pesos?",'(df.daily * df.days).sum()',"Pay each day once.","Multiplication","Use each employee's own rate.","Do not add relief days again.","Group days by rate."),
            question("What premium pool is required in pesos?",'df.relief.sum() * 120',"Budget the extra pay.","sum and multiplication","Apply the fixed premium to eligible shifts.","A flat amount per person misses multiple shifts.","Multiply first then sum."),
            assignment("Create gross_php including premiums. Report total gross pay.","gross_php",'df.days * df.daily + df.relief * 120','df.gross_php.sum()',
                       "Reconcile both components.","Vector arithmetic","Combine base and premium at employee level.","Sum across the roster.","Avoid adding the premium to the daily rate.","Add the two component totals."),
            question("Give the Dispatch gross subtotal.",'df.loc[df.team=="Dispatch","gross_php"].sum()',"Provide a team control.","loc","Sum only Dispatch employees.","Keep the premium in team costs.","Group by team."),
            question("How much would paying the premium for all days overstate costs?",'((df.days-df.relief)*120).sum()',"Quantify the clerk's error.","Subtraction","Value only ineligible days at the premium rate.","The base pay stays unchanged.","Compare the clerk's total with corrected gross.")],
        [sum(r[4] for r in rows),0,sum(r[2]*r[3] for r in rows),sum(r[4]*120 for r in rows),sum(gross),sum(v for r,v in zip(rows,gross) if r[1]=="Dispatch"),sum((r[2]-r[4])*120 for r in rows)],
        "Budget ₱{4:,} including ₱{3:,} in approved premiums. Correct the clerk's ₱{6:,} overstatement before allocating costs.",
        "Summarize pay by team without releasing individual codes.","Mean, Median, and Mode")


def waits():
    times=[3]*14+[5]*30+[7]*22+[9]*10+[18]*4+[70]*2
    Random(5114).shuffle(times)
    rows=[[f"Q{i:03}",t,"Escalation" if t==70 else "Standard"] for i,t in enumerate(times)]
    return study(14,"Mean, Median, and Mode","Statistics","resistant",
        "A Cagayan de Oro service counter had two confirmed escalations. Management wants one number for the typical wait and another for total customer time.",
        "Choose a representative wait and explain why legitimate long cases should remain in workload planning.",
        "A ticket records minutes before service. Both escalations have been verified.",
        "For waits 2, 2 and 20, the mean is 24 ÷ 3 = 8. The middle value and most common wait are both 2. Their meanings differ.",
        dict(ticket="Queue code",minutes="Wait in whole minutes",kind="Service path"),rows,"above_median",[int(t>median(times)) for t in times],"queue_times.csv",[
            intake("How many waiting minutes accumulated?",'df.minutes.sum()',"Measure the full burden.","Sum every verified minute.","Do not omit escalations.","Multiply the unrounded mean by count."),
            question("Calculate the mean wait rounded to two decimals.",'round(df.minutes.mean(),2)',"Mean allocates the full burden equally.","mean","Divide the total by observed tickets and round last.","Minutes and hours differ.","Divide sum by count."),
            question("What is the median wait?",'df.minutes.median()',"Describe the center despite a long tail.","median","Average the two central ordered times.","The midpoint of the range is different.","Sort and inspect the two middle values."),
            question("Report the single most common wait.",'df.minutes.mode().iloc[0]',"Identify the modal experience.","mode","Select the one modal value in this sample.","Check for multiple modes first.","Use the most frequent value in value_counts."),
            question("How many tickets share that modal wait?",'df.minutes.value_counts().max()',"Quantify how common the mode is.","value_counts","Take the maximum frequency.","The highest count is not the longest wait.","Count equality to the mode."),
            assignment("Add above_median as 1 for strictly longer waits and 0 otherwise. Give its sum.","above_median",'(df.minutes > df.minutes.median()).astype(int)','df.above_median.sum()',
                       "Ties can leave fewer than half above the median.","median and gt","Create flags using a strict comparison.","Count flagged tickets.","Do not include equal waits.","Count records above the 50th percentile."),
            question("How many minutes would excluding escalations hide?",'df.loc[df.kind=="Escalation","minutes"].sum()',"Quantify exclusion bias.","loc","Sum real escalated waits.","Rare does not imply invalid.","Subtract standard minutes from total minutes.")],
        [sum(times),round(sum(times)/len(times),2),5.0,5,30,sum(t>5 for t in times),140],
        "Communicate the {2}-minute median alongside the {1}-minute mean. Keep the full {0} customer-minutes in the burden report, including {6} escalation minutes.",
        "Compare the median with the 90th percentile before proposing a service promise.","Minimum, Maximum, and Range")


def spread():
    rng=Random(5115)
    rows=[[f"D{i:03}",["Dock A","Dock B"][i%2],rng.randint(16,28) if i%2==0 else rng.randint(8,48)] for i in range(80)]
    times=[r[2] for r in rows]
    return study(15,"Minimum, Maximum, and Range","Statistics","dispersion",
        "A freight terminal schedules a 30-minute unloading slot. Two docks handle comparable loads. The scheduler suspects one has much less predictable clearance.",
        "Measure the observed spread and identify the dock to investigate before revising slot lengths.",
        "Each record is a completed unloading. Longer than 30 minutes counts as an overrun.",
        "A range measures endpoint separation. A series of 12, 14 and 25 has a range of 13 minutes. It does not reveal how often delays occur.",
        dict(job="Shipment key",dock="Unloading bay",minutes="Elapsed unloading minutes"),rows,"overrun",[max(0,t-30) for t in times],"slots.csv",[
            intake("Find the shortest unloading in minutes.",'df.minutes.min()',"Establish the lower endpoint.","Take the minimum duration.","The first source row need not be shortest.","Sort ascending."),
            question("What was the longest unloading?",'df.minutes.max()',"Determine the upper endpoint.","max","Inspect the largest observed duration.","It is not a future guarantee.","Use nlargest(1)."),
            question("Report the overall range.",'df.minutes.max()-df.minutes.min()',"Measure separation in minutes.","max and min","Subtract the shortest from the longest.","Do not add one to elapsed time.","Use numpy.ptp."),
            question("Give Dock A's range.",'df.loc[df.dock=="Dock A","minutes"].agg(lambda x: x.max()-x.min())',"Compare like operations.","agg with a function","Calculate maximum minus minimum on the selected Dock A durations.","Do not use the overall minimum.","Subtract min from max on the filtered column."),
            question("Give Dock B's range.",'df.loc[df.dock=="Dock B","minutes"].max()-df.loc[df.dock=="Dock B","minutes"].min()',"Compare the second bay.","loc","Use the same bay for both endpoints.","A mixed-bay span cannot identify the source.","Group by dock before finding extrema."),
            assignment("Calculate overrun as minutes beyond 30, floored at zero. Give total overrun minutes.","overrun",'(df.minutes-30).clip(lower=0)','df.overrun.sum()',
                       "A fast job cannot cancel a previous delay.","clip","Keep only positive excess minutes.","Sum the excess.","Netting early finishes understates delays.","Select late jobs first."),
            question("How many jobs exceeded the slot?",'df.overrun.gt(0).sum()',"Complement extremes with frequency.","gt","Count positive overruns.","Exactly 30 fits.","Count durations above 30.")],
        [min(times),max(times),max(times)-min(times),max(times[::2])-min(times[::2]),max(times[1::2])-min(times[1::2]),sum(max(0,t-30) for t in times),sum(t>30 for t in times)],
        "Investigate Dock B first. Its range is {4} minutes versus {3} at Dock A. Review the {6} overruns for load mix before changing the schedule.",
        "Compare the middle 50% of durations to see whether a single job explains the range.","Identifying Missing Values")


MORE=[revenue,discounts,salaries,waits,spread]


def missing():
    rng=Random(5116)
    rows=[[f"C{i:03}","Kiosk" if i%2 else "App","" if i%10==0 else str(rng.randrange(1,6)),
           "Open" if i%5==0 else "Closed"] for i in range(100)]
    flags=[int(r[2]=="") for r in rows]
    case=study(16,"Identifying Missing Values","Data cleaning","missing-rates",
        "A ferry operator wants to compare passenger ratings by channel. Some open service cases have no rating. A missing rating is not a zero.",
        "Diagnose whether missing ratings are evenly distributed. Produce a coverage flag without dropping any cases.",
        "Each case allows one optional rating. Open means the desk has not yet closed the request.",
        "Use df.isna() to turn absence into True. A column mean of these flags gives a fraction. Compare within channels before drawing conclusions.",
        dict(case="Service case ID",channel="Kiosk or App",rating="Optional score, 1 to 5",status="Case progress"),
        rows,"unrated",flags,"coverage.csv",[
            intake("How many ratings are observed?",'df.rating.count()',"Determine the usable denominator.","count excludes blanks read as missing.","len includes every case.","Use notna and sum."),
            question("How many ratings are missing?",'df.rating.isna().sum()',"Quantify missing evidence.","isna","Count True values in the missing mask.","Comparisons with NaN are unreliable.","Subtract count from len."),
            question("Give the missing percentage across all cases.",'df.rating.isna().mean()*100',"Measure overall exposure.","Boolean mean","Average flags and convert to percent.","A fraction must be multiplied by 100.","Divide missing by all cases."),
            question("How many App cases are missing a rating?",'df.loc[df.channel=="App","rating"].isna().sum()',"Find channel concentration.","loc","Restrict to App before counting nulls.","Apply the mask to the same table.","Group flags by channel."),
            question("What percentage of open cases lack a rating?",'df.loc[df.status=="Open","rating"].isna().mean()*100',"Use a relevant denominator.","loc and mean","Average missing indicators among open cases.","Dividing by all rows changes the question.","Build a cross-tab by status."),
            assignment("Add unrated as 1 for missing scores and 0 otherwise. Report its sum.","unrated",'df.rating.isna().astype(int)','df.unrated.sum()',
                       "Carry uncertainty into later analysis.","isna and astype","Create flags without changing ratings.","Reconcile flagged count to null count.","Keep observed ratings unchanged.","Use where on a column of zeros."),
            question("How many unrated cases are already closed?",'df.loc[df.status=="Closed","unrated"].sum()',"Separate collection gaps from open cases.","loc","Sum flags only on closed cases.","A missing rating alone cannot prove dissatisfaction.","Inspect the cross-tab of status and unrated.")],
        [90,10,10.0,10,50.0,10,0],"All {1} missing ratings are from App requests still open. Report coverage beside observed satisfaction and reassess after closure.",
        "Compare the average rating under hypothetical scores of 1 and 5 for unresolved cases.","Handling Missing Values",
        issues=[dict(row=i,field="rating",reason="No response recorded") for i in range(0,100,10)])

    case["tasks"][0]["code"]=case["tasks"][0]["code"].replace('pd.read_csv("raw_dataset.csv")','pd.read_csv("raw_dataset.csv", dtype={"rating":"Int64"})')
    case["tasks"][0]["explanation"][0]="Use nullable Int64 for rating so blanks stay missing and whole scores keep their format."
    return case


def impute():
    rng=Random(5117)
    rows=[[f"R{i:03}","Hill" if i%2 else "City","" if i%8==0 else str(rng.randrange(18,31) if i%2==0 else rng.randrange(35,51))] for i in range(80)]
    observed=[int(r[2]) for r in rows if r[2]]
    typical=int(median(int(r[2]) for r in rows if r[2] and r[1]=="City"))
    plan=[int(r[2]) if r[2] else typical for r in rows]
    case=study(17,"Handling Missing Values","Data cleaning","group-fill",
        "A courier dispatcher lost some City travel times during a device outage. Management approves the City median for a temporary staffing scenario only.",
        "Estimate the workload missing from the schedule while preserving recorded durations and documenting the assumption.",
        "One trip per row. The known outage affects City devices. Hill trips normally take longer. Use the lower whole minute if the City median is fractional.",
        "A group median respects route differences. Try df.groupby('zone')['minutes'].median(). Keep estimates in another column so an audit can always recover the original.",
        dict(trip="Trip code",zone="City or Hill",minutes="Observed travel minutes, blank during outage"),
        rows,"plan_minutes",plan,"staffing.csv",[
            intake("How many trip times are missing?",'df.minutes.isna().sum()',"Determine the outage scope.","Count missing times.","Zero is an observed duration.","Compare count and size."),
            question("How many Hill trips lack times?",'df.loc[df.zone=="Hill","minutes"].isna().sum()',"Check whether the City assumption applies.","loc","Count missing values for Hill only.","A route label alone does not guarantee coverage.","Check group counts versus sizes."),
            question("How many minutes were actually observed in total?",'int(df.minutes.sum())',"Provide the measured baseline.","sum","Add known whole minutes. Missing values are skipped.","Do not label the partial sum as full workload.","Filter to observed records first."),
            question("Report the approved whole-minute City estimate.",'int(df.loc[df.zone=="City","minutes"].median())',"Estimate from comparable trips.","median","Use the middle of observed City times and take the lower whole minute.","Using Hill timings would distort the estimate.","Order City values and inspect the central positions."),
            assignment("Create plan_minutes using the approved estimate only for blanks. What is total planned workload?","plan_minutes",
                       'df.minutes.fillna(int(df.loc[df.zone=="City","minutes"].median())).astype(int)','df.plan_minutes.sum()',
                       "Build a separate planning scenario.","fillna","Fill the verified City gaps while retaining raw minutes.","Total the planning column.","Never overwrite observations with the median.","Assign the replacement only where isna is true."),
            question("How many minutes of the plan are imputed?",'df.loc[df.minutes.isna(),"plan_minutes"].sum()',"Separate estimates from measurements.","isna and loc","Sum only values at the original gaps.","Find gaps in the source column.","Subtract observed total from plan."),
            question("How many original blanks remain in minutes after planning?",'df.minutes.isna().sum()',"Preserve evidence for review.","isna","Recount original nulls after the new column is created.","A filled source loses the audit trail.","Match missing row keys to the source.")],
        [10,0,sum(observed),typical,sum(plan),10*typical,10],
        "Budget {4} minutes provisionally. Label {5} minutes as estimated and compare against device logs when restored.",
        "Estimate the sensitivity of the workload to a ten-minute traffic delay on each missing trip.","Identifying Duplicate Records",
        issues=[dict(row=i,field="minutes",reason="City device outage") for i in range(0,80,8)])

    case["tasks"][0]["code"]=case["tasks"][0]["code"].replace('pd.read_csv("raw_dataset.csv")','pd.read_csv("raw_dataset.csv", dtype={"minutes":"Int64"})')
    case["tasks"][0]["explanation"][0]="Use Pandas nullable Int64 for minutes so observed times retain integer formatting."
    return case


def duplicate_review():
    rng=Random(5118)
    rows=[[f"A{i:03}",f"INV{i//2:03}",["Box","Tape"][i%2],rng.randint(1,8)] for i in range(80)]
    for i in (9,21,47,73):
        rows[i][1:]=rows[i-1][1:]
    flags=[int(sum(other[1:]==r[1:] for other in rows)>1) for r in rows]
    return study(18,"Identifying Duplicate Records","Data cleaning","duplicate-proof",
        "A packaging wholesaler notices repeated invoice numbers. Each invoice can legitimately have two lines. Four pairs match on all commercial fields but have different audit keys.",
        "Separate repeated invoices from suspected repeated lines. Flag every member of a suspect pair and retain all evidence.",
        "One imported line per audit key. No replay has been confirmed. Business similarity is defined by invoice, product and quantity together.",
        "Two customers can buy the same thing. A key identifies the event. duplicated(subset=..., keep=False) flags both sides of a possible replay for review.",
        dict(audit="Unique import key",invoice="Invoice header",product="Box or Tape",qty="Units"),
        rows,"review",flags,"suspects.csv",[
            intake("How many different invoices arrived?",'df.invoice.nunique()',"Establish the header grain.","Count distinct invoice numbers.","Line count overstates invoices.","Count invoice groups."),
            question("How many rows share an invoice number with another row?",'df.invoice.duplicated(keep=False).sum()',"See why invoice alone is too broad.","duplicated","Flag every occurrence of each repeated invoice.","Default keep excludes first occurrences.","Compare group size to one."),
            question("How many full rows match including audit key?",'df.duplicated(keep=False).sum()',"Distinguish exact copies from similar events.","DataFrame.duplicated","Compare every field.","Unique audit keys can conceal repeated business facts.","Compare row and distinct audit counts."),
            question("Using invoice, product and qty, how many occurrences come after the first matching row?",'df.duplicated(["invoice","product","qty"]).sum()',"Count excess occurrences.","duplicated","Use the three-field key and default keep first.","Excess counts omit the first member of each pair.","Subtract distinct business combinations from row count."),
            assignment("Create review as 1 on every suspect row and 0 elsewhere. How many rows need review?","review",'df.duplicated(["invoice","product","qty"],keep=False).astype(int)','df.review.sum()',
                       "Investigators need both records.","duplicated with keep=False","Exclude audit from the comparison and mark every pair member.","Count the flags.","Do not delete suspected repeats.","Use group size via transform."),
            question("How many invoice headers need investigation?",'df.loc[df.review==1,"invoice"].nunique()',"Estimate follow-up calls.","nunique","Count affected invoices only.","A pair needs one invoice review.","Group flagged rows by invoice."),
            question("How many units sit on flagged rows, counting both sides?",'df.loc[df.review==1,"qty"].sum()',"Measure exposure without claiming a loss.","loc and sum","Sum quantities on all review rows.","Exposure is not confirmed overstatement.","Multiply qty by the review flag and sum.")],
        [40,80,0,4,8,4,sum(r[3]*v for r,v in zip(rows,flags))],
        "Investigate {5} invoices covering {6} units. Retain both lines until the order slips establish what actually shipped.",
        "Explain which extra evidence would let you confirm a retransmission.","Removing Confirmed Duplicates",
        issues=[dict(row=i,reason="Repeated commercial fields, unresolved") for i,v in enumerate(flags) if v])


def replays():
    rng=Random(5119)
    rows=[[f"X{i:03}",f"PAY{i:03}",rng.randrange(1,20)*50,"Original"] for i in range(60)]
    rows+=[[f"X{60+j:03}",rows[i][1],rows[i][2],"Replay"] for j,i in enumerate([2,5,8,10,27,36])]
    result=study(19,"Removing Confirmed Duplicates","Data cleaning","duplicate-proof",
        "A parking payment gateway certifies six repeated transmissions. A signed log marks them Replay. Several independent customers paid the same fee.",
        "Remove only certified transmissions and reconcile the impact on remitted cash.",
        "Each transmission has a unique key. A Replay is removable only if exactly one original payment with the same reference and fee exists. Export only original records.",
        "Do not deduplicate by amount. Use payment and fee together to match a replay to evidence. Keep the original download for audit.",
        dict(transmission="Unique import line",payment="Gateway reference",fee="Collected PHP",log="Original or certified Replay"),
        rows,"keep",[int(r[3]=="Original") for r in rows],"remittance.csv",[
            intake("How much does the uncorrected fee column total?",'df.fee.sum()',"Establish the pre-correction amount.","Include all transmissions in the baseline.","This is not the amount to remit.","Compute the two log subtotals."),
            question("Count certified replays.",'df.log.eq("Replay").sum()',"Quantify the approved scope.","eq","Count Replay labels.","Repeated prices do not prove duplication.","Read log frequencies."),
            question("How many original rows have a repeated payment reference among originals after the first occurrence?",'df.loc[df.log=="Original","payment"].duplicated().sum()',"Verify uniqueness before relying on originals.","duplicated","Test only original payment keys.","Do not mix transmissions during this test.","Compare original count and unique references."),
            step("How many replays match a unique original on payment and fee?",
                 'matches = df[df.log=="Replay"].merge(df[df.log=="Original"], on=["payment","fee"], validate="many_to_one")\nprint(len(matches))',
                 "Require evidence before removing an entry.","merge with validate",
                 ["Match on both facts and require an unambiguous right side.","Check the matched count equals the approved replay count."],
                 "Stop if any match fails.","Look up each pair in the original register."),
            question("What amount in pesos belongs to verified replays?",'matches.fee.sum()',"Create a correction bridge.","sum","Add fees on matched replays.","Do not double the correction by counting originals.","Sum the verified replay subset."),
            step("After confirming every match, retain originals and add keep set to 1. What is corrected cash?",
                 'assert len(matches)==df.log.eq("Replay").sum()\ndf = df.loc[df.log=="Original"].copy()\ndf["keep"] = 1\nprint(df.fee.sum())',
                 "Release the verified transaction population.","loc with copy",
                 ["Stop on unmatched replays.","Keep original rows in a new table.","Record the keep flag.","Sum released amounts."],
                 "Never rely on source order for the survivor.","Use an approved list of transmission keys to exclude."),
            question("How many original rows share a fee with another original?",'df.fee.duplicated(keep=False).sum()',"Demonstrate why amount-only rules fail.","duplicated","Count all repeated amounts in the corrected ledger.","Repeated fees are legitimate.","Inspect fee frequencies greater than one.")],
        [sum(r[2] for r in rows),6,0,6,sum(r[2] for r in rows[60:]),sum(r[2] for r in rows[:60]),sum(sum(x[2]==r[2] for x in rows[:60])>1 for r in rows[:60])],
        "Remove the six documented replays worth ₱{4:,}. Remit ₱{5:,}. Preserve all independently verified payments, even the {6} with repeated fees.",
        "What would happen if one replay had a different price? Write a release-blocking test.","Correcting Data Types",
        issues=[dict(row=i,reason="Gateway-confirmed replay") for i in range(60,66)])
    result["result"]=result["result"][:60]
    result["answers"][-1]=60
    return result


MORE.extend([missing,impute,duplicate_review,replays])


def types():
    rng=Random(5120)
    rows=[[f"Z{i:03}",rng.choice(["Pickup","Express"]),f"{rng.randint(1,5)*500:,} PHP"] for i in range(65)]
    amounts=[int(r[2].split()[0].replace(",","")) for r in rows]
    return study(20,"Correcting Data Types","Data cleaning","numeric-repair",
        "A Bacolod retailer received peso amounts as formatted strings. Text sorting and addition give misleading results.",
        "Convert the amounts to whole pesos and identify the share of collections coming from large orders.",
        "One settled receipt per row. A comma is a thousands separator. The approved currency suffix is PHP.",
        "A value like '1,500 PHP' contains text. Remove the confirmed suffix and separator, then parse strictly. Keep the original column for comparison.",
        dict(receipt="Receipt code",channel="Fulfillment route",amount="Currency string"),rows,"amount_php",amounts,"numeric.csv",[
            intake("How many amount fields end in the exact suffix ' PHP'?",'df.amount.str.endswith(" PHP").sum()',"Confirm a single currency convention.","Count confirmed suffixes.","Do not remove letters from unknown currency codes.","Inspect the last four characters."),
            question("How many values contain thousands separators?",'df.amount.str.contains(",",regex=False).sum()',"Check the extent of formatting.","str.contains","Look for literal commas.","CSV readers already handle quoted fields.","Count strings with one or more commas."),
            question("How many amounts fail direct numeric conversion?",'pd.to_numeric(df.amount,errors="coerce").isna().sum()',"Measure the cost of parsing too early.","pd.to_numeric","Temporarily mark unparseable strings and count them.","Do not save coerced nulls over the source.","Try strict conversion on a small sample."),
            step("Create amount_php as whole pesos. Report its minimum.",
                 'digits = df.amount.str.removesuffix(" PHP").str.replace(",","",regex=False)\ndf["amount_php"] = pd.to_numeric(digits,errors="raise")\nprint(df.amount_php.min())',
                 "Reject unexpected formats rather than silently losing money.","removesuffix and to_numeric",
                 ["Strip the known suffix and thousands separator only.","Parse the remaining digits or raise an error.","Read the smallest amount."],
                 "Deleting every nondigit could erase a minus sign.","Use a verified currency parser with the same convention."),
            question("How many orders are worth at least ₱2,000?",'df.amount_php.ge(2000).sum()',"Measure the large-order count.","ge","Compare numbers to the inclusive threshold.","Text order differs from amount order.","Filter using >=."),
            question("Give total settled pesos.",'df.amount_php.sum()',"Reconcile collections.","sum","Sum the numeric column.","Adding the original strings joins text.","Group by value and multiply by count."),
            question("Give total pesos for orders worth ₱2,000 or more.",'df.loc[df.amount_php>=2000,"amount_php"].sum()',"Check concentration of value.","loc","Sum only qualifying values.","Do not multiply the threshold by the count.","Subtract the smaller orders from the total.")],
        [65,sum(x>=1000 for x in amounts),65,min(amounts),sum(x>=2000 for x in amounts),sum(amounts),sum(x for x in amounts if x>=2000)],
        "Large orders supply ₱{6:,} of ₱{5:,}. Reconcile them first when cash review time is limited, then check the smaller receipts.",
        "Calculate the percentage of revenue and percentage of orders in the large group.","Cleaning Text Data",
        issues=[dict(field="amount",scope="All records",reason="Formatted as text with PHP suffix")])


def text_cleanup():
    rng=Random(5121)
    names=["Davao City"," davao city ","DAVAO CITY","Tagum"," TAGUM","tagum "]
    rows=[[f"N{i:03}",rng.choice(names),rng.choice([5,10,20])] for i in range(100)]
    cleaned=[r[1].strip().title() for r in rows]
    return study(21,"Cleaning Text Data","Data cleaning","text-repair",
        "A florist split deliveries across several spellings of two cities. Fleet planners need one confirmed destination label per city.",
        "Repair spacing and capitalization and compare the original and corrected Davao dispatch count.",
        "Each order requires one stop. Dispatch confirmed the only two city names are Davao City and Tagum. Spaces inside a name are significant.",
        "Like trimming the edges of a label, strip removes outside spaces. title capitalizes words, so use it only when the approved names allow that convention.",
        dict(order="Florist ticket",city="Source destination spelling",stems="Flowers ordered"),rows,"destination",cleaned,"destinations.csv",[
            intake("Count distinct raw city strings.",'df.city.nunique()',"Measure fragmentation.","Count literal spellings.","Whitespace is part of a string.","Inspect value_counts."),
            question("How many rows have outer spaces?",'df.city.ne(df.city.str.strip()).sum()',"Locate the trimming effect.","str.strip","Count differences before and after trimming.","Interior spaces must remain.","Use separate left and right trimming."),
            question("How many raw entries match Davao City exactly?",'df.city.eq("Davao City").sum()',"Reproduce the flawed old count.","eq","Count exact case-sensitive matches.","Substring searches can inflate the baseline.","Read the exact frequency."),
            assignment("Create destination with trimmed, approved capitalization. How many distinct destinations remain?","destination",'df.city.str.strip().str.title()','df.destination.nunique()',
                       "Restore the two approved groups.","str.strip and str.title","Trim then title-case each value.","Count corrected spellings.","Never use title on unknown codes.","Map the six known variants explicitly."),
            question("How many corrected Davao City stops are needed?",'df.destination.eq("Davao City").sum()',"Set the stop workload.","eq","Count corrected destination matches.","Compare the same city name.","Read normalized frequencies."),
            question("How many stems are destined for Tagum?",'df.loc[df.destination=="Tagum","stems"].sum()',"Translate stops into load.","loc","Sum stems on Tagum rows.","A stop can carry several stems.","Group by destination and sum stems."),
            question("How many source spellings changed?",'df.city.ne(df.destination).sum()',"Document the edit count.","ne","Compare raw and clean side by side.","Do not count only whitespace differences.","Count rows outside the two approved raw spellings.")],
        [len(set(r[1] for r in rows)),sum(r[1]!=r[1].strip() for r in rows),sum(r[1]=="Davao City" for r in rows),2,cleaned.count("Davao City"),sum(r[2] for r,c in zip(rows,cleaned) if c=="Tagum"),sum(r[1]!=c for r,c in zip(rows,cleaned))],
        "Plan for {4} Davao City stops instead of {2}. Send {5} stems to Tagum. Preserve source spellings to explain the shift.",
        "Simulate a new city with an acronym. Would title casing still be safe?","Standardizing Categories",
        issues=[dict(row=i,reason="Unapproved city spelling") for i,r in enumerate(rows) if r[1]!=cleaned[i]])


def categories():
    rng=Random(5122)
    labels={"CASH":"Cash","COD":"Cash","GC":"Wallet","EW":"Wallet","CC":"Card"}
    rows=[[f"Y{i:03}",rng.choice([*labels,"XX"]),rng.randint(1,20)*45] for i in range(76)]
    channel=[labels.get(r[1],"Review") for r in rows]
    return study(22,"Standardizing Categories","Data cleaning","category-repair",
        "A Tacloban market combines payment exports from two tills. A new code XX appeared during a software upgrade.",
        "Apply an approved crosswalk and reconcile the unassigned amount without guessing what XX means.",
        "One posted receipt per row. CASH and COD mean Cash, GC and EW mean Wallet, CC means Card. Route all other codes to Review.",
        "Mapping is a translation table. Series.map returns a missing value when a key is unknown. A separate Review group makes the uncertainty visible.",
        dict(receipt="Receipt ID",method="Original till code",php="Settled pesos"),rows,"channel",channel,"payments.csv",[
            intake("Count the observed source codes.",'df.method.nunique()',"Establish coverage before translating.","Count distinct method values.","The approved list can be shorter.","Inspect method frequencies."),
            question("Count codes on receipts that are not in the approved list.",'(~df.method.isin(["CASH","COD","GC","EW","CC"])).sum()',"Flag unsupported rows.","isin","Invert membership and count rows.","The question asks for receipts, not unique strings.","Filter for methods outside the approved set."),
            step("Create channel using the approved mapping and Review fallback. How many groups result?",
                 'mapping = {"CASH":"Cash","COD":"Cash","GC":"Wallet","EW":"Wallet","CC":"Card"}\ndf["channel"] = df.method.map(mapping).fillna("Review")\nprint(df.channel.nunique())',
                 "Protect the ledger from silent exclusions.","map and fillna",
                 ["Specify the approved codebook.","Assign Review only where the codebook failed.","Count all final groups."],
                 "Never treat unknown as Cash.","Use a validated lookup join and inspect left-only rows."),
            question("How many Wallet receipts are present?",'df.channel.eq("Wallet").sum()',"Combine aliases consistently.","eq","Count the normalized Wallet group.","GC alone misses EW.","Count both raw wallet codes."),
            question("Give pesos recorded as Cash.",'df.loc[df.channel=="Cash","php"].sum()',"Set the cash reconciliation control.","loc","Include both approved cash codes.","COD has a different name but the same settlement group.","Read the Cash grouped subtotal."),
            question("Give pesos requiring attribution review.",'df.loc[df.channel=="Review","php"].sum()',"Quantify exposure.","loc and sum","Sum only the Review group.","An unknown method does not invalidate the receipt.","Subtract approved group totals from all sales."),
            question("What net difference remains between all grouped pesos and the source total?",'df.groupby("channel").php.sum().sum()-df.php.sum()',"Reconcile the translation.","groupby","Sum each group, then compare their total to raw receipts.","Grouping missing labels can drop unresolved amounts.","Verify the same receipt IDs before and after.")],
        [6,channel.count("Review"),4,channel.count("Wallet"),sum(r[2] for r,c in zip(rows,channel) if c=="Cash"),sum(r[2] for r,c in zip(rows,channel) if c=="Review"),0],
        "Reconcile ₱{4:,} as Cash. Ask the till owner to clarify ₱{5:,} under Review. The all-channel difference is ₱{6}.",
        "Compare wallet share using all payments versus only approved groups.","Creating Bar Charts",
        issues=[dict(row=i,reason="Unknown method") for i,c in enumerate(channel) if c=="Review"])


MORE.extend([types,text_cleanup,categories])


def bars():
    rng=Random(5123)
    rows=[[f"U{i:03}",["Iloilo","Roxas","Kalibo"][i%3],rng.randint(10,35),rng.randrange(0,6)] for i in range(90)]
    sales=[r[2]-r[3] for r in rows]
    totals={name:sum(v for r,v in zip(rows,sales) if r[1]==name) for name in ["Iloilo","Roxas","Kalibo"]}
    first=max(totals,key=totals.get)
    last=min(totals,key=totals.get)
    return study(23,"Creating Bar Charts","Data visualization","bar-view",
        "A bakery supplies three Panay kiosks. Operations wants a simple comparison of sold loaves over the same 30 trading days.",
        "Build a zero-based bar chart and identify where to investigate a larger allocation first.",
        "Each shop submits one row per trading day. Unsold bread is returned to the bakery. No other movements occurred.",
        "A bar length represents a total. Set a common baseline at zero so a small gap between sites stays small. Use explicit units in the label.",
        dict(report="Daily report key",shop="Kiosk",delivered="Loaves supplied",back="Unsold returns"),
        rows,"sold",sales,"kiosks.csv",[
            intake("How many shops must appear in the chart?",'df.shop.nunique()',"Check chart coverage.","Count shop names.","One bar per row is too detailed.","Read the shop frequency table."),
            question("How many daily reports does the least represented shop have?",'df.shop.value_counts().min()',"Check equal exposure.","value_counts","Take the smallest reporting count.","Different observation windows can distort totals.","Count records grouped by shop."),
            assignment("Create sold as delivered less back. Give loaves sold across the network.","sold",'df.delivered-df.back','df.sold.sum()',
                       "Chart net units moved.","Subtraction","Deduct returns from each delivery.","Add across all shops.","Supplied units can overstate sales.","Subtract total returns from deliveries."),
            step("Aggregate by shop and draw descending bars with a zero baseline and units. Save chart.png. Which shop leads?",
                 'import matplotlib.pyplot as plt\ntotals = df.groupby("shop").sold.sum().sort_values(ascending=False)\nax = totals.plot.bar(rot=0, color="#087f8c")\nax.set(ylabel="Loaves sold", title="Panay kiosks · 30 days", ylim=(0,None))\nplt.tight_layout()\nplt.savefig("chart.png")\nplt.show()\nprint(totals.index[0])',
                 "Rank independent categories with honest bar lengths.","groupby and plot.bar",
                 ["Load plotting tools.","Sum sold by kiosk and sort largest first.","Draw vertical bars with horizontal labels.","Name the unit and period and start at zero.","Fit text within the figure.","Save before displaying.","Render the chart.","Read the leading shop name."],
                 "A truncated axis exaggerates small differences.","Use horizontal bars for longer labels."),
            question("What height in loaves does the tallest bar represent?",'totals.max()',"Confirm the numeric label.","max","Read the greatest aggregated value.","The maximum daily observation is different.","Read the first sorted subtotal."),
            question("Which shop is last in the displayed order?",'totals.index[-1]',"Check the lower end.","Index position","Select the final label.","Use the index, not the count.","Find idxmin on totals."),
            question("How many loaves separate the tallest and shortest bars?",'totals.max()-totals.min()',"Quantify the visual gap.","max and min","Subtract the two bar heights.","The difference is not a percentage.","Subtract last subtotal from first.")],
        [3,30,sum(sales),first,totals[first],last,totals[first]-totals[last]],
        "Read the three bars from zero. {3} leads with {4} loaves, {6} above {5}. Check days sold out before reallocating stock. The chart itself is for self-review.",
        "Redraw using sell-through percentages. Explain any ranking change.","Creating Line Charts",chart=True)


def trend():
    rng=Random(5124)
    rows=[[f"A{i:03}",f"2026-04-{i//2+1:02}",["AM","PM"][i%2],rng.randint(12,20)+i//4] for i in range(60)]
    rng.shuffle(rows)
    totals={r[1]:sum(x[3] for x in rows if x[1]==r[1]) for r in rows}
    return study(24,"Creating Line Charts","Data visualization","line-view",
        "A Puerto Princesa ticket office sends shifts in upload order. A manager suspects daily bookings rose over April and needs a chronological view.",
        "Plot a single total for each day and compare the first and last seven days before recommending a staffing review.",
        "Two shifts cover every day in April. No dates are omitted. Preserve shift observations and attach the daily total to each row.",
        "Connecting points makes a claim about sequence. Parse dates before sorting. A duplicated daily total on two shifts is a label for each shift, not another sale.",
        dict(shift="Shift identifier",day="ISO trading day",period="AM or PM",tickets="Shift ticket count"),
        rows,"day_total",[totals[r[1]] for r in rows],"timeline.csv",[
            intake("How many different days appear?",'df.day.nunique()',"Check calendar coverage.","Count distinct daily keys.","Two records can represent one day.","Count date groups."),
            question("How many repeated day and period pairs occur after the first?",'df.duplicated(["day","period"]).sum()',"Detect repeated shifts.","duplicated","Use the compound shift key.","A repeated date alone is expected.","Compare unique pairs to number of records."),
            assignment("Attach day_total to each shift. Give the daily total on April 1.","day_total",'df.groupby("day").tickets.transform("sum")','df.loc[df.day=="2026-04-01","day_total"].iloc[0]',
                       "Retain shift detail for drill-down.","groupby.transform","Broadcast each day's sum back to both shifts.","Read one copy for April 1.","Never add two copies of a total.","Merge a validated daily lookup."),
            step("Plot daily tickets in date order with axis labels. Save chart.png. Report April 30 tickets.",
                 'import matplotlib.pyplot as plt\ndaily = df.groupby(pd.to_datetime(df.day)).tickets.sum().sort_index()\nax = daily.plot(marker="o", figsize=(9,4))\nax.set(title="April ticket volume", ylabel="Tickets per day", xlabel="Trading day")\nplt.tight_layout()\nplt.savefig("chart.png")\nplt.show()\nprint(daily.iloc[-1])',
                 "Time order is essential to interpreting a trend.","to_datetime and Series.plot",
                 ["Import Matplotlib.","Parse dates and sum original shift counts by day in chronological order.","Draw a line with a marker per observation.","State period, measure and date axis.","Make room for labels.","Store the PNG.","Display the trend.","Read the last point."],
                 "Joining shifts in upload order creates an artificial zigzag.","Sort an aggregated table by parsed date and call plt.plot."),
            question("How many daily points exceed 55 tickets?",'daily.gt(55).sum()',"Check frequency of high-load days.","gt","Count totals strictly above the threshold.","Count days rather than shifts.","Filter above 55 and count rows."),
            question("How many tickets sold in the first seven days?",'daily.head(7).sum()',"Compare equal observation periods.","head","Add the first seven sorted daily points.","The first seven upload rows are shifts.","Select April 1 through April 7."),
            question("How many tickets sold in the last seven days?",'daily.tail(7).sum()',"Measure recent workload.","tail","Add the last seven points.","Do not compare seven days to the full month.","Select April 24 through 30.")],
        [30,0,totals["2026-04-01"],totals["2026-04-30"],sum(t>55 for t in totals.values()),sum(sorted(totals.items())[i][1] for i in range(7)),sum(v for _,v in sorted(totals.items())[-7:])],
        "The first seven days sold {5} tickets and the last seven sold {6}. Review staffing for peak dates. One month cannot establish seasonality. Inspect the saved chart yourself.",
        "Overlay a trailing seven-day mean and explain its delay.","Exporting a Cleaned Dataset",chart=True)


def release():
    rng=Random(5125)
    rows=[[f"B{i:04}",rng.choice(["West"," East ","WEST","East"]),rng.randint(2,20),rng.choice([80,120])] for i in range(88)]
    result=[[r[0],r[1].strip().title(),r[2],r[3],r[2]*r[3]] for r in rows]
    case=study(25,"Exporting a Cleaned Dataset","Data cleaning","exports",
        "A Zamboanga school book fair needs a clean supplier statement. Mixed desk spellings previously split commissions.",
        "Deliver an approved UTF-8 export and verify the exact IDs and totals on disk.",
        "Each receipt covers a quantity of one title at a price per copy. The owner approved West and East as the only two desks.",
        "An export is a handoff. Read the delivered file into a new variable. Compare keys, counts and signed totals with your working table before releasing it.",
        dict(receipt="Unique sale",desk="Raw sales desk",copies="Number sold",unit_php="Price per book"),rows,"line_php",[r[4] for r in result],"release.csv",[
            intake("How many raw desk labels appear?",'df.desk.nunique()',"Profile label variation.","Count the exact desk strings.","Title case alone does not trim spaces.","List the unique values."),
            step("Standardize desk in the working table to East or West. Count unapproved labels left.",
                 'df["desk"] = df.desk.str.strip().str.title()\nprint((~df.desk.isin(["East","West"])).sum())',
                 "Regroup the approved aliases.","strip, title and isin",
                 ["Clean only the working copy.","Count values outside the permitted set."],"Do not overwrite the raw file.","Map each approved alias explicitly."),
            assignment("Add line_php as copies times unit_php. What is total revenue?","line_php",'df.copies*df.unit_php','df.line_php.sum()',
                       "Give the supplier a checkable extension.","Multiplication","Value each receipt at its own price.","Sum revenue.","Do not average prices without weights.","Group quantity by price."),
            question("Give East revenue in pesos.",'df.loc[df.desk=="East","line_php"].sum()',"Check the desk reconciliation.","loc","Sum all approved East labels.","Calculate after normalization.","Group by desk."),
            step("Export release.csv without index, reopen it and report its column count.",
                 'df.to_csv("release.csv",index=False,encoding="utf-8")\ncheck = pd.read_csv("release.csv",dtype={"receipt":"string"})\nprint(check.shape[1])',
                 "Validate the delivered representation.","to_csv and read_csv",["Write only approved fields.","Read key strings from the saved export.","Check the second dimension."],
                 "An extra index produces an unexpected column.","Inspect the CSV header with csv.reader."),
            question("How many receipt codes are lost or newly introduced?",'len(set(df.receipt) ^ set(check.receipt))',"Check identity despite any reordering.","Set symmetric difference","Count keys found on just one side.","Set checks alone ignore duplicates.","Outer join distinct keys with an indicator."),
            question("What is exported revenue minus working revenue?",'check.line_php.sum()-df.line_php.sum()',"Confirm the peso bridge.","sum","Compare reopened and working values.","Reading the working table twice proves nothing.","Reconcile desk subtotals separately.")],
        [4,0,sum(r[4] for r in result),sum(r[4] for r in result if r[1]=="East"),5,0,0],
        "Release the statement for ₱{2:,} only after the zero key difference and zero peso variance. Keep the raw spellings for traceability.",
        "Create a versioned Excel statement with a separate reconciliation tab.","Cleaning E-Commerce Customer Records",strict=True,
        issues=[dict(row=i,reason="Desk alias approved") for i,r in enumerate(rows) if r[1]!=result[i][1]])
    case["result"]=result
    case["tasks"][-1]=question("How many unique receipt IDs are in the reopened export?",'check.receipt.nunique()',
                               "Check multiplicity after testing the key set.","nunique","Count distinct delivered receipt codes and compare with row count.",
                               "A duplicate can coexist with an unchanged set.","Use duplicated on the key.")
    return case


MORE.extend([bars,trend,release])
