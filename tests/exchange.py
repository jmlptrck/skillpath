"""Use only temporary synthetic tables from the packaged standalone exercise."""
import csv
import os
from pathlib import Path
import secrets
import sqlite3
import subprocess
import sys
from tempfile import TemporaryDirectory
from zipfile import ZipFile
import openpyxl

root=Path(__file__).resolve().parents[1]
with TemporaryDirectory(prefix="stock exchange ") as scratch:
    with ZipFile(root/'resources/projects/sales-reference.zip') as source:
        source.extractall(scratch)
    work=Path(scratch)/'desk'
    subprocess.run(['php','setup.php'],input=secrets.token_hex(16)+'\n',cwd=work,text=True,check=True,
                   env=dict(os.environ,CAPSTONE_AUTOLOAD=str(root/'vendor/autoload.php')))
    def invoke(action,name,reject=False):
        result=subprocess.run([sys.executable,'-B','exchange.py',action,name],cwd=work,timeout=90,capture_output=True)
        if reject:
            assert result.returncode and b'Batch rejected' in result.stderr,result.stderr
        else:
            assert result.returncode==0,result.stderr
    db=sqlite3.connect(work/'private/campus.sqlite')
    invoke('template','products.xlsx')
    invoke('catalog','products.xlsx')
    invoke('catalog','products.xlsx',True)
    invoke('template','upload.csv')
    path=work/'upload.csv'
    content=path.read_text(encoding='utf-8-sig').replace('PEN-1','CUP-2')
    path.write_text(content+'BAD,Invalid,Supplies,Sample supply,250,-9,1\n',encoding='utf8')
    invoke('catalog','upload.csv',True)
    assert db.execute("select count(*) from products where sku='CUP-2'").fetchone()==(0,)
    path.write_text(content,encoding='utf8')
    invoke('catalog','upload.csv')
    assert db.execute('select count(*) from products').fetchone()==(4,)
    db.executescript("""insert into orders values(1,1,1,'2026-01-02','S001');
      insert into order_items(order_id,product_id,units,unit_cost,list_price,discount_bps) values(1,1,3,6000,10000,1000);
      insert into sales_returns values(1,1,1,1,'2026-01-03','R001');""")
    db.close()
    invoke('sales','sales.csv')
    invoke('sales','sales.xlsx')
    book=openpyxl.load_workbook(work/'sales.xlsx',read_only=True)
    rows=list(book.active.values)
    book.close()
    with (work/'sales.csv').open(encoding='utf-8-sig') as handle:
        assert list(csv.reader(handle))==[list(map(str,r)) for r in rows]
    assert rows[-1][-4:]==(27000,9000,18000,12000)
    print('Workbook and CSV catalog imports, replay, full rollback and matching net sales exports passed.')
