"""Run in the authoring environment with the project's pinned Python packages."""
from csv import DictReader
from decimal import Decimal
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile
import json
import nbformat
from nbclient import NotebookClient
from openpyxl import load_workbook
from generate import SPEC, accounts, ledger, plan, generate

for industry in SPEC["profiles"]:
    cfg=dict(size=100,seed=5,industry=industry,rates={k:2 for k in SPEC["issues"]})
    data=list(ledger(cfg))
    assert data==list(ledger(cfg))
    assert data!=list(ledger({**cfg,'seed':7}))
    expected=plan(cfg)
    assert len(expected)==36
    customers={row[0]:row[1] for row in accounts(cfg["size"])}
    for i,(clean,raw,issue) in enumerate(data):
        assert issue==expected.get(i)
        assert bool(issue)==(clean!=raw)
        assert customers[clean["customer_id"]]==clean["site"]
        sign=-1 if clean["kind"]=="Credit" else 1
        assert sign*clean["quantity"]*clean["price_php"]*(1-Decimal(str(clean["discount"])))==Decimal(str(clean["net_php"]))
    assert all(clean==raw for clean,raw,_ in ledger({**cfg,'rates':{}}))
    assert data[0][1]["net_php"]<0 and data[1][1]["evidence"]=="Approved bulk"

with TemporaryDirectory() as folder:
    root=Path(folder)
    for action in ("pack","reference"):
        archive=root/(action+".zip")
        generate(cfg,action,archive)
        with ZipFile(archive) as bundle:
            assert bundle.testzip() is None
            if action=="pack":
                assert not set(bundle.namelist()) & {"clean_reference.csv","controls.json","issue_log.csv"}
            bundle.extractall(root)
    doc=nbformat.read(root/"starter_notebook.ipynb",as_version=4)
    nbformat.validate(doc)
    NotebookClient(doc,kernel_name="python3",timeout=60).execute(cwd=folder)
    def read(name):
        with (root/name).open(encoding="utf8") as file:
            return list(DictReader(file))
    clean=read("clean_reference.csv")
    raw=read("raw_dataset.csv")
    assert len(clean)==len(raw)==100
    assert list(raw[0])==list(json.loads((root/"data_dictionary.json").read_text(encoding="utf8")))
    for item in read("issue_log.csv"):
        idx=int(item["row_index"])
        fields=item["changed_fields"].split("|")
        assert [raw[idx][k] for k in fields]==list(map(str,json.loads(item["observed"])))
        assert [clean[idx][k] for k in fields]==list(map(str,json.loads(item["original"])))
    controls=json.loads((root/"controls.json").read_text())
    assert Decimal(controls["net_php"])==sum(Decimal(row["net_php"]) for row in clean)
    generate(cfg,"xlsx",root/"raw.xlsx")
    wb=load_workbook(root/"raw.xlsx",read_only=True)
    rows=list(wb.active.values)
    assert list(rows[0])==list(raw[0])
    for line,record in zip(rows[1:],raw,strict=True):
        for value,expected in zip(line,record.values(),strict=True):
            if isinstance(value,(float,int)):
                assert Decimal(str(value))==Decimal(expected)
            else:
                assert (value or "")==expected
    wb.close()
    cfg["size"]=50000
    generate(cfg,"pack",root/"large.zip")
    with ZipFile(root/"large.zip") as archive:
        assert len(archive.read("raw_dataset.csv").splitlines())==50001
print("Passed all 15 industries, 18 issues, replay, controls, linked records, Excel, clean-kernel starter and 50,000-row ZIP.")
