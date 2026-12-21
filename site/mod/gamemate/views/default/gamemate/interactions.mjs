// One floating picker for chat, community and the activity feed.
const one=(root,selector)=>root?.querySelector(selector);
const all=(root,selector)=>Array.from(root?.querySelectorAll(selector) || []);
const button=(name,text,title=text)=>{
 const b=document.createElement('button');
 b.type='button'; b.className=name; b.textContent=text;
 const glyphs={
   'gx-choose':'M6 9l6 6 6-6',
   'gx-comment':'M21 11a9 9 0 0 1-9 9 10 10 0 0 1-4-.8L3 21l1.4-5A9 9 0 1 1 21 11Z',
   'gx-forward':'m13 4 9 8-9 8v-5c-5 0-8 1-11 5 1-8 4-11 11-11Z',
   'gx-copy':'M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l2-2',
   'gx-like':'M7 21H3V10h4m0 11V10l5-8c3 0 3 3 2 7h5a2 2 0 0 1 2 2l-2 8a3 3 0 0 1-3 2Z'
 };
 if(glyphs[name] && (name!=='gx-like'||text==='Thích')){
   const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
   svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('aria-hidden','true');
   const path=document.createElementNS(svg.namespaceURI,'path');path.setAttribute('d',glyphs[name]);svg.append(path);
   if(text && ['gx-comment','gx-forward'].includes(name)){
     const label=document.createElement('span');label.textContent=text;b.replaceChildren(label);
   }
   b.prepend(svg);
 }
 b.title=title; b.setAttribute('aria-label',title);
 return b;
};
const tray=document.createElement('div');
tray.className='gx-tray';
tray.hidden=true;
tray.setAttribute('role','toolbar');
tray.setAttribute('aria-label','Chọn cảm xúc');
document.body.append(tray);
let anchor,hover,leave,sticky=false;
function close(){
 clearTimeout(hover);clearTimeout(leave);
 anchor?.setAttribute('aria-expanded','false');
 anchor=null;sticky=false;tray.hidden=true;tray.replaceChildren();
}
function show(trigger,choices,extra=false,preview=false){
 if(!trigger?.isConnected || !choices.length)return;
 close();
 anchor=trigger;sticky=!preview;
 trigger.setAttribute('aria-expanded','true');
 const box=trigger.closest('.chat-bubble');
 for(const original of choices){
   const emoji=original.textContent.trim().split(/\s|\d/u)[0];
   const b=button('gx-symbol',emoji,original.title || original.getAttribute('aria-label') || emoji);
   b.setAttribute('aria-pressed',original.getAttribute('aria-pressed')||'false');
   b.onclick=()=>{close();if(original.isConnected)original.click()};
   tray.append(b);
 }
 if(extra && box){
   for(const [label,selector] of [['Trả lời','.gm-answer'],['Thêm','.gm-msg-tools>summary']]){
     const target=one(box,selector);
     if(!target)continue;
     const b=button('gx-extra',label);
     b.onclick=()=>{close();target.click()};
     tray.append(b);
   }
 }
 tray.hidden=false;
 positionTray();
}
function positionTray(){
 if(!anchor)return;
 const trigger=anchor,box=trigger.closest('.chat-bubble');
 const r=trigger.getBoundingClientRect();
 if(r.bottom<0 || r.top>=innerHeight || !trigger.isConnected){close();return}
 const edge=box?.querySelector('.gx-text')?.getBoundingClientRect() || r;
 const w=tray.offsetWidth,h=tray.offsetHeight;
 tray.style.left=Math.max(6,Math.min(innerWidth-w-6,r.left+r.width/2-w/2))+'px';
 tray.style.top=Math.max(6,Math.min(innerHeight-h-6,Math.min(edge.top,r.top)>h+10?Math.min(edge.top,r.top)-h-5:Math.max(edge.bottom,r.bottom)+5))+'px';
}
const chatChoices=box=>all(box,'.rx-options button[data-emoji]');
const later=()=>{clearTimeout(hover);if(!sticky)leave=setTimeout(close,330)};
tray.onpointerenter=()=>clearTimeout(leave);
tray.onpointerleave=e=>{if(e.pointerType==='mouse')later()};
document.addEventListener('pointerdown',e=>{
 if(!tray.contains(e.target) && !anchor?.contains(e.target))close();
 for(const menu of all(document,'.gm-msg-tools[open],.gx-more[open],.gx-people[open],.gm-contact-menu[open]')){
   if(!menu.contains(e.target))menu.open=false;
 }
},true);
document.addEventListener('keydown',e=>{
 if(e.key!=='Escape')return;
 if(anchor){const old=anchor;close();old.focus({preventScroll:true});return}
 for(const menu of all(document,'.gx-more[open],.gm-contact-menu[open],.gx-people[open]')){
   menu.open=false;
   one(menu,':scope>summary')?.focus({preventScroll:true});
 }
});
window.addEventListener('resize',close);
document.addEventListener('scroll',e=>{
 if(!anchor || tray.contains(e.target))return;
 if(sticky)positionTray();else close();
},true);
for(const event of ['wheel','touchmove'])document.addEventListener(event,e=>{
 if(anchor&&!tray.contains(e.target))close();
},{passive:true,capture:true});
function hoverPicker(el,options){
 el.addEventListener('pointerenter',e=>{
   if(e.pointerType!=='mouse'||sticky)return;
   clearTimeout(leave);clearTimeout(hover);
   hover=setTimeout(()=>show(el,options(),false,true),230);
 });
 el.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse')later()});
}
// A short tap on an empty composer sends a thumbs-up through the regular form.
for(const form of all(document,'.chat-room>form.elgg-form-gamemate-social')){
 const field=one(form,'textarea[name=body]');
 const submit=one(form,'button[type=submit]');
 if(!field||!submit)continue;
 const original=submit.innerHTML;
 const label=submit.getAttribute('aria-label');
 const blank=()=>!field.value.trim() && !one(form,'input[type=file]')?.files.length && !Number(form.elements.reply?.value);
 function sync(){
   submit.innerHTML=blank()?'👍':original;
   submit.setAttribute('aria-label',blank()?'Gửi lượt thích':label);
 }
 field.addEventListener('input',sync);
 form.addEventListener('change',sync);
 document.addEventListener('click',e=>{if(e.target.closest('.gm-answer,.gm-clear'))sync()});
 submit.addEventListener('click',e=>{if(blank()&&e.detail>0){field.value='👍';sync()}});
 window.addEventListener('load',sync);
 sync();
}
document.addEventListener('toggle',e=>{
 if(e.target.matches?.('.gx-member[open]')){
   for(const other of all(document,'.gx-member[open]'))if(other!==e.target)other.open=false;
 }
},true);
const share=document.createElement('dialog');
share.className='gx-share';
document.body.append(share);
function shareLink(url){
 if(!url)return;
 share.replaceChildren();
 const title=document.createElement('strong');
 title.textContent='Chia sẻ bài viết';
 const cancel=button('gx-close','×','Đóng');
 cancel.onclick=()=>share.close();
 const copy=button('gx-copy','Sao chép liên kết');
 copy.onclick=async()=>{
   try{await navigator.clipboard.writeText(url);copy.textContent='Đã sao chép'}
   catch{window.prompt('Sao chép liên kết',url)}
 };
 share.append(cancel,title,copy);
 const data=document.getElementById('gx-targets');
 if(data?.content.childElementCount){
   const hint=document.createElement('p');
   hint.textContent='Chọn nơi nhận để soạn tin. Bạn sẽ xem lại trước khi gửi.';
   share.append(hint,data.content.cloneNode(true));
   for(const b of all(share,'[data-to]'))b.onclick=()=>{
     const dest=new URL(b.dataset.to,location.href);
     if(dest.origin!==location.origin)return;
     try{
       sessionStorage.setItem('gm.share',JSON.stringify({url,dest:dest.pathname+dest.search,user:data.dataset.user,at:Date.now()}));
       location.assign(dest);
     }catch{hint.textContent='Hãy sao chép liên kết để gửi.'}
   };
 }
 share.showModal();
}
window.addEventListener('load',()=>{
 try{
   const pending=JSON.parse(sessionStorage.getItem('gm.share'));
   if(!pending || pending.dest!==location.pathname+location.search)return;
   sessionStorage.removeItem('gm.share');
   const panel=one(document,'[data-draft]');
   const field=one(panel,':scope > form textarea,#latest input[name=body]');
   if(!field || panel.dataset.draft.split(':')[0]!==pending.user || Date.now()-pending.at>90000 || new URL(pending.url).origin!==location.origin)return;
   const next=(field.value?field.value+' ':'')+pending.url;
   if(field.maxLength>=0 && next.length>field.maxLength){window.prompt('Bản nháp đã đầy. Sao chép liên kết',pending.url);return}
   field.value=next;
   field.dispatchEvent(new Event('input',{bubbles:true}));
   field.focus();
 }catch{}
},{once:true});

function decorate(row){
 const wall=row.matches('.wm');
 const choices=all(row,wall?'.wm-bar button[data-kind]':'button[name=emoji]');
 if(!choices.length || one(row,'.gx-strip'))return;
 const selected=choices.find(b=>b.getAttribute('aria-pressed')==='true');
 const like=button('gx-like',selected?selected.textContent.trim().split(/\s|\d/u)[0]+' Đã thả':'Thích',selected?'Gỡ cảm xúc':'Thích');
 like.setAttribute('aria-pressed',String(!!selected));
 like.onclick=()=>{close();(selected||choices[0]).click()};
 const more=button('gx-choose','','Chọn cảm xúc');
 more.onclick=()=>show(more,choices);
 const strip=document.createElement('div'); strip.className='gx-strip';
 strip.setAttribute('role','group');strip.setAttribute('aria-label','Tương tác');
 const caption=document.createElement('span');
 caption.textContent=selected?'Đã thả':'Thích';
 if(selected)like.textContent=selected.textContent.trim().split(/\s|\d/u)[0];
 else like.lastChild.remove();
 like.append(caption);
 const pair=document.createElement('div'); pair.className='gx-pair';pair.append(like,more);
 hoverPicker(pair,()=>choices);
 strip.append(pair);
 const copy=one(row,'[data-copy]');
 const tools=one(row,'.wm-tools');
 const isMain=wall?!!tools:true;
 if(isMain){
   const comment=button('gx-comment','Bình luận');
   comment.onclick=()=>{
     const target=wall?one(row.closest('.social-entry'),'.gm-comments'):row.parentElement.querySelector('.gm-comments');
     if(target){target.open=!target.open;if(target.open)target.scrollIntoView({block:'nearest'})}
   };
   const comments=one(wall?row.closest('.social-entry'):row.parentElement,'.gm-comments');
   if(comments){
     const syncComment=()=>comment.setAttribute('aria-expanded',String(comments.open));
     comments.addEventListener('toggle',syncComment);syncComment();
     strip.append(comment);
     const summary=one(comments,'summary');
     if(summary?.textContent.trim()==='Bình luận')summary.classList.add('gx-empty');
   }
   if(copy || row.dataset.public==='1'){
     const send=button('gx-forward','Chia sẻ');
     send.onclick=()=>shareLink(copy?.dataset.copy || row.dataset.share);
     strip.append(send);
   }
   const original=wall?tools:one(row,':scope > details');
   if(original){
     const menu=document.createElement('details');menu.className='gx-more';
     const summary=document.createElement('summary');
     summary.textContent='•••';summary.title=wall?'Tùy chọn bài viết':'Đăng lại';summary.setAttribute('aria-label',wall?'Lưu và theo dõi':'Đăng lại lên bảng tin');
     menu.append(summary,original);strip.append(menu);
     if(!wall)one(original,'summary').textContent='Đăng lại lên bảng tin';
   }
 }
 row.append(strip);row.classList.add('gx-ready');
}
function enhanceBubble(box){
 if(box.dataset.enhanced)return;
 box.dataset.enhanced='1';
 let down,timer,last=0,held=false;
 const previous=box.previousElementSibling;
 const sent=Number(box.dataset.sent);
 if(sent){
   const format=new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric',timeZone:'Asia/Ho_Chi_Minh'});
   const day=format.format(sent*1000);
   if(!previous?.dataset.sent || format.format(Number(previous.dataset.sent)*1000)!==day){
     const divider=document.createElement('div');divider.className='gx-date';divider.dataset.day=day;box.before(divider);
   }
 }
 box.addEventListener('click',e=>{
   if(!held && !e.target.closest('button,a,details,summary,input,textarea'))box.classList.toggle('gx-time');
 });
 if(previous?.dataset.sender===box.dataset.sender && box.dataset.sent-previous.dataset.sent>=0 &&
    box.dataset.sent-previous.dataset.sent<180 && !box.querySelector('blockquote') && !box.matches('.recalled')){
   box.classList.add('gx-chain');
 }
 const text=one(box,'.gx-text');
 if(text && /^(?:\p{Extended_Pictographic}|\p{Emoji_Modifier}|\uFE0F|\u200D){1,8}$/u.test(text.textContent.trim()) && !box.querySelector('img,blockquote'))box.classList.add('gx-emoji');
 const open=one(box,'.gx-open');
 if(!open && !box.matches('[id^=group-msg-]'))return;
 if(open){hoverPicker(open,()=>chatChoices(box));open.onclick=()=>show(open,chatChoices(box))}
 const reply=()=>one(box,'.gm-answer')?.click();
 if(open)one(box,'.gx-reply').onclick=reply;
 const reset=()=>{clearTimeout(timer);down=null;box.style.translate=''};
 box.addEventListener('pointerdown',e=>{
   if(e.pointerType==='mouse'||!e.isPrimary||e.target.closest('button,a,summary,details,input,textarea'))return;
   held=false;down={x:e.clientX,y:e.clientY};
   timer=setTimeout(()=>{held=true;last=0;show(box,chatChoices(box),true)},450);
 });
 box.addEventListener('pointermove',e=>{
   if(!down)return;
   const x=e.clientX-down.x,y=e.clientY-down.y;
   if(Math.abs(y)>14){reset();return}
   if(Math.abs(x)>9)clearTimeout(timer);
   if(x>10)box.style.translate=Math.min(x,54)+'px 0';
 });
 box.addEventListener('pointerup',e=>{
   if(!down)return;
   const x=e.clientX-down.x;
   reset();
   if(held)return;
   if(x>52){last=0;held=true;reply();return}
   if(Math.abs(x)>9)return;
   if(Date.now()-last<320){box.classList.remove('gx-time');held=true;one(box,'.rx-options [data-emoji=heart]')?.click();last=0}
   else last=Date.now();
 });
 box.addEventListener('pointercancel',reset);
 box.addEventListener('contextmenu',e=>{if(held)e.preventDefault()});
}
function enhance(root){
 for(const el of all(root,'.wm:not(.gx-ready),.gm-engage:not(.gx-ready)'))decorate(el);
 for(const box of all(root,'.chat-bubble:not([data-enhanced]),[id^=group-msg-]:not([data-enhanced])'))enhanceBubble(box);
}
enhance(document);
new MutationObserver(changes=>{
 for(const change of changes)for(const n of change.addedNodes){
   if(n.nodeType!==1)continue;
   if(n.matches('.wm,.gm-engage'))decorate(n);
   if(n.matches('.chat-bubble,[id^=group-msg-]'))enhanceBubble(n);
   if(n.childElementCount)enhance(n);
 }
 if(anchor && !anchor.isConnected)close();
}).observe(document.body,{childList:true,subtree:true});

// Place short action menus inside the visible area above the phone dock.
document.addEventListener('toggle',e=>{
 const menu=e.target;
 if(!menu.open || !menu.matches('.gm-contact-menu,.gx-more'))return;
 const content=one(menu,':scope>.gm-contact-options,:scope>.wm-tools,:scope>details');
 if(!content)return;
 content.style.removeProperty('translate');
 menu.classList.remove('gm-flip');
 const box=content.getBoundingClientRect(), trigger=menu.getBoundingClientRect();
 const bottom=innerHeight-(one(document,'.gm-dock')?.offsetHeight||0)-10;
 if(box.bottom>bottom && trigger.top>box.height+12)menu.classList.add('gm-flip');
 const r=content.getBoundingClientRect();
 content.style.translate=Math.round(Math.max(8-r.left,Math.min(0,innerWidth-r.right-8)))+'px 0';
},true);
