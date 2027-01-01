"""Only synthetic test downloads. Match every byte of code against trusted source before replay."""
import sys, json, io, csv
from pathlib import Path
from zipfile import ZipFile
from tempfile import TemporaryDirectory
import nbformat
from nbclient import NotebookClient
sys.path.insert(0,str(Path(__file__).resolve().parents[2]/'resources/practice'))
from workbench import clean
book,zip_path,expected_path=sys.argv[1:]
doc=nbformat.reads(Path(book).read_text(encoding='utf8'),as_version=4)
code=[c.source for c in doc.cells if c.cell_type=='code']
settings=dict(industry='Logistics',size=100,seed=17,rates={'duplicate':8})
expected=clean(settings,['duplicates'])['script']
if code!=[expected]:
    raise ValueError('Unrecognized test source')
with TemporaryDirectory() as work:
    with ZipFile(zip_path) as z:
        (Path(work)/'raw_dataset.csv').write_bytes(z.read('raw_dataset.csv'))
    NotebookClient(doc,kernel_name='python3',timeout=60).execute(cwd=work)
    read=lambda p:list(csv.reader(io.StringIO(Path(p).read_text(encoding='utf8'))))
    assert read(Path(work)/'cleaned.csv')==read(expected_path)
    assert len(read(expected_path))==93
    print('Clean kernel matched exported 92-row CSV')
