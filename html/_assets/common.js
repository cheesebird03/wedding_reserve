(function(){
  window.$ = (sel, el=document) => el.querySelector(sel);
  window.$$ = (sel, el=document) => Array.from(el.querySelectorAll(sel));

  window.bindSlotPicker = function(opts){
    const hidden = $(opts.hiddenSel);
    const items = $$(opts.itemSel);
    items.forEach(btn=>{
      btn.addEventListener('click', ()=>{
        if(btn.classList.contains('disabled')) return;
        items.forEach(x=>x.classList.remove('active'));
        btn.classList.add('active');
        hidden.value = btn.getAttribute('data-slot-id');
      });
    });
  };
})();
