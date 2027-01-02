"""Offline authoring only. Read instructor sources and synthetic records exclusively."""
from pathlib import Path
from random import Random
from tempfile import TemporaryDirectory
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo
import json
import os
import sys

import nbformat as nb
import pandas as pd
from nbclient import NotebookClient

ROOT = Path(__file__).resolve().parent
sys.path.insert(0, str(ROOT.parent / "practice"))
from generate import TOWNS
from cases import CASES


def observation(i, r, j, month):
    high = int(month > 6)
    n, pick = r.randint, r.choice
    sku = f"P{j // 6 + 1:02d}"
    if i == 1:
        return dict(units=pick([-1, 1, 2, 3, 4 - high * 3]), price_php=pick([150, 250, 350]), discount_pct=pick([0, 5, 10 + high * 10]))
    if i == 2:
        return dict(plan=pick(['annual','monthly']), idle_days=n(0, 68 + 25 * high))
    if i == 3:
        item = n(0, 2)
        return dict(item=['Mat','Basket','Hat'][item], units=n(1, 6), price_php=[320, 550, 235][item], cost_php=[280, 410, 240][item], packing_php=n(30, 70))
    if i == 4:
        wholesale = n(1, 10) == 1
        return dict(channel='wholesale' if wholesale else 'retail', amount_php=n(4500, 18000) if wholesale else n(75, 2100))
    if i == 5:
        return dict(shift=pick(['day','evening']), exit_reason=pick(['active']*7+['contract']+['resigned']*(1+high)))
    if i == 6:
        k = j % 240
        return dict(sku=sku, on_hand=n(0, 100), reserve=20+k%27, cost_php=60+k%12*15)
    if i == 7:
        demand = n(2, 20)
        return dict(sku=sku, requested=demand, fulfilled=min(demand, n(5, 24)))
    if i == 8:
        visitors = n(40, 220)
        return dict(visitors=visitors, buyers=int(visitors * r.uniform(.08, .32) * (.55 if j%6==3 else 1)))
    if i == 9:
        orders = n(1, 10)
        return dict(orders=orders, recency_days=n(0, 89), spend_php=orders*n(60, 700))
    if i == 10:
        return dict(channel=pick(['social','search']), conversions=n(0, 24), spend_php=n(350, 4200))
    if i == 11:
        promise = pick([40, 70, 100])
        return dict(route=f'R{j%9}', promised_minutes=promise, actual_minutes=promise+n(-24, 12+high*16))
    if i == 12:
        return dict(service=pick(['dine-in','takeaway']), repeat_visits_30d=pick([0, 0, 0, 1, 2, 4]))
    if i == 13:
        return dict(channel=pick(['direct','agency']), nights=n(1, 6), rate_php=pick([1600, 2400, 3200]), status=pick(['stayed']*6+['cancelled']*2+['no-show']))
    if i == 14:
        items = n(0, 4)
        return dict(device=pick(['mobile','desktop']), cart_items=items, paid=int(items>0 and n(0, 2)==1))
    if i == 15:
        km = n(35, 240)
        return dict(route=f'R{j%7}', km=km, liters=round(km*r.uniform(.09, .16), 2))
    if i == 16:
        return dict(priority=pick(['urgent','standard','standard']), response_minutes=n(1, 80))
    if i == 17:
        return dict(sku=sku, sold=n(4, 21)+(month in [6,7,8])*12, lost=n(0, 6))
    if i == 18:
        return dict(course=pick(['IT','Business']), coursework=n(50, 100), exam=n(45, 100))
    if i == 19:
        points = n(0, 20)*10
        return dict(tier=pick(['regular','gold']), available=points, redeemed=n(0, points))
    assert i == 20
    return dict(revenue_php=n(300, 1500), goods_php=n(140, 650), freight_php=n(75, 290), support_php=n(15, 80))


LOAD = """import pandas as pd
events = pd.read_csv('events.csv')
sites = pd.read_csv('sites.csv')
print(events.shape, sites.shape)"""
CLEAN = """# Confirmed replays share every field, including event_id.
x = events.drop_duplicates().copy()
assert x.event_id.is_unique
x['site_id'] = x.site_id.str.strip().str.upper()
x = x.merge(sites, how='left', on='site_id', validate='many_to_one')
assert x.city.notna().all()
x['half'] = pd.to_datetime(x.day).dt.month.gt(6).map({False:'H1', True:'H2'})
# A missing optional memo does not invalidate an event.
print(x.groupby('half').size())"""


def bundle(path, assets):
    with ZipFile(path,'w') as archive:
        for name, data in assets.items():
            archive.writestr(ZipInfo(name),data,compress_type=ZIP_DEFLATED)


def make(i, case, directory, verify):
    title, company, request, policy, metric, expression, reducer, action, alternative = case
    key = f'S{i:02d}'
    r = Random(8000+i)
    sites = pd.DataFrame({'site_id':[f'L{k}' for k in range(6)], 'city':TOWNS[:6]})
    rows = []
    for j in range(480):
        month = j//40+1
        day = f'2025-{month:02d}-{1+j%28:02d}' if i!=6 else ('2025-06-30' if month<=6 else '2025-12-31')
        location = f'L{j%6}'
        rows.append(dict(event_id=f'{key}-{j:04d}', day=day, site_id=location,
                         memo=None if j%9==0 else 'posted', **observation(i,r,j%240,month)))
    clean = pd.DataFrame(rows)
    raw = clean.copy()
    raw.loc[::17,'site_id'] = raw.loc[::17,'site_id'].str.lower().map(' {} '.format)
    raw = pd.concat([raw,raw.iloc[::60]]).sample(frac=1,random_state=i)
    for name, frame in [('events',raw),('sites',sites)]:
        frame.to_csv(directory/f'{name}.csv',index=False,lineterminator='\n')
    with pd.ExcelWriter(directory/'business.xlsx',engine='openpyxl') as writer:
        raw.to_excel(writer,index=False,sheet_name='events')
        sites.to_excel(writer,index=False,sheet_name='sites')
    # Evaluate only this module's authored formulas on in-memory synthetic source records.
    values = eval(expression, {'__builtins__':{}, 'int':int, 'x':clean})
    halves=[float(getattr(v,reducer)()) for v in (values.iloc[:240],values.iloc[240:])]
    lines = f"""x['measure'] = {expression}
report = x.groupby('half').measure.{reducer}()
print(report.round(4))
print(x.groupby(['city','half']).measure.{reducer}().unstack().round(2))
report.plot.bar(title={metric!r}, rot=0)
import matplotlib.pyplot as plt
plt.tight_layout()
plt.show()
x.to_csv('cleaned.csv', index=False)
report.to_json('verified.json', double_precision=12)"""
    a,b=halves
    finding=f'{metric} moved from {a:,.2f} in H1 to {b:,.2f} in H2. The change was {b-a:+,.2f} in metric units.'
    report=f"# {company} · {title}\n\n{finding} {action}\n\n{alternative}\n\nComparison covers 2025 only. The two periods alone cannot establish a cause."
    md, code = nb.v4.new_markdown_cell, nb.v4.new_code_cell
    cells=[md(f'# {title}\n{company} asks — {request}\n\nRun beside events.csv and sites.csv. Use Python 3.12, pandas and matplotlib.'), code(LOAD)]
    starter=nb.v4.new_notebook(cells=cells+[md('Write your decision question and assumptions. Audit the grain, build the comparison and defend one action. Include a chart and explain uncertainty.')])
    ref=nb.v4.new_notebook(cells=cells+[md(policy+'\n\nInspect replay keys before combining sites. Confirm one site per code and preserve records without a memo.'),code(CLEAN),md(f'Calculate {metric.lower()}. Use a {reducer} across eligible rows in each period. Inspect the city breakdown for mix changes.'),code(lines),md(report)])
    if verify:
        for book in (starter,ref):
            NotebookClient(book,timeout=75,kernel_name='python3',resources={'metadata':{'path':str(directory)}}).execute()
        observed=json.loads((directory/'verified.json').read_text())
        assert all(abs(observed[h]-v)<.00001 for h,v in zip(['H1','H2'],halves))
        result=pd.read_csv(directory/'cleaned.csv').set_index('event_id').sort_index()
        expected=clean.set_index('event_id').sort_index()
        pd.testing.assert_frame_equal(result[expected.columns].fillna(''),expected.fillna(''))
        assert len(pd.read_excel(directory/'business.xlsx'))==488
        assert any(o.output_type=='display_data' for o in ref.cells[-2].outputs)
    folder=ROOT/key
    folder.mkdir(exist_ok=True)
    assets={name:(directory/name).read_bytes() for name in ['events.csv','sites.csv','business.xlsx']}
    bundle(folder/'assignment.zip', assets|{'starter.ipynb':nb.writes(starter)})
    bundle(folder/'reference.zip', {k:assets[k] for k in ('events.csv','sites.csv')}|{'reference.ipynb':nb.writes(ref),'report.md':report})
    (folder/'answers.json').write_text(json.dumps(dict(halves=halves,finding=finding,action=action,alternative=alternative),ensure_ascii=False),encoding='utf8')
    print(key, 'verified' if verify else 'generated only',flush=True)
    return dict(title=title, company=company, request=request, policy=policy, metric=metric)


if __name__=='__main__':
    assert len(CASES)==len(set(c[0] for c in CASES))==20
    with TemporaryDirectory() as temp:
        root=Path(temp)
        # A private kernel spec avoids relying on a machine-wide python3 kernel.
        spec=root/'kernels/python3'
        spec.mkdir(parents=True)
        (spec/'kernel.json').write_text(json.dumps(dict(argv=[sys.executable,'-m','ipykernel_launcher','-f','{connection_file}'],display_name='SkillPath test kernel',language='python')))
        os.environ['JUPYTER_PATH']=temp
        catalog={}
        for i,case in enumerate(CASES,1):
            folder=root/str(i)
            folder.mkdir()
            catalog[f'S{i:02d}']=make(i,case,folder,'--verify' in sys.argv)
        (ROOT/'catalog.json').write_text(json.dumps(catalog,ensure_ascii=False,indent=2),encoding='utf8')
