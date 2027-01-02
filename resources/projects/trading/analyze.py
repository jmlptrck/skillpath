"""Run locally on the fixed export. Only data passes between the two processes."""
from collections import Counter
from hashlib import sha256
from pathlib import Path
import json
import sys
import os
import tempfile

raw=Path(sys.argv[1]).read_bytes()
data=json.loads(raw)
if data.get("version") != 1:
    raise ValueError("Check snapshot version")
stock=Counter()
for m in data["movements"]:
    stock[m["sku"]] += m["delta"]
    if stock[m["sku"]] < 0:
        raise ValueError("Negative stock history")
if stock != Counter({p["sku"]:p["available"] for p in data["stock"]}):
    raise ValueError("Stock does not reconcile")
sales=refund=cogs=0
rank=Counter()
ids=set()
for line in data["lines"]:
    qty=line["units"]
    returned=line["returned"]
    if not 0<=returned<=qty or line["id"] in ids or not line["code"]:
        raise ValueError("Check line grain and return quantity")
    ids.add(line["id"])
    net=(qty-returned)*line["paid_unit_price"]
    cost=(qty-returned)*line["unit_cost"]
    if line["net"]!=net or cost!=line["cogs"]:
        raise ValueError("Sale mismatch")
    rank[line["sku"]] += qty-returned
    sales+=qty*line["paid_unit_price"]
    refund+=returned*line["paid_unit_price"]
    cogs+=cost
if sales-refund!=data["payments"]:
    raise ValueError("Payment mismatch")
net=sales-refund
result=dict(source=sha256(raw).hexdigest(),rank=rank.most_common(),sales=sales,refund=refund,net=net,cogs=cogs,profit=net-cogs,
            margin=round(100*(net-cogs)/net,2) if net else None,stock=dict(stock))
target=Path(__file__).resolve().parent/"private"/"analysis.json"
with tempfile.NamedTemporaryFile(dir=target.parent,delete=False,mode="w",encoding="utf8") as tmp:
    json.dump(result,tmp,allow_nan=False)
os.replace(tmp.name,target)
print("Verified",len(ids),"lines. Refresh Sales and inventory.")
