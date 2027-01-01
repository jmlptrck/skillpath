"""Local operator CLI for the fictional desk. Never run this from a learner request."""
import argparse
import csv
from pathlib import Path
import re
import sqlite3
from zipfile import ZipFile

import openpyxl

ROOT=Path(__file__).resolve().parent
HEADERS=['sku','name','category','supplier','cost_centavos','price_centavos','reorder_point']
SALES=['reference','date','customer','sku','units','sales_centavos','refund_centavos','net_centavos','cost_centavos']


def load(path):
    if path.stat().st_size>2_000_000:
        raise ValueError("Maximum input size is 2 MB")
    if path.suffix.lower()=='.csv':
        with path.open(encoding='utf-8-sig',newline='') as stream:
            yield from csv.reader(stream,strict=True)
        return
    if path.suffix.lower()!='.xlsx':
        raise ValueError('Use CSV or XLSX')
    with ZipFile(path) as z:
        if len(z.infolist())>100 or sum(i.file_size for i in z.infolist())>10_000_000:
            raise ValueError('Workbook too large')
    book=openpyxl.load_workbook(path,read_only=True,keep_links=False,data_only=False)
    try:
        if len(book.worksheets)!=1:
            raise ValueError("Use a single sheet")
        sheet=book.worksheets[0]
        sheet.reset_dimensions()
        for cells in sheet.iter_rows(max_col=8):
            if cells[-1].value is not None or any(c.data_type in ('e','f') for c in cells):
                raise ValueError('Seven columns of plain values required')
            yield [c.value for c in cells[:-1]]
    finally:
        book.close()


def save(path,rows):
    if path.suffix.lower()=='.xlsx':
        book=openpyxl.Workbook(write_only=True)
        sheet=book.create_sheet('Export')
        for row in rows:
            sheet.append(row)
        with path.open('xb') as out:
            book.save(out)
    elif path.suffix.lower()=='.csv':
        with path.open('x',encoding='utf-8-sig',newline='') as out:
            csv.writer(out).writerows(rows)
    else:
        raise ValueError('Use CSV or XLSX')


def import_catalog(db,source):
    rows=load(source)
    if next(rows,None)!=HEADERS:
        raise ValueError('Headers must match the template in order')
    total=0
    for n,row in enumerate(rows,2):
        if n>1001 or len(row)!=7 or any(x is None for x in row):
            raise ValueError(f'Check row {n}. Maximum 1,000 products per import')
        sku,name,category,supplier,*numbers=[str(x).strip() for x in row]
        sku=sku.upper()
        if (not re.fullmatch('[A-Z0-9][A-Z0-9_-]{0,40}',sku)
            or not name or len(name)>100 or name[0] in '=+-@'
            or not all(re.fullmatch('[0-9]{1,8}',i) for i in numbers) or int(numbers[1])==0):
            raise ValueError(f'Check product text, price, cost and reorder level in row {n}')
        parents=db.execute('select c.id,s.id from categories c cross join suppliers s where c.name=? and s.name=?',
                           (category,supplier)).fetchall()
        if len(parents)!=1:
            raise ValueError(f'Unknown or ambiguous parent in row {n}')
        db.execute('insert into products(sku,name,category_id,supplier_id,cost,price,reorder_point) values(?,?,?,?,?,?,?)',
                   (sku,name,*parents[0],*map(int,numbers)))
        total+=1
    if not total:
        raise ValueError("No products in file")
    return total


def export_sales(db):
    yield SALES
    for row in db.execute("""select o.import_key,o.placed_at,c.code,p.sku,i.units,l.sales,l.refund,l.net,l.cogs
        from lines l join orders o on o.id=l.order_id join customers c on c.id=o.customer_id
        join products p on p.id=l.product_id join order_items i on i.order_id=o.id and i.product_id=p.id order by i.id"""):
        yield [("'"+val if isinstance(val,str) and val.lstrip().startswith(('=','+','-','@')) else val) for val in row]


if __name__=='__main__':
    args=argparse.ArgumentParser()
    args.add_argument('operation',choices=['template','catalog','sales'])
    args.add_argument('file',type=Path)
    req=args.parse_args()
    if req.operation=='template':
        save(req.file,[HEADERS,['PEN-1','Pen','Supplies','Sample supply',250,500,5]])
    else:
        db=sqlite3.connect((ROOT/'private/campus.sqlite').as_uri()+'?mode=rw',uri=True)
        try:
            db.execute('pragma foreign_keys=on')
            with db:
                if req.operation=='catalog':
                    print('Inserted',import_catalog(db,req.file),'products')
                else:
                    save(req.file,export_sales(db))
        except (ValueError,sqlite3.IntegrityError,csv.Error) as e:
            raise SystemExit('Batch rejected. No products changed. '+str(e))
        finally:
            db.close()
