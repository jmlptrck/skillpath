"""Publish only after Run All in fresh folders and verification of every answer."""
import csv
import io
import sys
import json
import tempfile
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

import nbformat as nb
import pandas as pd
from nbclient import NotebookClient

from beginner import ACTIVITIES
from more_beginner import MORE
from intermediate import INTERMEDIATE

ROOT = Path(__file__).resolve().parent
LEARNER = ["raw_dataset.csv", "raw_dataset.xlsx", "data_dictionary.xlsx", "starter_notebook.ipynb",
           "instructions.md", "requirements.txt"]
REFERENCE = ["reference_solution.ipynb", "cleaned_dataset.csv", "expected_results.json",
             "validation_rules.json", "data_quality_issues.json"]


def dump(path, value):
    path.write_text(json.dumps(value, ensure_ascii=False, indent=2) + "\n", encoding="utf8")


def notebook(case, solved):
    md, code = nb.v4.new_markdown_cell, nb.v4.new_code_cell
    cells = [md("# " + case["title"] + "\n\n" + case["scenario"] + "\n\n" + case["objective"]
                + "\n\n" + case["description"] + "\n\nExtract the learner ZIP first. Use Python 3.12 and install requirements.txt. Keep the raw files unchanged."),
             code("import pandas as pd" + ("\n%matplotlib inline" if case.get("chart") else "")), md(case["example"])]
    if case.get("decision_prompt"):
        cells.append(md("## Independent work\n\n" + case["decision_prompt"] + "\n\nSubmit your code, exported table, interpretation and recommendation."))
    for n, task in enumerate(case["tasks"], 1):
        cells.append(md(f"## {n}. {task['question']}\n\n{task['why']}"))
        if solved:
            cells += [code(task["code"]), md("\n\n".join(task["explanation"]) +
                      "\n\nExpected output → **" + str(case["answers"][n-1]) + "**\n\n" +
                      task["pitfall"] + " " + task["alternative"])]
        else:
            cells.append(code("# Try this requirement here. Record your answer in SkillPath."))
    cells.append(md("## Decision\n\n" + (case["interpretation"] if solved else
                    "State your decision, cite the numbers you used and give one limitation.") +
                    "\n\n## Further investigation\n\n" + case["challenge"]))
    for n, cell in enumerate(cells):
        cell.id = f"practice-{n}"
    return nb.v4.new_notebook(cells=cells)


def validate(work, case, solved):
    file = work / ("reference_solution.ipynb" if solved else "starter_notebook.ipynb")
    doc = nb.read(file, as_version=4)
    nb.validate(doc)
    NotebookClient(doc, kernel_name="python3", timeout=60).execute(cwd=str(work))
    if solved:
        if case.get("chart"):
            assert (work / "chart.png").read_bytes().startswith(b"\x89PNG")
            assert any("image/png" in o.get("data", {}) for cell in doc.cells for o in cell.get("outputs", []))
        results = ["".join(o.text for o in c.outputs if o.output_type == "stream" and o.name=="stdout").strip()
                   for c in doc.cells if c.cell_type == "code"][1:]
        assert results == list(map(str, case["answers"])), results
        with (work / case["export"]).open(encoding="utf8") as handle:
            header, *actual = csv.reader(handle)
        assert header == case.get("output_columns",[*case["dictionary"], case["target"]])
        assert actual == [[str(v) for v in row] for row in case["result"]]


def publish(case, work):
    difficulty, minimum, maximum, min_tasks, max_tasks = {
        "B": ("Beginner", 50, 500, 8, 15),
        "I": ("Intermediate", 500, 2000, 15, 25),
    }[case["id"][0]]
    assert minimum <= len(case["rows"]) <= maximum
    assert min_tasks <= len(case["tasks"]) <= max_tasks
    assert len(set(t["question"] for t in case["tasks"])) == len(case["tasks"])
    assert all(len(t["code"].splitlines()) == len(t["explanation"]) for t in case["tasks"])
    assert len(case["answers"]) == len(case["tasks"])
    frame = pd.DataFrame(case["rows"], columns=list(case["dictionary"]))
    frame.to_csv(work / "raw_dataset.csv", index=False, lineterminator="\n")
    frame.to_excel(work / "raw_dataset.xlsx", index=False)
    pd.DataFrame(case["dictionary"].items(), columns=["Field", "Definition"]).to_excel(
        work / "data_dictionary.xlsx", index=False)
    assert pd.read_excel(work / "raw_dataset.xlsx", dtype=str,keep_default_na=False).equals(frame.astype(str))
    assert pd.read_excel(work / "data_dictionary.xlsx")["Field"].tolist() == list(frame)
    assert pd.read_csv(work / "raw_dataset.csv", dtype=str,keep_default_na=False).equals(frame.astype(str))
    original = {name: (work / name).read_bytes() for name in LEARNER[:3]}
    case["interpretation"] = case["interpretation"].format(*case["answers"])
    if case["id"] == "B01":
        gap = case["answers"][5] - 15000
        case["interpretation"] += (f" Release the payout with ₱{gap:,} to spare." if gap >= 0 else
                                  f" Hold the payout. The confirmed shortfall is ₱{-gap:,}.")
    for solved in [False, True]:
        name = "reference_solution.ipynb" if solved else "starter_notebook.ipynb"
        nb.write(notebook(case, solved), work / name)
        validate(work, case, solved)
        assert all((work / f).read_bytes() == data for f, data in original.items())
    dependencies="pandas==2.3.3\nopenpyxl==3.1.5\n"
    if case.get("chart"):
        dependencies += "matplotlib==3.10.8\n"
    (work / "requirements.txt").write_text(dependencies, encoding="utf8")
    (work / "instructions.md").write_text("\n\n".join(["# " + case["title"], case["scenario"], case["objective"],
        case["description"], "Extract this ZIP. Run python -m pip install -r requirements.txt and open starter_notebook.ipynb in Jupyter.",
        *([case["decision_prompt"]] if "decision_prompt" in case else []),
        *[f"{i}. {t['question']}" for i,t in enumerate(case["tasks"],1)],
        "Submit the exported table and your answers in SkillPath. Explain the business decision. " + case["challenge"]]), encoding="utf8")
    (work / "cleaned_dataset.csv").write_bytes((work / case["export"]).read_bytes())
    dump(work / "expected_results.json", case["answers"])
    dump(work / "validation_rules.json", dict(key=case["key"], required=case.get("output_columns",[*case["dictionary"],case["target"]]),
                                             numeric_tolerance=0.005, allow_extra_columns=not case.get("strict",False), allow_reordering=not case.get("ordered",False)))
    dump(work / "data_quality_issues.json", case.get("issues", []))
    case["count"] = len(case["rows"])
    case["preview"] = case.pop("rows")[:6]
    case["after"] = case.pop("result")[:6]
    case.update(difficulty=difficulty, version=case.get("version","v1"))
    out = ROOT / "published" / case["id"] / case["version"]
    if out.exists():
        assert json.loads((out / "brief.json").read_text(encoding="utf8"))==case, "Use a new version for changed content"
    else:
        assert "--check" not in sys.argv
        out.mkdir(parents=True)
        dump(out / "brief.json", case)
    reference = REFERENCE + (["chart.png"] if case.get("chart") else [])
    for name, files in [("learner", LEARNER), ("reference", reference)]:
        package=out / (name + ".zip")
        if not package.exists():
            assert "--check" not in sys.argv
            with ZipFile(package, "w", ZIP_DEFLATED) as archive:
                for filename in files:
                    archive.write(work / filename, filename)
        with ZipFile(out / (name + ".zip")) as archive:
            assert set(archive.namelist()) == set(files)
            for f in files:
                if f.endswith(".png"):
                    from PIL import Image
                    stored=Image.open(io.BytesIO(archive.read(f)))
                    rendered=Image.open(work/f)
                    assert stored.size==rendered.size and stored.tobytes()==rendered.tobytes()
                elif f.endswith(".xlsx"):
                    assert pd.read_excel(io.BytesIO(archive.read(f)),dtype=str).equals(pd.read_excel(work/f,dtype=str))
                else:
                    assert archive.read(f) == (work / f).read_bytes(), f
    print(case["id"], case["count"], "rows, both kernels and exports verified", case["answers"], flush=True)
    return {key:case[key] for key in ["title","topic","difficulty","minutes","objective","count","version","seed"]}


if __name__ == "__main__":
    from preflight import verify_previews
    catalog = {}
    previous=json.loads((ROOT/"catalog.json").read_text(encoding="utf8")) if "--new" in sys.argv else {}
    for define in ACTIVITIES+MORE+INTERMEDIATE:
        case = define()
        assert case["id"] not in catalog
        if case["id"] in previous and previous[case["id"]]["version"] == case.get("version", "v1"):
            catalog[case["id"]]=previous[case["id"]]
            continue
        with tempfile.TemporaryDirectory() as folder:
            catalog[case["id"]] = publish(case, Path(folder))
        verify_previews(define, ROOT / "published" / case["id"] / case["version"], "--check" not in sys.argv)
    assert previous.keys() <= catalog.keys(), "Do not silently unpublish existing activities"
    if "--check" in sys.argv:
        assert json.loads((ROOT / "catalog.json").read_text(encoding="utf8"))==catalog
    else:
        dump(ROOT / "catalog.json", catalog)
