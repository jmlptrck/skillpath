import hljs from 'highlight.js/lib/core';
import xml from 'highlight.js/lib/languages/xml';
import css from 'highlight.js/lib/languages/css';
import php from 'highlight.js/lib/languages/php';
import python from 'highlight.js/lib/languages/python';
import powershell from 'highlight.js/lib/languages/powershell';
import javascript from 'highlight.js/lib/languages/javascript';
import 'highlight.js/styles/atom-one-dark.css';

for (const [name, language] of Object.entries({ xml, css, php, python, powershell, javascript })) hljs.registerLanguage(name, language);

let stopStudy;

function startStudy() {
    const panel = document.querySelector('[data-study]');
    if (!panel || stopStudy) return;

    const timer = panel.querySelector('[data-timer]');
    const reading = panel.querySelector('[data-reading]');
    const label = panel.querySelector('[data-position-label]');
    const abort = new AbortController();
    const listen = (target, event, handler) => target.addEventListener(event, handler, { signal: abort.signal, passive: true });
    const focused = () => !document.hidden && document.hasFocus();
    const idleLimit = 60000;
    let lastInput = performance.now();
    let lastSent = lastInput;
    let studying = focused();
    let position = Number(panel.dataset.position);
    let scrollTimeout;

    function updatePosition() {
        const height = document.documentElement.scrollHeight - window.innerHeight;
        position = height > 0 ? Math.min(100, Math.max(0, Math.round(100 * window.scrollY / height))) : 0;
        reading.style.width = position + '%';
        label.textContent = 'Reading position: ' + position + '%';
    }

    async function send(seconds) {
        const data = { seconds };
        if (panel.dataset.practice) data.practice = Number(panel.dataset.practice);
        if (panel.dataset.visit) data.visit = Number(panel.dataset.visit);
        if (panel.dataset.lesson) {
            data.lesson = Number(panel.dataset.lesson);
            data.position = position;
        }
        try {
            const response = await fetch(panel.dataset.study, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': panel.dataset.token },
                keepalive: true,
                body: JSON.stringify(data),
            });
            if (!response.ok) throw new Error();
            timer.textContent = studying ? 'Tracking active study' : 'Study timer paused';
        } catch {
            timer.textContent = 'Study time not saved. Check your connection or reload.';
        }
    }

    function flush() {
        if (!studying) return;
        const now = performance.now();
        const end = Math.min(now, lastInput + idleLimit);
        const seconds = Math.max(0, Math.floor((end - lastSent) / 1000));
        lastSent += seconds * 1000;
        studying = focused() && now - lastInput < idleLimit;
        send(Math.min(seconds, 15));
    }

    function resume() {
        if (!focused()) return;
        const now = performance.now();
        if (now - lastInput >= idleLimit) flush();
        if (!studying) {
            lastSent = now;
            studying = true;
            send(0);
        }
        lastInput = now;
    }

    if (reading) {
        for (const block of document.querySelectorAll('.lesson-body pre, .reader [data-assistant] pre:has(code)')) {
            block.querySelector('button')?.remove();
            const code = block.querySelector('code');
            if (!code) continue;
            const source = code.textContent.trimEnd();
            const language = code.className.match(/language-([\w-]+)/)?.[1];
            if (language && hljs.getLanguage(language)) {
                code.innerHTML = source.split('\n').map((line, index) =>
                    '<span class="code-line" data-number="' + (index + 1) + '">' +
                    hljs.highlight(line, {language}).value + '</span>'
                ).join('\n');
            }
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'mb-3 block cursor-pointer rounded-md bg-white/10 px-3 py-1 font-sans text-xs font-semibold hover:bg-white/20';
            button.textContent = 'Copy code';
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(source);
                    button.textContent = 'Copied';
                } catch {
                    const range = document.createRange();
                    range.selectNodeContents(code);
                    window.getSelection().removeAllRanges();
                    window.getSelection().addRange(range);
                    button.textContent = 'Selected · copy manually';
                }
                setTimeout(() => button.textContent = 'Copy code', 2500);
            });
            block.prepend(button);
        }
        if (location.hash) {
            const target = document.getElementById(location.hash.slice(1));
            if (target) {
                if (target.matches('details')) target.open = true;
                requestAnimationFrame(() => target.scrollIntoView());
            }
        } else if (position > 0 && position < 100) {
            document.fonts.ready.then(() => requestAnimationFrame(() => {
                if (panel.isConnected) window.scrollTo(0, (document.documentElement.scrollHeight - innerHeight) * position / 100);
            }));
        }
        listen(window, 'scroll', () => {
            updatePosition();
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(flush, 900);
        });
    }

    for (const event of ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchmove']) listen(window, event, resume);
    listen(window, 'blur', flush);
    listen(window, 'focus', resume);
    listen(document, 'visibilitychange', () => focused() ? resume() : flush());
    listen(window, 'pagehide', flush);
    const interval = setInterval(flush, 10000);
    if (studying) send(0);
    stopStudy = () => {
        clearInterval(interval);
        clearTimeout(scrollTimeout);
        abort.abort();
        flush();
        stopStudy = null;
    };
}

document.addEventListener('livewire:navigating', () => stopStudy?.());
document.addEventListener('livewire:navigated', startStudy);
startStudy();

function syncSidebar() {
    const toggle = document.querySelector('[data-collapse-nav]');
    if (!toggle) return;
    const collapsed = localStorage.getItem('study-sidebar') === 'collapsed';
    document.body.classList.toggle('nav-hidden',collapsed);
    toggle.setAttribute('aria-expanded', String(!collapsed));
    toggle.onclick = () => {
        localStorage.setItem('study-sidebar', collapsed ? 'open' : 'collapsed');
        syncSidebar();
    };
}
document.addEventListener('livewire:navigated',syncSidebar);
syncSidebar();
document.addEventListener('keydown', e => {
    if (!e.altKey || !e.shiftKey || e.ctrlKey || e.metaKey || e.repeat || e.target.closest('input,textarea,select,[contenteditable]')) return;
    const nav = document.querySelector('[data-lesson-navigation]');
    const link = e.key === 'ArrowLeft' ? nav?.querySelector('a:not(.ml-auto)') : e.key === 'ArrowRight' ? nav?.querySelector('a.ml-auto') : null;
    if (link) { e.preventDefault(); link.click(); }
});
