"""Independent controls using the packaged raw files, not notebook variables."""
import csv
import io
import json
from collections import defaultdict
from pathlib import Path
from statistics import mean
from zipfile import ZipFile
from math import isclose

root = Path(__file__).resolve().parents[1] / 'resources/projects'

def table(archive,name):
    with archive.open(name) as stream:
        return list(csv.DictReader(io.TextIOWrapper(stream,encoding='utf8')))

for key in ['retail','consulting','segments','demand','churn']:
    with ZipFile(root/f'{key}-starter.zip') as start, ZipFile(root/f'{key}-reference.zip') as ref:
        assert set(start.namelist()).isdisjoint({'report.md','cleaned.csv','reference.ipynb'})
        for name in ('events.csv','lookup.csv','dictionary.md'):
            assert start.read(name)==ref.read(name)
        rows = table(start,'events.csv')
        lookup = table(start,'lookup.csv')
        report = ref.read('report.md').decode()
        assert all('**'+name+'**' in start.read('dictionary.md').decode() for name in {*rows[0],*lookup[0]})
        ids = {r['event']:r for r in rows}
        assert len(rows)==10959 and len(ids)==10950 and all(ids[r['event']]==r for r in rows)
        dimension = {r['key']:r for r in lookup}
        assert len(dimension)==len(lookup)
        cleaned = table(ref,'cleaned.csv')
        assert len(cleaned)==len(ids)==len(set(r['event'] for r in cleaned))
        for c in cleaned:
            original=ids[c['event']]
            for k,v in (original|dimension[original['key']]).items():
                assert c[k]==(v.strip().title() if k=='site' else v)
        for name,bundle in [('starter',start),('reference',ref)]:
            code=[cell for cell in json.loads(bundle.read(name+'.ipynb'))['cells'] if cell['cell_type']=='code']
            assert code and all(cell['execution_count'] and all(o['output_type']!='error' for o in cell['outputs']) for cell in code)
        if key=='retail':
            profit=defaultdict(int)
            refunds=0
            for row in cleaned:
                price,qty,cost=map(int,(row['price'],row['units'],row['cost']))
                profit[row['site']]+=(price-cost)*qty
                refunds+=max(-qty*price,0)
            top=max(profit,key=profit.get)
            assert top in report and f'{profit[top]:,}' in report and f'{refunds:,}' in report
        if key=='consulting':
            pairs=defaultdict(list)
            for row in cleaned:
                pairs[row['day'],row['channel']].append((int(row['price'])-int(row['cost']))*int(row['units'])-int(row['fee']))
            delta=mean(mean(pairs[date,'Delivery'])-mean(pairs[date,'Counter']) for date in set(r['day'] for r in cleaned))
            assert f'{delta:.2f}' in report
        if key=='segments':
            assert f"all {len(set(r['key'] for r in cleaned))} buyers" in report
        if key=='churn':
            assert f"{mean(int(r['cancelled']) for r in cleaned):.1%}" in report
        if key=='demand':
            stock=defaultdict(lambda:12)
            daily=defaultdict(int)
            for row in cleaned:
                sku=row['key']
                assert stock[sku]==int(row['opening'])
                stock[sku]+=int(row['received'])-int(row['units'])
                assert stock[sku]>=0
                daily[row['day']]+=int(row['units'])
            y=[daily[k] for k in sorted(daily)]
            for forecast in [y[-35:-28]*4,[mean(y[-56:-28])]*28]:
                mae=mean(abs(a-b) for a,b in zip(y[-28:],forecast))
                assert f'{mae:.1f}' in report
        print(key,'source, keys, cleaned records, notebook outputs and report controls passed')
