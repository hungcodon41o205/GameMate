import Ajax from 'elgg/Ajax';
const ajax=new Ajax(false);
const circle=document.querySelector('.sp-room');
const timeline=circle?.querySelector('.sp-log');
if(timeline)timeline.scrollTop=timeline.scrollHeight;
const room=document.querySelector('.sq-room');
const pane=document.querySelector('.chat-room');
const field=pane?.querySelector(':scope > form textarea')??circle?.querySelector('#latest input[name=body]');
const status=document.querySelector('.gm-writing');
const peer=Number(pane?.dataset.peerId||0);
const clan=Number(pane?.dataset.clanId||0);
let until=0,busy=false;
async function sync(){
    if(busy||document.hidden)return;
    busy=true;
    const badges=[...document.querySelectorAll('[data-online]')];
    try{
        const res=await ajax.action('gamemate/live',{data:{circle:circle?.dataset.group||0,stamp:circle?.dataset.stamp||'',cursor:circle?.dataset.last||0,last:room?.dataset.last||0,lobby:room?.dataset.lobby||0,peer,clan,channel:pane?.dataset.channel||'all',ids:badges.map(e=>e.dataset.online).join(','),typing:Date.now()<until?1:0}});
        const data=res.value??res;
        if(data.ring) document.dispatchEvent(new CustomEvent('gm-ring',{detail:data.ring}));
        if(circle && data.group){
            if(data.group.denied){location.replace(location.pathname);return;}
            const bottom=timeline.scrollHeight-timeline.scrollTop-timeline.clientHeight<50;
            if(!timeline.querySelector('details[open], [aria-busy=true]')){
                timeline.innerHTML=data.group.html;
                circle.dataset.stamp=data.group.stamp;
            }
            circle.dataset.last=data.group.last;
            if(bottom)timeline.scrollTop=timeline.scrollHeight;
        }
        for(const b of badges){
            const on=data.online.includes(Number(b.dataset.online));
            b.classList.toggle('active',on);
            const state=data.presence?.[b.dataset.online];
            b.dataset.state=state?.mode||'offline';
            b.title=state?.label||'Ngoại tuyến';
            b.textContent=b.hasAttribute('data-label')?b.title:'';
        }
        for(const node of document.querySelectorAll('[data-activity]')){
            const state=data.presence?.[node.dataset.activity];
            node.textContent=[state?.title,state?.note].filter(Boolean).join(' · ');
            node.hidden=!node.textContent;
        }
        if(status)status.textContent=data.typing.length?(clan||circle?data.typing.join(', ')+' đang nhập…':'Đang nhập…'):'';
        if(chat && data.tactic!==null && !chat.querySelector('button:disabled'))showPin(data.tactic);
        if(room && data.chat)room.dispatchEvent(new CustomEvent('messages',{detail:data.chat}));
        if(room && data.version && data.version!==room.dataset.version){
            const choice=room.querySelector('select');
            if(choice && !choice.selectedOptions[0]?.defaultSelected)sessionStorage.setItem('choice:'+location.pathname,choice.value);
            if(room.querySelector('.iv-chat input')?.value || room.querySelector('.iv-chat button:disabled')){
                if(data.version!=='denied')return;
            }
            location.reload();
        }
        const bell=document.querySelector('#gm-count');
        if(bell){bell.hidden=!data.unread;bell.textContent=data.unread||'';}
    } catch {
        if(status)status.textContent='';
    } finally {busy=false;}
}
field?.addEventListener('blur',()=>{until=0;sync()});
field?.addEventListener('input',()=>{const start=until<Date.now();until=field.value?Date.now()+3500:0;if(start||!until)sync();});
const chat=room?.querySelector('.iv-chat');
function showPin(body){
    const pin=chat.querySelector('.iv-pin');
    pin.hidden=!body;
    pin.querySelector('div').textContent=body;
    const clear=chat.querySelector('[data-clear]');
    if(clear)clear.hidden=!body;
}
if(chat){
    const log=chat.querySelector('[role=log]');
    const input=chat.querySelector('input');
    const send=chat.querySelector('form button');
    function render(rows){
        if(!rows?.length || Number(rows.at(-1).id)<=Number(room.dataset.last||0))return;
        const bottom=log.scrollHeight-log.scrollTop-log.clientHeight<45;
        room.dataset.last=rows.at(-1).id;
        log.replaceChildren();
        for(const item of rows){
            const line=document.createElement('div');
            const avatar=new Image();
            avatar.alt='';
            if(item.avatar)avatar.src=item.avatar;
            const wrap=document.createElement('div');
            const meta=document.createElement('small');
            const body=document.createElement('span');
            const mine=item.author==chat.dataset.user;
            if(mine)line.className='iv-self';
            meta.textContent=(mine?'Bạn':item.name)+(item.captain?' · Chủ đội':'')+' · '+new Date(item.created_at*1000).toLocaleTimeString('vi-VN',{hour:'2-digit',minute:'2-digit'});
            body.textContent=item.body;
            wrap.append(meta,body);
            line.append(avatar,wrap);
            log.append(line);
        }
        if(bottom || rows.at(-1).author==chat.dataset.user)log.scrollTop=log.scrollHeight;
    }
    room.addEventListener('messages',e=>render(e.detail));
    chat.querySelectorAll('.iv-actions button').forEach(btn=>btn.onclick=()=>{
        input.value=(input.value+' '+btn.textContent).trim().slice(0,500);
        input.focus();
    });
    chat.querySelectorAll('[data-pin],[data-clear]').forEach(btn=>btn.onclick=e=>submit(e,true,btn.hasAttribute('data-clear')));
    chat.querySelector('form').onsubmit=e=>submit(e,false,false);
    async function submit(e,pin,clear){
        e.preventDefault();
        if(send.disabled || (!clear && !input.value.trim()))return;
        send.disabled=true;
        const body=clear?'':input.value;
        try{
            const res=await ajax.action('gamemate/lobbychat',{data:{post:room.dataset.lobby,body,mode:pin?"pin":"send"}});
            const data=res.value??res;
            if(typeof data.tactic==='string'){
                showPin(data.tactic);
                if(input.value===body)input.value='';
            }
            if(data.chat){
                render(data.chat);
                if(input.value===body)input.value='';
            }
        }finally{send.disabled=false;input.focus();}
    };
}
document.addEventListener('visibilitychange',sync);
sync();
setInterval(sync,pane||room||circle?3000:7000);
