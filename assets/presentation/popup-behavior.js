/* Optional popup presentation preferences. Order state remains in the Woo handlers. */
(()=>{'use strict';
 const cfg=window.woodpPopupPreferences;if(!cfg)return;
 const controllers=new WeakMap();
 function mount(modal){
  if(window.woodpCanonicalCheckout)return;
  if(controllers.has(modal))return;
  let deadline=0,identity='',expired=false,wasOpen=false;
  function visible(node){return node&&node.getClientRects().length&&getComputedStyle(node).visibility!=='hidden';}
  function close(){modal.style.display='none';modal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open');}
  modal.addEventListener('click',event=>{
   if(cfg.close!=='close'||!event.target.closest('.digages-checkout-popup-close,.xcsxt .digages_add-order-to-cart-button')||visible(modal.querySelector('#step3')))return;
   event.preventDefault();event.stopImmediatePropagation();close();
  },true);
  function tick(){
   const open=visible(modal);if(!open){wasOpen=false;return;}
   const success=visible(modal.querySelector('#step3'));
   const order=modal.querySelector('.orderNumberDisplay')?.textContent.trim()||'';
   if(!wasOpen||identity!==order){if(identity!==order||!deadline||expired){modal.querySelectorAll('.woodp-popup-expired').forEach(n=>n.remove());modal.querySelectorAll('[data-woodp-expired]').forEach(n=>{n.removeAttribute('data-woodp-expired');n.removeAttribute('aria-disabled');});deadline=Date.now()+Number(cfg.minutes)*60000;identity=order;expired=false;}wasOpen=true;}
   for(const panel of modal.querySelectorAll('.digages_popmodal2')){
    let timer=panel.querySelector('.woodp-popup-countdown');
    if(!timer){timer=document.createElement('p');timer.className='woodp-popup-countdown';panel.append(timer);}
    timer.hidden=!cfg.show_timer||success;
    const remaining=Math.max(0,Math.ceil((deadline-Date.now())/1000)),text=cfg.expires+' '+String(Math.floor(remaining/60)).padStart(2,'0')+':'+String(remaining%60).padStart(2,'0');
    if(timer.textContent!==text)timer.textContent=text;
   }
   if(!success&&!expired&&deadline<=Date.now()){
    expired=true;
    if(cfg.expiration==='close'){close();return;}
    if(cfg.expiration==='expire'){
     // Expire only the visible UI; pending orders follow the merchant's existing workflow settings.
     const panel=[...modal.querySelectorAll('.digages_popmodal2')].find(visible);if(!panel)return;
     const notice=document.createElement('p');notice.className='woodp-popup-expired';notice.setAttribute('role','alert');notice.textContent=cfg.expired;
     panel.prepend(notice);
     modal.querySelectorAll('.ppopbtn,.ppopbtnq,.ppopbtnq6').forEach(button=>{button.dataset.woodpExpired='1';button.setAttribute('aria-disabled','true');});
    }
   }
  }
  modal.addEventListener('click',event=>{if(expired&&cfg.expiration==='expire'&&event.target.closest('[data-woodp-expired]')){event.preventDefault();event.stopImmediatePropagation();}},true);
  const interval=setInterval(()=>{if(!modal.isConnected){clearInterval(interval);return;}tick();},1000);
  controllers.set(modal,{tick});tick();
 }
 function scan(){document.querySelectorAll('#exampleModal').forEach(mount);}
 new MutationObserver(scan).observe(document.body,{childList:true,subtree:true});scan();
})();
