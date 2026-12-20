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
