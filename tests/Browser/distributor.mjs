import {chromium} from 'playwright-core';
import {execFileSync,spawn} from 'node:child_process';
import {mkdtempSync,rmSync,readFileSync,existsSync} from 'node:fs';
import {resolve,join} from 'node:path';
import {tmpdir} from 'node:os';
import {randomUUID} from 'node:crypto';
import assert from 'node:assert/strict';
import {once} from 'node:events';
import {createServer} from 'node:net';

const cwd=mkdtempSync(join(tmpdir(),'filament practice '));
const env={...process.env,SKILLPATH_FILAMENT_AUTOLOAD:resolve('storage/app/filament-check/vendor/autoload.php')};
const password=randomUUID();
let php,browser,log='',page;
try {
    execFileSync('python',['-m','zipfile','-e','resources/projects/distributor-reference.zip',cwd],{windowsHide:true});
    const setup=execFileSync('php',['setup.php'],{cwd,env,input:password+'\n',encoding:'utf8',windowsHide:true});
    assert.ok(setup.includes('Installed admin'),setup.slice(0,700));
    execFileSync('php',['-r',String.raw`$app=require 'boot.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Campus\User::create(['name'=>'Test buyer','email'=>'buyer@example.test','role'=>'buyer','password'=>trim(stream_get_contents(STDIN))]);`],{cwd,env,input:password,windowsHide:true});
    const test=createServer().listen(0,'127.0.0.1');
    await once(test,'listening');
    const host='127.0.0.1:'+test.address().port;
    test.close();
    await once(test,'close');
    php=spawn('php',['-d','display_errors=0','-S',host,'-t','public','server.php'],{env,cwd,windowsHide:true});
    php.stderr.on('data',b=>log+=b);
    browser=await chromium.launch({channel:'chrome'});
    const url='http://'+host;
    const open=async (path,status=200)=>assert.equal((await page.goto(url+path)).status(),status,path);
    const signin=async name=>{
        page=await browser.newPage();
        page.setDefaultTimeout(90000);
        await page.route('**/*',r=>new URL(r.request().url()).host===host?r.continue():r.abort());
        await open('/desk/login');
        await page.locator('[type=email]').fill(name+'@example.test');
        await page.locator('[type=password]').fill(password);
        await page.locator('button[type=submit]').first().click();
        await page.waitForURL('**/desk');
        await page.getByText('Received units',{exact:true}).waitFor();
    };
    await signin('admin');
    for (const slug of ['users','categories','suppliers','products','receipts']){
        await open('/desk/'+slug);
        assert.ok(await page.locator('thead th').count()>=5,slug);
    }
    await page.locator('canvas').first().waitFor();
    const expectUnits=async expected=>{
        await page.waitForFunction(()=>window.Alpine?.$data(document.querySelector('canvas'))?.getChart?.());
        const units=await page.locator('canvas').first().evaluate(el=>Array.from(window.Alpine.$data(el).getChart().data.datasets[0].data,Number));
        assert.deepEqual(units,expected);
    };
    await expectUnits([7,3]);
    await open('/desk/receipts?filters[product][value]=1');
    await page.locator('canvas').first().waitFor();
    await expectUnits([7]);
    assert.equal(await page.locator('tbody tr').count(),1);
    await open('/desk/products?filters[supplier][value]=2');
    assert.equal(await page.locator('tbody tr').count(),1);
    assert.match(await page.locator('tbody').first().innerText(),/Journal/);
    console.log('Receipt bars [7,3] narrowed to [7] for SKU A. Supplier 2 returned Journal.');
    assert.match(await (await page.request.get(url+'/receipts.csv')).text(),/R01,A,7/);
    await open('/desk/products/1/edit');
    await page.getByText('R01',{exact:true}).first().waitFor();
    await signin('buyer');
    await open('/desk/users',403);
    await open('/receipts.csv',403);
    console.log('Filament 5 panel login, five resources, receipt chart, relations, CSV and buyer denials passed.');
} catch(e) {
    const file=join(cwd,'storage/logs/laravel.log');
    if(existsSync(file)) console.error(readFileSync(file,'utf8').split('\n').filter(l=>l.includes('.ERROR:')).slice(-2).map(x=>x.slice(0,320)));
    console.error(log.slice(-425));
    throw e;
} finally {
    await browser?.close();
    if(php && php.exitCode===null){const ended=once(php,'exit');php.kill();await ended;}
    rmSync(cwd,{recursive:true,maxRetries:4});
}
