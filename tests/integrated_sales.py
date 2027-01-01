"""Rehearse the downloaded sales project separately from the learner application."""
import json
import os
from pathlib import Path
import subprocess
import sys
from tempfile import TemporaryDirectory
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
env = dict(os.environ, SKILLPATH_PRACTICE=str(ROOT/"resources/courses/laravel/setups/practice.php"))
env.pop("SKILLPATH_FILAMENT_AUTOLOAD", None)

with TemporaryDirectory() as folder:
    path = Path(folder)
    with ZipFile(ROOT/"resources/projects/sales-reference.zip") as archive:
        archive.extractall(path)

    def run(*command, data=None, rejected=None):
        p = subprocess.run(command,cwd=path,env=env,input=data,capture_output=True,timeout=30)
        if rejected:
            assert p.returncode and rejected.encode() in p.stdout+p.stderr, p.stderr
        else:
            assert p.returncode == 0, p.stderr
        return p.stdout

    run(sys.executable,"-B","reconcile.py",data=run("php","sales.php"))
    run("php","display.php")
    assert "33.33%" in (path/"validated.html").read_text(encoding="utf8")
    raw = run("php","history.php")
    batch = json.loads(raw)
    assert len(batch["lines"]) == 364
    broken = batch | {"lines":batch["lines"] + [batch["lines"][0]]}
    run(sys.executable,"history.py",data=json.dumps(broken).encode(),rejected="repeated product")
    run(sys.executable,"history.py",data=raw)
    output = path/"history.json"
    report = json.loads(output.read_bytes())
    for start, days in [("2026-01-05",182),("2026-06-08",28)]:
        p = report["periods"][start]
        assert p["orders"] == days and sum(p["segments"].values()) == p["customers"]
        assert sum(p["monthly"].values()) == sum(i["net"] for i in batch["lines"] if i["day"] >= start)
        assert sum(i["profit"] for i in p["products"].values()) == p["profit"]
    assert "150" in report["periods"]["2026-01-05"]["reviews"]
    for item in batch["stock"]:
        sku = item["sku"]
        units = [i["units"] for i in batch["lines"] if i["sku"] == sku]
        assert item["available"] == 1200 + {"A":8,"B":4}[sku] - sum(units)
        weeks = sorted(sum(units[i:i+7]) for i in range(154,182,7))
        assert report["forecasts"][sku]["next"] == (weeks[1]+weeks[2])/2
    report["periods"]["2026-01-05"]["revenue"] += 1
    output.write_text(json.dumps(report),encoding="utf8")
    run("php","history.php","view",rejected="Mismatch in revenue")
    assert not (path/"history.html").exists()
    report["periods"]["2026-01-05"]["revenue"] -= 1
    output.write_text(json.dumps(report),encoding="utf8")
    run("php","history.php","view")
    page = (path/"history.html").read_text(encoding="utf8")
    assert "182 orders" in page and "28 orders" in page and "Low" in page
    print("Sample and 182-day ledger passed. Blocked repeated line and one-centavo drift.",report["forecasts"])
