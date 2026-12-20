if (/^#(group-)?msg-\d+$/.test(location.hash)) {
    const focus = () => document.getElementById(location.hash.slice(1))?.scrollIntoView({block:'center'});
    if (document.readyState==='complete') focus();
    else window.addEventListener('load',focus,{once:true});
}
