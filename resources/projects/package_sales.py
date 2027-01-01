"""Package only the fixed teaching files. No application or learner data."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
base = Path(__file__).resolve().parent
for level in ('starter','reference'):
    with ZipFile(base/f'sales-{level}.zip','w',ZIP_DEFLATED) as output:
        for filename in ['README.md','schema.sql','fixture.sql']:
            output.write(base/'integrated'/filename,filename)
        if level == 'reference':
            for filename in ['integrated/history.php','integrated/history.py','integrated/history.blade.php','integrated/display.php','integrated/summary.blade.php','sales.php','reconcile.py']:
                output.write(base/filename,Path(filename).name)
            # The interactive desk is a separate installation with its own private database.
            for name in ['public/index.php','layout.blade.php']:
                output.write(base/'reference'/name,'desk/'+name)
            output.write(base/'registrar/bootstrap.php','desk/bootstrap.php')
            for name in ['workflow.php','workspace.blade.php','analyze.py','exchange.py','README.md']:
                output.write(base/'trading'/name,'desk/'+name)
            schema=(base/'integrated/schema.sql').read_text(encoding='utf8')
            schema=schema.replace('role_id INTEGER NOT NULL REFERENCES roles, email TEXT NOT NULL UNIQUE',
                """role TEXT NOT NULL CHECK(role IN ('manager','employee')), role_id INTEGER GENERATED ALWAYS AS (CASE role WHEN 'manager' THEN 1 ELSE 2 END) STORED REFERENCES roles, account TEXT NOT NULL UNIQUE""")
            fixture=(base/'integrated/fixture.sql').read_text(encoding='utf8')
            schema+='\n'.join(line for line in fixture.splitlines() if line.startswith(('INSERT INTO roles','INSERT INTO customers','INSERT INTO categories','INSERT INTO suppliers','INSERT INTO products')))
            opening=next(line for line in fixture.splitlines() if line.startswith('INSERT INTO inventory_transactions'))
            output.writestr('desk/schema.sql',schema)
            setup=(base/'reference/setup.php').read_text(encoding='utf8')
            setup='\n'.join(line for line in setup.splitlines() if 'create table users' not in line)
            assert 'DB::' not in setup and setup.count('});')==1
            output.writestr('desk/setup.php',setup.replace('});','    $db->statement("'+opening+'");\n});'))
