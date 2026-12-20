const room=document.querySelector('.sq-room');
if (room) {
 const end=performance.now()+1000*Number(room.dataset.seconds);
 const label=room.querySelector('.sq-clock b');
 let loading=false;
 function tick(){
    const t=Math.max(0,Math.ceil((end-performance.now())/1000));
    label.textContent=[Math.floor(t/3600),Math.floor(t/60)%60,t%60].map(n=>String(n).padStart(2,'0')).join(':');
    if(!t && Number(room.dataset.seconds)>0 && !loading){loading=true;location.reload()}
 }
 tick();
 setInterval(tick,500);
 const key='choice:'+location.pathname;
 if(sessionStorage.getItem(key)&&room.querySelector('select'))room.querySelector('select').value=sessionStorage.getItem(key);
 sessionStorage.removeItem(key);

}
