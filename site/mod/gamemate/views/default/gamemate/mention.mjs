const tags=JSON.parse(document.querySelector('[data-tags]')?.dataset.tags||'[]');
document.addEventListener('input',e=>{
    const field=e.target;
    if(!field.matches('textarea[name=body],.sp-room input[name=body]'))return;
    const form=field.form;
    if(!['write','reply','clan_chat','send'].includes(form.elements.op?.value))return;
    let picker=form.querySelector('.sp-picker');
    if(!picker){
        picker=document.createElement('div');
        picker.className='sp-picker';
        form.append(picker);
        field.addEventListener('keydown',ev=>{if(ev.key==='Escape')picker.replaceChildren()});
    }
    picker.replaceChildren();
    const end=field.selectionStart;
    const token=field.value.slice(0,end).match(/(?:^|\s)@([^\s@]*)$/u);
    if(!token)return;
    const query=token[1].toLowerCase();
    for(const user of tags.filter(u=>(u.name+' '+u.handle).toLowerCase().includes(query)).slice(0,6)){
        const btn=document.createElement('button');
        btn.type='button';
        btn.textContent=user.name+' · @'+user.handle;
        btn.onclick=()=>{
            field.setRangeText('@'+user.handle+' ',end-query.length-1,end,'end');
            picker.replaceChildren();
            field.focus();
        };
        picker.append(btn);
    }
});
