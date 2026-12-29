"""Rebuild downloadable teaching materials from trusted, versioned cases only."""

import csv
import io
import json
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

import nbformat as nb
from cases import CASES, SUPPORT
from reporting_lab import write_ledger
from portable import write_portable
from runtime_check import TARGET, build_check

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "materials"
MD = nb.v4.new_markdown_cell
CODE = nb.v4.new_code_cell


def write_csv(path, columns, rows):
    with path.open("w", encoding="utf-8", newline="") as file:
        writer = csv.writer(file, lineterminator="\n")
        writer.writerow(columns)
        writer.writerows(rows)


def load_code(name):
    return f'''import csv
from pathlib import Path

source = Path("{name}.csv")
with source.open(encoding="utf-8", newline="") as file:
    raw = list(csv.DictReader(file))'''


def material(case, practice):
    name = case["name"]
    fields = case["fields"]
    setup = load_code(name)
    code = case["code"]
    with TemporaryDirectory() as temp:
        dest = Path(temp) / "result.json"
        script = setup + "\n" + code + "\nimport json\nPath(" + repr(str(dest)) + ").write_text(json.dumps(prepared))"
        run = subprocess.run([sys.executable, "-I", "-c", script], cwd=OUT, text=True,
                             capture_output=True, check=True, timeout=45)
        if run.stdout.strip() != case["output"]:
            raise ValueError((name, run.stdout, case["output"]))
        prepared = json.loads(dest.read_text())
    columns = list(prepared[0])
    after = [[r[k] for k in columns] for r in prepared]
    write_csv(OUT / f"{name}-prepared.csv", columns, after)
    before = [["" if value is None else str(value) for value in row] for row in case["rows"]]
    ids = [row[0] for row in before]
    types = ["int" if isinstance(v, int) else "text" for v in case["rows"][0]]
    if case["module"] == 18:
        types = ["int" if all(isinstance(v, int) or v is None for v in col) else "text"
                 for col in zip(*case["rows"])]
    report = {k: case[k] for k in ["name","title","goal","fields","policy","output","question","decision","challenge","explanation"]}
    report["code"] = setup + "\n" + code
    if case["module"] == 10:
        report["related"] = {k: v["description"] for k, v in SUPPORT.items() if v["module"] == case["module"]}
        other = next(v for v in CASES if v["module"] == case["module"] and v["name"] != name)
        report["related"][other["name"]] = " ".join(f"{k} — {v}." for k, v in other["fields"].items())
    report["frames"] = []
    for state, headers, data in [("Raw", list(fields), before), ("Prepared", columns, after)]:
        rows = []
        for index, row in enumerate(data[:15]):
            prior = before[ids.index(row[0])]
            rows.append(dict(index=index, cells=[str(x) for x in row],
                             duplicate=state == "Raw" and before.count(row) > 1,
                             changed=[i for i, value in enumerate(row) if i >= len(prior) or prior[i] != str(value)]))
        last = data[0][-1]
        added = "bool" if isinstance(last, bool) else "int" if isinstance(last, int) else "float" if isinstance(last, float) else "text"
        report["frames"].append(dict(label=state, columns=headers, types=types if state == "Raw" else types+[added],
                                     count=len(data), rows=rows))
    (OUT / f"{name}.json").write_text(json.dumps(report, indent=2, ensure_ascii=False)+"\n", encoding="utf-8")
    dictionary = "\n".join("- **"+k+"** — "+v for k,v in fields.items())
    if report.get("related"):
        dictionary += "\n\nKeep these related files beside the notebook. Extract the whole package before starting.\n\n"
        dictionary += "\n".join(f"- **{key}.csv** — {description}" for key, description in report["related"].items())
    title = ("Independent practice" if practice else "Guided investigation") + " · " + case["title"]
    cells = [
        MD(f"# {title}\n\n{case['goal']}\n\nFictional Philippine teaching data. Python 3.12 with csv and pathlib. "
           + ("Install NumPy 2.3.5 from requirements.txt before starting. " if case["module"] == 5 else "")
           + ("Install pandas 2.3.3 from requirements.txt before starting. " if case["module"] >= 6 else "")
           + ("Install scikit-learn 1.7.2 for the training exercises. " if case["module"] in (9, 13, 14, 15, 16, 18) else "")
           + ("Use openpyxl 3.1.5 for Excel and tempfile for separate release directories. " if "release" in case else "")
           + ("Use Matplotlib 3.10.8 and Seaborn 0.13.2 from requirements.txt. " if "plot" in case else "")
           + "Extract the ZIP first. Keep the raw CSV beside this notebook. Use a new working copy for experiments."),
        MD("## 1. Understand the source\n\n"+dictionary+"\n\nWrite what one row means. Predict whether a sum, a count or a rate answers the question."),
        MD("## 2. Inspect a copy\n\nPath locates a file relative to this notebook. open reads UTF-8 text. newline allows the CSV reader to handle record endings. DictReader uses the header as field names. list keeps the rows in memory after the file closes. len counts rows and [:3] takes up to three. Leave the file unchanged."),
        CODE(setup+'\nprint(len(raw))\nprint(raw[:3])'),
        MD(f"Expect {len(before):,} records. If the count differs, check the source filename and header before proceeding.\n\n## 3. Decide how to treat exceptions\n\n"+case["policy"]+"\n\n"+case["question"]),
    ]
    if practice:
        cells.extend([MD("## Independent attempt\n\nUse a new code cell above the reference. Write the calculation from the field definitions and verify one row by hand. Record your proposed action and a condition that would reverse it. Stop before the next section if you want to work unaided."),
                      CODE("print(list(raw[0]))")])
    cells.extend([
        MD("## 4. Reference calculation\n\n"+case["explanation"]+"\n\nThe new records use a copy of each dictionary. The double star expands its existing fields. No command writes over the source."),
        CODE(code),
        MD("Expected output\n\n"+chr(96)*3+"\n"+case["output"]+"\n"+chr(96)*3+"\n\nCompare against the raw file. Inspect the first three prepared records."),
        CODE("print(prepared[:3])"),
        MD("## 5. Explain the decision\n\n"+case["decision"]+"\n\n**Challenge** — "+case["challenge"]+"\n\nGive the result, one limitation and the next measurement you would request. Restart the kernel and run all cells before sharing.")
    ])
    if "plot" in case:
        cells[-1:-1] = [
            MD("## Draw and verify the evidence\n\nRun the next cell after the calculation. Compare the axes, units and high points against your table. Write your recommendation before checking the final section."),
            CODE("%matplotlib inline\n" + case["plot"]),
        ]
    if "release" in case:
        cells[-1:-1] = [
            MD("## Export and verify your handoff\n\nKeep the input files intact. mkdtemp creates a new folder in the current notebook directory for each run. Write CSV without a row index. Open one ExcelWriter for all report tabs and close it before reading them back. Compare the reloaded rows, codes and totals with the approved tables. Stop if any assertion fails. Record the printed folder, revision, owner and assumptions in a release note. Run the notebook again from a fresh kernel and compare the outputs."),
            CODE(case["release"]),
        ]
    for i, cell in enumerate(cells):
        cell.id = f"{name}-{i}"
    doc = nb.v4.new_notebook(cells=cells, metadata={"kernelspec":{"display_name":"Python 3","language":"python","name":"python3"}})
    nb.validate(doc)
    with (OUT / f"{name}.ipynb").open("w", encoding="utf8", newline="\n") as notebook:
        nb.write(doc, notebook)
    write_portable(doc, name, OUT)


def build():
    OUT.mkdir(exist_ok=True)
    write_ledger(OUT)
    for name, data in SUPPORT.items():
        write_csv(OUT / f"{name}.csv", data["fields"], data["rows"])
    for case in CASES:
        write_csv(OUT / (case["name"] + ".csv"), case["fields"], case["rows"])
    for i, case in enumerate(CASES):
        material(case, i % 2)
    TARGET.write_text(nb.writes(build_check()) + "\n", encoding="utf8", newline="\n")
    for number in sorted({c["module"] for c in CASES}):
        names = [c["name"] for c in CASES if c["module"] == number]
        files = [ROOT/"requirements.txt", ROOT/"SETUP.md"]
        files += [OUT / f"{name}.csv" for name, data in SUPPORT.items() if data["module"] == number]
        files += [OUT/(name+extension) for name in names for extension in [".ipynb",".csv","-prepared.csv"]]
        with ZipFile(OUT / f"module-{number}.zip", "w") as archive:
            for file in files:
                info = ZipInfo(file.name)
                info.create_system = 3
                archive.writestr(info, file.read_bytes().replace(b"\r\n", b"\n"), compress_type=ZIP_DEFLATED)


if __name__ == "__main__":
    build()
