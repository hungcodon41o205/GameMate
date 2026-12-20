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
