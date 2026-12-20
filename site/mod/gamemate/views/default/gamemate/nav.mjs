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
for (const row of document.querySelectorAll('.xp-games,.nx-section,.gm-games')) {
 const selected = row.querySelector('[aria-current=page]');
 if (selected && phone.matches) row.scrollLeft = selected.getBoundingClientRect().left - row.getBoundingClientRect().left;
}
