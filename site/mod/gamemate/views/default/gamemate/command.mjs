document.querySelectorAll('[data-copy-pass]').forEach(btn=>btn.onclick=async()=>{
 const input=btn.parentElement.querySelector('input');
 try {await navigator.clipboard.writeText(input.value);btn.querySelector('.gm-copy-label').textContent='Đã sao chép';}
 catch {input.select();btn.querySelector('.gm-copy-label').textContent='Nhấn Ctrl + C';}
});
