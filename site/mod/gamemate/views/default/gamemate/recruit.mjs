for (const select of document.querySelectorAll('[data-gm-game]')) {
    const update = () => {
        const slots = select.form.elements.namedItem('slots');
        if (slots) slots.max = select.selectedOptions[0].dataset.size - 1;
        for (const group of select.form.querySelectorAll('[data-gm-fields]')) {
            group.disabled = group.hidden = group.dataset.gmFields !== select.value;
        }
        for (const list of select.form.querySelectorAll('[data-gm-filter]')) {
            for (const option of list.options) {
                const games = option.dataset.games?.split(' ');
                option.disabled = option.hidden = !!(games && select.value && !games.includes(select.value));
            }
            if (list.selectedOptions[0]?.disabled) list.value = '';
        }
    };
    select.addEventListener('change', update);
    update();
}

for(const mode of document.querySelectorAll('[data-admission]')){
 const updateAdmission=()=>{
  for(const set of mode.form.querySelectorAll('[data-gm-fields]')) set.style.display=mode.value==='free'?'none':'';
  const mic=mode.form.querySelector('[name=mic]');
  if(mic){mic.disabled=mode.value==='free';if(mic.disabled)mic.value='no';}
 };
 mode.addEventListener('change',updateAdmission);
 updateAdmission();
}
