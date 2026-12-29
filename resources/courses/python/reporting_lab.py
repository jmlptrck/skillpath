"""Generate the synthetic capstone ledger and compute independent integer controls."""

import csv
from collections import Counter
from pathlib import Path


def ledger():
    rows = []
    for i in range(1, 251):
        desk = ("Iloilo", "Bacolod", "Roxas")[i % 3]
        if i % 11 == 0:
            desk = " " + desk.lower() + " "
        if i in (46, 179):
            desk = ""
        amount = (1 + i * 19 % 9) * 125
        if i % 13 == 0:
            amount = -amount
        row = [f"EV{i:04}", f"2025-09-{1+(i-1)*30//250:02}", desk,
               "pending" if i % 17 == 0 else "posted", f"₱{amount:,}"]
        rows.append(row)
        if i in (41, 167):
            rows.append(row.copy())
    return rows


def controls(rows):
    events = {}
    totals = Counter()
    for key, day, desk, status, pesos in rows:
        if key in events:
            assert key in ("EV0041", "EV0167") and events[key] == (day, desk, status, pesos)
            continue
        events[key] = day, desk, status, pesos
        amount = int(pesos.removeprefix("₱").replace(",", ""))
        if status == "pending":
            totals["pending"] += amount
            continue
        totals["posted"] += amount
        totals["refunds"] += amount < 0
        totals[desk.strip().title() or "Unassigned"] += amount
    desks = ["Bacolod", "Iloilo", "Roxas"]
    leader = max(desks, key=totals.get)
    variance = totals["posted"] - 130000
    return [len(rows), len(events), totals["refunds"], totals["pending"], totals["posted"],
            totals["Unassigned"], leader, totals[leader], variance,
            "PASS" if variance >= 0 and totals["Unassigned"] == 0 else "HOLD"]


def write_ledger(out):
    with (out / "visayas-ledger.csv").open("w", encoding="utf8", newline="") as file:
        writer = csv.writer(file, lineterminator="\n")
        writer.writerow(["event", "date", "desk", "status", "amount"])
        writer.writerows(ledger())


if __name__ == "__main__":
    write_ledger(Path(__file__).resolve().parent / "materials")
    print(controls(ledger()))
