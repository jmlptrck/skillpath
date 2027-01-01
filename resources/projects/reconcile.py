"""Read only the documented JSON on standard input. No shell or database access."""
import json
import sys
from html import escape
from pathlib import Path

def reconcile(batch):
    stock = {row['sku']:row['opening'] for row in batch['products']}
    sales = refund = cost = 0
    seen = set()
    for row in batch['orders']:
        qty, returned = row['quantity'], row['returned']
        if (row['token'] in seen or not row['customer'] or not 0 <= returned <= qty
                or not 0 < qty <= stock[row['sku']]):
            raise ValueError('Invalid or duplicate order')
        seen.add(row['token'])
        stock[row['sku']] -= qty-returned
        sales += qty * row['price']
        refund += returned * row['price']
        cost += (qty-returned)*row['cost']
    net = sales-refund
    profit = net-cost
    totals = dict(sales=sales,refund=refund,cogs=cost,net=net,profit=profit,
                  margin=round(100*profit/net,2) if net else None)
    if totals != batch['totals'] or stock != {p['sku']:p['stock'] for p in batch['products']}:
        raise ValueError('Ledger and report disagree')
    return totals | dict(stock=stock,orders=len(seen),customers=len({x['customer'] for x in batch['orders']}))

if __name__=='__main__':
    data = json.load(sys.stdin)
    results = {key:reconcile(data[key]) for key in ['sample','empty','returned','combined']}
    sample = results['sample']
    assert list(sample.values())[:6]==[27000,9000,12000,18000,6000,33.33] and sample['stock']['A']==8
    assert results['empty']['margin'] is None and results['returned']['stock']['B']==4
    assert results['combined']['net']==21000 and results['combined']['customers']==2
    html = '<!doctype html><meta charset=utf-8><title>Sales audit</title><style>body{font:18px system-ui;margin:5%}th,td{padding:.6em;text-align:left}tr:nth-child(odd){background:#eef2ff}</style><h1>Sales reconciliation</h1><label>Snapshot <select onchange="document.querySelectorAll(&quot;section&quot;).forEach(s=>s.hidden=s.id!==this.value)">'
    html += ''.join(f'<option>{key}</option>' for key in results)+'</select></label>'
    names=['Discounted sales','Refund at paid price','Cost of retained units','Net revenue','Gross profit before overhead','Profit as % of net','Resalable units by SKU','Orders including returns','Distinct customers']
    for key,values in results.items():
        html += f'<section id="{key}" {"hidden" if key!="sample" else ""}><table>'
        for i,(name,x) in enumerate(zip(names,values.values())):
            label = f'PHP {x/100:.2f}' if i<5 else ('Undefined' if x is None else str(x))
            html += f'<tr><th>{name}</th><td>{escape(label)}</td></tr>'
        html += '</table></section>'
    for filename,body in [('dashboard.html',html), ('report.json',json.dumps(results,indent=2))]:
        with Path(filename).open('x',encoding='utf8') as f:
            f.write(body)
    print(sample)
