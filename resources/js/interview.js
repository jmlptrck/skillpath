function mountInterview() {
    const form = document.querySelector('[data-interview]');
    if (!form || form.dataset.mounted) return;
    form.dataset.mounted = 'yes';
    const timer = form.querySelector('[role=timer]');
    const status = form.querySelector('[role=status]');
    const revision = form.elements.revision;
    let busy = false, dirty = false, finish = false, debounce;
    async function save() {
        if (busy) return;
        busy = true;
        dirty = false;
        const body = new FormData(form);
        body.set('action', finish ? 'finish' : 'save');
        status.textContent = 'Saving…';
        try {
            const response = await fetch(form.getAttribute('action'),{method:'POST',headers:{Accept:'application/json'},body});
            if (!response.ok) throw Error(response.status===409?'Changed in another tab. Copy unsaved work and reload.':'Save failed. Check your connection and try again.');
            const result = await response.json();
            if (!form.isConnected) return;
            if (result.ended) { location.reload(); return; }
            revision.value = result.revision;
            status.textContent = 'Saved';
            busy = false;
            if (dirty || finish) save();
        } catch (error) {
            status.textContent = error.message;
            busy = finish = form.inert = false;
        }
    }
    form.oninput = () => {
        dirty = true;
        status.textContent = 'Unsaved';
        clearTimeout(debounce);
        debounce = setTimeout(save,500);
    };
    form.onsubmit = e => {
        e.preventDefault();
        if (e.submitter?.value === 'finish') {
            if (!confirm('Submit and lock your interview answers?')) return;
            finish = form.inert = true;
        }
        clearTimeout(debounce);
        save();
    };
    if (form.dataset.seconds !== '') {
        const end = Date.now()+Number(form.dataset.seconds)*1000;
        function tick() {
            if (!form.isConnected) return;
            const n = Math.ceil((end-Date.now())/1000);
            if (n <= 0) { location.reload(); return; }
            timer.textContent = Math.floor(n/60)+':'+String(n%60).padStart(2,'0');
            setTimeout(tick,500);
        }
        tick();
    }
}
document.addEventListener('livewire:navigated', mountInterview);
mountInterview();
