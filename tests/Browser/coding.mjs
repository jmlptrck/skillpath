import { unzipSync, strFromU8 } from 'fflate';
import { chromium } from 'playwright-core';
import { spawn, execFileSync } from 'node:child_process';
import { writeFileSync, unlinkSync, readFileSync, readdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { randomUUID } from 'node:crypto';
import assert from 'node:assert/strict';

// Only a fresh, exclusive test database. Check the resolved Laravel config before migrating.
const file = resolve('storage/app/py-ui-' + randomUUID() + '.sqlite');
const env = {
    ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: file, APP_ENV: 'testing',
    APP_URL: 'http://127.0.0.1:8957', SESSION_DRIVER: 'file', CACHE_STORE: 'array',
    QA_PASSWORD: randomUUID(), APP_CONFIG_CACHE: file + '.config'
};
const php = (...args) => execFileSync('php', args, {env, windowsHide:true, encoding:'utf8'});
const boot = String.raw`require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || realpath(DB::connection()->getDatabaseName()) !== realpath(getenv('DB_DATABASE'))) exit(1);
`;
let browser, server;
writeFileSync(file, '', {flag:'wx'});
try {
    php('-r', boot);
    const prior=readdirSync('database/migrations').filter(f=>f.endsWith('.php')&&f<'2026_12_30_000002').sort();
    php('artisan','migrate','--force',...prior.map(name=>'--path=database/migrations/'+name));
    php('artisan', 'course:check');
    php('artisan', 'db:seed', '--force');
    const snapshot=String.raw`
        foreach(['users','lesson_progress','attempts','practice_runs','rewards','achievements'] as $table)
            echo hash('sha256',json_encode(DB::table($table)->orderBy('id')->get()));
    `;
    const before=php('-r',boot+String.raw`
        if(Schema::hasTable("coding_workspaces")) exit(1);
        $owner=App\Models\User::factory()->create();
        $quiz=App\Models\Assessment::whereSlug("laravel-basics")->firstOrFail();
        $owner->progress()->create(['lesson_id'=>$quiz->lesson_id,'position'=>45]);
        $owner->attempts()->create(['assessment_id'=>$quiz->id,'score'=>2,'total'=>3,'answers'=>['x','y','z'],'questions'=>$quiz->questions]);
        $owner->practiceRuns()->create(['activity'=>'B01','version'=>'v1','seed'=>1,'mode'=>'guided','difficulty'=>'Beginner','topic'=>'Data preparation','title'=>'CSV draft','draft'=>['answers'=>['00001']]]);
        app(App\Learning\LearningRewards::class)->practice($owner,'B01','CSV');
    `+snapshot);
    php('artisan', 'migrate', '--force');
    php('artisan', 'course:check');
    php('artisan', 'db:seed', '--force');
    assert.equal(php('-r',boot+snapshot),before,'Upgrade or re-seed altered existing progress');
    console.log('Upgrade and repeat seeding preserved synthetic attempts, rewards and progress');
    const team = php('-r', boot + String.raw`$user = App\Models\User::factory()->create([
        'email'=>'qa@example.test', 'free_study'=>true, 'password'=>getenv('QA_PASSWORD')
    ]);
    echo $user->currentTeam->slug;`).trim();
    env.CODING_REVIEWER_ID = php('-r', boot + String.raw`
        $learner=App\Models\User::whereEmail('qa@example.test')->firstOrFail();
        $teacher=App\Models\User::factory()->create(['email'=>'reviewer@example.test','password'=>getenv('QA_PASSWORD')]);
        $learner->currentTeam->members()->attach($teacher,['role'=>'member']);
        echo $teacher->id;
    `).trim();
    server = spawn('php', ['-S', '127.0.0.1:8957', resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        {cwd:resolve('public'), env, windowsHide:true, stdio:'ignore'});
    browser = await chromium.launch({channel:process.env.CHROME_CHANNEL || 'chrome'});
    const page = await browser.newPage();
    await page.route('**/*', route=>new URL(route.request().url()).hostname==='127.0.0.1' ? route.continue() : route.abort());
    const errors = [];
    page.on('response',r=>{if(r.status()>=400)console.error('HTTP',r.status(),new URL(r.url()).pathname);});
    page.on('pageerror', err => errors.push(err.message));
    assert.equal(server.exitCode, null, 'Check port 8957');
    await page.goto(env.APP_URL + '/login');
    await page.fill('input[name=email]', 'qa@example.test');
    await page.fill('input[name=password]', env.QA_PASSWORD);
    await page.locator('form button[type=submit]').last().click();
    await page.waitForURL('**/dashboard');
    const visit = async path => {
        assert.equal((await page.goto(env.APP_URL + '/' + team + '/' + path)).status(), 200);
        await page.waitForFunction(() => window.Alpine && window.Livewire);
    };
    for (const width of [1280, 320]) {
        await page.setViewportSize({width,height:820});
        await page.emulateMedia({colorScheme:width===320?'dark':'light'});
        const layout = async () => {
            await page.waitForFunction(dark => document.documentElement.classList.contains('dark') === dark, width === 320);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth-innerWidth), 0, page.url());
        };
        await visit('coding/drill/digos/guided');
        const editor=page.locator('.cm-content');
        await editor.waitFor({state:'attached'});
        await layout();
        if(width===1280){
            await editor.focus();
            await page.keyboard.press('Control+a');
            await page.keyboard.insertText(readFileSync('resources/coding/digos-reference.py','utf8').replaceAll('\r\n','\n'));
            await page.locator('[data-notes]').fill('Keep refunds because they reduce sales.');
            await page.getByText('Draft saved',{exact:true}).waitFor({timeout:12000}).catch(async e=>{console.error(errors,(await page.locator('[data-error]').textContent()).slice(0,180));throw e;});
            await page.reload();
            assert.match(await editor.innerText(),/drop_duplicates/);
            await page.locator('[data-act=hint]').click();
            await page.locator('[data-hints] li').waitFor();
            const doc={nbformat:4,cells:[{cell_type:'code',source:['import pandas as pd\n','raw["branch"]'],outputs:[
                {output_type:'error',ename:'KeyError',evalue:'branch',traceback:['Cell In[2], line 2','File pandas.py, line 24']},
                {output_type:'display_data',data:{'text/html':'<script>throw Error()</script>','image/png':'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='}}
            ]}]};
            await page.locator('[data-log]').setInputFiles({name:'results.ipynb',mimeType:'application/json',buffer:Buffer.from(JSON.stringify(doc))});
            await page.getByText(/Print df.columns/).waitFor();
            assert.match(await page.locator('[data-console]').textContent(),/Line 2 · raw\["branch"\]/);
            await page.locator('[data-result=Charts]').click();
            await page.getByRole('img',{name:'Uploaded PNG from cell 1'}).waitFor();
            doc.cells[0].outputs.push({output_type:'stream',text:'x'.repeat(16001)});
            await page.locator('[data-log]').setInputFiles({name:'oversize.ipynb',mimeType:'application/json',buffer:Buffer.from(JSON.stringify(doc))});
            await page.getByText(/Console output exceeds/).waitFor();
            assert.equal(await page.locator('[data-pane=Charts] img').count(),0);
            const pending=page.waitForEvent('download');
            await page.locator('[data-file=notebook]').click();
            const notebook=await pending;
            const result=JSON.parse(execFileSync(process.env.SKILLPATH_TEST_PYTHON||'python',['-B','-X','utf8','tests/Browser/digos.py',await notebook.path()],{encoding:'utf8',windowsHide:true}));
            const upload=async data=>page.locator('[data-upload]').setInputFiles({name:'result.json',mimeType:'application/json',buffer:Buffer.from(JSON.stringify(data))});
            const wrong=structuredClone(result);
            wrong.clean=wrong.clean.filter(row=>row.transaction_id!=='T04');
            await upload(wrong);
            await page.locator('[data-pane=DataFrame] table').first().waitFor();
            await page.locator('[data-act=check]').click();
            await page.getByText(/T04 is missing/).waitFor();
            await upload({...result,version:'old'});
            await page.getByText(/Use the result for this dataset version/).waitFor();
            assert.equal(await page.locator('[data-pane=DataFrame] table').count(),0);
            assert.doesNotMatch(await page.locator('[data-pane=Checks]').textContent(),/T04 is missing/);
            await upload(result);
            await page.locator('[data-pane=DataFrame] table').first().waitFor();
            await page.locator('[data-act=check]').click();
            await page.getByText('✓ Reconciliation',{exact:true}).waitFor();
            await page.locator('[data-act=submit]').click();
            await page.getByText(/T02 was retransmitted/).waitFor();
            await layout();
        } else {
            await page.locator('[data-tab=results]').click();
            await page.getByText(/T02 was retransmitted/).waitFor();
            await layout();
        }
        console.log(width,'Digos playground verified');
        if (width===1280) {
            await page.getByRole('link',{name:/Self-assess/}).click();
            await page.locator('input[name=consent]').check();
            await page.getByRole('button',{name:'Request review'}).click();
            await page.getByRole('button',{name:'Withdraw request'}).waitFor();
            await layout();
            const reviewer = await browser.newPage({viewport:{width:320,height:820},colorScheme:'dark'});
            reviewer.on('pageerror',err=>errors.push(err.message));
            await reviewer.route('**/*',route=>new URL(route.request().url()).hostname==='127.0.0.1'?route.continue():route.abort());
            await reviewer.goto(env.APP_URL+'/login');
            await reviewer.fill('input[name=email]','reviewer@example.test');
            await reviewer.fill('input[name=password]',env.QA_PASSWORD);
            await reviewer.locator('form button[type=submit]').last().click();
            await reviewer.waitForURL('**/dashboard');
            await reviewer.goto(env.APP_URL+'/'+team+'/coding/reviews');
            await reviewer.getByRole('link',{name:/Digos branch sales/}).click();
            await reviewer.locator('[name=advice]').fill('Keep the signed return and quantify its effect on sales.');
            assert.equal(await reviewer.evaluate(()=>document.documentElement.scrollWidth-innerWidth),0);
            for (const radio of await reviewer.locator('[value=partial]').all()) await radio.check();
            await reviewer.getByRole('button',{name:'Finalize review'}).click();
            await reviewer.getByText(/Review saved/).waitFor();
            await reviewer.close();
            await page.reload();
        } else await page.getByRole('link',{name:/Read reviewer feedback/}).click();
        await page.getByText(/Final 80\/100/).waitFor();
        await layout();
        console.log(width,'Private submission review verified');
        await visit('coding/project/students/guided');
        await page.locator('[data-coding][aria-busy="false"]').waitFor();
        if(width===320)await page.locator('[data-tab=brief]').click();
        await page.locator('[data-tree="forms.php"]').click();
        await page.locator('[data-tree="forms.php"][aria-pressed=true]').waitFor({state:'attached'});
        if(width===1280){
            await editor.focus();
            await page.keyboard.press('Control+End');
            await page.keyboard.insertText('// QA form');
            await page.getByText('Draft saved',{exact:true}).waitFor({timeout:12000}).catch(async e=>{console.error(errors,(await page.locator('[data-error]').textContent()).slice(0,180));throw e;});
            await page.locator('[data-tree="routes.php"]').click();
            const pending=page.waitForEvent('download');
            await page.locator('[data-bundle=edited]').click();
            const zip=unzipSync(readFileSync(await (await pending).path()));
            assert.equal(Object.keys(zip).length,9);
            assert.match(strFromU8(zip['forms.php']),/QA form/);
        }else assert.match(await editor.innerText(),/QA form/);
        await layout();
        console.log(width,'Laravel project verified');
        await visit('coding/next/python');
        await page.getByRole('link',{name:/Weekly mixed assessment/}).click();
        await page.getByRole('button',{name:'Check answers'}).waitFor();
        await layout();
        await visit('coding/drill/'+(width===320?'monthly':'orders')+'/independent');
        await page.getByRole('button',{name:/Start or resume/}).click();
        await page.locator('[data-clock]').waitFor();
        await page.waitForFunction(()=>document.querySelector('[data-clock]').textContent.includes(':'));
        assert.equal(await page.locator('[data-act=hint],[data-act=check]').count(),0);
        await layout();
        await page.reload();
        await page.locator('[data-clock]').waitFor();
        await layout();
        console.log(width,'Adaptive review and timed reload passed');
    }
    assert.deepEqual(errors,[]);
} finally {
    await browser?.close();
    server?.kill();
    unlinkSync(file);
}

