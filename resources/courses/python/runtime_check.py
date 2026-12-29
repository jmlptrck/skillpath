"""Build a single, offline runtime check from the published synthetic cases."""
from hashlib import sha256
import csv
import json
from pathlib import Path
from textwrap import indent

import nbformat as nb

from cases import CASES

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "materials"
TARGET = ROOT / "SkillPath-Colab-check.ipynb"

INTRO = """# SkillPath · Python runtime check

Use a **fresh CPU runtime** in Colab. Choose **Runtime → Run all** and wait for the final result.
In Jupyter use **Restart Kernel and Run All Cells**. The check includes the fictional inputs
for both investigations in every module. You need no other files. No package installations,
Drive mounts or requests to SkillPath are made by the checks.

Each case uses a separate temporary directory and local variables in this one kernel.
It checks the printed analysis, every prepared row and the original CSV files.
Plot cases also render a PNG in memory. Reporting cases reopen their exports.
This exercises the portable Python code in your runtime. It does not test interactive chart controls.

Look for **36/36 passed** at the end. For a failure, expand the case to see its local diagnostic.
Download the new **skillpath-results-…json** from the Files panel before disconnecting.
The results file contains software versions, case names, statuses and error types only.
Share that file with the project maintainer to report this run. No credentials are needed."""

SETUP = '''import csv, io, json, os, sys
from contextlib import redirect_stdout
from hashlib import sha256
from importlib.metadata import version, PackageNotFoundError
from pathlib import Path
from tempfile import TemporaryDirectory, NamedTemporaryFile

def installed(package):
    try:
        return version(package)
    except PackageNotFoundError:
        return "missing"

def check_rows(prepared, expected):
    rows = [{k: str(v) for k, v in row.items()} for row in prepared]
    data = json.dumps(rows, sort_keys=True, ensure_ascii=False).encode("utf8")
    if sha256(data).hexdigest() != expected:
        raise ValueError("Prepared rows differ from the published reference")

def check_plot(figure):
    with io.BytesIO() as image:
        figure.savefig(image, format="png")
        if not image.getvalue().startswith(b"\\x89PNG"):
            raise ValueError("No PNG rendered")

def check_case(name, operation, inputs):
    start = Path.cwd()
    results.pop(name, None)
    try:
        with TemporaryDirectory() as folder:
            try:
                os.chdir(folder)
                with redirect_stdout(io.StringIO()):
                    operation()
                for file, digest in inputs.items():
                    if sha256(Path(file).read_bytes()).hexdigest() != digest:
                        raise ValueError("Input changed: " + file)
            finally:
                os.chdir(start)
                if "matplotlib.pyplot" in sys.modules:
                    sys.modules["matplotlib.pyplot"].close("all")
        results[name] = "passed"
        print(name, "passed")
    except Exception as error:
        results[name] = type(error).__name__
        print(name, "failed", type(error).__name__, str(error)[:250])

results = {}
environment = {
    "python": sys.version.split()[0],
    "kernel": type(get_ipython()).__module__,
    "libraries": {p: installed(p) for p in ("numpy", "pandas", "openpyxl", "scipy",
                                            "scikit-learn", "matplotlib", "seaborn", "plotly")},
}
print(environment)'''

SUMMARY = '''status = {name: results.get(name, "not run") for name in required}
passed = sum(value == "passed" for value in status.values())
report = {"environment": environment, "cases": status}
with NamedTemporaryFile(mode="w", prefix="skillpath-results-", suffix=".json", dir=".",
                        encoding="utf8", delete=False) as output:
    json.dump(report, output, indent=2)
print(f"{passed}/{len(required)} passed")
print("Download", Path(output.name).name, "from the Files panel.")
if passed != len(required):
    print("Review", [name for name, result in status.items() if result != "passed"])'''


def case_cell(case):
    name = case["name"]
    doc = nb.read(OUT / f"{name}-portable.ipynb", as_version=4)
    sources = [c.source for c in doc.cells if c.cell_type == "code"]
    metadata = json.loads((OUT / f"{name}.json").read_text(encoding="utf8"))
    inputs = {}
    for key in [name, *metadata.get("related", {})]:
        data = (OUT / f"{key}.csv").read_bytes().replace(b"\r\n", b"\n")
        inputs[key + ".csv"] = sha256(data).hexdigest()
    with (OUT / f"{name}-prepared.csv").open(encoding="utf8", newline="") as file:
        reference = json.dumps(list(csv.DictReader(file)), sort_keys=True, ensure_ascii=False)
    digest = sha256(reference.encode("utf8")).hexdigest()
    assert sources.count(case["code"]) == 1
    body = []
    for source in sources:
        if source == case["code"]:
            body += ["with redirect_stdout(io.StringIO()) as observed:", indent(source, "    "),
                     f"if observed.getvalue().strip() != {metadata['output']!r}:",
                     '    raise ValueError("Unexpected analysis output: " + observed.getvalue()[:150])']
        elif source.startswith("%matplotlib inline"):
            # Only the notebook display step changes. Exercise the renderer without a UI.
            assert source.endswith("plt.show()")
            body.append(source.split("\n", 1)[1].removesuffix("plt.show()") + "check_plot(plt.gcf())")
        else:
            body.append(source)
    body.append(f"check_rows(prepared, {digest!r})")
    if "release" in case:
        body += ['if len(list(Path(".").glob("*-release-*/*.xlsx"))) != 1 or not list(Path(".").glob("*-release-*/*.csv")):',
                 '    raise FileNotFoundError("Expected spreadsheet and CSV exports")']
    code = "def exercise():\n" + indent("\n".join(body), "    ") + f"\n\ncheck_case({name!r}, exercise, {inputs!r})"
    compile(code, name, "exec")
    return nb.v4.new_code_cell(code)


def build_check():
    names = [case["name"] for case in CASES]
    assert len(set(names)) == len(names) == 36
    cells = [nb.v4.new_markdown_cell(INTRO), nb.v4.new_code_cell(SETUP + f"\nrequired = {names!r}")]
    for case in CASES:
        cell = case_cell(case)
        cell.source = f"#@title Module {case['module']} · {case['name']}\n" + cell.source
        cells.append(cell)
    cells.append(nb.v4.new_code_cell(SUMMARY))
    for i, cell in enumerate(cells):
        cell.id = f"runtime-check-{i}"
    doc = nb.v4.new_notebook(cells=cells, metadata={
        "kernelspec": {"name": "python3", "language": "python", "display_name": "Python 3"}
    })
    nb.validate(doc)
    return doc


if __name__ == "__main__":
    TARGET.write_text(nb.writes(build_check()) + "\n", encoding="utf8", newline="\n")
