import elgg from 'elgg';
import Ajax from 'elgg/Ajax';

const ajax=new Ajax(false), dial=document.querySelector('#gm-call');
let current;
const panel=document.createElement('dialog');
panel.id='gm-voice';
panel.setAttribute('aria-labelledby','voice-title');
panel.innerHTML='<div class="voice-label">GAMEMATE · GỌI THOẠI</div><img alt=""><h2 id="voice-title"></h2><p role="status"></p><audio autoplay playsinline></audio><div class="voice-buttons"><button class="pick">Nghe máy</button><button class="mute">Tắt mic</button><button class="play">Bật âm thanh</button><button class="stop">Kết thúc</button></div>';
document.body.append(panel);
const get=s=>panel.querySelector(s),audio=get('audio'),stop=get('.stop'),pick=get('.pick'),mute=get('.mute'),play=get('.play');
const status=text=>get('p').textContent=text;
async function signal(voice,c,sdp=''){
 const res=await ajax.action('gamemate/live',{data:{voice,call:c.id||'',peer:c.peer||0,sdp,linked:c.linked?1:0,received:c.offer?1:0}});
 return res.value??res;
}
function open(c,name,avatar,text){
 current=c;
 const image=get('img');
 image.alt=name;
 image.src=avatar;
 get('h2').textContent=name;
 status(text);
 pick.hidden=!c.incoming;mute.hidden=play.hidden=true;
 stop.textContent=c.incoming?'Từ chối':'Hủy';
 panel.showModal();
}
function finish(c,text,send=true){
 if(!c||current!==c)return;
 clearTimeout(c.reconnect);
 current=null;
 clearInterval(c.tick);clearTimeout(c.poll);clearTimeout(c.limit);
 c.stream?.getTracks().forEach(t=>t.stop());
 c.pc?.close();audio.srcObject=null;
 c.tone?.close().catch(()=>{});
 if(send&&c.id)signal('end',c).catch(()=>{});
 pick.hidden=mute.hidden=play.hidden=true;
 stop.textContent='Đóng';
 status(text);
 setTimeout(()=>{if(!current)panel.close()},2800);
}
stop.onclick=()=>current?finish(current,'Đã kết thúc cuộc gọi'):panel.close();
panel.oncancel=e=>{e.preventDefault();stop.click()};
window.addEventListener('pagehide',()=>{
 const c=current;
 if(!c)return;
 if(c.id){
  const data=new FormData();
  for(const [k,v] of Object.entries({...elgg.security.token,voice:'end',call:c.id}))data.set(k,v);
  navigator.sendBeacon(new URL('/action/gamemate/live',location.origin),data);

 }
 finish(c,'Đã kết thúc',false);
});
mute.onclick=()=>{
 const track=current?.stream?.getAudioTracks()[0];
 if(!track)return;
 track.enabled=!track.enabled;
 mute.textContent=track.enabled?'Tắt mic':'Bật mic';
 mute.setAttribute('aria-pressed',String(!track.enabled));
};
play.onclick=()=>audio.play().then(()=>play.hidden=true).catch(()=>status('Kiểm tra quyền phát âm thanh'));
function error(c,e){
 finish(c,e.name==='NotAllowedError'?'Cần cho phép dùng micro để gọi.':e.name==='NotFoundError'?'Không tìm thấy micro.':'Không thể kết nối. Hãy thử lại.');
}
async function prepare(c){
 if(!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection)throw Error('unsupported');
 const stream=await navigator.mediaDevices.getUserMedia({audio:{echoCancellation:true,noiseSuppression:true},video:false});
 if(c!==current){stream.getTracks().forEach(t=>t.stop());return}
 c.stream=stream;
 const pc=c.pc=new RTCPeerConnection({iceServers:[{urls:'stun:stun.l.google.com:19302'}]});
 pc.ontrack=e=>{
  if(c!==current)return;
  audio.srcObject=e.streams[0]||new MediaStream([e.track]);
  audio.play().catch(()=>{if(c===current)play.hidden=false});
 };
 pc.onconnectionstatechange=()=>{
  if(c!==current)return;
  if(pc.connectionState==='connected'){
   clearTimeout(c.limit);clearTimeout(c.reconnect);
   c.since??=Date.now();
   stop.textContent='Kết thúc';
   const clock=()=>{
    const s=Math.floor((Date.now()-c.since)/1000);
    status('Đang gọi · '+String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0'));
   };
   clock();clearInterval(c.tick);c.tick=setInterval(clock,1000);
  }else if(pc.connectionState==='failed')finish(c,'Không kết nối được âm thanh. Hãy thử mạng khác.');
  else if(pc.connectionState==='disconnected'){clearInterval(c.tick);status('Đang kết nối lại…');clearTimeout(c.reconnect);c.reconnect=setTimeout(()=>finish(c,'Mất kết nối âm thanh'),15000)}
 };
 for(const track of stream.getTracks()){
  pc.addTrack(track,stream);
  track.onended=()=>finish(c,'Micro đã ngắt');
 }
 mute.hidden=false;mute.textContent='Tắt mic';mute.setAttribute('aria-pressed','false');
 if(c.incoming)await pc.setRemoteDescription({type:'offer',sdp:c.offer});
 await pc.setLocalDescription(c.incoming?await pc.createAnswer():await pc.createOffer());
 if(pc.iceGatheringState!=='complete')await new Promise(resolve=>{
  pc.onicegatheringstatechange=()=>{if(pc.iceGatheringState==='complete')resolve()};
  setTimeout(resolve,3500);
 });
 if(c!==current)return;
 const r=await signal(c.incoming?'answer':'start',c,pc.localDescription.sdp);
 if(r.id)c.id=r.id;
 if(c!==current){if(r.id)signal('end',c).catch(()=>{});return}
 if(!['active','ring'].includes(r.state)){
  finish(c,({busy:'Máy bận',forbidden:'Chỉ gọi được bạn bè',taken:'Đã nghe trên thiết bị khác'})[r.state]||'Cuộc gọi không còn khả dụng',false);return;
 }
 c.linked=c.incoming;
 if(c.since)return;
 status(c.incoming?'Đang kết nối…':'Đang đổ chuông…');
 if(!c.incoming)watch(c);
}
async function watch(c){
 if(current!==c)return;
 try{
  const r=await signal('poll',c);
  if(current!==c)return;
  if(!['active','ring'].includes(r.state))return finish(c,c.since?'Đã kết thúc cuộc gọi':'Cuộc gọi đã dừng',false);
  if(r.state==='active'&&c.incoming&&!c.accepted)return finish(c,'Đã nghe trên thiết bị khác',false);
  if(r.answer&&!c.linked){
   status('Đang kết nối…');
   await c.pc.setRemoteDescription({type:'answer',sdp:r.answer});
   c.linked=true;
  }
  c.errors=0;
 }catch(e){if((c.errors=(c.errors||0)+1)>=3)return finish(c,'Mất kết nối máy chủ')}
 if(current===c)c.poll=setTimeout(()=>watch(c),c.linked?3000:1300);
}
const info=document.querySelector('#gm-call-info');
if(info)info.onclick=()=>{
 const hint=document.createElement('dialog');
 hint.id='gm-call-hint';
 hint.innerHTML='<h2>Kết bạn để gọi thoại</h2><p>Hai bạn có thể gọi cho nhau sau khi lời mời kết bạn được chấp nhận.</p><button type="button">Đóng</button><a>Xem kết bạn</a>';
 hint.querySelector('a').href=info.dataset.url;
 hint.querySelector('button').onclick=()=>hint.close();
 hint.onclose=()=>hint.remove();
 document.body.append(hint);hint.showModal();
};
if(dial)dial.onclick=()=>{
 if(current)return;
 const c={peer:dial.closest('[data-peer-id]').dataset.peerId};
 open(c,document.querySelector('.dm-identity strong').textContent,document.querySelector('.dm-identity img').src,'Đang gọi…');
 c.limit=setTimeout(()=>finish(c,'Không có phản hồi'),50000);
 prepare(c).catch(e=>error(c,e));
};
let checking=false;
document.addEventListener('gm-ring',async e=>{
 if(current||checking||document.hidden)return;
 checking=true;
 try{
  const c={id:e.detail,incoming:true};
  const r=await signal('poll',c);
  if(current||!r.offer||document.hidden)return;
  c.offer=r.offer;
  open(c,r.name,r.avatar,'Cuộc gọi đến…');
  c.limit=setTimeout(()=>finish(c,'Cuộc gọi nhỡ'),45000);
  watch(c);
  try{
   const ctx=c.tone=new AudioContext();
   for(let i=0;i<36;i+=3)for(const offset of [0,.32]){
    const o=ctx.createOscillator(),g=ctx.createGain(),t=ctx.currentTime+i+offset;
    o.frequency.value=offset?660:520;g.gain.value=.045;
    o.connect(g).connect(ctx.destination);o.start(t);o.stop(t+.2);
   }
  }catch{}
 }catch{}finally{checking=false}
});
pick.onclick=()=>{
 const c=current;
 if(!c||c.accepted)return;
 c.accepted=true;c.tone?.close().catch(()=>{});c.tone=null;
 pick.hidden=true;stop.textContent='Kết thúc';status('Đang kết nối…');
 prepare(c).catch(e=>error(c,e));
};
