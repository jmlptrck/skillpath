"""Run only reviewed, repository-owned examples locally. Never pass submissions here."""
import csv
import io
import json
import re
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile

import nbformat
from frames import check_lesson
from figures import check_chart
from nbclient import NotebookClient
from cases import CASES, SUPPORT
from check_diana import check as check_diana
from reporting_lab import controls, ledger
from portable import portable
from runtime_check import TARGET, build_check

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "materials"


def run(source, inputs="", fixture=None):
    with TemporaryDirectory() as work:
        if fixture:
            (Path(work) / fixture).write_bytes((OUT / fixture).read_bytes())
        result = subprocess.run([sys.executable, "-I", "-X", "utf8", "-c", source],
                                input=inputs, capture_output=True, text=True, cwd=work,
                                encoding="utf8", timeout=30)
        if result.returncode:
            raise ValueError((source, result.stderr))
        return result.stdout.strip()


def verify_cases(standalone=False):
    for case in CASES:
        name = case["name"]
        report = json.loads((OUT / (name + ".json")).read_text(encoding="utf8"))
        with TemporaryDirectory() as work, ZipFile(OUT / f"module-{case['module']}.zip") as archive:
            for key in report.get("related", {}):
                filename = key + ".csv"
                content = archive.read(filename)
                assert content == (OUT / filename).read_bytes().replace(b"\r\n", b"\n")
                if key in SUPPORT:
                    records = list(csv.reader(io.StringIO(content.decode("utf8"))))
                    assert records[0] == SUPPORT[key]["fields"]
                    assert records[1:] == [list(map(str, row)) for row in SUPPORT[key]["rows"]]
                (Path(work) / filename).write_bytes(content)
            for filename in [name + ".csv", name + ".ipynb", name + "-prepared.csv", "SETUP.md", "requirements.txt"]:
                content = archive.read(filename)
                assert content == (OUT / filename if filename.startswith(name) else ROOT / filename).read_bytes().replace(b"\r\n", b"\n")
                if filename.endswith(".csv"):
                    frame = report["frames"][int("-prepared" in filename)]
                    header, *rows = list(csv.reader(io.StringIO(content.decode("utf8"))))
                    assert header == frame["columns"] and len(rows) == frame["count"]
                    assert len(header) == len(frame["types"])
                    assert rows[:15] == [r["cells"] for r in frame["rows"]]
                (Path(work) / filename).write_bytes(content)
            doc = nbformat.read(Path(work) / (name + ".ipynb"), as_version=4)
            if standalone:
                expected = portable(doc, name, OUT)
                doc = nbformat.read(OUT / f"{name}-portable.ipynb", as_version=4)
                assert doc == expected, name
                # Launch with no adjacent files, as on a newly provisioned runtime.
                isolated = Path(work) / "isolated"
                isolated.mkdir()
                work = isolated
            nbformat.validate(doc)
            doc.cells.append(nbformat.v4.new_code_cell(
                'import json\nfrom pathlib import Path\n'
                'Path("check.json").write_text(json.dumps([{k: str(v) for k,v in row.items()} for row in prepared]), encoding="utf8")'
            ))
            client = NotebookClient(doc, timeout=45, kernel_name="python3")
            client.execute(cwd=work)
            with (OUT / f"{name}-prepared.csv").open(encoding="utf8", newline="") as file:
                assert list(csv.DictReader(file)) == json.loads((Path(work) / "check.json").read_text(encoding="utf8"))
            for key in [name, *report.get("related", {})]:
                assert (Path(work) / f"{key}.csv").read_bytes() == archive.read(f"{key}.csv")
            if "release" in case:
                release = next(c for c in doc.cells if c.source == case["release"])
                assert any("Release checks passed" in o.get("text", "") for o in release.outputs), name
                assert (Path(work) / (name + ".csv")).read_bytes() == archive.read(name + ".csv")
                assert len(list(Path(work).glob("*-release-*/*.xlsx"))) == 1
                assert list(Path(work).glob("*-release-*/*.csv"))
            if "plot" in case:
                plot = next(c for c in doc.cells if c.source.endswith(case["plot"]))
                assert any("image/png" in o.get("data", {}) for o in plot.outputs), name
            cell = next(c for c in doc.cells if c.source == case["code"])
            assert "".join(o.text for o in cell.outputs).strip() == report["output"] == case["output"]
            print(name, "Run All passed", flush=True)


def verify_units(drafts=False):
    course = json.loads((ROOT / "course.json").read_text(encoding="utf8"))
    modules = course["modules"]
    if drafts:
        published = {slug for module in modules for slug in module["lessons"]}
        pending = sorted(path.stem for path in (ROOT / "lessons").glob("py-*.json")
                         if path.stem not in published)
        modules = [{"lessons": pending}]
    for module in modules:
        for slug in module["lessons"]:
            lesson = json.loads((ROOT / "lessons" / (slug + ".json")).read_text(encoding="utf8"))
            if lesson.get("dataframe"):
                check_lesson(lesson)
            if lesson.get("chart"):
                check_chart(lesson)
            for example in lesson["examples"]:
                assert run(example["code"], example.get("input", "")) == example["output"], slug
            for task in lesson["tasks"].values():
                assert run(task["solution"]) == task["result"], (slug, task)
            debug = lesson["tasks"]["debug"]
            with TemporaryDirectory() as work:
                broken = subprocess.run([sys.executable, "-I", "-X", "utf8", "-c", debug["starter"]],
                                        cwd=work, capture_output=True, text=True, encoding="utf8", timeout=30)
                if broken.returncode:
                    # Scikit-learn lists mismatched columns below the exception header.
                    categories = re.findall(r"^((?:\w+\.)*\w+Error):", broken.stderr, re.MULTILINE)
                    assert categories, (slug, broken.stderr)
                    category = categories[-1]
                    names = (category, category.rsplit(".", 1)[-1])
                    assert any(debug["expected"].startswith("Observed " + name) for name in names), (slug, category)
                else:
                    assert broken.stdout.strip() != debug["result"], slug
                    assert debug["expected"].startswith("Observed " + broken.stdout.strip() + "."), slug
            for q in lesson["questions"]:
                if "source" in q:
                    assert run(q["source"]) == q["answer"], (slug, q)
            print(slug, "examples, practice and output questions passed", flush=True)
    verify_labs()


def verify_labs():
    lab = json.loads((ROOT / "exams/py-ferry-lab.json").read_text(encoding="utf8"))
    items = lab["questions"]
    source = items[0]["reference"]
    checks = """
print(max(totals, key=totals.get))
for r in rows:
    if r['status'] == 'pending':
        totals[r['channel']] += int(r['php'])
print(max(totals, key=totals.get))
"""
    values = run(source + "\n" + checks, fixture="ferry.csv").split()
    assert values == " ".join(q["answer"] for q in items[:7]).split()
    for question in items[7:]:
        assert question["answer"] in source
    print("Ferry lab controls passed")
    for path in sorted((ROOT / "exams").glob("py-*-lab.json")):
        if path.stem == "py-ferry-lab":
            continue
        exam = json.loads(path.read_text(encoding="utf8"))
        items = exam["questions"]
        name = path.stem[3:-4] + ".csv"
        if name == "visayas-ledger.csv":
            with (OUT / name).open(encoding="utf8", newline="") as file:
                rows = list(csv.reader(file))[1:]
            assert rows == ledger()
            assert list(map(str, controls(rows))) == [q["answer"] for q in items]
        actual = run(items[0]["reference"], fixture=name).splitlines()
        assert actual == [q["answer"] for q in items], (path.stem, actual)
        print(path.stem, "laboratory reference passed", flush=True)


def verify_runtime_check():
    doc = nbformat.read(TARGET, as_version=4)
    assert doc == build_check(), "Regenerate the runtime check with runtime_check.py"
    with TemporaryDirectory() as work:
        NotebookClient(doc, timeout=90, kernel_name="python3").execute(cwd=work)
        output, = Path(work).glob("skillpath-results-*.json")
        results = json.loads(output.read_text(encoding="utf8"))
        assert results["cases"] == {case["name"]: "passed" for case in CASES}, results
        print("Combined runtime check passed locally", len(results["cases"]), results["environment"])


if __name__ == "__main__":
    if "--labs" in sys.argv:
        verify_labs()
        sys.exit(0)
    if "--runtime-check" in sys.argv:
        verify_runtime_check()
        sys.exit(0)
    check_diana()
    if "--lessons" not in sys.argv:
        verify_cases(standalone="--portable" in sys.argv)
    if "--notebooks" not in sys.argv:
        verify_units(drafts="--drafts" in sys.argv)
