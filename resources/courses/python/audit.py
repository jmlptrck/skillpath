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
from math import isclose, sqrt
from pathlib import Path
from statistics import mean, median, pvariance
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


def check_calculations(answers):
    """Recalculate short answers from the case facts, independently of lesson code."""
    import numpy as np

    checks = {
        "shares-trace-third": 25 * 3 / (3 + 2),
        "growth-trace-second": (2 * 0.5 - 1) * 100,
        "dispersion-trace-third": 3 * 60,
        "quantiles-trace-second": (8 - 1) * 0.5,
        "probability-trace-third": (1 - 0.1) ** 2,
        "shape-trace-third": 12 / 2**2 - 3,
        "sampling-trace-second": (26 - 18) / 2,
        "testing-trace-third": 2**5,
        "shares-9": 100 * (10 / 2 + 40 / 4) / (10 + 40),
        "quantiles-8": 15 - 1.5 * (35 - 15),
        "normal-9": (120 - 100) / 5,
        "quant-1": 5 * 40 - 30,
        "quant-2": 100 * 2 / (2 + 3),
        "quant-3": 100 * (sqrt(144 / 100) - 1),
        "quant-4": 100 * (8 - 6) / 8,
        "quant-5": mean([50] * 10 + [90] * 30),
        "quant-7": median([100, 110, 120, 130, 9000]),
        "quant-9": pvariance([3, 7]),
        "quant-10": sqrt(16),
        "quant-11": np.percentile([0, 4, 8, 12, 20], 87.5, method="linear"),
        "quant-13": 3 / 12,
        "quant-14": 50 - (20 + 15 - 5),
        "quant-15": 250 - 2 * 5,
        "quant-16": 1 - 0.84,
        "quant-17": 2 + 3,
        "quant-19": 12 / (4 * 6),
        "quant-21": 12 / sqrt(36),
        "quant-23": 2**7,
        "quant-25": 12 / 4,
        "quant-27": np.empty((5, 7, 2)).size,
        "quant-30": np.empty((3, 5))[:, 0].ndim,
        "quant-31": np.arange(48).reshape(-1, 12).shape[0],
        "quant-33": np.dot([2, 4], [6, 9]),
        "quant-39": 10 - 4,
        "quant-41": np.argmax([5, 12, 9]),
        "quant-43": 5 - 1,
        "quant-45": 5 - 2,
        "quant-52": np.nanmean([0, 10, np.nan, 20]),
        "preparation-45": sum(payment for _ in range(3) for payment in [300, 300]),
        "preparation-46": np.average([100, 200], weights=[20, 80]),
        "preparation-48": 6 * 4,
        "exploration-5": 100 * 40 / (40 + 40),
        "exploration-26": 360 * 0.25,
        "ml-importance-11": -3 - (-8),
        "prediction-15": 100 - 100 / 5,
        "prediction-25": mean(map(abs, [-4, 4])),
        "prediction-27": 1 - 40 / 100,
        "prediction-37": 100 * 7 / 14,
        "prediction-38": 100 * 9 / (9 + 3),
        "prediction-49": round(2 * 6 / (2 * 6 + 4 + 2), 3),
        "sales-line-2": (350 - 150) / (3 - 1),
        "sales-line-7": 470 - 450,
        "demand-inputs-5": 35 - 25,
        "demand-inputs-8": 48 - 45,
        "regression-errors-3": sum(x**2 for x in [0, -3, 4]),
        "regression-errors-6": abs(12 - 15),
        "r-squared-1": sum((x - mean([2, 4, 6]))**2 for x in [2, 4, 6]),
        "r-squared-9": 1 - 30 / 20,
        "attrition-tree-10": 1 - .8**2 - .2**2,
        "neighbor-choice-8": round(1 / 3, 3),
        "confusion-review-3": 5 - 2,
        "confusion-review-5": 100 * 2 / 4,
        "model-policy-2": 60 // 15,
        "model-policy-5": (220 - 20) / 2,
        "model-policy-11": 200 + 20,
        "distance-grid-2": abs(3) + abs(4),
        "kmeans-5": mean([2, 9]),
        "cluster-count-5": abs(3 - 1),
        "cluster-count-6": mean([8 - 1, 10 - 1]),
        "cluster-linkage-6": mean([5, 9, 3, 7]),
        "cluster-linkage-7": (2 * 2 / (2 + 2)) * (8 - 2)**2,
        "agglomerative-5": max(abs(a - b) for a in [1, 2] for b in [8, 10]),
        "diana-9": 6 - 4,
        "segmentation-3": abs(4) + abs(3),
        "segmentation-10": (4 - 1) / max(1, 4),
        "segmentation-14": mean([2, 4, 8, 10]),
        "segmentation-39": 100 * 8 / 20,
        "local-density-11": 6 / 2,
        "alert-scope-5": 12370 - 370,
        "alert-context-3": 60 / 3,
        "alert-sequence-8": sum([80, 75, 0]),
        "alert-fences-2": 16 - 12,
        "alert-standard-2": mean([98, 100, 102]),
        "local-density-7": abs(300 - 490),
        "inventory-check-1": 20 + 10 - 25,
        "inventory-check-7": sum(map(abs, [0, -2, 2])),
        "review-policy-5": 100 * len(set("AB") & set("BE")) / len("BE"),
        "rfm-profiles-3": 150 + 250,
        "rfm-profiles-7": len(set("ABA")),
        "retention-window-3": len(set("ABCD") & set("ACDE")),
        "basket-rules-3": 3 / 3,
        "basket-rules-7": 3 / 4,
        "apriori-search-3": sum(count / 4 >= .5 for count in [3, 3, 2, 1]),
        "seasonal-plan-5": mean([20, 12]),
        "stock-coverage-3": 45 / 9,
        "stock-coverage-6": 50 - 55,
        "profit-bridge-2": 100 + 80,
        "profit-bridge-7": 100 * 180 / 1200,
        "campaign-lift-2": 14 - 10,
        "campaign-lift-3": 100 * (14 / 10 - 1),
        "campaign-lift-6": 4 * 80 - 400,
        "campaign-lift-8": 400 / 100,
        "campaign-lift-10": 4 * 80,
        "kpi-contract-3": 100 * 9 / 10,
        "report-profile-2": len(set(["North", " north ", "North", "South", "South"])),
        "report-corrections-6": 300 + 250 - 50,
        "report-reconcile-1": 1000 - 100,
        "report-reconcile-6": 500 + 400 - 900,
        "report-question-3": 500 - 400,
        "report-question-6": 100 * (500 + 400) / (500 + 500),
        "csv-release-5": 900 + 100,
        "workbook-release-8": 500 + 400,
        "executive-brief-2": 1000 - 900,
        "report-join-9": 2 * (2 - 1),
        "business-reporting-3": 100 * 60 / 500,
        "business-reporting-16": 100 * (10 + 45) / (100 + 900),
        "business-reporting-17": 12 * 50 - 700,
        "business-reporting-19": 100 * (8 + 2) / 10,
    }
    for key, result in checks.items():
        assert isclose(float(answers["py-" + key]), result, abs_tol=1e-10), key
    print(len(checks), "independent calculation checks passed")


def check_assessments(course):
    units = [read("lessons/" + slug + ".json") for m in course["modules"] for slug in m["lessons"]]
    exams = [read("exams/" + slug + ".json") for slug in course["exams"]]
    assert Counter(exam["scope"] for exam in exams) == {"module": 18, "level": 8, "lab": 6}
    minimum = {"module": 30, "level": 50, "lab": 10}
    for paper in units + exams:
        assert len(paper["questions"]) >= minimum.get(paper.get("scope"), 10), paper["slug"]
    questions = [q for paper in units + exams for q in paper["questions"]]
    for field in ("id", "prompt"):
        occurrences = Counter(" ".join(q[field].casefold().split()) for q in questions)
        duplicates = [value for value, count in occurrences.items() if count > 1]
        assert not duplicates, (field, duplicates)
    check_calculations({q["id"]: q["answer"] for q in questions})
    counts = Counter()
    for paper in units + exams:
        for item in paper["questions"]:
            answer = item["answer"]
            assert item["explanation"].strip() and item["prompt"].strip(), item["id"]
            choices = item.get("choices", [])
            assert len(choices) == len({choice.strip() for choice in choices}), item["id"]
            counts[item["format"]] += 1
            if item["format"] == "text":
                # The Livewire short-answer control is a single-line input.
                assert answer == answer.strip() and len(answer) <= 250, item["id"]
                assert "\n" not in answer and "\r" not in answer, item["id"]
            elif item["format"] == "multi":
                assert set(item["keys"]) < set(choices), item["id"]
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
