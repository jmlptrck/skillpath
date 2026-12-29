import { execFileSync, spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { once } from 'node:events';
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

const read = file => readFileSync('resources/courses/laravel/' + file, 'utf8');
const root = mkdtempSync(join(tmpdir(), 'skillpath-php-'));
const save = code => writeFileSync(join(root, 'lesson.php'), code);
const url = 'http://127.0.0.1:8081/';
const browser = await chromium.launch({channel: process.env.CHROME_CHANNEL || 'chrome'});
const server = spawn('php', ['-d', 'opcache.enable_cli=0', '-S', '127.0.0.1:8081'], { cwd:root, windowsHide:true, stdio:'ignore' });
try {
    const page = await browser.newPage();
    await page.route('**/*', route => route.continue());
    writeFileSync(join(root, 'form.html'), read('setups/form.html'));
    const check = (code, label) => {
        save(code);
        const output = execFileSync('php', ['-d', 'display_errors=1', '-d', 'error_reporting=-1', 'lesson.php'], {
            cwd:root, encoding:'utf8', timeout:3000, windowsHide:true
        });
        assert.doesNotMatch(output, /Warning:|Parse error:|Fatal error:|Deprecated:|Notice:/, label);
        return output.trimEnd().replaceAll('\r\n', '\n');
    };
    const visit = async (suffix, expected) => {
        const response = await page.goto(url + 'lesson.php' + suffix);
        assert.equal(response.status(), 200);
        assert.equal(await response.text(), expected);
    };
    const course = JSON.parse(read('course.json'));
    const modules = course.modules.filter(entry => ['php-fundamentals', 'php-objects', 'sql-data'].includes(entry.slug));
    let examples = 0;
    let solutions = 0;
    for (const slug of modules.flatMap(entry => entry.lessons)) {
        const lesson = JSON.parse(read('lessons/' + slug + '.json'));
        assert.equal(lesson.language, 'php');
        for (const [i, example] of lesson.examples.entries()) {
            const output = check(example.code, slug);
            const expected = example.log.join('\n');
            if (lesson.web) {
                assert.equal(server.exitCode, null, 'Check port 8081');
                await visit(example.query, expected);
                await page.goto(url + 'form.html');
                if (slug === 'php-validation' && i === 0) await page.locator('input[name=qty]').fill('0');
                const [response] = await Promise.all([
                    page.waitForResponse(res => res.request().isNavigationRequest()),
                    page.getByRole('button').click(),
                ]);
                assert.equal(await response.text(), expected);
                if (i && slug === 'php-validation') {
                    await visit('?qty[]=5', 'Invalid type');
                    for (const value of ['0', '1.5', '6', '']) await visit('?qty=' + value, 'Choose 1 to 5');
                    await visit('?qty=5', 'Total ₱62.50');
                }
                if (i && slug === 'php-output') {
                    await visit('?name=%3Cem%3ESale%3C%2Fem%3E', '<p>Hello &lt;em&gt;Sale&lt;/em&gt;</p>');
                    assert.equal(await page.locator('em').count(), 0);
                    assert.equal(await page.locator('p').innerText(), 'Hello <em>Sale</em>');
                }
            } else {
                assert.equal(output, expected, slug + ' example ' + (i + 1));
            }
            examples++;
        }
        for (const [key, task] of Object.entries(lesson.tasks)) {
            const output = check(task.solution, slug + ' ' + key);
            if (lesson.flow) {
                assert.equal(output, task.expected, slug + ' ' + key);
                if (key === 'debug') assert.notEqual(check(task.starter, slug), output, slug);
            }
            solutions++;
        }
        for (const item of lesson.questions.filter(item => item.source)) {
            assert.equal(check(item.source, item.id), item.answer, item.id);
        }
    }
    console.log(examples + ' PHP outputs verified, ' + solutions + ' reference solutions ran without PHP errors');
} finally {
    if (server.exitCode === null) {
        const stopped = once(server, 'exit');
        server.kill();
        await stopped;
    }
    await browser.close();
    rmSync(root, {recursive:true, force:true, maxRetries:3});
}
