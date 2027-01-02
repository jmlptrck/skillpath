"""Build fixed-content Laravel teaching ZIPs from the shared local accounts shell."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

base = Path(__file__).resolve().parent
for project in ['stockroom','cases','store']:
    with ZipFile(base/(project+'-reference.zip'),'w',ZIP_DEFLATED) as bundle:
        bundle.write(base/'registrar/bootstrap.php','bootstrap.php')
        for name in ['setup.php','public/index.php','layout.blade.php']:
            bundle.write(base/'reference'/name,name)
        for name in ['schema.sql','workspace.blade.php','workflow.php','README.md']:
            bundle.write(base/project/name,name)
