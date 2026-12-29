"""Render only trusted, reviewed Python course charts on the developer workstation."""
import argparse
import json
import os
from pathlib import Path
import subprocess
import sys
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parent


def check_chart(lesson, write=False):
    chart = lesson["chart"]
    slug = lesson["slug"]
    interactive = chart["type"] == "plotly"
    name = slug + (".html" if interactive else ".png")
    path = ROOT / "materials" / name
    script = lesson["examples"][0]["code"] + "\n" + chart["code"]
    if not interactive:
        script += '\nfig.savefig("figure.png", dpi=120, bbox_inches="tight", facecolor="white")'
    with TemporaryDirectory() as work:
        result = subprocess.run([sys.executable, "-I", "-B", "-X", "utf8", "-c", script],
                                cwd=work, text=True, capture_output=True, timeout=75, encoding="utf8",
                                env={**os.environ, "MPLBACKEND": "Agg", "MPLCONFIGDIR": work})
        if result.returncode:
            raise ValueError(f"{slug}: {result.stderr}")
        assert result.stdout.strip() == lesson["examples"][0]["output"], slug
        rendered = (Path(work) / ("figure.html" if interactive else "figure.png")).read_bytes()
        if interactive:
            assert b"Plotly.newPlot" in rendered and b'<script src=' not in rendered
        else:
            assert rendered.startswith(b"\x89PNG") and len(rendered) > 3500, slug
        if write:
            path.write_bytes(rendered)
        else:
            if interactive:
                assert rendered.replace(b"\r\n", b"\n") == path.read_bytes().replace(b"\r\n", b"\n"), slug
            else:
                from PIL import Image
                from io import BytesIO
                expected = Image.open(path)
                actual = Image.open(BytesIO(rendered))
                assert actual.size == expected.size and actual.tobytes() == expected.tobytes(), slug
        print(slug, "offline chart passed", flush=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--write", action="store_true")
    args = parser.parse_args()
    for path in sorted((ROOT / "lessons").glob("py-*.json")):
        lesson = json.loads(path.read_text(encoding="utf8"))
        if lesson.get("chart"):
            check_chart(lesson, args.write)
