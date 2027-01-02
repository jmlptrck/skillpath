"""Check only published synthetic materials and the authored diagnostic examples."""
import csv
import io
import json
from pathlib import Path
import subprocess
import sys
from statistics import mean
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
COURSE = ROOT / 'resources'
for item in json.loads((COURSE/'diagnostics/python.json').read_text(encoding='utf8')):
    if item['kind'] == 'Code interpretation':
        _, code = item['prompt'].split('\n', 1)
        actual = subprocess.check_output([sys.executable,'-I','-B','-c',code],text=True,timeout=60)
        assert actual.strip() == item['answer'], item['prompt']
print('Verified authored Python diagnostic output keys')

def metric(i, row):
    def n(key):
        return float(row[key])
    if i == 1: return n('units') * n('price_php') * (100-n('discount_pct'))/100
    if i == 2: return 100 if n('idle_days') >= 60 else 0
    if i == 3: return n('units')*n('price_php')-n('units')*n('cost_php')-n('packing_php')
    if i == 4: return n('amount_php') if n('amount_php')>5000 else 0
    if i == 5: return 100 if row['exit_reason']=='resigned' else 0
    if i == 6: return max(0,n('on_hand')-n('reserve'))*n('cost_php')
    if i == 7: return n('requested')-n('fulfilled')
    if i == 8: return n('buyers')/n('visitors')*100
    if i == 9: return int(n('recency_days')<=30 and n('orders')>=4)
    if i == 10: return 180*n('conversions')-n('spend_php')
    if i == 11: return 100 if n('actual_minutes')>n('promised_minutes') else 0
    if i == 12: return 100 if n('repeat_visits_30d') else 0
    if i == 13: return n('nights')*n('rate_php') if row['status']=='cancelled' else 0
    if i == 14: return None if not n('cart_items') else (0 if n('paid') else 100)
    if i == 15: return n('liters')/n('km')*100
    if i == 16: return 100 if n('response_minutes')<=(15 if row['priority']=='urgent' else 60) else 0
    if i == 17: return n('sold')+n('lost')
    if i == 18: return 100 if 40*n('coursework')+60*n('exam')<7500 else 0
    if i == 19: return n('redeemed')/n('available')*100 if n('available') else None
    if i == 20: return n('revenue_php')-sum(n(k) for k in ['goods_php','freight_php','support_php'])
    raise ValueError(i)

for i in range(1,21):
    folder=COURSE/'simulations'/f'S{i:02d}'
    with ZipFile(folder/'assignment.zip') as starter, ZipFile(folder/'reference.zip') as reference:
        assert sorted(starter.namelist())==['business.xlsx','events.csv','sites.csv','starter.ipynb']
        for name in ['events.csv','sites.csv']:
            assert starter.read(name)==reference.read(name)
        for archive,name in [(starter,'starter.ipynb'),(reference,'reference.ipynb')]:
            cells=[c for c in json.loads(archive.read(name))['cells'] if c['cell_type']=='code']
            assert cells and all(c['execution_count'] and not any(o['output_type']=='error' for o in c['outputs']) for c in cells)
        raw=list(csv.DictReader(io.StringIO(starter.read('events.csv').decode())))
        sites={r['site_id'] for r in csv.DictReader(io.StringIO(starter.read('sites.csv').decode()))}
    unique={}
    halves=[[],[]]
    for r in raw:
        key=r['event_id']
        if key in unique:
            assert r==unique[key]
            continue
        unique[key]=r
        assert r['site_id'].strip().upper() in sites
        value=metric(i,r)
        if value is not None:
            halves[int(r['day'][5:7])>6].append(value)
    assert len(unique)==480 and len(raw)==488
    answers=json.loads((folder/'answers.json').read_text(encoding='utf8'))['halves']
    reduce=mean if i in [2,5,8,11,12,14,15,16,18,19] else sum
    for results,expected in zip(halves,answers):
        assert abs(reduce(results)-expected)<1e-6, (i, expected,reduce(results))
print('Verified 40 half-year measures independently from zipped CSVs and 40 executed notebook records')

for i in range(1,16):
    subprocess.run(['php',str(COURSE/'clients'/f'C{i:02d}.php'),str(ROOT/'vendor/autoload.php')],check=True,stdout=subprocess.DEVNULL)
print('Verified 15 client reference business rules')

clients=COURSE/'clients'
catalog=json.loads((clients/'catalog.json').read_text(encoding='utf8'))
assert set(catalog)=={f'C{i:02}' for i in range(1,16)}
for code,case in catalog.items():
    example=clients/'examples'/code
    with ZipFile(clients/f'{code}.zip') as archive:
        if code=='C14':
            shared=COURSE/'projects'/'distributor'
            common=['boot.php','composer.json','server.php','public/index.php','web.php','setup.php']
            custom=['desk.php','schema.sql','README.md']
            extra=[]
        else:
            shared=clients/'desk'
            common=['boot.php','setup.php','Desk.php','home.blade.php','public/index.php']
            custom=['schema.sql','workflow.php']
            extra=['brief.json','README.md']+(['example.csv'] if code=='C15' else [])
            assert json.loads(archive.read('brief.json'))==case
            assert case['change'] in archive.read('README.md').decode()
        assert sorted(archive.namelist())==sorted(common+custom+extra), code
        assert archive.testzip() is None
        for folder,names in [(shared,common),(example,custom)]:
            for name in names:
                assert archive.read(name).decode().splitlines()==(folder/name).read_text(encoding='utf8').splitlines(), (code,name)
print('Verified 15 client ZIP manifests and matching source files')
