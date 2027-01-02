import {chromium} from 'playwright-core';
import {spawn,execFileSync} from 'node:child_process';
import {resolve} from 'node:path';
import {mkdirSync,mkdtempSync,writeFileSync,rmSync} from 'node:fs';
import {randomUUID} from 'node:crypto';
import assert from 'node:assert/strict';

const storage=mkdtempSync(resolve('storage/app/personal-'));
for(const path of ['framework/sessions','framework/views','framework/cache/data','app/private','logs'])mkdirSync(resolve(storage,path),{recursive:true});
const file=resolve(storage,'test.sqlite');
const env={...process.env,LARAVEL_STORAGE_PATH:storage,DB_CONNECTION:'sqlite',DB_DATABASE:file,APP_ENV:'testing',APP_URL:'http://127.0.0.1:8976',APP_CONFIG_CACHE:file+'.config',SESSION_DRIVER:'file',CACHE_STORE:'array',QA_PASSWORD:randomUUID()};
const php=(...args)=>execFileSync('php',args,{env,windowsHide:true,encoding:'utf8'});
const boot=String.raw`require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (realpath(config('filesystems.disks.local.root'))!==realpath(getenv('LARAVEL_STORAGE_PATH').'/app/private'))exit(1);
if (realpath(DB::connection()->getDatabaseName())!==realpath(getenv('DB_DATABASE')))exit(1);
`;
let server,browser;
writeFileSync(file,'',{flag:'wx'});
try{
    php('-r',boot);
    php('artisan','migrate','--force');
    php('artisan','course:check');
    php('artisan','db:seed','--force');
    const team=php('-r',boot+String.raw`$user=App\Models\User::factory()->create(['email'=>'personal@example.test','free_study'=>true,'password'=>getenv('QA_PASSWORD')]);echo $user->currentTeam->slug;`).trim();
    env.CODING_REVIEWER_ID=php('-r',boot+String.raw`$team=App\Models\User::firstOrFail()->currentTeam;$user=App\Models\User::factory()->create(['email'=>'observer@example.test','password'=>getenv('QA_PASSWORD')]);$team->members()->attach($user,['role'=>'member']);$user->switchTeam($team);echo $user->id;`).trim();
    server=spawn('php',['-S','127.0.0.1:8976',resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],{env,cwd:resolve('public'),windowsHide:true,stdio:'ignore'});
    browser=await chromium.launch({channel:'chrome'});
    const page=await browser.newPage();
    const errors=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.on('response',r=>{if(r.status()>=400)errors.push([r.status(),new URL(r.url()).pathname]);});
    await page.route('**/*',route=>new URL(route.request().url()).hostname==='127.0.0.1'?route.continue():route.abort());
    const open=async path=>{
        assert.equal((await page.goto(env.APP_URL+'/'+team+'/'+path)).status(),200);
        await page.waitForFunction(()=>window.Alpine&&window.Livewire);
    };
    await page.goto(env.APP_URL+'/login');
    await page.fill('input[name=email]','personal@example.test');
    await page.fill('input[name=password]',env.QA_PASSWORD);
    await page.locator('form button[type=submit]').last().click();
    await page.waitForURL('**/dashboard');
    await open('diagnostics');
    await page.locator('form[action$="start/python"] button').click();
    const first=page.locator('[data-question]').first();
    await first.locator('input[type=radio]').first().check();
    await page.getByText('Saved',{exact:true}).waitFor();
    await page.reload();
    assert.ok(await first.locator('input[type=radio]').first().isChecked());
    page.once('dialog',d=>d.accept());
    await page.getByRole('button',{name:'Submit assessment'}).click();
    await page.getByText('Theoretical knowledge',{exact:true}).waitFor();
    console.log('Saved and submitted diagnostic on loopback');
    await open('study-plan');
    await page.fill('input[name=minutes]','120');
    for(const box of await page.locator('input[name="days[]"]').all()) await box.check();
    await page.getByRole('button',{name:'Generate study plan'}).click();
    await page.getByText('Upcoming study days').waitFor();
    await open('dashboard');
    await page.getByRole('button',{name:/Start today/}).click();
    await page.getByRole('button',{name:'Mark block done'}).first().click();
    await page.getByText(/1 of .* activities/).first().waitFor();
    await page.getByRole('button',{name:'Pause session'}).click();
    await page.getByRole('button',{name:'Resume session'}).click();
    await page.fill('textarea[name=reflection]','Revisit grouping before the next report.');
    await page.getByRole('button',{name:'Save reflection'}).click();
    await page.waitForLoadState('domcontentloaded');
    await page.reload();
    assert.match(await page.inputValue('textarea[name=reflection]'),/Revisit grouping/);
    console.log('Plan, pause, resume, checkoff and reflection passed');
    await open('lessons/py-group-summary');
    const help=page.locator('[data-assistant]');
    await help.locator('summary').first().click();
    await help.locator('select').selectOption('3');
    await help.getByText('Give me a hint',{exact:true}).click();
    await help.getByText('Programming dictionary',{exact:true}).click();
    await help.locator('[data-lookup]').fill('groupby');
    assert.equal(await help.locator('dt').count(),1);
    await page.evaluate(()=>{
        const node=document.querySelector('[data-assistant] dt');
        getSelection().selectAllChildren(node);
        node.dispatchEvent(new Event('pointerup',{bubbles:true}));
    });
    await page.locator('[data-definition]').waitFor();
    await page.locator('.reader select').first().selectOption('narrow');
    await page.reload();
    assert.equal(await page.locator('.reader select').first().inputValue(),'narrow');
    await page.locator('[data-collapse-nav]').click();
    assert.equal(await page.locator('[data-flux-sidebar]').first().isVisible(),false);
    await page.locator('[data-collapse-nav]').click();
    await open('coding/drill/digos/complete');
    await page.locator('.cm-editor').first().waitFor();
    assert.ok((await page.locator('.cm-content').first().textContent()).includes('____'));
    console.log('Assistant, dictionary and partial code passed');
    await open('interviews');
    await page.selectOption('select[name=mode]','defense');
    await page.selectOption('select[name=track]','laravel');
    await page.fill('input[name=count]','2');
    await page.fill('input[name=minutes]','5');
    await page.getByRole('button',{name:'Start interview'}).click();
    await page.waitForSelector('[data-interview][data-mounted]');
    await page.locator('textarea').first().fill('Compare scoped policies and authorization tests.');
    await page.getByText('Saved',{exact:true}).waitFor();
    await page.reload();
    assert.match(await page.locator('textarea').first().inputValue(),/policies/);
    page.once('dialog',d=>d.accept());
    await page.getByRole('button',{name:'Submit interview'}).click();
    await page.getByText('Suggested response',{exact:true}).first().waitFor();
    await page.fill('textarea[name=reflection]','Practice stronger evidence next week.');
    await page.getByRole('button',{name:'Save improvement areas'}).click();
    await page.waitForLoadState('domcontentloaded');
    assert.match(await page.inputValue('textarea[name=reflection]'),/stronger evidence/);
    console.log('Interview saved and reviewed');
    await open('clients/C03');
    for(const i of [1,2,3]){
        await page.locator('textarea:visible').first().fill('Preserve existing bookings and prevent overlapping technician slots.');
        await page.getByRole('button',{name:'Save milestone '+i}).click();
    }
    await page.getByText(/Let the dispatcher move appointments/).waitFor();
    console.log('Milestones and change order passed');
    for (const i of [4,5,6]){
        await page.locator('textarea:visible').first().fill('Moved a booking between open times, checked collision refusal and preserved the original history.');
        await page.getByRole('button',{name:'Save milestone '+i}).click();
    }
    await page.locator('input[name=report]').setInputFiles({name:'report.md',mimeType:'text/markdown',buffer:Buffer.from('Original bookings remain in the audit trail. Conflicting bookings must fail and leave the original booking intact.')});
    await page.locator('[name=limitations]').fill('Only tested on local fictional orders.');
    await page.locator('[name=confirmed]').check();
    await page.getByRole('button',{name:'Submit handover'}).click();
    const [project]=await Promise.all([page.waitForEvent('download'),page.getByRole('link',{name:/reference application/}).click()]);
    assert.equal(project.suggestedFilename(),'C03-application.zip');
    assert.equal(await project.failure(),null);
    await open('skills/practicals?skill=SQL');
    assert.equal(await page.inputValue('select[name=skill]'),'SQL');
    await page.locator('input[name=consent]').check();
    await page.getByRole('button',{name:'Request practical'}).click();
    await page.getByText('Waiting for a new brief.').waitFor();
    const reviewer=await browser.newPage();
    reviewer.on('pageerror',e=>errors.push(e.message));
    await reviewer.route('**/*',route=>new URL(route.request().url()).hostname==='127.0.0.1'?route.continue():route.abort());
    await reviewer.goto(env.APP_URL+'/login');
    await reviewer.fill('input[name=email]','observer@example.test');
    await reviewer.fill('input[name=password]',env.QA_PASSWORD);
    await reviewer.locator('form button[type=submit]').last().click();
    await reviewer.waitForURL('**/dashboard');
    await reviewer.goto(env.APP_URL+'/'+team+'/skills/practicals');
    await reviewer.locator('[name=brief]').fill('In SQL, reconcile sales against returns for two fictional stores. Show how many orders were matched and what happens with no sales.');
    await reviewer.locator('[name=original]').check();
    await reviewer.getByRole('button',{name:'Issue once'}).click();
    await reviewer.getByText('Awaiting first opening').waitFor();
    await page.reload();
    await page.getByRole('button',{name:'Reveal and start'}).click();
    await page.locator('textarea[name=evidence]').fill('I grouped signed sales entries by store and joined them to the store list. Both stores remained visible. The inactive branch had no matches.');
    await page.locator('[name=assisted]').selectOption('0');
    await page.locator('input[name=consent]').last().check();
    await page.getByRole('button',{name:'Submit evidence'}).click();
    await page.getByText('Awaiting your reviewer.').waitFor();
    await reviewer.reload();
    for(const select of await reviewer.locator('select[name^=decisions]').all())await select.selectOption('no');
    await reviewer.locator('[name=feedback]').fill('Please demonstrate the query with two returns linked to the same receipt.');
    await reviewer.getByRole('button',{name:'Finalize review'}).click();
    await reviewer.getByText('No reviews pending.').waitFor();
    await page.reload();
    await page.getByText(/Please demonstrate the query/).waitFor();
    console.log('Client application download and separate reviewer sessions passed');
    await open('simulations/S01');
    await page.getByText(/What does one row represent/).click();
    await page.getByText(/Negative units are resalable/).waitFor();
    const [download]=await Promise.all([page.waitForEvent('download'),page.getByText('Download client files').click()]);
    assert.equal(download.suggestedFilename(),'S01-assignment.zip');
    // Build a submission from the downloaded CSV. Treat both notebook files as inert data.
    const input=await download.path();
    const script=String.raw`import base64,csv,io,json,sys,zipfile,pathlib
folder=pathlib.Path(sys.argv[2])
with zipfile.ZipFile(sys.argv[1]) as learner, zipfile.ZipFile('resources/simulations/S01/reference.zip') as example:
    assert 'reference.ipynb' not in learner.namelist()
    assert learner.read('events.csv')==example.read('events.csv')
    sites={r['site_id']:r['city'] for r in csv.DictReader(io.StringIO(learner.read('sites.csv').decode()))}
    rows={}
    for event in csv.DictReader(io.StringIO(learner.read('events.csv').decode())):
        event['site_id']=event['site_id'].strip().upper()
        event['city']=sites[event['site_id']]
        assert rows.setdefault(event['event_id'],event)==event
    assert len(rows)==480
    with (folder/'events.csv').open('w',newline='') as f:
        writer=csv.DictWriter(f,fieldnames=next(iter(rows.values())).keys())
        writer.writeheader()
        writer.writerows(rows.values())
    code=example.read('reference.ipynb')
    (folder/'demo.ipynb').write_bytes(code)
    image=next(o['data']['image/png'] for c in json.loads(code)['cells'] for o in c.get('outputs',[]) if 'image/png' in o.get('data',{}))
    (folder/'chart.png').write_bytes(base64.b64decode(''.join(image)))
    sums=[0,0]
    for row in rows.values():
        sums[row['day']>='2025-07-01']+=int(row['units'])*int(row['price_php'])*(100-int(row['discount_pct']))
    print(json.dumps([n/100 for n in sums]))`;
    const totals=JSON.parse(execFileSync('python',['-B','-c',script,input,storage],{windowsHide:true,encoding:'utf8'}));
    assert.deepEqual(totals,[102340,65622.5]);
    for (const [name,asset] of Object.entries({table:'events.csv',chart:'chart.png',code:'demo.ipynb'}))
        await page.locator('input[name='+name+']').setInputFiles(resolve(storage,asset));
    for(const [name,value] of Object.entries({
        first:totals[0],second:totals[1],problem:'Did net sales fall after June 2025?',
        quality:'Confirmed eight replayed events and kept returns.',
        findings:'Net revenue fell by PHP 36,717.50 after June.',
        summary:'Separate unit sales from changes in discounts.',
        action:'Compare net unit volume by site next month.'
    }))await page.locator('form [name='+name+']').first().fill(String(value));
    await page.getByRole('button',{name:'Submit case for checks'}).click();
    await page.getByText(/6\/6 automatic checks matched/).waitFor();
    await page.getByText('Reference findings and alternatives').click();
    const [answer]=await Promise.all([page.waitForEvent('download'),page.getByText('Download reference notebook, sources and example report').click()]);
    assert.equal(answer.suggestedFilename(),'S01-reference.zip');
    assert.equal(await answer.failure(),null);
    console.log('S01 source reconciliation, three uploads, six checks and gated reference passed');
    for (const [width,theme] of [[1440,'light'],[768,'dark'],[360,'light'],[320,'dark']]){
        await page.setViewportSize({width,height:860});
        await page.emulateMedia({colorScheme:theme});
        for(const path of ['dashboard','diagnostics','study-plan','today','coding/independence','lessons/model-many','clients/C03','simulations/S01','interviews','skills','skills/practicals']){
            await open(path);
            await page.waitForFunction(dark=>document.documentElement.classList.contains('dark')===dark,theme==='dark');
            if(path.startsWith('lessons'))await page.locator('[data-assistant] summary').first().click();
            if(path==='skills')await page.getByText(/Data cleaning · Not Started/).first().click();
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth-innerWidth),0,path+' '+width);
        }
    }
    assert.deepEqual(errors,[]);
    console.log('Four viewport and theme combinations passed without external access');
}finally{
    await browser?.close();
    server?.kill();
    rmSync(storage,{recursive:true,maxRetries:5});
}
