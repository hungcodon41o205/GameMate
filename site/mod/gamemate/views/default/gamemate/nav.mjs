const compose = document.querySelector('.nx-compose textarea');
if (compose) compose.addEventListener('input', () => {
    const count = compose.form.querySelector('output');
    if (count) count.textContent = (compose.maxLength - compose.value.length) + ' ký tự còn lại';
});
const menu = document.querySelector('.nx-drawer');
if (menu) {
 document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.open = false; });
 document.addEventListener('keydown', e => { if (e.key === 'Escape' && menu.open) { menu.open=false; menu.querySelector('summary').focus(); } });
}

const phone = matchMedia('(max-width: 760px)');
const dock = document.querySelector('.gm-dock');
if (dock) document.body.append(dock);
const filters = document.querySelector('.lfg-board > form[method=get]');
if (filters) {
 const toggle = document.createElement('button');
 toggle.type = 'button';
 toggle.className = 'gm-filter-toggle';
 filters.id = 'gm-filter-fields';
 toggle.setAttribute('aria-controls', filters.id);
 const sync = expanded => {
   filters.hidden = !expanded;
   toggle.setAttribute('aria-expanded', String(expanded));
   toggle.textContent = expanded ? 'Thu gọn bộ lọc' : 'Bộ lọc  ▾';
 };
 toggle.onclick = () => sync(filters.hidden);
 filters.previousElementSibling.prepend(toggle);
 sync(!phone.matches);
 phone.addEventListener('change', () => sync(!phone.matches));
}
// Use the same server-side filters and signed forms in the panel and the inbox.
document.addEventListener('change', event => {
 if (event.target.matches('.gm-inbox-tabs select')) event.target.form.requestSubmit();
});
const bell = document.querySelector('#gm-bell');
if (bell) {
 const panel = document.createElement('section');
 panel.className = 'gm-pop';
 panel.id = 'gm-notifications';
 panel.setAttribute('aria-label','Thông báo gần đây');
 panel.hidden = true;
 const content = document.createElement('div');
 const more = document.createElement('a');
 more.href = bell.href;
 more.textContent = 'Xem tất cả thông báo';
 panel.append(content,more);
 document.body.append(panel);
 bell.setAttribute('aria-controls',panel.id);
 bell.setAttribute('aria-expanded','false');
 let pending;
 function closePanel() {
   pending?.abort();
   panel.hidden = true;
   bell.setAttribute('aria-expanded','false');
 }
 function position() {
   const rect = bell.getBoundingClientRect();
   panel.style.right = Math.max(8,Math.min(innerWidth-panel.offsetWidth-8,innerWidth-rect.right-14))+'px';
   panel.style.top = Math.max(8,rect.bottom+10)+'px';
 }
 async function loadAlerts(href) {
   pending?.abort();
   pending = new AbortController();
   const signal = pending.signal;
   content.setAttribute('aria-busy','true');
   if (!content.childElementCount) content.textContent = 'Đang tải thông báo…';
   try {
     const res = await fetch(href,{signal,cache:'no-store',mode:'same-origin'});
     if (!res.ok || res.redirected) throw Error();
     const html = await res.text();
     if (signal.aborted) return;
     const inbox = new DOMParser().parseFromString(html,'text/html').querySelector('.gm-inbox');
     if (!inbox) throw Error();
     inbox.querySelectorAll('script,noscript,.gm-day ~ a').forEach(node=>node.remove());
     inbox.querySelectorAll('[id]').forEach(node=>node.removeAttribute('id'));
     content.replaceChildren(inbox);
     more.href = href;
     content.scrollTop = 0;
   } catch (err) {
     if (!signal.aborted) content.textContent = 'Không tải được thông báo. Mở trang đầy đủ bên dưới.';
   } finally {
     if (!signal.aborted) content.removeAttribute('aria-busy');
   }
 }
 bell.addEventListener('click',e=>{
   if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
   e.preventDefault();
   if (!panel.hidden) return closePanel();
   panel.hidden = false;
   bell.setAttribute('aria-expanded','true');
   position();
   loadAlerts(bell.href);
 });
 panel.addEventListener('click',e=>{
   const link=e.target.closest('.gm-inbox-tabs a');
   if (link) {e.preventDefault();loadAlerts(link.href);}
 });
 panel.addEventListener('submit',e=>{
   if (!e.target.matches('.gm-inbox-tabs form')) return;
   e.preventDefault();
   const url=new URL(e.target.action);
   url.search=new URLSearchParams(new FormData(e.target));
   loadAlerts(url.href);
 });
 document.addEventListener('click',e=>{
   if (!panel.contains(e.target) && !bell.contains(e.target)) closePanel();
 });
 document.addEventListener('keydown',e=>{
   if (panel.hidden) return;
   if (e.key==='Escape') {closePanel();bell.focus();}
   if (e.key==='Tab' && document.activeElement===bell && !e.shiftKey) {
     e.preventDefault();panel.querySelector('a').focus();
   }
 });
 window.addEventListener('resize',()=>{if(!panel.hidden)position();});
}

// Keep forms in the DOM when collapsing the mobile tools.
function foldMobile(nodes, title, expanded=false) {
 const items = Array.from(nodes).filter(Boolean);
 if (!items.length) return;
 const group=document.createElement('details');
 group.className='gm-mobile-fold';
 const heading=document.createElement('summary');
 heading.textContent=title;
 items[0].before(group);
 group.append(heading,...items);
 function syncFold(){
   const guildTools=group.parentElement.matches('.gm-clan');
   group.open=(!phone.matches && !guildTools) || expanded || items.some(n=>n.contains(document.activeElement));
 }
 syncFold();
 phone.addEventListener('change',syncFold);
}
const clan=document.querySelector('.gm-clan');
if (clan) {
 foldMobile(clan.querySelectorAll(':scope > .gm-guild-nav,:scope > .arc-link,:scope > details,:scope > .iv-box'), 'Quân đoàn & sự kiện');
 const room=clan.querySelector('.chat-room');
 if(room) {
   const actions=[];
   for(let item=room.querySelector('h3')?.nextElementSibling;item && !item.matches('.gm-bookmark,.chat-history,a:not(.arc-link)');item=item.nextElementSibling) actions.push(item);
   foldMobile(actions,'Công cụ kênh');
 }
}
const community=document.querySelector('.social-grid main:has(.wm-filter)');
if(community) {
 foldMobile(community.querySelectorAll(':scope > section:has(.act-launch)'), 'Viết bài, bình chọn hoặc tạo sự kiện');
 const options=community.querySelector('.wm-filter');
 foldMobile([options],'Tìm kiếm & lọc bài viết',!!options.querySelector('input[type=search]')?.value || !['','all',null].includes(new URLSearchParams(location.search).get('filter')));
}
foldMobile(document.querySelectorAll('.nx-stream > .nx-compose'),'Chia sẻ với cộng đồng');
const picker=document.querySelector('.gm-editor .gm-games');
if(picker){
 const select=document.createElement('select');
 select.className='gm-game-select';
 select.setAttribute('aria-label','Chọn game để chỉnh hồ sơ');
 for(const link of picker.querySelectorAll('a')){
    const opt=new Option(link.textContent.trim(),link.href);
    opt.selected=link.hasAttribute('aria-current');
    select.add(opt);
 }
 if (select.length) {
   picker.before(select);
   select.onchange=()=>location.assign(select.value);
 }
}
for(const row of document.querySelectorAll('.sq-friends>nav,.gm-channels,.rw>nav,.ar>nav,.nx-section,.gm-games,.xp-games,.gm-tags')){
 const active=row.querySelector('[aria-current=page],.on,.active');
 const reveal=()=>{
   if(!phone.matches || !active) return;
   const delta=active.getBoundingClientRect().left-row.getBoundingClientRect().left;
   row.scrollLeft+=delta-(row.clientWidth-active.offsetWidth)/2;
 };
 requestAnimationFrame(reveal);
 phone.addEventListener('change',reveal);
}
