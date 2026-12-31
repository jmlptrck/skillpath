"""Deterministic synthetic operations ledgers. Input is validated JSON, never code."""
import csv
from datetime import date, timedelta
from decimal import Decimal
import io
import json
from pathlib import Path
from random import Random
import sys
from zipfile import ZIP_DEFLATED, ZipFile

SPEC = json.loads(Path(__file__).with_name("generator.json").read_text(encoding="utf8"))
TOWNS = ["Davao City", "Digos", "Tagum", "Iloilo City", "Cebu City", "Bacolod", "Cagayan de Oro"]
COLUMNS = {
    "event_id": "Text · unique event code", "day": "Local transaction date, YYYY-MM-DD",
    "site": "Philippine operating location", "customer_id": "Contract account in accounts.csv",
    "category": "Product or service", "quantity": "Count in the recorded unit",
    "unit": "Billing unit", "price_php": "Pesos per standard unit",
    "discount": "Fraction from zero through one", "net_php": "Signed pesos after discount",
    "kind": "Charge or Credit. Credits reverse the sign.", "evidence": "Independent source annotation"
}


def describe(cfg):
    org, event, labels, unit, low, high, *rest = SPEC["profiles"][cfg["industry"]]
    fields = COLUMNS.copy()
    fields["unit"] += f" · standard is {unit}. A kilo equals 1000 g. Other alternate units use an explicit multiplier."
    fields["category"] += " · " + labels.replace("|", ", ")
    fields["quantity"] += f" · usual range {low} to {high}, exception for approved bulk contracts"
    fields["price_php"] += f" · standard rates in category order {rest[0]}, {rest[1]}, {rest[2]}"
    return dict(scenario=f"{org} · Each of the {cfg['size']:,} rows is a {event} entry from 2026. {rest[-1]}",
                dictionary=fields,
                tasks=["Keep the source intact. Profile types, uniqueness, coverage and missing fields.",
                       "Check account membership against accounts.csv. Flag ambiguous identifiers for review.",
                       "Reconcile units and dates. Establish sign from kind. An approved bulk entry can be valid.",
                       "Audit net_php using quantity in standard units × price_php × (1 − discount), negative for credits.",
                       "Compare categories and sites with a justified chart. Report the effect of unresolved records.",
                       "Recommend one action for the stated decision. Identify the additional evidence needed."])


def plan(cfg):
    n = cfg["size"]
    assert 50 <= n <= 50000 and 0 <= cfg["seed"] <= 2147483647
    counts = {k:(n * cfg["rates"].get(k,0)+50)//100 for k in SPEC["issues"]}
    assert all(0 <= x <= n for x in counts.values()) and sum(counts.values()) <= n-2
    ids = list(range(2,n))
    Random(cfg["seed"] + 999).shuffle(ids)
    changes = {}
    for issue, count in counts.items():
        for _ in range(count):
            changes[ids.pop()] = issue
    return changes


def ledger(cfg):
    changes = plan(cfg)
    rng = Random(cfg["seed"])
    org, event, options, unit, low, high, *prices = SPEC["profiles"][cfg["industry"]]
    categories = options.split("|")
    for i in range(cfg["size"]):
        cat = rng.randrange(3)
        day = date(2026,1,1) + timedelta(days=rng.randrange(181))
        quantity = rng.randint(low, high)
        price = prices[cat]
        rate = rng.choice([0,0,0,5,10,15])
        sign = -1 if i==0 or (i>1 and rng.random()<.04) else 1
        if i==1:
            quantity = high*3
        net = sign*quantity*price*(100-rate)/100
        account = rng.randint(1,cfg["size"]//4)
        clean = dict(zip(COLUMNS,[f"E{i+1:06}",day.isoformat(),TOWNS[(account-1)%len(TOWNS)],
                                  f"C{account:05}",categories[cat],quantity,unit,price,rate/100,net,
                                  "Credit" if sign<0 else "Charge",
                                  "Approved bulk" if i==1 else "Credit memo" if sign<0 else "Receipt"]))
        if i==0:
            first = clean
        raw = clean.copy()
        issue = changes.get(i)
        match issue:
            case "missing": raw["price_php"] = ""
            case "duplicate": raw = first.copy()
            case "identifier": raw["event_id"] = first["event_id"]
            case "type": raw["quantity"] = f"{quantity} units"
            case "case": raw["category"] = raw["category"].swapcase()
            case "spaces": raw["site"] = " " + raw["site"] + "  "
            case "currency": raw["price_php"] = f"₱{price:,}"
            case "percent": raw["discount"] = f"{rate}%"
            case "mixed": raw["day"] = day.strftime("%d/%m/%Y")
            case "date": raw["day"] = "2026-02-30"
            case "category": raw["category"] = "Misc"
            case "negative": raw["quantity"] = -quantity
            case "impossible": raw["discount"] = 1.5
            case "outlier": raw["net_php"] = round(net * 1000, 2)
            case "units":
                raw["unit"] = "g" if unit=="kg" else f"0.1 {unit}"
                raw["quantity"] *= 1000 if unit=="kg" else 10
            case "calculation": raw["net_php"] = round(net + 100, 2)
            case "unmatched": raw["customer_id"] = "C99999"
            case "relationship": raw["customer_id"] = ""
        yield clean, raw, issue


def accounts(size):
    yield ["customer_id","site","contract"]
    for i in range(size//4):
        yield [f"C{i+1:05}",TOWNS[i%len(TOWNS)],["Direct","Partner","Corporate"][i%3]]


def starter(brief):
    cells = []
    def add(kind, text):
        cells.append(dict(cell_type=kind,source=text,metadata={},id=f"practice-{len(cells)}",
                          **({"outputs":[],"execution_count":None} if kind=="code" else {})))
    add("markdown","# Investigate the ledger\n\n"+brief["scenario"]+
        "\n\nExtract the pack first. Run cells in order with pandas installed. Each line is a ledger event.")
    add("code",'import pandas as pd\nraw = pd.read_csv("raw_dataset.csv", dtype="string")\naccounts = pd.read_csv("accounts.csv", dtype="string")\nwork = raw.copy()\nprint(work.shape)\nprint(work.head())')
    for task in brief["tasks"]:
        add("markdown",task)
        add("code","# Document your findings and try a check here.")
    return json.dumps(dict(nbformat=4,nbformat_minor=5,cells=cells,metadata={
        "kernelspec":dict(name="python3",display_name="Python 3",language="python")}))


def sheet(file, rows):
    from openpyxl import Workbook
    book = Workbook(write_only=True)
    tab = book.create_sheet("Data")
    for row in rows:
        tab.append(list(row))
    book.save(file)


def generate(cfg, action, path=None):
    brief=describe(cfg)
    if action=="preview":
        source=ledger(cfg)
        return dict(**brief,preview=[list(next(source)[1].values()) for _ in range(6)])
    path=Path(path)
    if action=="xlsx":
        from itertools import chain
        sheet(path,chain([COLUMNS],(raw.values() for _,raw,_ in ledger(cfg))))
        return {}
    assert action in ("pack","reference")
    with ZipFile(path,"w",ZIP_DEFLATED) as archive:
        reference = action=="reference"
        changes=io.StringIO()
        writer=csv.writer(changes)
        writer.writerow(["row_index","issue","changed_fields","original","observed"])
        total=Decimal(0)
        name="clean_reference.csv" if reference else "raw_dataset.csv"
        with archive.open(name,"w") as target, io.TextIOWrapper(target,encoding="utf8",newline="") as handle:
            table=csv.DictWriter(handle,fieldnames=list(COLUMNS))
            table.writeheader()
            for i,(clean,raw,issue) in enumerate(ledger(cfg)):
                table.writerow(clean if reference else raw)
                if reference:
                    total+=Decimal(str(clean["net_php"]))
                    if issue:
                        keys=[k for k in clean if clean[k]!=raw[k]]
                        writer.writerow([i,issue,"|".join(keys),json.dumps([clean[k] for k in keys]),
                                         json.dumps([raw[k] for k in keys])])
        if reference:
            archive.writestr("issue_log.csv",changes.getvalue())
            archive.writestr("controls.json",json.dumps(dict(net_php=str(total),configuration=cfg)))
        else:
            customers=io.StringIO()
            csv.writer(customers).writerows(accounts(cfg["size"]))
            archive.writestr("accounts.csv",customers.getvalue())
            archive.writestr("starter_notebook.ipynb",starter(brief))
            archive.writestr("data_dictionary.json",json.dumps(brief["dictionary"],indent=2,ensure_ascii=False))
            archive.writestr("instructions.md",brief["scenario"]+"\n\n"+"\n\n".join(brief["tasks"]))
            archive.writestr("requirements.txt","pandas==2.3.3\nopenpyxl==3.1.5\n")
    return {}


if __name__=="__main__":
    request=json.load(sys.stdin)
    print(json.dumps(generate(**request)))
