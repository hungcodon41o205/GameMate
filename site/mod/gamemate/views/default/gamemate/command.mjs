document.querySelectorAll('[data-copy-pass]').forEach(btn=>btn.onclick=async()=>{
 const input=btn.parentElement.querySelector('input');
 try {await navigator.clipboard.writeText(input.value);btn.textContent='Đã sao chép';}
 catch {input.select();btn.textContent='Nhấn Ctrl + C';}
});
