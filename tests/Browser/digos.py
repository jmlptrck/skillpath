"""Execute only the exact synthetic, developer-authored reference in the browser test."""
from pathlib import Path
from tempfile import TemporaryDirectory
import csv
import json
import sys
import nbformat
from nbclient import NotebookClient

root = Path('resources/coding')
doc = nbformat.read(sys.argv[1], as_version=4)
nbformat.validate(doc)
raw = (root / "digos.csv").read_text(encoding="utf8")
setup = "import pandas as pd\nfrom io import StringIO\ndataset_version = 'digos-v1'\nraw = pd.read_csv(StringIO("+json.dumps(raw)+"))"
assert [cell.source for cell in doc.cells if cell.cell_type == "code"] == [
    setup, (root / "digos-reference.py").read_text(encoding="utf8"),
    (root / "export.py").read_text(encoding="utf8")]
with TemporaryDirectory() as folder:
    NotebookClient(doc,kernel_name="python3",timeout=60).execute(cwd=folder)
    result = json.loads((Path(folder) / 'result.json').read_text(encoding='utf8'))
    with (Path(folder) / 'clean.csv').open(encoding='utf8') as f:
        rows = list(csv.DictReader(f))
    assert len(rows)==5 and sum(float(r['net_sales']) for r in rows)==525
    print(json.dumps(result))
