"""Local fixed operations only. JSON stdin is data. Do not import learner files."""
import base64
import inspect
import io
import json
from pathlib import Path
import sys

import pandas as pd

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from generate import ledger


def transform(frame, operations, categories, unit):
    df = frame.copy()
    for operation in operations:
        if operation == 'spaces':
            df['site'] = df.site.str.strip()
        elif operation == 'category':
            names = {s.casefold():s for s in categories}
            df['category'] = df.category.str.casefold().map(names).fillna(df.category)
        elif operation == 'currency':
            df['price_php'] = pd.to_numeric(df.price_php.astype('string').str.replace('[₱,]', '', regex=True), errors='coerce')
        elif operation == 'rates':
            text = df.discount.astype('string')
            value = pd.to_numeric(text.str.rstrip('%'),errors='coerce')
            df['discount'] = value.where(~text.str.endswith('%'),value/100)
        elif operation == 'dates':
            df['day'] = pd.to_datetime(df.day,format='mixed',dayfirst=True,errors='coerce').where(
                df.day.str.contains('/',na=False), pd.to_datetime(df.day,format='%Y-%m-%d',errors='coerce')
            ).dt.strftime('%Y-%m-%d').astype('string')
        elif operation == 'quantity':
            df['quantity'] = pd.to_numeric(df.quantity.astype('string').str.removesuffix(' units'),errors='coerce')
        elif operation == 'missing':
            df['needs_review'] = df.isna().any(axis=1)
        elif operation == 'invalid':
            value = pd.to_numeric(df.discount,errors='coerce')
            df['discount'] = df.discount.mask(value.notna() & ~value.between(0,1))
        elif operation == 'duplicates':
            # Compare original rows. Transformed agreement is insufficient.
            df = df.loc[~frame.duplicated().reindex(df.index)].copy()
        elif operation == 'outliers':
            values = pd.to_numeric(df.net_php)
            a,b = values.quantile([.25,.75])
            df['inspect_amount'] = ~values.between(a-1.5*(b-a),b+1.5*(b-a))
        elif operation == 'calculate':
            qty = pd.to_numeric(df.quantity,errors='coerce')
            price = pd.to_numeric(df.price_php,errors='coerce')
            rate = pd.to_numeric(df.discount,errors='coerce')
            qty = qty.where(qty.gt(0)) * df.unit.map({unit:1.,'g' if unit=='kg' else '0.1 '+unit:.001 if unit=='kg' else .1})
            df['expected_php'] = (qty * price * (1-rate.where(rate.between(0,1))) * df.kind.map({'Charge':1,'Credit':-1})).round(2)
        elif operation == 'rename':
            df = df.rename(columns={'evidence':'source_note'})
        elif operation == 'features':
            df = df[['event_id','quantity','price_php','discount','net_php']].copy()
        else:
            raise ValueError('Unknown operation')
    return df


def clean(cfg,ops,export=None):
    from generate import SPEC
    categories,unit = SPEC['profiles'][cfg['industry']][2:4]
    categories = categories.split('|')
    raw = pd.DataFrame([event for _,event,_ in ledger(cfg)],dtype='string').replace('',pd.NA)
    args = (categories, unit)
    df = transform(raw,ops,*args)
    if export:
        buffer = io.BytesIO()
        if export=='xlsx':
            df.to_excel(buffer,index=False)
        elif export=='csv':
            df.to_csv(buffer,index=False)
        else:
            raise ValueError('Unsupported export')
        return {'content':base64.b64encode(buffer.getvalue()).decode()}
    before = transform(raw,ops[:-1],*args)
    changes = df.astype('string').fillna('∅').ne(before.reindex(index=df.index,columns=df.columns).astype('string').fillna('∅'))
    if ops and ops[-1] in ['features','rename']:
        changes.loc[:,:] = True
    removed = before.index.difference(df.index)
    affected = removed.append(df.index[changes.any(axis=1)])
    ids = list(affected[:10])
    ids.extend(i for i in before.index[:10] if i not in ids)
    def preview(data):
        rows = data.loc[data.index.intersection(ids[:10],sort=False)].reindex(ids[:10]).astype('string').fillna('∅')
        return {'shape':list(data.shape),'columns':list(data),'types':list(map(str,data.dtypes)),
                'rows':rows.values.tolist(),'ids':ids[:10],'duplicates':list(data.index[data.duplicated(keep=False)])[:100],
                'missing':data.isna().sum().tolist(),'distinct':data.nunique().tolist()}
    script = 'import pandas as pd\n'+inspect.getsource(transform)+f'\nraw = pd.read_csv("raw_dataset.csv",dtype="string")\nclean = transform(raw,{ops!r},{categories!r},{unit!r})\nclean.to_csv("cleaned.csv",index=False)\nprint(clean.shape)'
    fragment=''
    if ops:
        fragment=script.split("operation == '"+ops[-1]+"':")[1].split('\n        elif')[0].split('\n        else:')[0].strip()
    amounts=pd.to_numeric(df.net_php)
    return dict(before=preview(before),after=preview(df),affected=len(affected),removed=list(removed[:10]),
                changed=changes.reindex(ids[:10],fill_value=False).values.tolist(),script=script,fragment=fragment,
                summary=amounts.agg(['min','median','max','sum']).to_dict())


def cluster(features,scale,k,eps,min_samples,linkage):
    import numpy as np
    from sklearn.cluster import KMeans, DBSCAN, AgglomerativeClustering
    from sklearn.preprocessing import StandardScaler, MinMaxScaler
    from sklearn.metrics import silhouette_score,davies_bouldin_score,calinski_harabasz_score
    course=HERE.parent/'courses/python'
    sys.path.insert(0,str(course))
    from diana import diana
    source=pd.read_csv(course/'materials/customer-groups.csv')
    assert 2<=k<=8 and set(features)<= {'orders','basket_php'} and 0<len(source)<=150
    values=source[features].to_numpy(dtype=float)
    if not np.isfinite(values).all():
        raise ValueError('Investigate missing features first')
    x={'standard':StandardScaler().fit_transform(values),'minmax':MinMaxScaler().fit_transform(values),'none':values}[scale]
    km=KMeans(k,n_init=10,random_state=42).fit(x)
    density=DBSCAN(eps=eps,min_samples=min_samples).fit(x)
    hierarchy=AgglomerativeClustering(k,linkage=linkage).fit(x)
    split,history=diana(x,k)
    models={}
    for name,labels in [('K-Means',km.labels_),('DBSCAN',density.labels_),('Agglomerative',hierarchy.labels_),('DIANA',split)]:
        mask=labels!=-1
        a,b=x[mask],labels[mask]
        n=len(set(b))
        scores=[None]*3
        if 1<n<len(b):
            scores=[round(float(fn(a,b)),3) for fn in (silhouette_score,davies_bouldin_score,calinski_harabasz_score)]
        profiles=source.assign(group=labels).groupby('group').agg(accounts=('account','size'),orders=('orders','mean'),basket=('basket_php','mean'),churn=('churn','mean')).round(3)
        models[name]=dict(labels=labels.tolist(),profiles=profiles.reset_index().values.tolist(),scores=scores,
                          noise=round(100*(1-mask.mean()),2),k=n)
    return dict(models=models,source=source.values.tolist(),splits=[[len(g) for g in step] for step in history],
                centers=km.cluster_centers_.round(3).tolist(),inertia=round(km.inertia_,3),
                core=len(density.core_sample_indices_),border=int((density.labels_!=-1).sum()-len(density.core_sample_indices_)))


if __name__=='__main__':
    spec=json.load(sys.stdin)
    fn={'clean':clean,'cluster':cluster}[spec['mode']]
    print(json.dumps(fn(**spec['params']),allow_nan=False))
