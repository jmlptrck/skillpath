import { chromium } from 'playwright-core';
import { spawn, execFileSync } from 'node:child_process';
import { writeFileSync, unlinkSync } from 'node:fs';
import { resolve } from 'node:path';
import { randomUUID } from 'node:crypto';
import assert from 'node:assert/strict';

// Only a fresh, exclusive test database. Check the resolved Laravel config before migrating.
const file = resolve('storage/app/py-ui-' + randomUUID() + '.sqlite');
const env = {
    ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: file, APP_ENV: 'testing',
    APP_URL: 'http://127.0.0.1:8947', SESSION_DRIVER: 'file', CACHE_STORE: 'array',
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
    php('artisan', 'migrate', '--force');
    php('artisan', 'course:check');
    php('artisan', 'db:seed', '--force');
    const team = php('-r', boot + String.raw`$user = App\Models\User::factory()->create([
        'email'=>'qa@example.test', 'free_study'=>true, 'password'=>getenv('QA_PASSWORD')
    ]);
    echo $user->currentTeam->slug;`).trim();
    server = spawn('php', ['-S', '127.0.0.1:8947', resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        {cwd:resolve('public'), env, windowsHide:true, stdio:'ignore'});
    browser = await chromium.launch({channel:process.env.CHROME_CHANNEL || 'chrome'});
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));
    assert.equal(server.exitCode, null, 'Check port 8947');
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
        await visit('practice');
        await layout();
        await page.locator('nav[aria-label="Practice Lab"] a[href$="/practice/browse"]').first().click();
        await page.getByRole('heading',{name:'Importing CSV Files'}).waitFor();
        await layout();
        await page.locator('form[action$="/practice/start/B01"] button').first().click();
        await page.getByLabel('Answer 1',{exact:true}).fill('00001');
        await page.locator('button[formaction$="/hint/0"]').click();
        await page.getByText('Reveal hint 2',{exact:true}).first().waitFor();
        assert.equal(await page.getByLabel('Answer 1',{exact:true}).inputValue(),'00001');
        await layout();
        for (let answer=2; answer<=8; answer++) {
            await page.getByLabel('Answer '+answer,{exact:true}).fill('0');
        }
        await page.locator('input[name=table]').setInputFiles({
            name:'incomplete.csv',mimeType:'text/csv',buffer:Buffer.from('receipt,day\n00001,unknown\n')
        });
        await page.getByRole('button',{name:'Submit for grading'}).click();
        await page.getByText('First mismatched values',{exact:true}).waitFor();
        await page.locator('#task-0 summary').click();
        await page.getByRole('region',{name:/DataFrame after step 1/}).first().waitFor();
        await layout();
        await visit('practice/generator');
        await page.getByLabel('Customize issue percentages').check();
        await layout();
        await page.getByLabel('Missing values (%)',{exact:true}).fill('5');
        await page.getByRole('button',{name:'Generate dataset',exact:true}).click();
        await page.getByText('Your investigation',{exact:true}).waitFor();
        await layout();
        console.log(width,'Practice dashboard, navigation, answers, hints and generator passed');
        await visit('paths/python');
        await layout();
        await page.locator('summary').filter({hasText:'Data Cleaning'}).first().click();
        await page.locator('a[href$="/lessons/py-duplicate-proof"]').first().click();
        await page.locator('#examples button[aria-pressed=true]').waitFor();
        await page.getByRole('button',{name:'Before',exact:true}).click();
        await page.getByRole('region',{name:'After data'}).waitFor({state:'hidden'});
        const visible = page.locator('#examples table:visible');
        assert.equal(await visible.count(),1);
        assert.match(await visible.innerText(),/Before only/);
        await page.getByRole('button',{name:'After',exact:true}).click();
        await page.getByRole('region',{name:'Before data'}).waitFor({state:'hidden'});
        await page.getByRole('region',{name:'After data'}).waitFor({state:'visible'});
        assert.match(await visible.innerText(),/P8/);
        assert.doesNotMatch(await visible.innerText(),/Duplicate/);
        await layout();
        await visit('lessons/py-robust-scale');
        await page.getByRole('button',{name:'Robust',exact:true}).click();
        await page.locator('figure:visible').filter({hasText:'23.500'}).waitFor();
        await layout();
        await visit('lessons/py-nominal-encoding');
        await layout();
        await visit('lessons/py-fanout');
        await page.locator('summary').filter({hasText:'Pasay marketplace payment'}).click();
        const pending = page.waitForEvent('download');
        await page.getByRole('link',{name:'order-details.csv',exact:true}).click();
        assert.equal((await pending).suggestedFilename(),'order-details.csv');
        await layout();
        await visit('activities/py-preparation-exam');
        await layout();
        await visit('lessons/py-bar-view');
        await page.waitForFunction(() => document.querySelector('figure img[alt*="Manila"]')?.naturalWidth > 500);
        await layout();
        await visit('lessons/py-interactive');
        const chart = page.frameLocator('iframe[title*="Cebu"]');
        const traces = chart.locator('.scatterlayer .trace');
        await traces.nth(1).waitFor();
        const toggle = chart.locator('.legendtoggle').first();
        await toggle.click();
        await traces.nth(1).waitFor({state:'detached'});
        await toggle.click();
        await traces.nth(1).waitFor();
        await layout();
        await visit('activities/py-exploration-exam');
        await layout();
        await visit('lessons/py-ml-pipeline');
        await layout();
        await visit('lessons/py-confusion-review');
        await page.getByRole('button',{name:'After',exact:true}).click();
        await page.getByRole('region',{name:'After data'}).getByText('Stayed').first().waitFor();
        await layout();
        await visit('activities/py-prediction-exam');
        await layout();
        await visit('lessons/py-diana');
        await page.waitForFunction(() => document.querySelector('figure img[alt*="six accounts"]')?.naturalWidth > 500);
        await layout();
        await visit('activities/py-member-splits-lab');
        const labDownload = page.waitForEvent('download');
        await page.getByRole('link',{name:'Download member-splits.csv'}).click();
        assert.equal((await labDownload).suggestedFilename(),'member-splits.csv');
        assert.equal(await page.getByText('Reference solution',{exact:true}).count(),0);
        await layout();
        await visit('lessons/py-local-density');
        await layout();
        await visit('activities/py-segmentation-exam');
        await layout();
        await visit('lessons/py-apriori-search');
        await layout();
        await visit('lessons/py-executive-brief');
        const packageDownload = page.waitForEvent('download');
        await page.getByRole('link',{name:/Download module 18/}).first().click();
        assert.equal((await packageDownload).suggestedFilename(),'module-18.zip');
        await page.locator('summary').filter({hasText:'Guided case'}).first().click();
        const portableDownload = page.waitForEvent('download');
        await page.getByRole('link',{name:'Portable notebook with inputs'}).first().click();
        const notebook = await portableDownload;
        assert.match(notebook.suggestedFilename(), /-portable\.ipynb$/);
        assert.equal(await notebook.failure(), null);
        await layout();
        await visit('activities/py-business-reporting-exam');
        await layout();
        await visit('activities/py-visayas-ledger-lab');
        const ledgerDownload = page.waitForEvent('download');
        await page.getByRole('link',{name:'Download visayas-ledger.csv'}).click();
        const ledger = await ledgerDownload;
        assert.equal(ledger.suggestedFilename(),'visayas-ledger.csv');
        assert.equal(await ledger.failure(),null);
        const check = page.getByRole('button',{name:'Check answers'});
        const reference = page.getByRole('heading',{name:'Reference solution'});
        await check.click();
        await page.getByText('Please answer this question.').first().waitFor();
        assert.equal(await reference.count(),0);
        await layout();
        const controls = page.getByRole('textbox',{name:/Answer to question/});
        assert.equal(await controls.count(),10);
        for (const field of await controls.all()) await field.fill('no result');
        await check.click();
        await page.getByText('Score: 0 / 10',{exact:true}).waitFor();
        await reference.waitFor();
        await layout();
        for (const path of ['lessons/py-cleaning-log','lessons/py-peso-text','activities/py-cleaning-exam','lessons/py-decisions']) {
            await visit(path);
            await layout();
        }
        const experiment = page.getByRole('region',{name:'Could one missing wait change the decision?'});
        const rate = experiment.getByRole('status');
        await experiment.getByText('3 ÷ 5 × 100 = 60.0% · Below 75%').waitFor();
        await experiment.getByLabel('Suppose P04 was on time').check();
        assert.match(await rate.innerText(), /66\.7% · Below 75%/);
        await experiment.getByLabel('Target for this experiment').selectOption('60');
        assert.match(await rate.innerText(), /Meets 60%/);
        await experiment.getByLabel('Suppose P04 was late').check();
        assert.match(await rate.innerText(), /50\.0% · Below 60%/);
        await experiment.getByText('Missing wait',{exact:true}).waitFor();
        await layout();
        await page.locator('a[href$="/python/toolkit"]').first().click();
        await page.getByText('Check all 36 cases in Colab or Jupyter', { exact: true }).click();
        const runtimeDownload = page.waitForEvent('download');
        await page.getByRole('link', { name: 'Download the Colab test notebook' }).click();
        const runtimeCheck = await runtimeDownload;
        assert.equal(runtimeCheck.suggestedFilename(), 'SkillPath-Colab-check.ipynb');
        assert.equal(await runtimeCheck.failure(), null);
        await page.locator('input[type=search]').last().fill('interpolate');
        await page.locator('section details:visible').first().waitFor();
        await layout();
        console.log(width, 'Python navigation, comparison, search and layout passed');
        for (const path of ['lessons/first-page','lessons/box-model','lessons/js-arithmetic','lessons/php-money','lessons/api-contract','lessons/desk-panel','activities/level-6-exam','lessons/release-decision','paths/laravel']) {
            await visit(path);
            await layout();
        }
        await page.locator('a[href$="/laravel/toolkit"]').first().click();
        await page.getByText('Release rehearsal and incident review',{exact:true}).click();
        await layout();
        await page.getByRole('link',{name:'Debugging lab',exact:true}).click();
        await page.getByText('A label misses its input',{exact:true}).click();
        await page.getByText('Diagnosis and repair',{exact:true}).filter({visible:true}).first().click();
        await layout();
        await page.getByRole('link',{name:'Reference library',exact:true}).click();
        await page.getByText('Bookmarked only',{exact:true}).waitFor();
        await page.getByLabel('Search this section').fill('desk-resource');
        await page.locator('form:has(input[name=section]) button').click();
        await page.waitForURL(/section=reference.*q=desk-resource/);
        await page.waitForLoadState('domcontentloaded');
        await page.getByText(/1 result\b/).first().waitFor();
        await page.getByText('Connect a resource to Eloquent',{exact:true}).click();
        await layout();
        console.log(width, 'Laravel lessons, practical and workshop passed');
    }
    assert.deepEqual(errors,[]);
} finally {
    await browser?.close();
    server?.kill();
    unlinkSync(file);
}
