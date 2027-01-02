"""Read-only curriculum inventory. Run from any current directory with Python 3.12."""
import collections
import json
from pathlib import Path
from zipfile import ZipFile

root = Path(__file__).resolve().parents[1] / 'resources'


def read(path):
    return json.loads(path.read_text(encoding="utf-8"))


for track in ("laravel", "python"):
    path = root / "courses" / track
    catalog = read(path / "course.json")
    modules = catalog["modules"]
    lessons = [read(path / "lessons" / (slug + ".json"))
               for module in modules for slug in module["lessons"]]
    exams = [read(path / "exams" / (slug + ".json")) for slug in catalog["exams"]]
    print(track, len(modules), "modules", len(lessons), "lessons",
          sum(len(item["tasks"]) for item in lessons), "exercises", len(exams), "assessments")
    for group in (lessons, exams):
        questions = [q for item in group for q in item["questions"]]
        counts = collections.Counter(q["prompt"].strip().casefold() for q in questions)
        print(len(questions), "questions,", sum(n-1 for n in counts.values()), "repeated prompts")
        assert all(q["prompt"].strip() and q["explanation"].strip() and str(q["answer"]).strip() for q in questions)
    assert all(item["goal"].strip() and item["examples"] and len(item["tasks"]) >= 5 for item in lessons)
    for module in modules:
        print(module['title'], len(module['lessons']))
    files = path / "materials"
    for book in files.glob("*.ipynb"):
        assert any(c["cell_type"] == "code" and c["source"] for c in read(book)["cells"]), book
    print(len(list(files.glob("*.ipynb"))), "notebook files",len(list(files.glob("*.csv"))), "CSV files including prepared versions")
lab = root / "practice"
published = read(lab / 'catalog.json')
books = []
for key in published:
    folder = lab / 'published' / key / 'v1'
    assert read(folder / 'brief.json')['tasks']
    for name in ['learner','reference']:
        with ZipFile(folder / (name + '.zip')) as bundle:
            assert bundle.testzip() is None
            for f in bundle.namelist():
                if f.endswith('.ipynb'):
                    assert json.loads(bundle.read(f))['cells']
                    books.append(f)
print(len(published), "practice activities", len(books), "packaged notebooks")
