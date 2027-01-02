from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
base = Path(__file__).resolve().parent
with ZipFile(base/'distributor-reference.zip','w',ZIP_DEFLATED) as archive:
    for name in ['server.php','README.md','boot.php','public/index.php','setup.php','web.php','desk.php','schema.sql','composer.json']:
        archive.write(base/'distributor'/name,name)
