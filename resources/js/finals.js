function mount() {
    const form=document.querySelector('[data-final]');
    if (!form || form.dataset.ready) return;
    form.dataset.ready='1';
    const one=s=>form.querySelector(s);
    const questions=[...form.querySelectorAll('[data-question]')];
    const nav=[...form.querySelectorAll('[data-jump]')];
    const status=one('[data-save]');
    let revision=Number(form.dataset.revision), current=0, dirty=false, busy=false, timer, finishing=false;
    function snapshot() {
        const answers={}, flags=[];
        questions.forEach((el,i)=>{
            const answer=el.querySelector('textarea,input[type=radio]:checked')?.value?.trim();
            if (answer) answers[i]=answer;
            const flag=el.querySelector('[type=checkbox]').checked;
            if(flag) flags.push(i);
            nav[i].textContent=String(i+1)+(flag?'⚑':answer?'✓':'');
            nav[i].setAttribute('aria-current',String(i===current));
            nav[i].classList.toggle('font-extrabold',i===current);
            nav[i].classList.toggle('ring-2',i===current);
        });
        one('[data-left]').textContent=(50-Object.keys(answers).length)+' unanswered';
        return {answers,flags};
    }
    function jump(i) {
        current=Math.max(0,Math.min(49,i));
        questions.forEach((el,n)=>el.hidden=n!==current);
        one('[data-prev]').disabled=current===0;
        one('[data-next]').disabled=current===49;
        snapshot();
    }
    async function save() {
        if(busy) return;
        busy=true;
        const finish=finishing;
        dirty=false;
        status.textContent='Saving…';
        try {
            const result=await fetch(form.action,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':one('[name=_token]').value},
                body:JSON.stringify({...snapshot(),revision,finish,confirmed:finish})});
            if(!result.ok) throw Error(result.status===409?'Attempt changed. Reload before continuing.':'Save failed. Check your connection and retry.');
            const data=await result.json();
            if(data.done){dirty=false; busy=false; location.reload(); return;}
            revision=data.revision;
            status.textContent='Saved';
            busy=false;
            if(dirty||finishing) save();
        } catch(e) {
            dirty=true;
            busy=finishing=false;
            form.inert=false;
            status.textContent=e.message;
        }
    }
    nav.forEach((b,i)=>b.onclick=()=>jump(i));
    one('[data-prev]').onclick=()=>jump(current-1);
    one('[data-next]').onclick=()=>jump(current+1);
    form.oninput=()=>{dirty=true;snapshot();status.textContent='Unsaved';clearTimeout(timer);timer=setTimeout(save,400);};
    form.onsubmit=e=>{
        e.preventDefault();
        if(confirm(one('[data-left]').textContent+'. Submit and lock this attempt?')){
            clearTimeout(timer);form.inert=true;finishing=true;save();
        }
    };
    window.addEventListener('beforeunload',e=>{if(dirty||busy){e.preventDefault();e.returnValue='';}});
    jump(0);
    if(form.dataset.seconds!==''){
        const end=Date.now()+Number(form.dataset.seconds)*1000;
        const tick=()=>{
            const left=Math.ceil((end-Date.now())/1000);
            if(left<=0){clearInterval(clock);clearTimeout(timer);busy=dirty=false;location.reload();return;}
            one('[data-clock]').textContent=Math.floor(left/60)+':'+String(left%60).padStart(2,'0');
        };
        const clock=setInterval(tick,500);tick();
    }
}
mount();
document.addEventListener('livewire:navigated',mount);
