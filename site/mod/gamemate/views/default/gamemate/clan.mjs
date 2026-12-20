const pane=document.querySelector('.gm-clan .chat-history');
if (pane && pane.dataset.archive==='0') {
    pane.scrollTop=pane.scrollHeight;
    const field=document.querySelector('.gm-clan .chat-room > form textarea');
    field?.addEventListener('keydown',e=>{
        if (e.key==='Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            field.form.requestSubmit();
        }
    });
    async function refresh() {
        try {
            if (document.hidden) return;
            const res=await fetch(location.href,{cache:'no-store'});
            if (res.status>=500) return;
            const doc=new DOMParser().parseFromString(await res.text(),'text/html');
            const oldPin=document.querySelector('.gm-clan .gm-bookmark');
            const newPin=doc.querySelector('.gm-clan .gm-bookmark');
            if(oldPin && !newPin) oldPin.remove();
            else if(newPin && newPin.textContent!==oldPin?.textContent) {
                oldPin?.remove();
                pane.before(newPin);
            }
            const next=doc.querySelector('.gm-clan .chat-history');
            if (!next || !!field!==!!doc.querySelector('.gm-clan .chat-room > form textarea')) { location.reload(); return; }
            if (!pane.querySelector('details[open]') && next.textContent!==pane.textContent) {
                const bottom=pane.scrollHeight-pane.scrollTop-pane.clientHeight<60;
                pane.replaceChildren(...next.children);
                if(bottom) pane.scrollTop=pane.scrollHeight;
            }
        } catch {} finally { setTimeout(refresh,5000); }
    }
    setTimeout(refresh,5000);
}

const emojiPanel=document.querySelector('.gm-clan .dm-emoji');
document.addEventListener('click',e=>{
 if(emojiPanel && (!emojiPanel.contains(e.target)||e.target.closest('.gm-insert')))emojiPanel.open=false;
 if(e.target.closest('.gm-answer')) e.target.closest('.gm-msg-tools')?.removeAttribute('open');
});

// Keep a single channel list so mobile and desktop share the same access checks.
const roomGrid=document.querySelector('.gm-clan .social-grid');
const channels=roomGrid?.querySelector('.gm-channels');
if(channels){
 const anchor=document.createComment('channels');
 channels.before(anchor);
 const rail=document.createElement('div');
 rail.className='gm-rail nx-box';
 const heading=document.createElement('strong');
 heading.textContent='Kênh trò chuyện';
 const search=document.createElement('input');
 search.type='search';
 search.placeholder='Tìm kênh…';
 search.setAttribute('aria-label','Tìm kênh quân đoàn');
 const empty=document.createElement('p');
 empty.textContent='Không tìm thấy kênh';
 empty.hidden=true;
 rail.append(heading,search,empty);
 const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d');
 function filterChannels(){
   let shown=0;
   for(const link of channels.querySelectorAll('a')){
     link.hidden=!normalize(link.textContent).includes(normalize(search.value.trim()));
     if(!link.hidden)shown++;
   }
   empty.hidden=shown>0;
 }
 search.addEventListener('input',filterChannels);
 search.addEventListener('keydown',event=>{
   if(event.key==='Escape'){search.value='';filterChannels();}
 });
 channels.querySelector('.active')?.setAttribute('aria-current','page');
 const desktop=matchMedia('(min-width:1024px)');
 function layoutChannels(){
   if(desktop.matches){
     roomGrid.prepend(rail);
     rail.append(channels);
     const active=channels.querySelector('.active');
     if(active)rail.scrollTop=Math.max(0,active.offsetTop-rail.clientHeight+active.offsetHeight+20);
   }else{
     search.value='';
     filterChannels();
     anchor.after(channels);
     rail.remove();
     const active=channels.querySelector('.active');
     if(active)channels.scrollLeft=active.offsetLeft-channels.offsetLeft;
   }
 }
 desktop.addEventListener('change',layoutChannels);
 layoutChannels();
}
