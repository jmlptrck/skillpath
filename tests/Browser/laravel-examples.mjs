// Local verification of reviewed curriculum files. Never load work submitted by users.
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {mkdtempSync, readFileSync, rmSync, writeFileSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join, resolve} from 'node:path';

const root = resolve('resources/courses/laravel');
const read = name => JSON.parse(readFileSync(join(root, name+'.json'), 'utf8'));
const env = {...process.env, SKILLPATH_PRACTICE: join(root, 'setups/practice.php')};
let total = 0;
const run = code => {
    const cwd = mkdtempSync(join(tmpdir(), 'skillpath-example-'));
    try {
        writeFileSync(join(cwd,'lesson.php'), code);
        const out = execFileSync('php', ['-d', 'display_errors=1', '-d', 'error_reporting=-1', 'lesson.php'],
            {cwd, env, windowsHide:true, encoding:'utf8', timeout:45000});
        total++;
        return out.trimEnd().replaceAll('\r\n','\n');
    } catch (error) {
        throw new Error([error.message.slice(0,150), code, error.stdout, error.stderr].join('\n').slice(0,1800));
    } finally {
        rmSync(cwd, {recursive:true, force:true, maxRetries:3});
    }
};
for (const mod of read('course').modules.filter(m => m.number >= 9)) {
    if (process.argv[2] && mod.number !== Number(process.argv[2])) continue;
    if (mod.number === 16) {
        env.SKILLPATH_FILAMENT_AUTOLOAD = process.env.SKILLPATH_FILAMENT_AUTOLOAD || resolve('storage/app/filament-check/vendor/autoload.php');
        assert.equal(run(readFileSync(join(root,'setups/receiving.php'),'utf8')), 'ops /stock qty 1–50 sku approve 2');
    } else delete env.SKILLPATH_FILAMENT_AUTOLOAD;
    for (const slug of mod.lessons) {
        const lesson = read('lessons/'+slug);
        if (lesson.language !== 'php') continue;
        for (const example of lesson.examples) assert.equal(run(example.code), example.output, slug);
        const verified = new Map();
        for (const [key, task] of Object.entries(lesson.tasks)) {
            const value = run(task.solution);
            assert.equal(value, task.expected, slug+' '+key);
            verified.set(task.solution, value);
            if (key === 'debug') assert.notEqual(run(task.starter), value, slug);
        }
        for (const item of lesson.questions.filter(q => q.source)) {
            assert.equal(verified.get(item.source) ?? run(item.source), item.answer, item.id);
        }
        console.log(slug, 'passed');
    }
}
assert.ok(total > 0);
console.log(total, 'framework sample executions passed');
