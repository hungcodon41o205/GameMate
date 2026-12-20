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
