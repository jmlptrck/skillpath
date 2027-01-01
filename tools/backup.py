"""Local operator tool. Never load a backup via an HTTP request."""
import argparse
import hashlib
import hmac
import json
import os
from pathlib import Path
import shutil
import sqlite3
import subprocess
import tempfile
from datetime import datetime, timezone
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]


def php(*args, data=b''):
    return subprocess.run(['php', str(ROOT/'tools/local.php'), *args], cwd=ROOT, input=data,
                          capture_output=True, check=True).stdout.strip()


def digest(file):
    with file.open('rb') as stream:
        return hashlib.file_digest(stream, 'sha256').hexdigest()


def inspect_db(path):
    with sqlite3.connect(path.resolve().as_uri()+'?mode=ro',uri=True) as db:
        if db.execute('pragma integrity_check').fetchone()!=('ok',) or db.execute('pragma foreign_key_check').fetchone():
            raise ValueError('SQLite integrity check failed')
        schema=[row[0] for row in db.execute('select migration from migrations order by migration')]
        counts={t:db.execute(f'select count(*) from {t}').fetchone()[0] for t in
                ('users','lessons','attempts','lesson_progress','practice_runs','coding_workspaces','portfolio_entries','final_sittings')
                if db.execute("select 1 from sqlite_master where type='table' and name=?",(t,)).fetchone()}
    db.close()
    if 'users' not in counts or 'lessons' not in counts:
        raise ValueError('Not an installed SkillPath database')
    return dict(schema=schema,counts=counts)


class Vault:
    def __init__(self, db, private, folder, sign):
        self.db,self.private,self.folder = (Path(x).resolve() for x in (db,private,folder))
        self.sign=sign
        if self.folder.is_relative_to(self.private) or self.folder.is_relative_to(ROOT/'public'):
            raise ValueError('Use a separate non-public backup directory.')
        self.folder.mkdir(parents=True,exist_ok=True)

    def create(self):
        name=datetime.now(timezone.utc).strftime('skillpath-%Y%m%d-%H%M%S-%f.zip')
        with tempfile.TemporaryDirectory(dir=self.folder) as tmp:
            path=Path(tmp)
            source=sqlite3.connect(self.db.as_uri()+'?mode=ro',uri=True)
            target=sqlite3.connect(path/'database.sqlite')
            try:
                source.backup(target)
            finally:
                target.close()
                source.close()
            info=inspect_db(path/'database.sqlite')
            items={'database.sqlite':path/'database.sqlite'}
            for f in self.private.rglob('*'):
                if f.is_symlink() or f.is_junction():
                    raise ValueError('Linked private paths require manual review.')
                if f.is_file() and f.name!='.gitignore':
                    items['private/'+f.relative_to(self.private).as_posix()]=f
            meta={'version':1,**info,'files':{key:[f.stat().st_size,digest(f)] for key,f in items.items()}}
            payload=json.dumps(meta,sort_keys=True).encode()
            with ZipFile(path/name,'x',ZIP_DEFLATED) as out:
                out.writestr('manifest.json',payload)
                out.writestr('signature',self.sign(payload))
                for key,f in items.items():
                    out.write(f,key)
            self.verify(path/name)
            (path/name).rename(self.folder/name)
        return self.folder/name

    def verify(self,file,destination=None):
        with ZipFile(file) as archive:
            if archive.getinfo('manifest.json').file_size>16_000_000 or archive.getinfo('signature').file_size>128:
                raise ValueError('Invalid manifest size')
            payload=archive.read('manifest.json')
            if not hmac.compare_digest(self.sign(payload),archive.read('signature')):
                raise ValueError('Invalid signature or different installation key')
            meta=json.loads(payload)
            names=archive.namelist()
            if meta['version']!=1 or len(names)!=len(set(names)) or set(names)!=set(meta['files'])|{'manifest.json','signature'}:
                raise ValueError('Unexpected archive structure')
            for key,(size,expected) in meta['files'].items():
                if key!='database.sqlite' and (not key.startswith('private/') or '..' in key.split('/') or '\\' in key or ':' in key):
                    raise ValueError('Invalid archive path')
                if archive.getinfo(key).file_size!=size:
                    raise ValueError('Size mismatch')
                with archive.open(key) as stream:
                    if hashlib.file_digest(stream,'sha256').hexdigest()!=expected:
                        raise ValueError('File checksum mismatch')
                if destination:
                    dest=destination/key
                    dest.parent.mkdir(exist_ok=True,parents=True)
                    with archive.open(key) as src, dest.open('xb') as out:
                        shutil.copyfileobj(src,out)
        return meta

    def restore(self,file,confirm):
        with tempfile.TemporaryDirectory(dir=self.db.parent) as tmp:
            stage=Path(tmp)
            meta=self.verify(file,stage)
            state=inspect_db(stage/'database.sqlite')
            current=inspect_db(self.db)
            if state['schema']!=current['schema'] or state['counts']!=meta['counts']:
                raise ValueError('Migration history or row counts incompatible')
            print('Current records',current['counts'],'Backup records',state['counts'],'Private files',len(meta['files'])-1)
            if not confirm():
                print('Preview only. No changes made.')
                return
            if any(Path(str(self.db)+suffix).exists() for suffix in ['-wal','-shm','-journal']):
                raise ValueError('Stop all database clients and checkpoint SQLite first.')
            recovery=self.create()
            print('Recovery archive',recovery)
            old=self.folder/(recovery.stem+'-previous')
            old.mkdir()
            (stage/'private').mkdir(exist_ok=True)
            (stage/'private'/'.gitignore').write_text('*\n!.gitignore\n',encoding='utf8')
            moves=[]
            try:
                for before,after in [(self.db,old/'database.sqlite'),(self.private,old/'private'),
                                     (stage/'private',self.private),(stage/'database.sqlite',self.db)]:
                    before.rename(after)
                    moves.append((after,before))
                if inspect_db(self.db)!=state:
                    raise ValueError('Restored state differs')
            except BaseException:
                for after,before in reversed(moves):
                    after.rename(before)
                raise
            print('Restored. Previous unpacked state retained in',old)


if __name__=='__main__':
    p=argparse.ArgumentParser()
    p.add_argument('action',choices=['create','list','verify','restore','copy'])
    p.add_argument('name',nargs='?')
    p.add_argument('--preview',action='store_true')
    p.add_argument('--to',type=Path)
    args=p.parse_args()
    cfg=json.loads(php())
    vault=Vault(cfg['database'],cfg['private'],os.getenv('SKILLPATH_BACKUPS',ROOT/'storage/app/backups'),lambda data:php('sign',data=data))
    files=sorted(vault.folder.glob('skillpath-*.zip'),reverse=True)
    if args.action=='create':
        print('Verified backup',vault.create())
    elif args.action=='list':
        for i,file in enumerate(files):
            print(file.name, file.stat().st_size,'bytes', 'review retention' if i>=int(os.getenv('SKILLPATH_KEEP','10')) else '')
    else:
        file=next((f for f in files if f.name==args.name),None)
        if not file:
            p.error('Choose an archive name from list.')
        if args.action=='restore':
            if (ROOT/'storage/app/launcher.json').exists():
                p.error('Stop SkillPath before restore.')
            vault.restore(file,lambda:not args.preview and input('Stop all services. Type RESTORE '+file.name+' to proceed: ')=='RESTORE '+file.name)
        else:
            print('Verified',vault.verify(file)['counts'])
            if args.action=='copy':
                if not args.to or args.to.resolve().is_relative_to(ROOT/'public'):
                    p.error('Choose a private destination with --to.')
                with file.open('rb') as src,args.to.open('xb') as out:
                    shutil.copyfileobj(src,out)
