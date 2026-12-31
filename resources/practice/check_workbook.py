"""Exercise the private value-only XLSX reader with published tables and invalid inputs."""
import csv
import io
import json
from pathlib import Path
from zipfile import ZipFile

from openpyxl import Workbook
from workbook import as_csv


def encode(rows, extra=False):
    book = Workbook()
    for row in rows:
        book.active.append(row)
    if extra:
        book.create_sheet()
    buffer = io.BytesIO()
    book.save(buffer)
    book.close()
    return buffer.getvalue()


def check():
    root = Path(__file__).resolve().parent
    catalog = json.loads((root / "catalog.json").read_text(encoding="utf8"))
    for key, entry in catalog.items():
        folder = root / "published" / key / entry["version"]
        with ZipFile(folder / "reference.zip") as archive:
            rows = list(csv.reader(io.StringIO(archive.read("cleaned_dataset.csv").decode("utf8"))))
        # Preserve identifiers as text. Excel writers drop empty trailing cells.
        table = [[cell if cell else None for cell in row] for row in rows]
        actual = list(csv.reader(io.StringIO(as_csv(encode(table)))))
        assert actual == rows, key
    for data in [
        encode([["ref", "amount"], ["QA", "=1+1"]]),
        encode([["ref", "amount"], ["QA", 9]], extra=True),
        encode([list(range(65))]),
        encode([["ref", "amount"]] + [["QA", 1]] * 2001),
    ]:
        try:
            as_csv(data)
        except ValueError:
            continue
        raise AssertionError("Invalid input accepted")
    print(f"{len(catalog)} XLSX reference round trips passed. Rejected formulas, extra sheets and both dimension limits.")


if __name__ == "__main__":
    check()
