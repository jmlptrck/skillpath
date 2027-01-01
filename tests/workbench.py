"""Exercise only the trusted generator and fixed transformations."""
from pathlib import Path
import importlib.util
import json
import sys
import io
import base64
import numpy as np
import pandas as pd
root=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location("skillpath_bench",root/"resources/practice/workbench.py")
bench=importlib.util.module_from_spec(spec)
spec.loader.exec_module(bench)
from generate import SPEC,ledger
cfg=dict(industry="Logistics",size=500,seed=42,rates={key:2 for key in SPEC['issues']})
steps=['duplicates','spaces','category','quantity','currency','dates','rates','invalid','missing','outliers','calculate','rename']
result=bench.clean(cfg,steps)
assert result["after"]["shape"]==[490,15]
assert result['affected']==490
original=pd.DataFrame([r for _,r,_ in ledger(cfg)],dtype='string').replace('',pd.NA)
expected=bench.transform(original,steps,*[SPEC['profiles']['Logistics'][2].split('|'),SPEC['profiles']['Logistics'][3]])
assert expected.iloc[0].expected_php<0 and expected.iloc[1].source_note=="Approved bulk"
assert expected.price_php.isna().sum()==10
assert expected.day.isna().sum()==10
assert expected.discount.isna().sum()==10
for ext,reader in [('csv',pd.read_csv),('xlsx',pd.read_excel)]:
    parsed=reader(io.BytesIO(base64.b64decode(bench.clean(cfg,steps,ext)['content'])))
    assert len(parsed)==len(expected)
    assert np.allclose(parsed.expected_php,expected.expected_php.to_numpy(float,na_value=np.nan),equal_nan=True)
for scale in ['minmax','standard','none']:
    data=bench.cluster(['orders','basket_php'],scale,3,.001,100,'ward')
    noise=data['models']['DBSCAN']
    assert noise['noise']==100 and noise['scores']==[None]*3
    assert data['models']['DIANA']['k']==3
    assert len(data['splits'])==2 and all(sum(row)==100 for row in data['splits'])
    json.dumps(data,allow_nan=False)
print('CSV, Excel, signed credit, bulk order, missing fields, three scalers, DIANA cuts and all-noise controls passed')
