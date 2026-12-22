import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { chromium } from 'playwright-core';

const read = file => readFileSync('resources/courses/laravel/' + file, 'utf8');
const course = JSON.parse(read('course.json'));
const module = course.modules.find(item => item.slug === 'javascript-fundamentals');
const folder = mkdtempSync(join(tmpdir(), 'skillpath-javascript-'));
const html = join(folder, 'index.html');
const browser = await chromium.launch({ channel: process.env.CHROME_CHANNEL || 'chrome' });
try {
    const page = await browser.newPage();
    page.setDefaultTimeout(2500);
    writeFileSync(html, read('setups/javascript.html'));
    const log = [];
    const errors = [];
    page.on('console', event => {
        if (event.type() === 'log') log.push(event.text());
        if (event.type() === 'error') errors.push(event.text());
    });
    page.on('pageerror', error => errors.push(error.message));
    let examples = 0;
    let solutions = 0;
    for (const slug of module.lessons) {
        const unit = JSON.parse(read('lessons/' + slug + '.json'));
        assert.equal(unit.language, 'javascript');
        const run = async code => {
            log.length = errors.length = 0;
            writeFileSync(join(folder, 'app.js'), code);
            await page.goto(pathToFileURL(html).href);
            if (slug === 'js-events') {
                assert.deepEqual(log, []);
                await page.keyboard.press('Tab');
                await page.keyboard.press('Enter');
            }
        };
        for (const [index, example] of unit.examples.entries()) {
            await run(example.code);
            if (slug === 'js-events' && index === 1) {
                await page.locator('#add').click();
                assert.equal(await page.locator('#notice').innerText(), 'Ticket 2');
            }
            if (slug === 'js-document') {
                assert.equal(await page.locator('#notice').innerText(), index ? 'Waiting' : 'Counter open');
            }
            assert.deepEqual(errors, [], slug);
            assert.deepEqual(log, example.log, slug + ' example ' + (index + 1));
            examples++;
        }
        for (const [task, exercise] of Object.entries(unit.tasks)) {
            await run(exercise.solution);
            if (slug === 'js-events' && task === 'challenge') {
                for (let click = 0; click < 3; click++) await page.locator('#add').click();
                assert.equal(await page.locator('#notice').innerText(), 'Full');
            }
            assert.deepEqual(errors, [], slug + ' ' + task);
            solutions++;
        }
    }
    console.log(examples + ' JavaScript outputs verified, ' + solutions + ' reference solutions ran without browser errors');
} finally {
    await browser.close();
    rmSync(folder, { recursive: true, force: true, maxRetries: 3 });
}
