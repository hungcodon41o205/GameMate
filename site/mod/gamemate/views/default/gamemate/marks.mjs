import Ajax from 'elgg/Ajax';
const ajax=new Ajax(false);
document.addEventListener('click',async event=>{
    const btn=event.target.closest('.wm button');
    if(!btn || (!btn.dataset.kind && !btn.dataset.copy))return;
    const wrap=btn.closest('.wm');
    if(btn.dataset.copy){
        try{
            await navigator.clipboard.writeText(btn.dataset.copy);
            btn.querySelector('.gm-copy-label').textContent='Đã sao chép';
            setTimeout(()=>btn.querySelector('.gm-copy-label').textContent='Sao chép liên kết',1800);
        }catch{window.prompt('Sao chép liên kết này',btn.dataset.copy);}
        return;
    }
    if(wrap.ariaBusy==='true')return;
    wrap.ariaBusy='true';
    const kind=btn.dataset.kind;
    const set=btn.getAttribute('aria-pressed')==='true'?'no':'yes';
    try{
        const res=await ajax.action('gamemate/mark',{data:{entry:wrap.dataset.entry,kind,set}});
        const html=(res.value??res).html;
        if(!html)return;
        const tpl=document.createElement('template');
        tpl.innerHTML=html.trim();
        const fresh=tpl.content.querySelector('.wm');
        if(!fresh)return;
        if(wrap.querySelector('.wm-who[open]'))fresh.querySelector('.wm-who')?.setAttribute('open','');
        wrap.replaceWith(fresh);
        requestAnimationFrame(()=>fresh.querySelector('.gx-like')?.focus({preventScroll:true}));
        if(set==='no' && document.querySelector('.wm-filter [aria-current=page]')?.dataset.filter===kind){
            fresh.closest('article').remove();
            if(!document.querySelector('.social-entry'))location.reload();
        }
    }catch{btn.title='Không gửi được. Thử lại nhé.';}
    finally{wrap.ariaBusy='false';}
});
