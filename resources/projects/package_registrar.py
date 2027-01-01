from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile
base = Path(__file__).resolve().parent
with ZipFile(base/'registrar-reference.zip', 'w', ZIP_DEFLATED) as archive:
    for name in ['README.md','schema.sql','setup.php','bootstrap.php','campus.blade.php','public/index.php']:
        archive.write(base/'registrar'/name, name)
