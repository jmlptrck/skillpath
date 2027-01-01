"""Operate two independent PHP workers against only the fictional exercise database."""
from concurrent.futures import ThreadPoolExecutor
from http.cookiejar import CookieJar
from pathlib import Path
import os
import re
import secrets
import socket
import subprocess
import time
from tempfile import TemporaryDirectory
import urllib.error
import urllib.parse
import urllib.request
from zipfile import ZipFile

root=Path(__file__).resolve().parents[1]
env=dict(os.environ,CAPSTONE_AUTOLOAD=str(root/'vendor/autoload.php'))
password=secrets.token_hex(16)
servers=[]

class Session:
    def __init__(self, directory):
        with socket.socket() as s:
            s.bind(('127.0.0.1',0))
            host='127.0.0.1:'+str(s.getsockname()[1])
        self.url='http://'+host+'/'
        self.browser=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(CookieJar()),urllib.request.ProxyHandler({}))
        servers.append(subprocess.Popen(['php','-d','display_errors=0','-S',host,'-t','public'],cwd=directory,env=env,stderr=subprocess.DEVNULL))
        for _ in range(40):
            try:
                self.get()
                return
            except urllib.error.HTTPError:
                raise
            except urllib.error.URLError:
                time.sleep(.1)
        raise RuntimeError("Service unavailable")

    def get(self, query='', fields=None):
        data=urllib.parse.urlencode(fields).encode() if fields else None
        with self.browser.open(self.url+query,data,timeout=25) as response:
            result=response.read().decode()
        if 'report=1' not in query:
            self.token=re.search('name="token" value="([a-f0-9]+)"', result)[1]
        return result

    def post(self,action,**params):
        return self.get(fields=dict(token=self.token,action=action,**params))

    def denied(self,action):
        try:
            self.post(action)
        except urllib.error.HTTPError as error:
            assert error.code==403
            return
        raise AssertionError('Unauthorized write accepted')


with TemporaryDirectory(prefix="inventory practice ") as work:
    with ZipFile(root/'resources/projects/stockroom-reference.zip') as archive:
        archive.extractall(work)
    subprocess.run(['php','setup.php'],input=password+'\n',text=True,cwd=work,env=env,check=True)
    try:
        a,b=Session(work),Session(work)
        a.post('login',account='manager',password=password)
        for role in ['clerk','auditor']:
            a.post('account',account=role,password=password,role=role)
        a.post('categories',name='Stationery')
        a.post('suppliers',name='Sample')
        a.post('products',sku='PEN-A',name='Blue pen',category=1,supplier=1,cost=250,threshold=3)
        b.post('login',account='clerk',password=password)
        b.denied('products')
        for n in range(2):
            page=b.post('move',direction='in',units=12,product=1,reference='receipt')
            assert ('Duplicate entry' in page)==bool(n)
        page=b.post('move',direction='out',units=9,product=1,reference='sale')
        assert 'Low' in page and '₱7.50' in page
        assert 'available stock' in b.post('move',direction='out',units=4,product=1,reference='over')
        with ThreadPoolExecutor(2) as pool:
            replies=list(pool.map(lambda client:client.post('move',direction='out',units=2,product=1,reference=client.url),[a,b]))
        assert sum('available stock' in reply for reply in replies)==1
        b.post('logout')
        b.post('login',account='auditor',password=password)
        b.denied('move')
        assert 'PEN-A,1,3,250,250' in b.get('?report=1&search=Blue')
        assert 'PEN-A' not in b.get('?report=1&search=Other')
        print('Two-worker race, receipt rollback, stock floor, low threshold, valuation and access passed.')
    finally:
        for process in servers:
            process.terminate()
            process.wait(timeout=10)

def attach(session,name,content):
    marker=secrets.token_hex(16)
    data=''
    for key,value in {'token':session.token,'action':'attach','case':'1'}.items():
        data+=f'--{marker}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'
    data+=f'--{marker}\r\nContent-Disposition: form-data; name="attachment"; filename="{name}"\r\nContent-Type: text/plain\r\n\r\n{content}\r\n--{marker}--\r\n'
    request=urllib.request.Request(session.url,data.encode(),{'Content-Type':'multipart/form-data; boundary='+marker})
    with session.browser.open(request,timeout=25) as response:
        return response.read().decode()


servers.clear()
with TemporaryDirectory(prefix="cases practice ") as work:
    with ZipFile(root/'resources/projects/cases-reference.zip') as archive:
        archive.extractall(work)
    subprocess.run(['php','setup.php'],input=password+'\n',text=True,cwd=work,env=env,check=True)
    try:
        a=Session(work)
        a.post('login',account='manager',password=password)
        for name in ['first','second','counter']:
            a.post('account',account=name,password=password,role='intake' if name=='counter' else 'officer')
        a.post('logout')
        a.post('login',account='counter',password=password)
        for i in [2,3]:
            a.post('register',officer=i,category='Noise',complainant='Demo A',respondent='Demo B',summary='Sample case '+str(i))
        assert '32 KiB' in attach(a,'ignored.php','example')
        assert '32 KiB' in attach(a,'large.txt','x'*33000)
        assert 'Download text record 1' in attach(a,'sample.txt','A fictional hearing')
        a.post('logout')
        a.post('login',account='first',password=password)
        with a.browser.open(a.url+'?document=1') as doc:
            assert doc.read()==b'A fictional hearing'
        when={'room':'A','slot':'2027-03-01T11:00'}
        assert 'Scheduled' in a.post('schedule',case=1,**when)
        a.post('logout')
        assert 'Sample case 2' not in a.post('login',account='second',password=password)
        try:
            a.get('?document=1')
            raise AssertionError('Unassigned officer could access another case.')
        except urllib.error.HTTPError as error:
            assert error.code==403
        assert 'Duplicate' in a.post('schedule',case=2,**when)
        a.post('logout')
        a.post('login',account='manager',password=password)
        assert 'Resolve the case' in a.post('archive',case=1)
        a.post('resolve',case=1,resolution='Fictional settlement')
        assert 'Archived' in a.post('archive',case=1)
        csv=a.get('?report=1')
        assert 'Archived,1' in csv and 'Demo' not in csv
        print('Fictional cases passed. Document checks, assigned officer access, schedule conflicts, archive and aggregate report verified.')
    finally:
        for process in servers:
            process.terminate()
            process.wait(timeout=10)

servers.clear()
with TemporaryDirectory(prefix="store practice ") as work:
    with ZipFile(root/'resources/projects/store-reference.zip') as archive:
        archive.extractall(work)
    subprocess.run(['php','setup.php'],input=password+'\n',text=True,cwd=work,env=env,check=True)
    try:
        a,b=Session(work),Session(work)
        a.post('login',account='manager',password=password)
        for name in ['buyer1','buyer2','clerk']:
            a.post('account',account=name,password=password,role='clerk' if name=='clerk' else 'customer')
        a.post('profile',customer=2,display='Shop 1')
        a.post('category',name='Stationery')
        a.post('product',name='Pen',price=500,stock=3,category=1)
        b.post('login',account='buyer1',password=password)
        b.denied('restock')
        cart=b.post('cart',product=1,units=2)
        key=re.search('name="checkout" value="([a-f0-9]+)"',cart)[1]
        assert 'Price changed' in b.post('checkout',checkout=key,quote=1)
        for attempt in range(2):
            page=b.post('checkout',checkout=key,quote=1000)
            assert '1 orders · ₱10.00' in page and '1 left' in page
        a.post('restock',product=1,price=900,extra=0)
        assert '2 × ₱5.00' in b.get('?order=1')
        b.post('logout')
        b.post('login',account='buyer2',password=password)
        try:
            b.get('?order=1')
            raise AssertionError("Another customer's order was exposed")
        except urllib.error.HTTPError as error:
            assert error.code==403
        b.post('logout')
        b.post('login',account='clerk',password=password)
        assert 'Packed' in b.post('advance',order=1,prior='Paid')
        assert 'current order state' in b.post('advance',order=1,prior='Paid')
        assert 'Collected' in b.post('advance',order=1,prior='Packed')
        assert 'Collected,1000' in a.get('?report=1')
        print('Shop passed. Price guard, replay, inventory, prior prices, order access, fulfillment and CSV verified.')
    finally:
        for process in servers:
            process.terminate()
            process.wait(timeout=10)

servers.clear()
with TemporaryDirectory(prefix="sales practice ") as parent:
    import json
    import sqlite3
    import sys
    with ZipFile(root/'resources/projects/sales-reference.zip') as archive:
        archive.extractall(parent)
    work=Path(parent)/'desk'
    subprocess.run(['php','setup.php'],input=password+'\n',text=True,cwd=work,env=env,check=True)
    try:
        a=Session(work)
        start=a.post('login',account='manager',password=password)
        assert '0 orders' in start and 'Margin Undefined' in start and '10 units' in start
        a.post('account',account='cashier',role='employee',password=password)
        a.post('logout')
        a.post('login',account='cashier',password=password)
        a.denied('adjust')
        order=dict(product=1,customer=1,units=3,discount=10,reference='S001')
        assert 'Net ₱270.00' in a.post('sale',**order)
        assert 'Duplicate' in a.post('sale',**order)
        assert 'Insufficient' in a.post('sale',**(order|dict(reference='extra',units=8)))
        a.post('return',item=1,units=1,reference='R001')
        assert 'Return exceeds' in a.post('return',item=1,units=3,reference='bad')
        with a.browser.open(a.url+'?snapshot=1') as response:
            (work/'snapshot.json').write_bytes(response.read())
        subprocess.run([sys.executable,'-B','analyze.py','snapshot.json'],check=True,cwd=work)
        result=json.loads((work/'private/analysis.json').read_bytes())
        assert [result[k] for k in ['sales','refund','net','cogs','profit','margin']]==[27000,9000,18000,12000,6000,33.33]
        assert result['stock']['A']==8
        db=sqlite3.connect(work/'private/campus.sqlite')
        assert db.execute('select amount from payments order by id').fetchall()==[(27000,),(-9000,)]
        assert db.execute('select net,cogs from lines').fetchall()==[(18000,12000)]
        assert db.execute("select available from stock where sku='A'").fetchone()==(8,)
        db.close()
        for value in ['A · Refill · 8 units','A · 2 retained','Net ₱180.00','Refunds ₱90.00','Gross profit ₱60.00','Net cost ₱120.00','Margin 33.33%']:
            assert value in a.get(), value
        with a.browser.open(a.url+'?search=S001&csv=1') as report:
            assert b'27000,9000,18000,12000' in report.read()
        assert 'A · 2 retained' not in a.post('sale',**(order|dict(reference='S002',product=2,customer=2)))
        print('Signed-in sales, return, payments, inventory, snapshot, analysis, CSV, dashboard and stale result checks passed.')
    finally:
        for process in servers:
            process.terminate()
            process.wait(timeout=10)
