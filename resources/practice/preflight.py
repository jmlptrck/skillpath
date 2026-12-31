"""Developer-only rehearsal of trusted author code and capture of step previews.

The Laravel app reads the resulting JSON only. Never pass learner files here.
"""
from contextlib import chdir, redirect_stdout
import csv
import gc
import io
import json
from pathlib import Path
import sys
from tempfile import TemporaryDirectory

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import pandas as pd
from beginner import ACTIVITIES
from more_beginner import MORE
from intermediate import INTERMEDIATE


def preview(frame):
    sample = frame.head(4)
    return {
        "count": len(frame),
        "columns": list(frame.columns),
        "types": list(map(str, frame.dtypes)),
        "indexes": list(map(str, sample.index)),
        "rows": json.loads(sample.to_json(orient="values", date_format="iso")),
    }


def check(definition):
    case = definition()
    snapshots, steps = [], []
    with TemporaryDirectory() as folder, chdir(folder):
        raw = pd.DataFrame(case["rows"], columns=list(case["dictionary"]))
        raw.to_csv("raw_dataset.csv", index=False)
        raw.to_excel("raw_dataset.xlsx", index=False)
        namespace = {"pd": pd}
        for index, task in enumerate(case["tasks"]):
            with redirect_stdout(io.StringIO()) as result:
                exec(task["code"], namespace)
            answer = result.getvalue().strip()
            assert answer == str(case["answers"][index]), (case["id"], index, answer, case["answers"][index])
            sample = preview(namespace.get("df", raw))
            if sample not in snapshots:
                snapshots.append(sample)
            steps.append(snapshots.index(sample))
        plt.close("all")
        # Release the ExcelFile opened by B02 before Windows cleans the folder.
        namespace.clear()
        gc.collect()
        with Path(case["export"]).open(encoding="utf8") as f:
            header, *rows = csv.reader(f)
        assert header == case.get("output_columns", [*case["dictionary"], case["target"]])
        assert len(rows) == len(case["result"])
        for a, b in zip(rows, case["result"], strict=True):
            assert a == list(map(str, b)), (case["id"], "row mismatch", a, b)
    return {"steps": steps, "snapshots": snapshots}


def verify_previews(definition, folder, publish=False):
    expected = check(definition)
    path = folder / "steps.json"
    if publish and not path.exists():
        path.write_text(json.dumps(expected, ensure_ascii=False, indent=2)+"\n", encoding="utf8")
    assert json.loads(path.read_text(encoding="utf8")) == expected, path
    return len(expected["steps"])


if __name__ == "__main__":
    folder = Path(__file__).resolve().parent / "published"
    total = 0
    for define in ACTIVITIES + MORE + INTERMEDIATE:
        activity = define()
        target = folder / activity["id"] / activity.get("version", "v1")
        total += verify_previews(define, target, "--publish-previews" in sys.argv)
    print(f"Verified {total} task results and previews against the source cases and exports.")
