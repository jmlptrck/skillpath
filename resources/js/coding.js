import {zipSync,strToU8} from 'fflate';
import { basicSetup } from 'codemirror';
import { Compartment, EditorState } from '@codemirror/state';
import { EditorView, keymap } from '@codemirror/view';
import { indentWithTab } from '@codemirror/commands';
const languages={
    python:()=>import('@codemirror/lang-python').then(m=>m.python()),
    php:()=>import('@codemirror/lang-php').then(m=>m.php()),
    html:()=>import('@codemirror/lang-html').then(m=>m.html()),
    javascript:()=>import('@codemirror/lang-javascript').then(m=>m.javascript()),
};
import { oneDark } from '@codemirror/theme-one-dark';
import './coding.css';
import {csv,previewNotebook} from './notebook-output';

function download(name, text) {
    const url = URL.createObjectURL(new Blob([text], {type:'application/octet-stream'}));
    const link = document.createElement('a');
    link.href = url;
    link.download = name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 30000);
}

function notebook(cfg, code) {
    const cells = [{cell_type:'markdown',metadata:{},source:'# '+cfg.title+'\n\n'+cfg.problem+'\n\n'+cfg.expected}];
    for (const source of [cfg.setup,code,cfg.export]) {
        if (source) cells.push({cell_type:'code',execution_count:null,metadata:{},outputs:[],source});
    }
    return JSON.stringify({nbformat:4,nbformat_minor:4,metadata:{kernelspec:{display_name:'Python 3',language:'python',name:'python3'}},cells},null,2);
}

function table(parent, fields, rows, caption) {
    const wrap = document.createElement('div');
    wrap.className = 'my-2 max-w-full overflow-auto';
    wrap.tabIndex = 0;
    const grid = document.createElement('table');
    grid.createCaption().textContent = caption;
    const heading = grid.createTHead().insertRow();
    for (const field of fields) {
        const th = document.createElement('th');
        th.textContent = field;
        heading.append(th);
    }
    const body = grid.createTBody();
    for (const values of rows.slice(0,20)) {
        const row = body.insertRow();
        for (const value of values) row.insertCell().textContent = value ?? 'Missing';
    }
    wrap.append(grid);
    parent.append(wrap);
}

export async function mount(root) {
    if (!root.isConnected || root.dataset.ready) return;
    root.dataset.ready='true';
    const cfg = JSON.parse(root.dataset.config);
    const one = s=>root.querySelector(s);
    const all = s=>root.querySelectorAll(s);
    const on = (s,fn)=>one(s)?.addEventListener('click',fn);
    const status = one('[data-status]');
    const notes = one('[data-notes]');
    const error = one('[data-error]');
    const theme = new Compartment();
    const appearance = ()=>document.documentElement.classList.contains('dark') ? oneDark : [];
    let dirty = false, timer, busy = false, conflict = false, output = '', checkedSource;
    let file=cfg.files?.[0];
    let tree=file?JSON.parse(cfg.source):null;
    const language=await languages[cfg.language]?.()??[];
    if(!root.isConnected)return;
    const editorExtensions=[basicSetup,language,theme.of(appearance()),keymap.of([indentWithTab]),
            EditorState.readOnly.of(cfg.closed),EditorView.editable.of(!cfg.closed),
            EditorView.contentAttributes.of({'aria-label':'Code editor','spellcheck':'false'}),
            EditorView.updateListener.of(update=>{ if(update.docChanged) change(); })];
    const view=new EditorView({parent:one('[data-editor]'),doc:file?tree[file]:cfg.source,extensions:editorExtensions});
    const activeCode=()=>view.state.doc.toString();
    const source=()=>{
        if(!file) return activeCode();
        tree[file]=activeCode();
        return JSON.stringify(tree);
    };
    const states=new Map();
    function selectFile(name) {
        source();
        states.set(file,view.state);
        file=name;
        view.setState(states.get(file)??EditorState.create({doc:tree[file],extensions:editorExtensions}));
        all('[data-tree]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.tree===file));
        if(mobile.matches)panel('editor');
    }
    all('[data-tree]').forEach(b=>{
        b.setAttribute('aria-pressed',b.dataset.tree===file);
        b.onclick=()=>selectFile(b.dataset.tree);
    });
    all('[data-bundle]').forEach(b=>b.onclick=()=>{
        const contents=JSON.parse(b.dataset.bundle==='starter'?cfg.starter:source());
        download('students-'+b.dataset.bundle+'.zip',zipSync(Object.fromEntries(cfg.files.map(f=>[f,strToU8(contents[f])]))));
    });
    const observer=new MutationObserver(()=>view.dispatch({effects:theme.reconfigure(appearance())}));
    observer.observe(document.documentElement,{attributes:true,attributeFilter:['class']});
    const mobile=window.matchMedia('(max-width: 800px)');
    function panel(id) {
        root.dataset.active=id;
        all('[data-tab]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.tab===id));
        view.requestMeasure();
    }
    function tab(id) {
        all('[data-result]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.result===id));
        all('[data-pane]').forEach(p=>p.hidden=p.dataset.pane!==id);
    }
    all('[data-tab]').forEach(b=>b.onclick=()=>panel(b.dataset.tab));
    all('[data-result]').forEach(b=>b.onclick=()=>tab(b.dataset.result));
    panel(cfg.closed?'results':'editor');
    tab(cfg.closed?'Checks':'Output');
    function hints(items) {
        one('[data-hints]').replaceChildren(...items.map(h=>Object.assign(document.createElement('li'),{textContent:h})));
        const b=one('[data-act=hint]');
        if(b){ b.hidden=items.length>=cfg.available; b.textContent='Reveal hint '+(items.length+1); }
    }
    hints(cfg.hints);
    if(cfg.raw) {
        const [head,...rows]=cfg.raw.trim().split('\n').map(line=>line.split(',').map(v=>v.replace(/^"|"$/g,'')||null));
        table(one('[data-raw]'),head,rows,'All '+rows.length+' input rows');
    }
    function showOutput(text) {
        const data=JSON.parse(text);
        one('[data-console]').textContent=JSON.stringify(data,null,2);
        const pane=one('[data-pane=DataFrame]');
        pane.replaceChildren();
        for(const name of ['clean','review','totals']){
            const rows=data[name];
            if(!Array.isArray(rows)||!rows.length) continue;
            if(rows.length>100 || !rows.every(r=>r && typeof r==='object' && !Array.isArray(r) && Object.keys(r).length<=30 && Object.values(r).every(v=>v===null || ['string','number','boolean'].includes(typeof v)))) throw new Error('Invalid table. Limit previews to 100 rows and 30 fields.');
            const fields=Object.keys(rows[0]);
            const link=Object.assign(document.createElement('button'),{className:'text-link',textContent:'Download '+name+'.csv'});
            link.onclick=()=>download(name+'.csv',csv(rows,fields));
            pane.append(link);
            table(pane,fields,rows.map(row=>fields.map(k=>row[k])),name+' · '+rows.length+' rows · first '+Math.min(20,rows.length)+' shown');
        }
    }
    function showChecks(checks, points, final = null){
        const pane=one('[data-pane=Checks]');
        pane.replaceChildren();
        if(points!=null) pane.append(Object.assign(document.createElement('p'),{className:'mb-3 font-semibold',textContent:points+' of 60 automatic points · '+(final===null?'40 awaiting review (20 code, 20 interpretation). No final grade.':(final-points)+' of 40 manual points · Final '+final+'/100')}));
        for(const check of checks) {
            const p=document.createElement('p');
            p.className=check.ok?'mb-2 text-emerald-800 dark:text-emerald-300':'mb-2';
            p.textContent=(check.ok?'✓ ':'Review · ')+check.label+(check.ok?'':' — '+check.detail);
            pane.append(p);
        }
    }
    if(cfg.previous) {
        output=cfg.previous.output;
        checkedSource=cfg.previous.source;
        if(cfg.files) one('[data-console]').textContent='Self-reported output\n'+output;
        else {showOutput(output); showChecks(cfg.previous.checks,cfg.previous.points,cfg.previous.final);}
    }
    const stale=()=>checkedSource!==undefined && checkedSource!==source();
    function saved(){
        status.textContent=cfg.expired?'Time expired':cfg.closed?'Submitted':stale()?'Saved · result is stale':cfg.revision?'Draft saved':'Ready';
    }
    saved();
    function change(){
        if (cfg.closed || conflict) return;
        dirty=true;
        status.textContent=stale()?'Edited · result is stale':'Unsaved changes';
        clearTimeout(timer);
        timer=setTimeout(()=>send('save'),800);
    }
    notes.oninput=change;
    async function send(action) {
        if (busy || conflict) return;
        clearTimeout(timer);
        error.textContent='';
        if(cfg.files && action==='submit'){
            output=one('[data-terminal]').value;
            if(!output.trim()){error.textContent='Paste your local test report in Results first.';return;}
        }
        if(!cfg.files && ['check','submit'].includes(action) && (!output || stale())){
            error.textContent='Run the current code locally and load a fresh result before checking.';
            return;
        }
        const code=source(), note=notes.value;
        busy=true;
        status.textContent='Saving…';
        all('[data-act]').forEach(b=>b.disabled=true);
        try {
            const response=await fetch(cfg.endpoint,{method:'PUT',headers:{
                'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':one('[name=_token]').value,
            },body:JSON.stringify({action,code_text:code,notes:note,revision:cfg.revision,version:cfg.version,
                output:['check','submit'].includes(action)?output:null})});
            const data=await response.json();
            if(response.status===409) conflict=true;
            if(!response.ok) throw new Error(data.message||'Could not save. Keep a local copy and try again.');
            cfg.revision=data.revision;
            if(data.hints) hints(data.hints);
            if(data.checks) {
                checkedSource=code;
                showChecks(data.checks,data.points);
                tab('Checks');
                if(mobile.matches)panel('results');
            }
            dirty=code!==source() || note!==notes.value;
            if(dirty) change(); else saved();
            if(['submit','retry'].includes(action)) location.reload();
        } catch(e) {
            status.textContent='Request failed';
            error.textContent=e.message;
        } finally {
            busy=false;
            all('[data-act]').forEach(b=>b.disabled=false);
        }
    }
    all('[data-act]').forEach(button=>button.onclick=()=>send(button.dataset.act));
    if (cfg.preview) table(one('[data-pane=DataFrame]'),cfg.fields,cfg.preview,'Source sample · '+cfg.count+' total records');
    const terminal=one('[data-terminal]');
    if(terminal)terminal.oninput=()=>{const report=terminal.value.slice(0,16000);
        let advice='';
        if(/Parse error|syntax error/i.test(report)) advice='Check the indicated line and the statement above it for missing brackets or a semicolon.';
        else if(/class .*not found/i.test(report)) advice='Check the namespace, import and the order of the required files.';
        else if(/no such table/i.test(report)) advice='Check the migration and verify that up() creates the table before the query.';
        else if(/Review:/.test(report)) advice='Find this failed check in verify.php. Compare the expected value with the returned value.';
        one('[data-console]').textContent=report+'\n'+advice;};
    const log=one('[data-log]');
    if(log) log.onchange=async()=>{
        error.textContent='';
        one('[data-pane=Charts]').replaceChildren();
        one('[data-console]').textContent='No notebook preview loaded.';
        try{
            const file=log.files[0];
            if(!file || file.size>4000000)throw new Error('Use a notebook up to 4 MB.');
            const report=previewNotebook(JSON.parse(await file.text()),one('[data-pane=Charts]'));
            one('[data-console]').textContent=report;
            tab('Output');
            if(mobile.matches)panel('results');
        }catch(e){error.textContent=e.message;}
        log.value='';
    };
    const upload=one('[data-upload]');
    if(upload) upload.onchange=async()=>{
        output='';
        error.textContent='';
        checkedSource=undefined;
        one('[data-pane=Checks]').textContent='Load a valid result file before checking.';
        one('[data-pane=DataFrame]').replaceChildren();
        one('[data-console]').textContent='No result loaded.';
        const uploadedSource=source();
        try{
            const file=upload.files[0];
            if(!file || file.size>64000) throw new Error('Choose a result.json up to 64 KB.');
            const text=await file.text();
            if(JSON.parse(text)?.version!==cfg.version) throw new Error('Use the result for this dataset version.');
            showOutput(text);
            output=text;
            checkedSource=uploadedSource;
            one('[data-pane=Checks]').textContent='Select Check Results to compare this file.';
            tab('DataFrame');
            saved();
        }catch(e){
            one('[data-pane=DataFrame]').replaceChildren();
            one('[data-console]').textContent='No result loaded.';
            error.textContent=e.message;
        }
        upload.value='';
    };
    on('[data-file=raw]',()=>download('raw.csv',cfg.raw));
    on('[data-file=script]',()=>file?download(file,activeCode()):download('analysis.'+({python:'py',javascript:'js',html:'html',php:'php',powershell:'ps1'}[cfg.language]||'txt'),[cfg.setup,source(),cfg.export].filter(Boolean).join('\n\n').replace(/^%matplotlib inline$/gm,'')));
    on('[data-file=notebook]',()=>download('analysis.ipynb',notebook(cfg,source())));
    on('[data-reset]',()=>{
        if(confirm('Replace this draft with the starter? Your notes, checks and original data will stay intact.'))
            view.dispatch({changes:{from:0,to:view.state.doc.length,insert:file?JSON.parse(cfg.starter)[file]:cfg.starter}});
    });
    on('[data-copy]',async()=>{
        try{await navigator.clipboard.writeText(activeCode());status.textContent='Copied';}
        catch{error.textContent='Select your code and use Ctrl+C to copy.';}
    });
    one('[data-size]').onchange=e=>{root.style.setProperty('--code-size',e.target.value+'px');view.requestMeasure();};
    on('[data-expand]',e=>{
        e.currentTarget.setAttribute('aria-pressed',root.classList.toggle('expanded'));
        e.currentTarget.textContent=root.classList.contains('expanded')?'Collapse':'Expand';
        view.requestMeasure();
    });
    const grip=one('.studio-grip');
    function width(percent){
        const value=Math.round(Math.max(23,Math.min(55,percent)));
        root.style.setProperty('--brief',value+'%');
        grip.setAttribute('aria-valuenow',value);
    }
    grip.onkeydown=e=>{
        if(['ArrowLeft','ArrowRight'].includes(e.key)) width(Number(grip.getAttribute('aria-valuenow'))+(e.key==='ArrowLeft'?-2:2));
    };
    grip.onpointerdown=e=>grip.setPointerCapture(e.pointerId);
    grip.onpointermove=e=>{
        if(grip.hasPointerCapture(e.pointerId)){
            const rect=grip.parentElement.getBoundingClientRect();
            width(100*(e.clientX-rect.left)/rect.width);
        }
    };
    let ticker;
    if(cfg.seconds!=null) {
        const end=Date.now()+cfg.seconds*1000;
        const tick=()=>{
            const left=Math.max(0,Math.ceil((end-Date.now())/1000));
            one('[data-clock]').textContent=Math.floor(left/60)+':'+String(left%60).padStart(2,'0');
            if(!left){
                clearInterval(ticker);
                clearTimeout(timer);
                conflict=true;
                all('[data-act]').forEach(b=>b.disabled=true);
                error.textContent='Time expired. Download any unsaved work, then reload for the saved draft.';
            }
        };
        ticker=setInterval(tick,500);
        tick();
    }
    root.inert=false;
    root.setAttribute('aria-busy','false');
    const warn=e=>{if(dirty||busy){e.preventDefault();e.returnValue='';}};
    window.addEventListener('beforeunload',warn);
    const leave=e=>{if((dirty||busy)&&!confirm('Leave before the draft has saved?')) e.preventDefault();};
    document.addEventListener('livewire:navigate',leave);
    document.addEventListener('livewire:navigating',()=>{
        clearTimeout(timer);
        window.removeEventListener('beforeunload',warn);
        document.removeEventListener('livewire:navigate',leave);
        root.classList.remove('expanded');
        clearInterval(ticker);
        observer.disconnect();
        view.destroy();
        root.inert=true;
        root.setAttribute('aria-busy','true');
        delete root.dataset.ready;
    },{once:true});
}
