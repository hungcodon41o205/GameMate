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
