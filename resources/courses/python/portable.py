"""Create portable copies of the reviewed case notebooks, without any cloud calls."""
from base64 import b64encode
from copy import deepcopy
import json
from pathlib import Path
from zlib import compress

import nbformat as nb


def portable(doc, name, folder):
    copy = deepcopy(doc)
    report = json.loads((folder / f"{name}.json").read_text(encoding="utf8"))
    payload = {}
    for key in [name, *report.get("related", {})]:
        source = (folder / f"{key}.csv").read_bytes().replace(b"\r\n", b"\n")
        payload[key + ".csv"] = b64encode(compress(source)).decode("ascii")
    copy.cells[0].source = copy.cells[0].source.split("Fictional Philippine")[0] + (
        "**Portable practice with fictional Philippine data**\n\n"
        "Upload this notebook alone to a fresh runtime or open it in Jupyter. "
        "Run from the top. The setup cell restores compressed sample files in the current folder. "
        "It stops if an existing file has different content. Use a separate folder in that case. "
        "No uploads, package changes or drive access are performed by the cell. "
        "The regular module ZIP lists the tested Python 3.12 library versions. "
        "Compare the printed controls before interpreting results."
    )
    copy.cells[1].source = copy.cells[1].source.replace(
        "Extract the whole package before starting.", "The setup cell provides these tables too.")
    setup = nb.v4.new_code_cell(
        'from pathlib import Path\nfrom base64 import b64decode\nfrom zlib import decompress\n'
        'def restore_samples(samples):\n'
        '    for name, encoded in samples.items():\n'
        '        data = decompress(b64decode(encoded))\n'
        '        target = Path(name)\n'
        '        if target.exists():\n'
        '            if target.read_bytes().replace(b"\\r\\n", b"\\n") != data:\n'
        '                raise FileExistsError(f"Keep your copy of {name}. Use a fresh folder.")\n'
        '        else:\n'
        '            with target.open("xb") as stream:\n'
        '                stream.write(data)\n'
        '        print(name, "ready")\n'
        f'restore_samples({json.dumps(payload, indent=4)})',
        metadata={"jupyter": {"source_hidden": True}, "cellView": "form"},
    )
    setup.id = name + "-restore"
    copy.cells.insert(1, setup)
    nb.validate(copy)
    return copy


def write_portable(doc, name, folder):
    target = folder / f"{name}-portable.ipynb"
    with target.open("w", encoding="utf8", newline="\n") as file:
        nb.write(portable(doc, name, folder), file)


if __name__ == "__main__":
    folder = Path(__file__).resolve().parent / "materials"
    for path in folder.glob("*.ipynb"):
        if not path.stem.endswith("-portable"):
            write_portable(nb.read(path, as_version=4), path.stem, folder)
