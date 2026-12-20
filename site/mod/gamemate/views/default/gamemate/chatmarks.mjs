import Ajax from 'elgg/Ajax';
const ajax=new Ajax(false);
document.addEventListener('click',async e=>{
    const btn=e.target.closest('.gm-rx button[data-emoji]');
    if(!btn)return;
    const box=btn.closest('.gm-rx');
    if(box.ariaBusy==='true')return;
    box.ariaBusy='true';
    const {scope,mid}=box.dataset;
    const emoji=btn.dataset.emoji;
    try{
        const res=await ajax.action('gamemate/chatmark',{data:{scope,mid,emoji,set:btn.ariaPressed==='true'?'no':'yes'}});
        const html=(res.value??res).html;
        if(!html)throw Error();
        const tmp=document.createElement('template');
        tmp.innerHTML=html.trim();
        const fresh=tmp.content.firstElementChild;
        box.replaceWith(fresh);
        fresh.closest('.sp-log')?.closest('.sp-room')?.removeAttribute('data-stamp');
    }catch{
        box.ariaBusy='false';
        btn.title='Không thể cập nhật cảm xúc';
    }
});
const panel=document.querySelector('[data-draft]');
const input=panel?.querySelector(':scope > form textarea,#latest input[name=body]');
if(input){
    const key='gamemate:draft:'+panel.dataset.draft;
    const note=document.createElement('div');
    note.className='gm-draft';
    note.innerHTML='Bản nháp trong tab này <button type="button">Xóa nháp</button>';
    note.hidden=true;
    input.form.before(note);
    try{
        const draft=sessionStorage.getItem(key);
        if(!input.value && draft){input.value=draft;note.hidden=false;}
        input.addEventListener('input',()=>{
            if(input.value)sessionStorage.setItem(key,input.value);
            else sessionStorage.removeItem(key);
            note.hidden=!input.value;
        });
        note.querySelector('button').onclick=()=>{
            input.value='';
            input.dispatchEvent(new Event('input',{bubbles:true}));
            input.focus();
        };
        input.form.addEventListener('submit',()=>sessionStorage.removeItem(key));
    }catch{note.hidden=true;}
}
