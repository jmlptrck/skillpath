// Notebook output is untrusted evidence. Ignore HTML, scripts, widgets and SVG.
const advice = {
    SyntaxError:'Check the indicated statement and the previous line for unmatched brackets, quotes or a missing colon.',
    IndentationError:'Use consistent indentation inside loops, functions and conditions. Align lines belonging to the same block.',
    NameError:'The name was not available. Check spelling and run the defining cell before using the variable.',
    TypeError:'Inspect the types of the operands. Convert numeric text before doing arithmetic.',
    ValueError:'Inspect the value and expected format. Check invalid entries before converting.',
    KeyError:'Print df.columns.tolist() and compare the exact label, including spaces.',
    IndexError:'Check the sequence length. The first position is zero.',
    FileNotFoundError:'Confirm the working directory and put the original CSV beside the notebook.',
    ModuleNotFoundError:'Install the required package in the same environment as your notebook kernel.',
    AttributeError:'Inspect the object type and verify the method name.',
    ZeroDivisionError:'Inspect the denominator. Report undefined ratios separately.',
};
function text(value) {
    return (Array.isArray(value)?value.join(''):String(value??'')).replace(/\x1b\[[0-9;]*m/g,'');
}

function sourceLine(cell, trace) {
    // Use only a reported notebook location. A library frame can name a different file.
    const location=trace.match(/(?:Cell In\[\d+\]|File ["']?<(?:ipython-input-[^>]+|string)>["']?), line (\d+)/);
    if(!location || !cell.source) return '';
    const line=Number(location[1]);
    const source=text(cell.source).split(/\r?\n/)[line-1];
    return source===undefined?'':'Line '+line+' · '+source.slice(0,300)+'\n';
}

export function previewNotebook(doc, charts) {
    charts.replaceChildren();
    if(doc?.nbformat!==4 || !Array.isArray(doc.cells) || doc.cells.length>250) throw new Error('Use a saved Jupyter v4 notebook with at most 250 cells.');
    let log='';
    const images=[];
    for(const [index,cell] of doc.cells.entries()){
        if(cell?.cell_type!=='code'||!Array.isArray(cell.outputs))continue;
        for(const output of cell.outputs){
            if(!output || typeof output!=='object') throw new Error('Invalid output in cell '+(index+1)+'. Save a fresh notebook with outputs.');
            if(output.output_type==='error'){
                const trace=text(Array.isArray(output.traceback)?output.traceback.join('\n'):output.traceback);
                const tip=Object.hasOwn(advice,output.ename)?advice[output.ename]:'Inspect the last traceback line and reproduce with one small input.';
                log+='\nCell '+(index+1)+' · '+text(output.ename)+' — '+text(output.evalue)+'\n'+
                    sourceLine(cell,trace)+tip+'\n'+trace.slice(-3000)+'\n';
            }else{
                log+=text(output.text??output.data?.['text/plain'])+'\n';
            }
            const png=text(output.data?.['image/png']).replace(/\s/g,'');
            if(images.length<4 && png.length>=32 && png.length<1400000 && png.startsWith('iVBORw0KGgo') && /^[A-Za-z0-9+/]{32}[A-Za-z0-9+/]*={0,2}$/.test(png)){
                const bytes=Uint8Array.from(atob(png.slice(0,32)),c=>c.charCodeAt(0));
                const header=new DataView(bytes.buffer);
                if(header.getUint32(8)===13 && header.getUint32(12)===0x49484452 &&
                   [16,20].every(offset=>header.getUint32(offset)>0 && header.getUint32(offset)<=3000)){
                    const image=new Image();
                    image.alt='Uploaded PNG from cell '+(index+1);
                    image.src='data:image/png;base64,'+png;
                    image.className='max-w-full';
                    images.push(image);
                }
            }
            if(log.length>16000) throw new Error('Console output exceeds 16,000 characters. Print a smaller sample.');
        }
    }
    if(images.length) charts.append(...images);
    else charts.textContent='No supported PNG output in this notebook.';
    return log.trim()||'No text output. Save the executed notebook with outputs included.';
}

export function csv(rows,fields) {
    const quote=value=>{
        let s=String(value??'');
        if(/^\s*[=+@-]/.test(s) && !Number.isFinite(Number(s))) s="'"+s;
        return '"'+s.replaceAll('"','""')+'"';
    };
    return [fields,...rows.map(row=>fields.map(key=>row[key]))].map(row=>row.map(quote).join(',')).join('\r\n');
}
