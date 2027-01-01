"""Exercise backup and recovery on fictional SQLite records only."""
import sys,sqlite3,tempfile,hmac
from pathlib import Path
from zipfile import ZipFile
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from backup import Vault,inspect_db

with tempfile.TemporaryDirectory() as tmp:
    root=Path(tmp)
    db=root/'database.sqlite'
    con=sqlite3.connect(db)
    con.executescript("""create table migrations(migration text);
    insert into migrations values ('practice');
    create table users(id integer primary key);
    create table lessons(id integer primary key);
    create table lesson_progress(user integer references users(id), progress integer);
    insert into users values (1);
    insert into lesson_progress values (1,77);""")
    con.close()
    private=root/'private'
    private.mkdir()
    work=private/'submission.csv'
    work.write_bytes(b'record,1')
    vault=Vault(db,private,root/'vault',lambda data:hmac.digest(b'fixture',data,'sha256'))
    backup=vault.create()
    before=inspect_db(db)
    work.write_bytes(b'new work')
    con=sqlite3.connect(db)
    con.execute('insert into users values(2)')
    con.commit()
    con.close()
    vault.restore(backup,lambda:False)
    assert inspect_db(db)['counts']['users']==2
    vault.restore(backup,lambda:True)
    assert inspect_db(db)==before and work.read_bytes()==b'record,1'
    restored=sqlite3.connect(db)
    assert restored.execute('select * from lesson_progress').fetchall()==[(1,77)]
    restored.close()
    other=next(f for f in vault.folder.glob('*.zip') if f!=backup)
    assert vault.verify(other)['counts']['users']==2
    with ZipFile(other) as archive:
        assert archive.read('private/submission.csv')==b'new work'
    with ZipFile(backup,'a') as archive:
        archive.writestr('extra','unexpected')
    try:
        vault.restore(backup,lambda:True)
        raise AssertionError('Unexpected entry accepted')
    except ValueError:
        pass
    assert inspect_db(db)==before
    print('Isolated restore, recovery archive, preview and tamper rejection passed')
