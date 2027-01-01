"""Aggregate an export from history.php. Money remains in integer centavos."""
from collections import Counter, defaultdict
from datetime import date, timedelta
import hashlib
import json
from pathlib import Path
from statistics import mean, median, quantiles
import sys


def prepare(raw):
    snapshot = json.loads(raw)
    if set(snapshot) != {"version", "lines", "stock"} or snapshot["version"] != 1:
        raise ValueError("Unknown snapshot")
    tickets = defaultdict(dict)
    for line in snapshot["lines"]:
        if set(line) != {"day","ticket","customer","sku","units","net","cogs"}:
            raise ValueError("Unexpected fields")
        if any(type(line[k]) is not int or line[k] < 1 for k in ("ticket","units","net","cogs")):
            raise ValueError("Expected positive integers in this sale-only period")
        customer = line["customer"].strip()
        sku = line["sku"].strip().upper()
        day = date.fromisoformat(line["day"])
        if not customer or sku not in {"A","B"}:
            raise ValueError("Missing customer or unknown SKU")
        ticket = tickets[line["ticket"]]
        if not ticket:
            ticket.update(day=day, customer=customer, items={})
        if ticket["day"] != day or ticket["customer"] != customer or sku in ticket["items"]:
            raise ValueError("Conflicting order header or repeated product")
        ticket["items"][sku] = line
    days = [t["day"] for t in tickets.values()]
    calendar = [date(2026,1,5)+timedelta(days=i) for i in range(182)]
    if sorted(days) != calendar or any(len(t["items"]) != 2 for t in tickets.values()):
        raise ValueError("This fixture requires a complete daily order with both products")
    return snapshot["stock"], tickets


def predict(series):
    # Predict each held-out week using only prior observations, then refit for next week.
    weekly = [sum(series[i:i+7]) for i in range(0, len(series), 7)]
    errors = [abs(weekly[i] - median(weekly[i-4:i])) for i in range(len(weekly)-4,len(weekly))]
    return {"next":median(weekly[-4:]), "mae":mean(errors)}


def summarize(tickets, start):
    customers = defaultdict(list)
    products = defaultdict(Counter)
    monthly = Counter()
    amounts = {}
    end = max(t["day"] for t in tickets.values())
    for key, ticket in tickets.items():
        if ticket["day"] < start:
            continue
        value = 0
        for sku, line in ticket["items"].items():
            products[sku].update(units=line["units"], profit=line["net"]-line["cogs"])
            value += line["net"]
        monthly[ticket["day"].strftime("%Y-%m")] += value
        customers[ticket["customer"]].append((ticket["day"], value))
        amounts[key] = value
    q1, _, q3 = quantiles(amounts.values(), method="inclusive")
    ceiling = q3 + 1.5*(q3-q1)
    rfm = {}
    for key, visits in customers.items():
        recency = (end - max(day for day,_ in visits)).days
        money = sum(v for _,v in visits)
        label = "Dormant" if recency > 28 else "Repeat" if len(visits) >= 2 else "Single visit"
        rfm[key] = [recency, len(visits), money, label]
    revenue = sum(amounts.values())
    profit = sum(p["profit"] for p in products.values())
    return dict(revenue=revenue, profit=profit, customers=len(customers), orders=len(amounts),
                margin=round(100*profit/revenue,2) if revenue else None, products=products,
                monthly=monthly, reviews={k:v for k,v in amounts.items() if v > ceiling},
                rfm=rfm, segments=Counter(x[3] for x in rfm.values()))


def analyze(raw):
    stock, tickets = prepare(raw)
    history = sorted(tickets.values(), key=lambda t:t["day"])
    forecasts = {sku:predict([t["items"][sku]["units"] for t in history]) for sku in ["A","B"]}
    periods = {s:summarize(tickets,date.fromisoformat(s)) for s in ["2026-01-05","2026-06-08"]}
    return dict(version=1,source=hashlib.sha256(raw).hexdigest(),stock=stock,periods=periods,forecasts=forecasts)


if __name__ == "__main__":
    data = sys.stdin.buffer.read(1_000_001).strip()
    if len(data) > 1_000_000:
        raise ValueError("Snapshot too large")
    report = analyze(data)
    with Path("history.json").open("x",encoding="utf8") as out:
        json.dump(report,out,indent=2,allow_nan=False)
