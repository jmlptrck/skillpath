import {chromium} from 'playwright-core';
import {execFileSync,spawn} from 'node:child_process';
import {mkdtempSync,rmSync} from 'node:fs';
import {resolve,join} from 'node:path';
import {tmpdir} from 'node:os';
import {randomUUID} from 'node:crypto';
import assert from 'node:assert/strict';
import {once} from 'node:events';
import {createServer} from 'node:net';

const cwd=mkdtempSync(join(tmpdir(),'campus practice '));
const env={...process.env,CAPSTONE_AUTOLOAD:resolve('vendor/autoload.php')};
const password=randomUUID();
let php,browser,log='';
try {
    execFileSync('python',['-m','zipfile','-e','resources/projects/registrar-reference.zip',cwd],{windowsHide:true});
    assert.match(execFileSync('php',['setup.php'],{cwd,env,input:password+'\n',encoding:'utf8',windowsHide:true}),/Installed/);
    const test=createServer().listen(0,'127.0.0.1');
    await once(test,'listening');
    const host='127.0.0.1:'+test.address().port;
    test.close();
    await once(test,'close');
    php=spawn('php',['-d','display_errors=0','-S',host,'-t','public'],{env,cwd,windowsHide:true});
    php.stderr.on('data',b=>log+=b);
    browser=await chromium.launch({channel:'chrome'});
    const page=await browser.newPage({viewport:{width:360,height:750}});
    page.setDefaultTimeout(8000);
    const url='http://'+host+'/';
    const open=async (path='')=>assert.equal((await page.goto(url+path)).status(),200);
    const post=async (action,fields={},status=200)=>{
        const token=await page.locator('input[name=token]').first().inputValue();
        const response=await page.request.post(url,{form:{token,action,...fields}});
        assert.equal(response.status(),status);
        return response.text();
    };
    const signin=async account=>{
        await open();
        await page.locator('#login [name=account]').fill(account);
        await page.locator('#login [name=password]').fill(password);
        await page.locator('#login button').click();
        await page.getByText('Sign out').waitFor();
    };
    await open();
    await post('course',{title:'Denied'},403);
    await post('register',{token:'incorrect'},419);
    await signin('registrar');
    await post('lecturer',{account:'teacher',password});
    for(let i=1;i<=11;i++) await post('register',{account:'pupil'+i,password,name:'Name '+String(i).padStart(2,'0')});
    await post('course',{title:'Computing'});
    for(const title of ['Databases','Web']) await post('subject',{course:1,title});
    const first={student:1,subject:1,term:'2026-A'};
    await post('enroll',first);
    assert.match(await post('enroll',first),/Duplicate entry/);
    await post('enroll',{...first,subject:2});
    await post('enroll',{...first,term:'2026-B'});
    await open();
    await page.getByText('1 students · 2 enrollments',{exact:false}).waitFor();
    await page.getByText('Next',{exact:true}).click();
    await page.getByText(/Name 11/).waitFor();
    await open('?search=pupil2');
    await page.getByText(/Directory · 1 matches/).waitFor();
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth-innerWidth),0);
    const csv=await page.request.get(url+'?report=1');
    assert.equal((await csv.text()).trim().split('\n').length,3);
    await post('profile',{student:1,name:'Updated'});
    assert.match(await post('enroll',{...first,term:'2026-C'}),/active student/);
    await open('?status=0');
    await page.getByText(/Updated · pupil1 · Inactive/).waitFor();
    await post('logout');
    await signin('teacher');
    await post('profile',{student:2,name:'Change'},403);
    await post('logout');
    await signin('pupil2');
    await post('enroll',first,403);
    assert.doesNotMatch(await page.locator('body').innerText(),/Updated/);
    assert.equal((await (await page.request.get(url+'?report=1')).text()).trim().split('\n').length,1);
    console.log('Packaged campus app passed. Registrar, lecturer, student, term census, duplicate guard, directory, mobile, CSV and access checks.');
} catch(e) {
    console.error(log.slice(-1400));
    throw e;
} finally {
    await browser?.close();
    if(php && php.exitCode===null){const ended=once(php,'exit');php.kill();await ended;}
    rmSync(cwd,{recursive:true,maxRetries:4});
}
