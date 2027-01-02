"""Run extracted trusted client references only, with isolated cookies and SQLite."""
from contextlib import contextmanager
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import re
import socket
import sqlite3
import subprocess
import sys
from tempfile import TemporaryDirectory
import time
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler
from urllib.error import HTTPError, URLError
from zipfile import ZipFile

root=Path(__file__).resolve().parents[1]
env=dict(os.environ, CAPSTONE_AUTOLOAD=str(root/'vendor/autoload.php'))


class Desk:
    def __init__(self,folder,url,credentials):
        self.db=sqlite3.connect((folder/'private/demo.sqlite').as_uri()+'?mode=ro',uri=True)
        self.url=url
        self.credentials=credentials
        self.browser=build_opener(HTTPCookieProcessor(CookieJar()),ProxyHandler({}))

    def open(self,path='',data=None):
        with self.browser.open(self.url+path,data,timeout=15) as response:
            self.page=response.read().decode()
        return self.page

    def post(self,action,**values):
        token=re.search('name="_token" value="([^"]+)"',self.page)[1]
        return self.open(data=urlencode(dict(_token=token,action=action,**values)).encode())

    def login(self,account):
        self.browser=build_opener(HTTPCookieProcessor(CookieJar()),ProxyHandler({}))
        self.open()
        assert 'Sign out' in self.post('Sign in',account=account,password=self.credentials[account])

    def read(self,sql):
        return self.db.execute(sql).fetchone()[0]

    def upload(self,reference,content):
        token=re.search('name="_token" value="([^"]+)"',self.page)[1]
        boundary='SkillPathSampleBoundary'
        parts=[]
        for key,value in dict(_token=token,reference=reference,approval='confirmed',action='Import approved snapshot').items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n')
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="source"; filename="data.csv"\r\nContent-Type: text/csv\r\n\r\n{content}\r\n--{boundary}--\r\n')
        from urllib.request import Request
        request=Request(self.url,data=''.join(parts).encode(),headers={'Content-Type':f'multipart/form-data; boundary={boundary}'})
        with self.browser.open(request,timeout=15) as response:
            self.page=response.read().decode()
        return self.page


@contextmanager
def exercise(key):
    with TemporaryDirectory(prefix='SkillPath client ') as directory:
        folder=Path(directory)
        with ZipFile(root/'resources/clients'/f'{key}.zip') as archive:
            assert not any('private/' in n for n in archive.namelist())
            archive.extractall(directory)
        accounts=json.loads(subprocess.check_output(['php','setup.php'],cwd=directory,env=env))
        assert subprocess.run(['php','setup.php'],cwd=directory,env=env,stderr=subprocess.DEVNULL).returncode!=0
        with socket.socket() as s:
            s.bind(('127.0.0.1',0))
            host=f'127.0.0.1:{s.getsockname()[1]}'
        log=folder/'php.log'
        with log.open('w') as stream:
            server=subprocess.Popen(['php','-d','display_errors=0','-S',host,'-t','public'],cwd=directory,env=env,stderr=stream,creationflags=getattr(subprocess,'CREATE_NO_WINDOW',0))
            client=Desk(folder,'http://'+host+'/',accounts)
            try:
                for _ in range(80):
                    try:
                        client.open()
                        break
                    except HTTPError:
                        raise
                    except URLError:
                        time.sleep(.1)
                try:
                    client.open(data=b'action=Sign+in')
                    raise AssertionError('Missing CSRF check')
                except HTTPError as error:
                    assert error.code==419
                yield client
            except Exception:
                print(key,log.read_text(errors='replace')[-1900:])
                raise
            finally:
                client.db.close()
                server.terminate()
                server.wait(timeout=8)
        print(key,'passed',flush=True)


def verify(k,c):
    post=c.post
    login=c.login
    read=c.read
    if k=='C01':
        login('owner1')
        for name,expiry in [('Tea','2099-01-01'),('Expired','2000-01-01')]:
            post('Publish drink',drink=name,category='Cold',size='M',price_php=120,begins='1999-01-01',expires=expiry)
        guest=post('Sign out')
        assert 'Tea' in guest and 'Expired' not in guest
        login('barista1')
        post('Set availability',id=1,available='no')
        assert 'Tea' not in post('Sign out')
    if k=='C02':
        login('editor1')
        post('Write post',title='Secret',body='Draft',kind='event',state='draft',publish_at='2026-01-02T14:00')
        assert 'Secret' not in post('Sign out')
        login('editor1')
        post('Schedule draft',id=1,publish_at='2099-01-01T12:00')
        assert 'Secret' not in post('Retire my publishing access',confirm='retire')
        post('Write post',title='Denied',body='Hidden',kind='event',state='draft',publish_at='2026-01-02T14:00')
        assert read('select count(*) from posts')==1
    if k=='C03':
        login('customer1')
        for hour in [10,11,10]:
            post('Book',technician='technician1',starts=f'2027-01-10T{hour}:00',ends=f'2027-01-10T{hour+1}:00')
        assert read('select count(*) from visits')==2
        login('dispatcher1')
        post('Reschedule',id=2,technician='technician1',starts='2027-01-10T10:15',ends='2027-01-10T11:15')
        assert read('select starts from visits where id=2').endswith('11:00')
        login('customer2')
        post('Cancel',id=1)
        assert read('select status from visits where id=1')=='confirmed'
    if k=='C04':
        login('purchasing1')
        post('Create product',sku='AB',supplier='A',minimum=3)
        login('storekeeper1')
        for ref,units in [('a',5),('a',5),('b',-6)]:
            post('Post movement',reference=ref,sku='AB',units=units,reason='receipt' if units>0 else 'dispatch')
        assert read('select stock from products')==5 and read('select count(*) from movements')==1
        post('Request correction',reference='x',sku='AB',units=-1,reason='damaged')
        post('Approve correction',reference='x')
        assert read('select stock from products')==5
        login('purchasing1')
        for _ in range(2): post('Approve correction',reference='x')
        assert read('select stock from products')==4

    if k=='C05':
        login('registrar1')
        post('Open section',term='A',subject='IT',code='A1',prerequisite='Math',capacity=1)
        login('student1')
        post('Register',section=1)
        assert read('select count(*) from registrations')==0
        login('registrar1')
        for member in ('student1','student2'):post('Record credit',student=member,subject='Math')
        for member in ('student1','student2'):
            login(member)
            for _ in range(2):post('Register',section=1)
        assert read('select count(*) from registrations')==2
        assert read('select state from registrations where id=2')=='waiting'
        login('student1')
        assert 'student2' not in post('Drop my registration',id=1)
        assert read('select state from registrations where id=1')=='dropped'
        assert read('select state from registrations where id=2')=='active'
    if k=='C06':
        login('worker1')
        post('Clock in',clock_in='2027-01-31T22:00')
        post('Clock out',clock_out='2027-01-31T21:00',break_minutes=30)
        assert read('select clock_out from shifts') is None
        post('Clock out',clock_out='2027-02-01T06:00',break_minutes=30)
        assert read('select minutes from shifts')==450
        login('worker2')
        assert 'worker1' not in c.page
        login('supervisor1')
        assert '2027-01' in c.page and '450' in c.page
    if k=='C07':
        login('librarian1')
        post('Add copy',accession='B',title='History')
        for n in (1,2):post('Issue copy',accession='B',member='member'+str(n),due='2020-01-01')
        assert read('select count(*) from loans')==1
        post('Receive copy',accession='B')
        post('Issue copy',accession='B',member='member2',due='2099-01-01')
        assert read('select count(*) from loans')==2
        assert '2020-01-01' not in c.page
        login('member2')
        assert 'member1' not in c.page
    if k=='C08':
        login('receptionist1')
        slot='2027-03-04T13:00'
        post('Block maintenance',chair=1,slot=slot)
        for n in [1,2]:post('Reserve visit',chair=n,patient='patient1',dentist='dentist1',slot=slot)
        assert read('select chair from schedule where dentist is not null')==2
        post('Cancel reservation',id=1)
        post('Reserve visit',chair=1,patient='patient2',dentist='dentist1',slot=slot)
        assert read('select count(*) from schedule')==2
        login('patient2')
        assert 'patient1' not in c.page
    if k=='C09':
        login('merchant1')
        for n in range(10):
            post('Add variant',category='craft',variant='Bag'+str(n),description='Abaca',price_php=500+n,cost_php=216,state='draft' if n==0 else 'listed')
        post('Sign out')
        first=c.open('?min=501&max=509&search=Abaca')
        assert 'Bag1' in first and 'Bag0' not in first and 'Bag9' not in first and 'min=501' in first and 'Cost php' not in first
        assert 'Bag9' in c.open('?min=501&max=509&search=Abaca&page=2')
    if k=='C10':
        login('clerk1')
        post('Register fictional case',complainant='PrivateName',respondent='Person',category='noise',opened='2027-02-10',mediator='mediator1')
        login('mediator2')
        assert 'PrivateName' not in c.page
        post('Resolve case',id=1,resolution='Invalid')
        assert read('select resolution from cases') is None
        login('mediator1')
        post('Schedule hearing',case_id=1,scheduled='2027-02-11T10:00',notes='Private notes')
        post('Resolve case',id=1,resolution='Closed')
        assert read('select resolution from cases')=='Closed'
        assert 'PrivateName' not in post('Sign out')
        assert c.open('?csv=1').strip()=='month,category,cases\n2027-02,noise,1'
    if k=='C11':
        login('manager1')
        post('Assign room',room='L1',tenant='tenant1',starts='2027-01-01')
        login('cashier1')
        for i,amount in enumerate([500000,200000,310000]):
            post('Post entry',reference=str(i),lease=1,entry='payment' if i else 'rent',centavos=amount,note='Ledger test')
        assert read('select sum(centavos) from ledger')==-10000
        login('tenant1')
        assert '>10000<' in c.page
        login('tenant2')
        assert 'Ledger test' not in c.page
    if k=='C12':
        login('organizer1')
        post('Create session',title='Writing',starts='2027-03-01T09:00',capacity=1)
        for n in (1,2):
            login('attendee'+str(n))
            post('Register',session=1)
        login('attendee1')
        post('Cancel place',id=1)
        assert read('select state from seats where id=2')=='offered'
        login('attendee2')
        post('Accept offer',id=2)
        login('door1')
        for _ in range(2):post('Check in',id=2)
        assert read('select sum(arrived) from seats')==1
    if k=='C13':
        login('stock1')
        post('Register item',sku='X',units=10,price_centavos=10000)
        login('cashier1')
        for n in [3,11]:post('Sell line',receipt=str(n),sku='X',units=n,discount_pct=10)
        assert read('select units from items')==7
        login('manager1')
        for n in [1,3]:post('Return units',sale=1,units=n,resalable='yes')
        assert read('select units from items')==8 and read('select sum(refund) from refunds')==9000
        assert '>18000<' in c.page
    if k=='C15':
        login('analyst1')
        csv='day,branch,revenue_php,profit_php\n2026-01-01,Digos,100,50\n2026-01-01,Tagum,900,90\n'
        assert '<td>1000</td><td>140</td><td>14</td>' in c.upload('First',csv)
        c.upload('Duplicate',csv)
        c.upload('Failed',csv.replace('2026-01-01','2026-01-02')+'bad,row\n')
        assert read('select count(*) from batches')==1 and read('select count(*) from facts')==2
        login('executive1')
        assert 'Unavailable' in c.open('?from=2026-01-02') and 'Import approved' not in c.page

if __name__=='__main__':
    for key in sys.argv[1:] or [f'C{i:02d}' for i in range(1,16) if i!=14]:
        with exercise(key) as client:
            verify(key,client)
