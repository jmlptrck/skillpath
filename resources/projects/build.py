"""Author-only packaging. Rebuild from the fixed seed, never from uploads."""
import json
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile, ZIP_DEFLATED
import nbformat as nb
import numpy as np
import pandas as pd
from nbclient import NotebookClient

ROOT = Path(__file__).resolve().parent
COURSE = ROOT.parent / "courses/python"
catalog = json.loads((ROOT/"catalog.json").read_text(encoding="utf8"))

read = """import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
raw = pd.read_csv('events.csv')
lookup = pd.read_csv('lookup.csv')
print(raw.shape, lookup.shape)
print(raw.isna().sum())
print(raw.head())"""
clean = """# The source confirms only exact retransmissions of an event are copies.
events = raw.drop_duplicates().copy()
assert events.event.is_unique and len(events) == 10950
events['site'] = events.site.str.strip().str.title()
df = events.merge(lookup, on='key', how='left', validate='many_to_one', indicator=True)
assert df._merge.eq('both').all() and len(df) == len(events)
df = df.drop(columns='_merge')
df.to_csv('cleaned.csv',index=False)"""

sales = """df['net'] = df.units * df.price
df['profit'] = df.net - df.units * df.cost
assert df.net.sum() == (events.units * events.price).sum()
df['month'] = pd.to_datetime(df.day).dt.to_period('M')
trend = df.groupby('month').net.sum()
trend.plot(title='Net sales by month', ylabel='PHP')
plt.tight_layout()
plt.show()
print(trend)"""
solutions = {
'retail': [sales, """branches = df.groupby('site')[['net','profit']].sum().sort_values('profit',ascending=False)
items = df.groupby('product').profit.sum().sort_values(ascending=False)
print(branches, items)
refunds = -df.loc[df.units < 0,'net'].sum()
report = f'{branches.index[0]} leads gross profit at PHP {branches.profit.iloc[0]:,}. Test extra shelf space for {items.index[0]}, the network profit leader, after checking local sell-through. Omitting refunds overstates revenue by PHP {refunds:,}. Rent is excluded.'"""],
'consulting': [sales, """df['contribution'] = df.profit - df.fee
print(df.groupby('channel').contribution.describe())
daily = df.groupby(['day','channel']).contribution.mean().unstack().dropna()
delta = daily.Delivery - daily.Counter
ci = 1.96 * delta.sem()
delta.plot.hist(title='Paired daily contribution gap, PHP')
plt.show()
report = f'Delivery minus counter contribution per sale averaged PHP {delta.mean():.2f} across {len(delta)} paired days. Approximate 95% interval {delta.mean()-ci:.2f} to {delta.mean()+ci:.2f} assumes independent days. Day-to-day dependence and different product mix could distort it. Randomize comparable districts before expanding. Track incremental contribution after fees.'"""],
'demand': ["""df['closing'] = df.opening + df.received - df.units
assert df.closing.ge(0).all()
daily = df.groupby('day').units.sum().sort_index()
daily.index = pd.to_datetime(daily.index)
train, test = daily.iloc[:-28], daily.iloc[-28:]
print(train.groupby(train.index.weekday).mean())
print(df.groupby('product').closing.last())
# Each forecast uses information available before the first holdout date.
baseline = np.repeat(train.iloc[-28:].mean(),28)
forecast = np.tile(train.iloc[-7:].values,4)
mae = lambda y: np.mean(np.abs(test.values-y))
print('Weekly repeat and flat MAE',mae(forecast),mae(baseline))
daily.plot(title='Daily units and holdout forecast')
plt.plot(test.index,forecast,label='weekly repeat')
plt.legend()
plt.show()
plan = forecast if mae(forecast)<mae(baseline) else baseline
report = f'Weekly repeat MAE {mae(forecast):.1f} units versus flat {mae(baseline):.1f}. Daily trend from first to last training month (30 days) is {train.iloc[-30:].mean()-train.iloc[:30].mean():.1f} units. Use the lower-error method in a rolling backtest before ordering. A provisional seven-day buffer at one MAE per day is {7*mae(plan):.0f} units. Allocate by SKU and deduct closing balances. {df.closing.eq(0).sum()} SKU-days closed empty, so sales may understate demand.'"""],
'churn': ["""from sklearn.model_selection import train_test_split
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.impute import SimpleImputer
from sklearn.cluster import KMeans
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import confusion_matrix, recall_score, precision_score
X = df[['idle_days','visits','fee']]
y = df.cancelled
a,b,c,d = train_test_split(X,y,test_size=.25,random_state=42,stratify=y)
prep = make_pipeline(SimpleImputer(strategy='median'), StandardScaler())
groups = make_pipeline(prep,KMeans(3,n_init=10,random_state=8))
labels = groups.fit(a).predict(b)
print(b.assign(segment=labels,churn=d).groupby('segment').mean())
print(df.groupby('site').cancelled.mean())
model = make_pipeline(SimpleImputer(strategy='median'), StandardScaler(),LogisticRegression())
pred = model.fit(a,c).predict(b)
print(confusion_matrix(d,pred))
pd.Series(pred).value_counts().plot.bar(title='Holdout predicted class')
plt.show()
report = f'Cancellation rate {y.mean():.1%}. Holdout recall {recall_score(d,pred):.1%}, precision {precision_score(d,pred):.1%}. Missed cancellations lose a contact opportunity. Randomize reminders within high-risk accounts, track incremental saves and contact costs. A random split cannot establish performance next quarter.'"""],
'segments': ["""from sklearn.cluster import KMeans, DBSCAN, AgglomerativeClustering
from sklearn.preprocessing import StandardScaler
from sklearn.metrics import silhouette_score, davies_bouldin_score, calinski_harabasz_score
from diana import diana
df.day = pd.to_datetime(df.day)
rfm = df.groupby('key').agg(recency=('day',lambda s:(pd.Timestamp('2026-01-01')-s.max()).days), frequency=('event','size'),monetary=('paid','sum'))
X = StandardScaler().fit_transform(rfm)
print(rfm.describe())
models = {'K-Means':KMeans(3,n_init=10,random_state=42).fit_predict(X),
          'DBSCAN':DBSCAN(eps=.6,min_samples=5).fit_predict(X),
          'Ward':AgglomerativeClustering(3).fit_predict(X),'DIANA':diana(X,3)[0]}
for name,labels in models.items():
    keep = labels!=-1
    data, assigned = X[keep], labels[keep]
    k = len(set(assigned))
    metrics = [m(data,assigned) for m in (silhouette_score,davies_bouldin_score,calinski_harabasz_score)] if 1<k<len(data) else None
    print(name, 'noise fraction',1-keep.mean(),'non-noise scores',metrics)
    print(rfm.groupby(labels).mean())
rfm.plot.scatter('frequency','monetary',c=models['K-Means'],colormap='viridis')
plt.show()
profiles = rfm.groupby(models['K-Means']).mean()
top = profiles.monetary.idxmax()
report = f'K-Means covers all {len(rfm)} buyers and supports assigning future cases to a centroid. Pilot loyalty benefits for the group averaging PHP {profiles.loc[top,"monetary"]:,.0f}. Labels are arbitrary. DBSCAN may leave out unusual accounts and the two hierarchies need an assignment policy for new accounts. Compare profiles next month before scaling.'"""]
}
fields = dict(event='Unique source event. Exact replays confirmed by export log', site='Branch, trim and compare ignoring case',key='Lookup key. Unique only in lookup', day='Local business date in 2025',product='SKU name',units='Signed units sold, negative indicates return',price='PHP per unit',cost='PHP acquisition cost per unit',channel='Order channel',fee='PHP fee per order or monthly account plan as appropriate',paid='PHP paid per order',region='Buyer district',idle_days='Days since last interaction before cutoff. Blank means tracking unavailable',visits='Prior month visits',cancelled='Next month cancellation indicator. Outcome only',opening='Units available at start of day',received='Units received before closing')

def tables(key):
    rng = np.random.default_rng(list(solutions).index(key)+78)
    n = 10950
    i = np.arange(n)
    day = pd.Timestamp('2025-01-01')+pd.to_timedelta(i//30,unit='D')
    events = pd.DataFrame(dict(event=i+1,site=rng.choice(['Digos',' digos ','Davao','Tagum'],n)))
    ids = np.arange(30)
    lookup = pd.DataFrame(dict(key=ids,product=['SKU-%02d'%j for j in ids],cost=40+ids*4))
    events['day'] = day
    events['key'] = rng.integers(0,30,n)
    if key=='churn':
        events = events.drop(columns='day')
        lookup = pd.DataFrame(dict(key=ids,fee=250+ids*25))
        idle = rng.integers(0,100,n)
        events['idle_days'] = np.where(i%31==0,np.nan,idle)
        events['visits'] = rng.poisson(5,n)
        events['cancelled'] = (rng.random(n)<1/(1+np.exp(3-idle/22+events.visits/6))).astype(int)
    elif key=='segments':
        lookup = pd.DataFrame(dict(key=range(150),region=rng.choice(['North','South'],150)))
        events['key'] = rng.choice(150,n,p=np.arange(1,151)/sum(range(1,151)))
        events['paid'] = rng.integers(90,850,n)*(1+events.key%3)
    elif key=='demand':
        events['site']='Digos'
        events['key']=i%30
        events['units']=rng.poisson(3+3*(day.weekday>=5)+i/n)
        events['received']=events.units
        events['opening']=10
        for j in ids:
            stock=12
            for pos in range(j,n,30):
                received = 30 if stock<10 else 0
                qty=min(stock+received,int(events.at[pos,'units']))
                events.loc[pos,['opening','received','units']]=[stock,received,qty]
                stock+=received-qty
    else:
        events['price']=70+events.key*5
        events['units']=rng.choice([-1,1,2,3,5],n,p=[.03,.42,.3,.2,.05])
        if key=='consulting':
            events['channel']=rng.choice(['Delivery','Counter'],n)
            events['fee']=np.where(events.channel=='Delivery',25,0)
    return pd.concat([events,events.iloc[:9]]),lookup

def build(key):
    context=catalog[key]
    with TemporaryDirectory() as tmp:
        work=Path(tmp)
        raw,lookup=tables(key)
        raw.to_csv(work/'events.csv',index=False)
        lookup.to_csv(work/'lookup.csv',index=False)
        (work/'dictionary.md').write_text('\n\n'.join(f'**{c}** — {fields[c]}' for c in dict.fromkeys([*raw,*lookup])), encoding='utf8')
        (work/'requirements.txt').write_bytes((COURSE/'requirements.txt').read_bytes())
        intro='\n\n'.join(context[x] for x in ['title','scenario','requirements','test'])+'\n\nExtract the ZIP. Install requirements and open here in Jupyter. Source log confirms identical replays. Preserve originals. Submit cleaned CSV, rerunnable notebook, annotated chart and one-page recommendation.'
        if key=='segments':
            (work/'diana.py').write_bytes((COURSE/'diana.py').read_bytes())
            intro+='\n\nThe supplied diana.py accepts a small scaled feature matrix and k. Use 1 January 2026 as cutoff.'
        grain={'churn':'one account at the cutoff','segments':'one paid order with key identifying a customer','demand':'one product per day'}.get(key,'one single-product order or return')
        intro+='\n\nGrain before replay: '+grain+'. See dictionary.md. Rubric out of 100 — scope 10, quality 15, integration 15, method 20, checks 15, visualization 10, decision 15.'
        md,code=nb.v4.new_markdown_cell,nb.v4.new_code_cell
        cells=[md(intro),code(read)]
        for solution in [False,True]:
            extra=[md('Identify the grain and missingness mechanism. Which totals must survive preparation? Explain your assumptions before coding.')]
            if solution:
                extra += [md('Compare every column before collapsing replays. A repeated customer or product can be genuine. Reject unresolved keys before analysis.'),code(clean)]
                for instruction,src in zip((['Multiply signed units by the transaction price, then deduct the linked cost. Plot net sales by month.'] if key in ['retail','consulting'] else [])+[{
                    'segments':'Aggregate to one buyer before scaling. Report noise separately and omit it from internal metrics. Compare profiles before choosing.',
                    'churn':'Split accounts first. Fit transformations on training rows only. Segment without outcomes, then attach held-out outcomes to describe rates.',
                    'demand':'Audit balances first. Keep four weeks unseen and compare a repeated week against a flat baseline.',
                    'retail':'Rank by gross profit and quantify omitted refunds. A revenue leader need not have the highest profit.',
                    'consulting':'Pair daily channel means to compare like dates. Quantify sampling uncertainty and distinguish correlation from a causal effect.'}[key]],solutions[key]):
                    extra += [md(instruction),code(src)]
                extra += [code("from pathlib import Path\nprint(report)\nPath('report.md').write_text(report,encoding='utf8')")]
            book=nb.v4.new_notebook(cells=cells+extra)
            NotebookClient(book,timeout=100,kernel_name='python3').execute(cwd=tmp)
            name='reference' if solution else 'starter'
            nb.write(book,work/(name+'.ipynb'))
            if solution:
                cleaned=pd.read_csv(work/'cleaned.csv')
                assert len(cleaned)==10950 and cleaned.event.is_unique and (work/'report.md').stat().st_size>100
                assert cleaned.key.isin(lookup.key).all()
            with ZipFile(ROOT/(key+'-'+name+'.zip'),'w',ZIP_DEFLATED) as bundle:
                for f in work.iterdir():
                    if f.is_file() and f.suffix in ('.md','.csv','.txt','.ipynb','.py'):
                        bundle.write(f,f.name)
            print(key,name,len(raw),'passed',flush=True)

if __name__=='__main__':
    for name in solutions:
        build(name)
