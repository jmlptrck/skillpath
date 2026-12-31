"""Offline authoring only. Run reviewed references in fresh kernels and verify the exports."""
from pathlib import Path
from tempfile import TemporaryDirectory
import json
import sys
import nbformat as nb
from nbclient import NotebookClient

root = Path(__file__).resolve().parent
cases = {}


def case(slug, title, problem, csv, expected, hints, solution, why, setup=''):
    version = slug+'-v1'
    bootstrap = ("import pandas as pd\nfrom io import StringIO\ndataset_version = "+repr(version)+
                 "\nraw = pd.read_csv(StringIO("+repr(csv)+"))\n"+setup)
    starter = 'clean = raw.copy()\nreview = raw.iloc[:0].copy()\ntotals = pd.DataFrame()\n# Build your requested tables here.\nprint(raw.head())'
    export = (root/'export.py').read_text(encoding='utf8')
    doc = nb.v4.new_notebook(cells=[nb.v4.new_markdown_cell(title+'\n\n'+problem+'\n\n'+expected),
        *[nb.v4.new_code_cell(s) for s in (bootstrap,solution,export)],nb.v4.new_markdown_cell(why)])
    with TemporaryDirectory() as folder:
        NotebookClient(doc,kernel_name='python3',timeout=60).execute(cwd=folder)
        data=json.loads((Path(folder)/'result.json').read_text())
    assert data['raw'] and data['clean'] and data['totals']
    if slug=='orders':
        assert data['totals']==[{'net_php':850,'unmatched':1}] and len(data['clean'])==4
    if slug=='monthly':
        assert [i['net_php'] for i in data['totals']]==[320,210,450]
        assert any("image/png" in o.get("data",{}) for c in doc.cells for o in c.get("outputs",[]))
    if slug=='unusual':
        assert [r["event"] for r in data["review"]]==['S6','S7']
    if slug=='segments':
        assert data['clean'][-1]['dbscan']==-1 and len(data['totals'])==4
    if slug=='churn':
        assert data['totals'][0]['accuracy']==0.75
    for i,c in enumerate(doc.cells):
        c.id=f'case-{i}'
        if c.cell_type=='code':
            c.metadata.pop('execution',None)
            c.outputs=[]
            c.execution_count=None
    path = root/(slug+'.ipynb')
    if '--check' in sys.argv:
        stored=nb.read(path,as_version=4)
        nb.validate(stored)
        for cell in stored.cells:
            cell.metadata.pop('execution',None)
        assert stored.cells == doc.cells, path
    else:
        nb.write(doc,path)
    cases[slug]=dict(title=title,problem=problem,raw=csv,expected=expected,hints=hints,solution=solution,
                     why=why,setup=bootstrap,version=version,starter=starter,controls=data,
                     track='python',language='python',export=export)
    print(slug,'passed',data['totals'],flush=True)


case("orders","Reconcile customer orders",
    "A Tagum shop received orders and a customer register. The register in the setup cell has one row per buyer. Preserve orders without a matching customer and explain the discrepancy.",
    "order_id,customer,net_php\nA,C1,300\nB,C1,200\nC,C2,250\nD,C9,100\n",
    "clean adds city to every order, leaving unmatched cities blank. review contains unmatched joined rows. totals has one row with net_php and unmatched count.",
    ["A customer may order twice.","Use a left merge with validate='many_to_one'.","review = clean[clean.city.isna()]"],
    """clean = raw.merge(customers, how="left", on="customer", validate="many_to_one")
review = clean[clean.city.isna()].copy()
totals = pd.DataFrame([dict(net_php=clean.net_php.sum(), unmatched=len(review))])
assert raw.net_php.sum() == clean.net_php.sum()
print(totals)""",
    "A left join retains C9 and its ₱100. Investigate the missing register entry before attributing that sale to a city.",
    "customers = pd.DataFrame({'customer':['C1','C2'], 'city':['Tagum','Panabo']})")

case("monthly","Monthly ticket performance",
    "A Cebu ticket counter wants a chart of sales after returns. Explain the pattern without attributing it to a promotion.",
    "event,day,net_php\nE1,2026-03-10,450\nE2,2026-01-02,400\nE3,2026-02-17,210\nE4,2026-01-08,-80\n",
    "Keep clean equal to raw. Leave review empty. Build totals with month (YYYY-MM) and net_php. Plot a chronological line. Explain the change in your notes.",
    ["A refund belongs to its posting month.","Use to_datetime, dt.strftime and groupby.","totals.plot.line(x='month', y='net_php')"],
    """import matplotlib.pyplot as plt
clean = raw.copy()
review = raw.iloc[:0].copy()
month = pd.to_datetime(clean.day).dt.strftime("%Y-%m")
totals = clean.groupby(month.rename("month")).net_php.sum().reset_index()
totals.plot.line(x="month", y="net_php", marker="o", ylabel="Net PHP", legend=False)
plt.show()
print(totals)""",
    "Net receipts dip in February before rising in March. Check transaction coverage before assuming a trend from four tickets.",
    "%matplotlib inline")

case("unusual","Investigate unusual transactions",
    "A Davao outlet flags absolute transaction values above ₱1,000 for receipt checks. An approved bulk order can be unusual without being an error.",
    "event,net_php,evidence\nS1,90,Receipt\nS2,110,Receipt\nS3,100,Receipt\nS4,125,Receipt\nS5,1000,Receipt\nS6,3400,Bulk\nS7,-2900,Pending\n",
    "Keep every event in clean. Put flagged rows in review. totals needs flagged count and signed net_php for the entire ledger. Prioritize the next investigation.",
    ["Check both tails of the signed distribution.","Use abs and a strict comparison.","review = clean[clean.net_php.abs() > ...]"],
    """clean = raw.copy()
review = clean[clean.net_php.abs() > 1000].copy()
totals = pd.DataFrame([dict(flagged=len(review), net_php=clean.net_php.sum())])
print(review)""",
    "S6 has bulk evidence. Verify S7 against the refund authorization first. Both stay in the ledger during review.")

case("churn","Churn holdout audit",
    "A subscription shop predicts cancellations from inactivity. Use only days_idle, train on Fit accounts and evaluate on Test accounts. Never learn preprocessing parameters from Test. Explain the cost of missed cancellations.",
    "account,days_idle,split,churn\nA,1,Fit,0\nB,2,Fit,0\nC,3,Fit,0\nD,20,Fit,1\nE,22,Fit,1\nF,24,Fit,1\nG,2,Test,0\nH,3,Test,1\nI,20,Test,1\nJ,23,Test,1\n",
    "clean contains Test rows with prediction (0 or 1). review contains Fit rows. totals has one row with feature, training_mean for days_idle, accuracy and recall. Use a classifier with a training-only standardizer. Explain the split.",
    ["Set aside the test rows before fitting.","Put StandardScaler and a classifier in a pipeline.","model.fit(review[['days_idle']], review.churn)"],
    """from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, recall_score
review = raw[raw.split=="Fit"].copy()
clean = raw[raw.split=="Test"].copy()
model = make_pipeline(StandardScaler(), LogisticRegression())
model.fit(review[["days_idle"]], review.churn)
clean["prediction"] = model.predict(clean[["days_idle"]])
totals = pd.DataFrame([dict(feature="days_idle", training_mean=model[0].mean_[0],
    accuracy=accuracy_score(clean.churn,clean.prediction), recall=recall_score(clean.churn,clean.prediction))])
print(totals)""",
    "The model misses H. The four-row holdout illustrates evaluation and is too small for deployment. Review the fitting code separately.")

diana=json.loads((root.parent/'courses/python/lessons/py-diana.json').read_text(encoding='utf8'))['examples'][0]['code']
helper='import numpy as np\ndef diana'+diana.split('def diana',1)[1].split('\nlabels, history = diana',1)[0]
case("segments","Compare customer segments",
    "Compare order frequencies for seven customers. Exclude the account key. Use Euclidean distance on orders, K-Means with two groups, DBSCAN with eps 1.1 and min_samples 2, Ward agglomeration and DIANA with two groups. The setup includes the course splinter-group algorithm.",
    "account,orders\nA,1\nB,2\nC,3\nD,10\nE,11\nF,12\nG,16\n",
    "Add kmeans, dbscan, ward and diana labels to clean. Use -1 for DBSCAN noise. review contains noise accounts with source fields only. totals has method, feature and silhouette per method excluding noise. Explain how G changes your choice. Seven rows only.",
    ["The ID is a lookup key. Compare membership rather than label numbers.","Use fit_predict, the supplied diana and silhouette_score.","keep = labels != -1"],
    """from sklearn.cluster import KMeans, DBSCAN, AgglomerativeClustering
from sklearn.metrics import silhouette_score
X = raw[["orders"]].to_numpy()
clean = raw.copy()
clean["kmeans"] = KMeans(n_clusters=2,n_init=10,random_state=5).fit_predict(X)
clean["dbscan"] = DBSCAN(eps=1.1,min_samples=2).fit_predict(X)
clean["ward"] = AgglomerativeClustering(n_clusters=2).fit_predict(X)
clean["diana"] = diana(X,2)[0]
review = raw.loc[clean.dbscan==-1].copy()
scores = []
for method in ["kmeans","dbscan","ward","diana"]:
    labels = clean[method].to_numpy()
    keep = labels != -1
    scores.append(dict(method=method, feature="orders", silhouette=silhouette_score(X[keep], labels[keep])))
totals = pd.DataFrame(scores)
print(totals)""",
    "DBSCAN treats G as noise. Its score uses a smaller population. Investigate G separately before deciding whether a campaign needs two segments.",helper)

if '--check' in sys.argv:
    assert json.loads((root/'cases.json').read_text(encoding='utf8'))==cases
else:
    (root/'cases.json').write_text(json.dumps(cases,ensure_ascii=False,indent=2)+'\n',encoding="utf8")
