import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync, rmSync, renameSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium } from 'playwright-core';
import { compile } from 'tailwindcss';

const read = path => readFileSync(path, 'utf8');
const examples = slug => JSON.parse(read('resources/courses/laravel/lessons/' + slug + '.json')).examples.map(e => e.code);
const folder = mkdtempSync(join(tmpdir(), 'skillpath-examples-'));
const save = (file, code) => writeFileSync(join(folder, file), code);
const url = 'http://127.0.0.1:8081/';
const php = examples('local-server');
assert.deepEqual(php, ['php -v', 'php -S 127.0.0.1:8081']);
assert.match(execFileSync('php', ['-v'], { encoding: 'utf8' }), /PHP \d+/);
const server = spawn('php', ['-S', '127.0.0.1:8081'], { cwd: folder, windowsHide: true, stdio: 'ignore' });
let browser;
try {
    save('index.html', examples('page-parts')[1]);
    save('clinic.html', '<h1>Clinic</h1>');
    mkdirSync(join(folder, 'pages'));
    const image = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aX8AAAAASUVORK5CYII=', 'base64');
    save('logo.png', image);
    save('rice.png', image);
    browser = await chromium.launch({ channel: process.env.CHROME_CHANNEL || 'chrome' });
    assert.equal(server.exitCode, null, 'Check that port 8081 is available');
    const page = await browser.newPage();
    await page.route('**/*', route => route.continue());
    page.setDefaultTimeout(3000);
    const visit = () => page.goto(url + 'index.html');
    assert.equal((await visit()).status(), 200);
    assert.equal(await page.title(), 'Fees');
    const compiler = await compile(read('node_modules/tailwindcss/index.css'));
    const markup = ['tw-utilities', 'tw-responsive'].flatMap(examples).join(' ');
    const utilities = Array.from(markup.matchAll(/class="([^"]+)"/g)).flatMap(match => match[1].split(' '));
    save('output.css', compiler.build(utilities));
    const css = (selector, property) => page.locator(selector).first().evaluate((node, prop) => getComputedStyle(node)[prop], property);
    const width = pixels => page.setViewportSize({ width: pixels, height: 750 });
    let count = 2;
    async function check(slug, run) {
        for (const [i, code] of examples(slug).entries()) {
            const style = slug.startsWith('tw-') ? '<link rel="stylesheet" href="output.css">' : '';
            save('index.html', code.startsWith('<!doctype') ? code : '<!doctype html><meta charset="utf-8">' + style + code);
            await width(1000);
            if (['http-status', 'page-assets'].includes(slug)) {
                renameSync(join(folder, 'index.html'), join(folder, 'lab.html'));
                await page.goto(url + 'lab.html');
            } else {
                await visit();
            }
            try {
                await run(i, selector => page.locator(selector));
            } catch (error) {
                throw new Error(slug + ', example ' + (i + 1), { cause: error });
            }
            count++;
        }
    }
    await check('first-page', async (i, el) => {
        assert.equal(await el('h1').innerText(), i ? 'Barangay Malaya' : 'Health day');
        assert.equal(await el('p').count(), i);
    });
    await check('page-parts', async (i, el) => {
        assert.equal(await page.title(), i ? 'Fees' : 'Grade 6');
        assert.equal(await el('body').innerText(), i ? 'Uniform\n\n₱350' : 'Enrolment');
    });
    await check('url-parts', async (i, el) => {
        await el('a').click();
        await page.waitForURL(url + 'index.html?room=2' + (i ? '#map' : ''));
        if (i) assert.equal(await el(':target').innerText(), 'Room guide');
    });
    const [home, fees] = examples('file-paths');
    save('index.html', home);
    save('pages/fees.html', fees);
    await visit();
    for (const target of ['pages/fees.html', 'index.html']) {
        await page.locator('a').click();
        await page.waitForURL(url + target);
        count++;
    }
    for (const slug of ['http-messages', 'http-status', 'query-form']) {
        await check(slug, async (i, el) => {
            const [response] = await Promise.all([page.waitForResponse(r => r.request().isNavigationRequest()), el('a,button').click()]);
            assert.equal(response.request().method(), 'GET');
            assert.equal(response.status(), slug === 'http-status' && i ? 404 : 200, response.url());
            if (slug === 'query-form') assert.equal(new URL(response.url()).search, i ? '?item=red+pen' : '?item=pen');
            if (slug === 'http-messages') assert.equal(new URL(response.url()).search, i ? '?desk=B' : '?desk=A');
        });
    }
    await check('document-tree', async (i, el) => assert.equal(await el('div > p').count(), i + 1));
    await check('page-assets', async (i, el) => assert.equal(await el('img').evaluate(img => img.naturalWidth), 1 - i));
    await check('heading-outline', async (i, el) => assert.equal(await el('h1,h2,h3').count(), i ? 4 : 2));
    await check('inline-meaning', async (i, el) => {
        assert.equal(await el(i ? 'em' : 'strong').innerText(), i ? 'your' : 'Friday');
        if (i) assert.equal(await el('p').last().innerText(), 'Age < 18');
    });
    await check('ordered-lists', async (i, el) => assert.equal(await el(i ? 'ol[start="3"] > li' : 'ul > li').count(), 2));
    await check('landmarks', async (i, el) => assert.equal(await el(i ? 'main#content #dates' : 'main h1').innerText(), i ? 'Dates' : 'Admissions'));
    await check('image-context', async (i, el) => {
        assert.equal(await el(i ? 'a img' : 'figure img').evaluate(img => img.naturalWidth), 1);
        assert.equal(await el('img').getAttribute('alt'), i ? 'Return to product list' : 'Red rice in a clear pouch');
    });
    await check('data-tables', async (i, el) => {
        assert.equal(await el('th[scope="col"]').count(), 2);
        assert.equal(await el('td').last().innerText(), i ? '15' : '₱85');
    });
    await check('field-labels', async (i, el) => {
        await el('label').click();
        assert.equal(await el(':focus').getAttribute('name'), i ? 'email' : 'full_name');
    });
    const form = () => page.locator('form').evaluate(element => Object.fromEntries(new FormData(element)));
    await check('form-choices', async (i, el) => {
        await el('input').first().check();
        await el('input').last().check();
        assert.deepEqual(await form(), i ? { art: 'yes', music: 'yes' } : { shift: 'pm' });
    });
    await check('select-text', async (i, el) => {
        if (!i) await el('select').selectOption('cert');
        assert.deepEqual(await form(), i ? { notes: 'Morning visit' } : { service: 'cert' });
    });
    await check('native-validation', async (i, el) => {
        for (const value of ['', '0', '2', '3', '5', '8', '9']) {
            await el('input').fill(value);
            assert.equal(await el('input').evaluate(node => node.checkValidity()), (i ? ['2','8'] : ['2','3','5']).includes(value));
        }
    });
    await check('css-rule', async i => {
        assert.equal(await css('p', 'color'), 'rgb(0, 0, 128)');
        if (i) assert.equal(await css('p', 'backgroundColor'), 'rgb(255, 255, 240)');
    });
    await check('class-selectors', async i => {
        assert.equal(await css('.low', 'color'), 'rgb(128, 0, 0)');
        assert.equal(await css(i ? 'h2' : 'p:last-child', i ? 'backgroundColor' : 'color'), i ? 'rgb(255, 255, 240)' : 'rgb(0, 0, 0)');
    });
    await check('css-cascade', async i => assert.equal(await css('p', 'color'), i ? 'rgb(128, 0, 0)' : 'rgb(0, 128, 0)'));
    await check('box-model', async (i, el) => assert.equal((await el('.card').boundingBox()).width, i ? 200 : 224));
    await check('responsive-width', async (i, el) => {
        assert.equal(Math.round((await el('main').boundingBox()).width), i ? 400 : 886);
        await width(320);
        assert.equal(Math.round((await el('main').boundingBox()).width), 274);
    });
    await check('flex-layout', async i => {
        assert.equal(await css('nav', 'gap'), '12px');
        assert.equal(await css('nav', 'flexWrap'), i ? 'wrap' : 'nowrap');
    });
    const columns = async selector => (await css(selector, 'gridTemplateColumns')).split(' ').length;
    await check('grid-layout', async (i, el) => {
        assert.equal(await columns('main'), 2);
        if (i) assert.equal((await el('h2').boundingBox()).width, (await el('main').boundingBox()).width);
    });
    await check('media-rules', async i => {
        for (const wide of [false, true]) {
            await width((i ? 700 : 600) - Number(!wide));
            if (i) assert.equal(await css('p', 'paddingTop'), wide ? '24px' : '8px');
            else assert.equal(await columns('main'), wide ? 2 : 1);
        }
    });
    await check('tw-utilities', async i => {
        assert.equal(await css(i ? 'div' : 'section', 'paddingTop'), '16px');
        assert.equal(await css(i ? 'p' : 'h2', 'fontWeight'), '700');
    });
    await check('tw-responsive', async (i, el) => {
        for (const size of [767, 768]) {
            await width(size);
            assert.equal(await columns(i ? 'nav' : 'main'), size === 767 ? 1 : 2);
        }
        if (i) {
            await el('a').first().hover();
            assert.equal(await css('a', 'textDecorationLine'), 'underline');
            await page.keyboard.press('Tab');
            assert.equal(await css('a:focus-visible', 'outlineWidth'), '2px');
        }
    });
    assert.equal(count, 60);
    console.log(count + ' foundation examples passed');
} finally {
    await browser?.close();
    if (server.exitCode === null) {
        server.kill();
        await delay(150);
    }
    rmSync(folder, { recursive: true, force: true, maxRetries: 3 });
}
