"""Cross-module audit for reviewed repository material on a development workstation.

Never import submissions or run this from the web application. This pass shares
library imports, but uses a fresh namespace and working folder per code sample.
verify.py is the slower, process-isolated check and handles notebook execution.
"""

from collections import Counter
import csv
from contextlib import chdir, redirect_stdout
from io import StringIO
import json
from pathlib import Path
import sys
from tempfile import TemporaryDirectory

from check_diana import check
from figures import check_chart
from frames import capture

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "materials"


def read(path):
    return json.loads((ROOT / path).read_text(encoding="utf8"))


def execute(code, *, example=None, broken=False, stdin=""):
    previous = sys.stdin
    with TemporaryDirectory() as folder, chdir(folder), redirect_stdout(StringIO()) as output:
        namespace = {}
        try:
            sys.stdin = StringIO(stdin)
            exec(compile(code, "<string>", "exec"), namespace)
        except Exception as error:
            if not broken:
                raise
            return type(error).__name__ + ":"
        finally:
            sys.stdin = previous
        if example and example.get("dataframe"):
            capture(namespace["before"], namespace["after"])
            assert json.loads(Path("frames.json").read_text()) == example["frames"]
            assert Path("input.csv").read_bytes() == (OUT / (example["slug"] + ".csv")).read_bytes()
        return output.getvalue().strip()


def check_unit(unit, counts):
    slug = unit["slug"]
    counts["lessons"] += 1
    for index, example in enumerate(unit["examples"]):
        observed = execute(example["code"], example=unit if index == 0 else None,
                           stdin=example.get("input", ""))
        assert observed == example["output"], (slug, observed, example["output"])
        counts["examples"] += 1
    counts["previews"] += bool(unit.get("dataframe"))
    for name, task in unit["tasks"].items():
        observed = execute(task["solution"])
        assert observed == task["result"], (slug, name, observed, task["result"])
        counts["solutions"] += 1
    debug = unit["tasks"]["debug"]
    observed = execute(debug["starter"], broken=True)
    assert observed != debug["result"], (slug, "indistinguishable bug")
    assert debug["expected"].startswith("Observed " + observed), (slug, observed, debug["expected"])
    counts["debugging"] += 1
    for question in unit["questions"]:
        if "source" in question:
            assert execute(question["source"]) == question["answer"], question["id"]
            counts["executable questions"] += 1
    if unit.get("chart"):
        check_chart(unit)
        counts["charts"] += 1


def check_assessments(course):
    units = [read("lessons/" + slug + ".json") for m in course["modules"] for slug in m["lessons"]]
    exams = [read("exams/" + slug + ".json") for slug in course["exams"]]
    assert Counter(exam["scope"] for exam in exams) == {"module": 18, "level": 8, "lab": 6}
    counts = Counter()
    for paper in units + exams:
        for item in paper["questions"]:
            answer = item["answer"]
            counts[item["format"]] += 1
            if item["format"] == "text":
                # The Livewire short-answer control is a single-line input.
                assert answer == answer.strip() and len(answer) <= 250, item["id"]
                assert "\n" not in answer and "\r" not in answer, item["id"]
            elif item["format"] == "multi":
                selected = [option for option in item["choices"] if option in item["keys"]]
                assert " · ".join(selected) == answer, item["id"]
            else:
                assert item["choices"].count(answer) == 1, item["id"]
    print("Answer formats checked", dict(counts))


def check_permit_target():
    with (OUT / "service-desk-prepared.csv").open(encoding="utf8", newline="") as handle:
        tickets = list(csv.DictReader(handle))
    assert [row["ticket"] for row in tickets if not row["minutes"]] == ["P04"]
    observed = [int(row["minutes"]) for row in tickets if row["minutes"]]
    timely = sum(minutes <= 10 for minutes in observed)
    assert (timely, len(observed), len(tickets)) == (3, 5, 6)
    assert (timely + 1) / len(tickets) < .75
    assert timely / len(tickets) < .60 <= (timely + 1) / len(tickets)


def check_controls():
    # Hand calculations independent of the worked Pandas/estimator code.
    from math import sqrt
    from statistics import mean
    import numpy as np
    from scipy import stats

    def outputs(slug):
        return [item["output"] for item in read("lessons/py-" + slug + ".json")["examples"]]

    assert outputs("shares") == ["360 2.0", "1.5 0.6 60.0\n66.67"]
    assert outputs("growth") == ["21.0", "10.0"]
    assert outputs("averages") == [str(np.mean([100, 150])), str(np.average([100, 150], weights=[2, 8]))]
    assert outputs("resistant")[0] == "60 200.0"
    hours = [2, 4, 6]
    assert outputs("dispersion") == [
        f"2 6 4\n{np.var(hours):.3f} {np.std(hours):.3f}", f"4 {np.std(hours, ddof=1):.1f}"]
    waits = [10, 20, 30, 40, 100]
    quartiles = np.percentile(waits, [25, 50, 75])
    assert outputs("quantiles") == [f"{quartiles.tolist()} {stats.iqr(waits)}", str(np.percentile(waits, 90))]
    assert outputs("probability") == [f"{6/20} {4/8}", f"{10/20} {10/20}"]
    assert outputs("normal") == [f"2.0 {stats.norm.sf(2):.5f}", f"{1-2*stats.norm.sf(2):.4f}"]
    shape = [0, 0, 0, 4]
    assert outputs("shape") == [f"{stats.skew(shape):.4f}",
                                f"{stats.kurtosis(shape, fisher=False):.4f} {stats.kurtosis(shape):.4f}"]
    assert outputs("association") == [str(np.cov([1, 2, 3], [2, 4, 3])[0, 1]),
                                      str(np.corrcoef([1, 2, 3], [2, 4, 3])[0, 1])]
    se = stats.sem([8, 10, 12])
    low, high = stats.t.interval(.95, df=2, loc=10, scale=se)
    assert outputs("sampling") == [f"10 {se:.4f}", f"{low:.2f} {high:.2f}"]
    assert outputs("testing") == [f"{stats.binomtest(k, 5, alternative='greater').pvalue} {k == 5}"
                                  for k in [5, 4]]

    def result(slug, exercise):
        return read("lessons/py-" + slug + ".json")["tasks"][exercise]["result"]

    assert float(result("pie-view", "challenge")) == round(50000 / 1100, 1)
    assert float(result("ml-pipeline", "challenge")) == mean([3, 6])
    assert float(result("ml-folds", "business")) == round(mean([6, 1, 6]), 2)
    assert float(result("regression-errors", "challenge")) == round(sqrt(25/3), 2)
    assert float(result("confusion-review", "challenge")) == round(4/7, 3)
    assert float(result("cluster-linkage", "challenge")) == 36
    assert int(result("diana", "challenge")) == 5
    assert float(result("local-density", "challenge")) == round(190/7.5, 2)
    assert float(result("customer-value", "business")) == round(100/1.01+80/1.0201+64/1.030301-180, 2)
    assert float(result("basket-rules", "third")) == 1.5
    assert float(result("campaign-lift", "business")) == -80/400
    assert float(result("executive-brief", "challenge")) == 10
    assert outputs("churn-logit") == ["[0.275, 0.725]", "1"]
    assert outputs("neighbor-choice") == ["[0.667]", "[1]"]
    assert outputs("ml-importance") == ["[2.45, 0.0]", "bookings"]
    assert outputs("alert-fences")[1] == "[90]"
    assert outputs("alert-standard")[1] == "1"
    assert outputs("profit-bridge")[1] == "15.0"
    assert outputs("report-reconcile")[1] == "0"
    assert outputs("workbook-release")[1] == "True"
    for path in ("lessons/py-diana.json", "materials/power-groups.json", "exams/py-member-splits-lab.json"):
        source = read(path)
        code = source["examples"][0]["code"] if "examples" in source else (
            source["code"] if "code" in source else source["questions"][0]["reference"])
        assert (ROOT / "diana.py").read_text(encoding="utf8").split("\n", 1)[1].strip() in code
    check()


if __name__ == "__main__":
    if not __debug__:
        raise RuntimeError("Use Python without -O so verification assertions run")
    course = read("course.json")
    counts = Counter()
    assert [m["number"] for m in course["modules"]] == list(range(1, 19))
    published = {slug for m in course["modules"] for slug in m["lessons"]}
    assert published == {p.stem for p in (ROOT / "lessons").glob("py-*.json")}
    check_assessments(course)
    check_permit_target()
    check_controls()
    for module in course["modules"]:
        for slug in module["lessons"]:
            check_unit(read("lessons/" + slug + ".json"), counts)
        print(module["title"], "passed", flush=True)
    print(dict(counts))
