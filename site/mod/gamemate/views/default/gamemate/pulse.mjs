const pane=document.querySelector('.chat-history');
const form=document.querySelector('.chat-room > form');
document.addEventListener('change',event=>{
    if(!event.target.matches('.gm-file input')) return;
    const input=event.target, box=input.closest('.gm-tools');
    if(input.files[0]?.size>2097152) {
        input.value='';
        box.querySelector('small').textContent='Tệp quá lớn · tối đa 2 MB';
        return;
    }
    box.querySelector('small').textContent=input.files[0]?.name||'Tối đa 2 MB';
});
if (pane && form) {
    let follow=!location.hash.startsWith('#msg-');
    new ResizeObserver(()=>{
        if(follow) pane.scrollTop=pane.scrollHeight;
    }).observe(pane);
    pane.addEventListener('scroll',()=>{follow=pane.scrollHeight-pane.scrollTop-pane.clientHeight<60});
    pane.addEventListener('load',e=>{
        if (follow && e.target.matches('img')) pane.scrollTop=pane.scrollHeight;
    },true);
    window.addEventListener('load',()=>{if(follow)pane.scrollTop=pane.scrollHeight},{once:true});
    const field=form.querySelector('textarea'),cancel=form.querySelector('.gm-clear');
    pane.addEventListener('click',e=>{
        if (!e.target.matches('.gm-answer')) return;
        const message=e.target.closest('.chat-bubble');
        form.elements.reply.value=message.dataset.mid;
        cancel.textContent='×  '+message.querySelector('.gx-text').textContent.slice(0,50);
        cancel.hidden=false;
        field.focus();
    });
    cancel.addEventListener('click',()=>{cancel.hidden=true;form.elements.reply.value='0'});
    form.querySelectorAll('.gm-insert').forEach(b=>b.addEventListener('click',()=>{
        field.setRangeText(b.textContent,field.selectionStart,field.selectionEnd,'end');
        field.dispatchEvent(new Event('input',{bubbles:true}));
        field.focus();
    }));
    const reading=new Set();
    const visible=new IntersectionObserver(entries=>{
        for(const e of entries) if(e.isIntersecting && !document.hidden && document.hasFocus()) mark(e.target);
    }, {threshold:0.1});
    async function mark(bubble){
        const mid=bubble.dataset.mid;
        if(reading.has(mid))return;
        reading.add(mid);
        const data=new FormData();
        for (const k of ['__elgg_token','__elgg_ts','target']) data.set(k,form.elements[k].value);
        data.set('op','seen'); data.set('mid',mid);
        try {
            const res=await fetch(form.action,{method:'POST',body:data,redirect:'manual'});
            if (!res.ok && res.type!=='opaqueredirect') reading.delete(mid);
        } catch {reading.delete(mid)}
    }
    function observe(){
        visible.disconnect();
        pane.querySelectorAll('[data-unread]').forEach(e=>visible.observe(e));
    }
    new MutationObserver(observe).observe(pane,{childList:true});
    window.addEventListener('focus',observe);
    observe();
}
