"""Package only the explicit, reviewed files. Never copy runtime data."""
from pathlib import Path
import json
import sys
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parent
catalog=json.loads((ROOT/'catalog.json').read_text(encoding='utf8'))
shared=['boot.php','setup.php','Desk.php','home.blade.php','public/index.php']
for key in sys.argv[1:] or catalog:
    case=catalog[key]
    if key=='C14':
        src=ROOT/'examples'/key
        base=ROOT.parent/'projects'/'distributor'
        with ZipFile(ROOT/f'{key}.zip','w') as archive:
            for folder,names in [(base,['boot.php','composer.json','server.php','public/index.php','web.php','setup.php']),
                                 (src,['desk.php','schema.sql','README.md'])]:
                for name in names:
                    archive.writestr(ZipInfo(name),(folder/name).read_bytes(),compress_type=ZIP_DEFLATED)
        print(key,len(archive.namelist()))
        continue
    src=ROOT/'examples'/key
    files={name: (ROOT/'desk'/name).read_bytes() for name in shared}
    files.update({name:(src/name).read_bytes() for name in ['schema.sql','workflow.php']})
    files['brief.json']=json.dumps(case,ensure_ascii=False)
    files['README.md']=f"""# {case['name']} · {case['title']}

## Your brief

{case['request']} {case['scope']}

## Run locally on Windows

Extract into a new practice folder outside the SkillPath directory. From the installed SkillPath folder in PowerShell, set the path below to your extracted practice folder. This application uses the installed PHP libraries only. It creates a separate SQLite file. Keep it on loopback and use only fictional information.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\\vendor\\autoload.php).Path
    Set-Location 'C:\\Learning\\{key}'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8130 -t public

Open http://127.0.0.1:8130/ in your browser. Setup prints the generated local account names and unique passwords once. Use two different browser profiles to compare roles. Account names from setup are also the keys for selecting a customer or staff member. Times use Asia/Manila. Stop with Ctrl+C. To resume, set the autoloader and directory again, then start the server without setup. Do not share your private directory.

## Trace the implementation

Read schema.sql for keys and constraints. Start with workflow.php for the domain rules. Desk.php only accepts listed operations for the signed-in role. Each form definition describes its inputs and receives validated values. Read the GET queries to see which fields are visible. Then compare with the escaped Blade table and form markup in home.blade.php. The front controller checks CSRF and executes each write in a transaction. A failed operation rolls back. For a larger application split the workflows into controllers, policies and form requests and migrate one schema change at a time.

## Change and acceptance tests

{case['change']}

{case['why']}

{case['criteria']}

Record the expected result, actual result and data left after each case. Also try the same action with an unauthorized role. Compare the database and UI after restarting. This is a local teaching implementation of the workflow, not a production deployment.
"""
    if key=='C15':
        files['example.csv']='day,branch,revenue_php,profit_php\n2026-01-01,Digos,100,50\n2026-01-01,Tagum,900,90\n'
    with ZipFile(ROOT/f'{key}.zip','w') as archive:
        for name,data in files.items():
            archive.writestr(ZipInfo(name),data,compress_type=ZIP_DEFLATED)
    print(key,len(files))
