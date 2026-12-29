"""Build or check static snapshots from reviewed course files, offline only."""
import argparse
import json
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory

import pandas as pd

ROOT = Path(__file__).resolve().parent


def table(source):
    if isinstance(source, pd.Series):
        return source.to_frame()
    return source


def display(value):
    if pd.isna(value):
        return ""
    if value == "":
        return "(empty text)"
    return str(value)


def frame(label, data, original):
    """Align by the example's index labels, never by display order."""
    if not (data.index.is_unique and data.columns.is_unique):
        raise ValueError("Use stable row and column labels for a comparison")
    try:
        duplicate = data.duplicated(keep=False)
    except TypeError:
        # Nested JSON objects are unhashable until the table is normalized.
        duplicate = data.map(lambda v: json.dumps(v, sort_keys=True)).duplicated(keep=False)
    rows = []
    for i in range(min(15, len(data))):
        cells = [display(v) for v in data.iloc[i].tolist()]
        changed = [j for j, col in enumerate(data.columns)
                   if col not in original or data.index[i] not in original.index
                   or cells[j] != display(original.at[data.index[i], col])]
        rows.append(dict(index=str(data.index[i]), cells=cells,
                         duplicate=bool(duplicate.iloc[i]), changed=changed))
    return dict(label=label, columns=data.columns.map(str).tolist(),
                types=data.dtypes.astype(str).tolist(), count=len(data), rows=rows)


def capture(before, after):
    before, after = table(before), table(after)
    frames = [frame("Before", before, before), frame("After", after, before)]
    Path("frames.json").write_text(json.dumps(frames), encoding="utf8")
    before.to_csv("input.csv", index_label="row_index", lineterminator="\n")


def check_lesson(lesson, write=False):
    slug = lesson["slug"]
    example = lesson["examples"][0]
    with TemporaryDirectory() as work:
        script = (example["code"] + "\nimport sys\nsys.path.insert(0, " + repr(str(ROOT)) +
                  ")\nfrom frames import capture\ncapture(before, after)")
        result = subprocess.run([sys.executable, "-I", "-B", "-X", "utf8", "-c", script],
                                cwd=work, capture_output=True, text=True, encoding="utf8",
                                timeout=30)
        if result.returncode:
            raise ValueError(f"{slug} failed: {result.stderr}")
        assert result.stdout.strip() == example["output"], (slug, result.stdout)
        frames = json.loads((Path(work) / "frames.json").read_text(encoding="utf8"))
        source = (Path(work) / "input.csv").read_bytes()
    path = ROOT / "materials" / f"{slug}.csv"
    if write:
        path.write_bytes(source)
        lesson["frames"] = frames
        (ROOT / "lessons" / f"{slug}.json").write_text(
            json.dumps(lesson, ensure_ascii=False, indent=2) + "\n", encoding="utf8")
    else:
        assert frames == lesson["frames"] and source == path.read_bytes(), slug


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--write", action="store_true")
    parser.add_argument("--drafts", action="store_true", help="Skip published lesson snapshots")
    options = parser.parse_args()
    published = {slug for module in json.loads((ROOT / "course.json").read_text(encoding="utf8"))["modules"]
                 for slug in module["lessons"]}
    for path in sorted((ROOT / "lessons").glob("py-*.json")):
        if options.drafts and path.stem in published:
            continue
        unit = json.loads(path.read_text(encoding="utf8"))
        if unit.get("dataframe"):
            check_lesson(unit, options.write)
            print(unit["slug"], "frame comparison passed", flush=True)
