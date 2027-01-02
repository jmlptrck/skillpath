import terms from '../diagnostics/glossary.json';

const entries = Object.entries(terms);
function lookup(value) {
    const key = value.trim().toLowerCase().replace(/\(\)$/, '');
    return entries.find(([name]) => name.toLowerCase() === key);
}

function defineSelection() {
    const box = document.querySelector('[data-definition]');
    if (!box) return;
    const selection = window.getSelection();
    if (!selection?.anchorNode?.parentElement?.closest('.reader') || selection.isCollapsed) return;
    const entry = lookup(selection.toString());
    if (!entry) return;
    box.querySelector('span').textContent = entry.join(' · ');
    box.hidden = false;
}

document.addEventListener('pointerup', defineSelection);
document.addEventListener('keyup', defineSelection);
document.addEventListener('input', e => {
    if (!e.target.matches('[data-lookup]')) return;
    const key = e.target.value.trim().toLowerCase();
    const matches = entries.filter(([name]) => name.toLowerCase().includes(key));
    const list = e.target.closest('details').querySelector('dl');
    list.replaceChildren();
    for (const [name, definition] of matches) {
        const term = document.createElement('dt');
        term.className = 'font-bold mt-3';
        term.textContent = name;
        const meaning = document.createElement('dd');
        meaning.textContent = definition;
        list.append(term,meaning);
    }
    if (!matches.length) list.textContent = 'No local definition found. Try a shorter term.';
});
