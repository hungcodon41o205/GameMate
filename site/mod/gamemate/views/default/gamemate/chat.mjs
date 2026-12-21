const historyPane = document.querySelector('.chat-history');
const filter = document.querySelector('#chat-filter');
filter?.addEventListener('input', () => {
    for (const item of document.querySelectorAll('[data-peer]')) {
        const names = item.dataset.peer + ' ' + item.textContent;
        item.hidden = !names.toLowerCase().includes(filter.value.trim().toLowerCase());
    }
});
if (historyPane) {
    const input = document.querySelector('.chat-room > form textarea');
    input?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            input.form.requestSubmit();
        }
    });
    historyPane.scrollTop = historyPane.scrollHeight;
    const url = new URL(document.querySelector('[data-peer][aria-current]').href);
    async function refresh() {
        try {
            if (document.hidden) return;
            const response = await fetch(url, {cache:'no-store'});
            if ([401,403].includes(response.status)) {location.replace(new URL('friends',url));return;}
            if (!response.ok || response.redirected) return;
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('.chat-history');
            if (!next || historyPane.querySelector('details[open]') || next.textContent === historyPane.textContent) return;
            const bottom = historyPane.scrollHeight - historyPane.scrollTop - historyPane.clientHeight < 60;
            historyPane.replaceChildren(...next.children);
            if (bottom) historyPane.scrollTop = historyPane.scrollHeight;
        } catch {
            // Retry after temporary connection failures.
        } finally {
            setTimeout(refresh, 5000);
        }
    }
    setTimeout(refresh, 5000);
}

const toolsButton = document.querySelector('#dm-options');
const tools = document.querySelector('#dm-tools');
const emoji = document.querySelector('.dm-emoji');
function showTools(show) {
    tools.hidden = !show;
    toolsButton.setAttribute('aria-expanded',String(show));
}
if (toolsButton && tools) {
    toolsButton.addEventListener('click',()=>showTools(tools.hidden));
    document.addEventListener('click',e=>{
        if (!tools.contains(e.target) && !toolsButton.contains(e.target)) showTools(false);
        if (emoji && (!emoji.contains(e.target) || e.target.closest('.gm-insert'))) emoji.open=false;
        if (e.target.closest('.gm-answer')) e.target.closest('.gm-msg-tools')?.removeAttribute('open');
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape'){showTools(false);if(emoji)emoji.open=false;}
    });
    const field=document.querySelector('.chat-room > form textarea');
    field?.addEventListener('input',()=>{
        field.style.height='auto';
        field.style.height=Math.min(100,field.scrollHeight+2)+'px';
    });
}

// Keep the inbox sized to the visible viewport, even at browser zoom.
const workspace=document.querySelector('.social-chat');
if(workspace){
 const bar=document.querySelector('.elgg-page-topbar');
 const fitBar=()=>workspace.style.setProperty('--dm-top',Math.max(0,bar?.getBoundingClientRect().bottom || 0)+'px');
 fitBar();
 if(bar)new ResizeObserver(fitBar).observe(bar);
 window.addEventListener('resize',fitBar);
 const header=workspace.querySelector('.dm-person');
 if(header){
   const saved=key=>{try{return localStorage.getItem('gm.dm.'+key)}catch{return null}};
   const save=(key,value)=>{try{localStorage.setItem('gm.dm.'+key,value)}catch{}};
   const list=workspace.querySelector('aside');
   const grip=document.createElement('div');
   grip.className='dm-grip';
   grip.tabIndex=0;
   grip.setAttribute('role','separator');
   grip.setAttribute('aria-orientation','vertical');
   grip.setAttribute('aria-label','Chiều rộng danh sách trò chuyện');
   grip.title='Kéo để đổi chiều rộng · Nhấp đúp để đặt lại';
   list.after(grip);
   let custom=Number(saved('width'))||0;
   function size(){
     const max=Math.min(520,Math.floor(workspace.clientWidth*.45));
     const width=Math.max(230,Math.min(max,custom||Math.round(Math.min(360,workspace.clientWidth*.25))));
     workspace.style.setProperty('--dm-width',width+'px');
     grip.setAttribute('aria-valuemin',230);
     grip.setAttribute('aria-valuemax',Math.max(230,max));
     grip.setAttribute('aria-valuenow',width);
     return width;
   }
   size();
   new ResizeObserver(size).observe(workspace);
   function setWidth(w){
     custom=w;
     const actual=size();
     if(w)custom=actual;
     save('width',custom);
   }
   grip.onpointerdown=e=>{if(e.button===0)grip.setPointerCapture(e.pointerId)};
   grip.onpointermove=e=>{
     if(grip.hasPointerCapture(e.pointerId))setWidth(e.clientX-list.getBoundingClientRect().left);
   };
   grip.ondblclick=()=>setWidth(0);
   grip.onkeydown=e=>{
     if(['ArrowLeft','ArrowRight','Home','End'].includes(e.key)){
       e.preventDefault();
       setWidth(({Home:230,End:520,ArrowLeft:size()-16,ArrowRight:size()+16})[e.key]);
     }
   };
   function toggle(key,off,on,first){
     const btn=document.createElement('button');
     btn.className='dm-view';
     btn.type='button';
     function update(active){
       workspace.classList.toggle('dm-'+key,active);
       btn.textContent=active?on:off;
       btn.setAttribute('aria-pressed',String(active));
     }
     update(saved(key)==='1');
     btn.onclick=()=>{
       const enabled=btn.getAttribute('aria-pressed')!=='true';
       update(enabled);save(key,enabled?'1':'0');
     };
     if(first)header.prepend(btn);else header.querySelector('#dm-options').before(btn);
   }
   toggle('wide','Ẩn danh sách','Hiện danh sách',true);
   toggle('dense','Thu gọn','Giãn dòng',false);
   const field=workspace.querySelector('textarea[name=body]');
   if(field){
     const grow=()=>{field.style.height='auto';field.style.height=Math.min(110,field.scrollHeight)+'px'};
     field.addEventListener('input',grow);
     field.form.addEventListener('reset',()=>requestAnimationFrame(grow));
   }
   requestAnimationFrame(()=>{historyPane.scrollTop=historyPane.scrollHeight});
 }
}
