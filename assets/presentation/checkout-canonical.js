/* DPWP's unmodified View owns every visible checkout screen. WooCommerce's
 * existing controller remains the source of account selection, conversion,
 * order authorization, evidence submission and cart restoration. */
(() => {
 'use strict';
 const cfg=window.woodpCanonicalCheckout;
 if(!cfg||!window.DigagesCheckout?.View)return;
 const visible=n=>n&&getComputedStyle(n).display!=='none'&&!n.hidden;
 const text=n=>(n?.textContent||'').trim();
 const currency = (amount, code) => {
  try { return new Intl.NumberFormat(undefined, {style:'currency', currency:code, currencyDisplay:'narrowSymbol'}).format(amount); }
  catch (_) { return code + ' ' + Number(amount).toFixed(2); }
 };
 function displayAmount(modal){
  const symbol=text(modal.querySelector('.digages-woodp-order-currency'));
  const context=window.digagesDirectPaymentContext||{};
  const legacyRaw=text(modal.querySelector('.digages-woodp-order-amount-simplified'));
  const raw=legacyRaw||(symbol===context.currency?String(context.amount||''):'');
  const visibleAmount=text(modal.querySelector('.digages-woodp-order-amount'));
  if(!raw||!/^\d+(?:\.\d+)?$/.test(raw))return symbol+' '+visibleAmount;
  const amount=Number(raw);
  if(!Number.isFinite(amount))return symbol+' '+visibleAmount;
  const code=/^[A-Z]{3}$/.test(symbol)?symbol:(symbol===cfg.currencySymbol?cfg.currencyCode:'');
  if(code)return currency(amount,code);
  return symbol+amount.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:Math.max(2,Math.min(20,(raw.split('.')[1]||'').length))});
 }

 const value=n=>{if(!n)return '';const clone=n.cloneNode(true);clone.querySelectorAll('[hidden],[style*="display: none"],[style*="display:none"],.digagescopybank-button,.digagesmobcopy-button,.digagescrypcopy-button').forEach(node=>node.remove());return text(clone);};
 function mount(modal){
  if(modal.dataset.canonicalCheckout)return;
  modal.dataset.canonicalCheckout='1';
  const view=new DigagesCheckout.View(cfg.labels,html=>{const node=document.createElement('div');node.textContent=html.note||'';return node;});
  document.body.append(view.dialog);
  view.dialog.style.setProperty('--dgc-accent',cfg.accent);
  for(const [key,value]of Object.entries(cfg.theme||{}))view.dialog.style.setProperty(key,value);
  let signature='',phase='',lastPhase='',closeAt=0,deadline=0,order='',busy=false,reference='',file=null,loadStarted=0,lastRecordStatus='';
  const state={methods:[],groups:[],phase:'details',proof:{kind:'file',file:null,reference:''},session:{details:{rows:[]}},showSidebar:true};
  function render(){view.render(state);if(state.phase==='proof'&&view.complete)view.complete.disabled=busy||(state.proof.kind==='file'?!file:!reference.trim());}
  function setFile(selected){file=null;state.proof.file=null;if(selected&&/\.(jpe?g|png|webp|pdf)$/i.test(selected.name)&&selected.size>0&&selected.size<=state.session.proofMaxBytes){file=selected;state.proof.file=file;view.renderFile(file);view.feedback.textContent='';}else{view.renderFile(null);view.feedback.textContent=cfg.labels.uploadError;}if(view.complete)view.complete.disabled=!file;}
  view.dialog.addEventListener('dragover',event=>{if(event.target.closest('.dgc-file-chooser'))event.preventDefault();});
  view.dialog.addEventListener('drop',event=>{if(event.target.closest('.dgc-file-chooser')&&!busy){event.preventDefault();setFile(event.dataTransfer.files[0]);}});
  function trigger(selector){const control=modal.querySelector(selector);if(control)jQuery(control).trigger('click');}
  function close(){modal.style.display='none';view.dialog.close();document.body.classList.remove('digages-popup-open','modal-open','no-scroll');}
  function finish(){if(window.redirectUrl)location.assign(window.redirectUrl);else close();}
  async function submit(){
   if(busy)return;
   if(state.session.proofRequired&&(state.proof.kind==='reference'&&!reference.trim()||state.proof.kind==='file'&&!file))return;
   busy=true;view.setBusy(true,cfg.labels.saving);
   const data=new FormData(),context=window.digagesDirectPaymentContext||{};
   data.set('action','digages_upload_screenshot');data.set('nonce',window.digagesPopupAjax?.nonce||'');
   data.set('order_id',context.orderId||order);data.set('order_key',context.orderKey||window.digagesOrderKey||new URLSearchParams(location.search).get('key')||'');
   data.set('payment_method_title',text(modal.querySelector('#step1 .nav-linkt.active')));
   data.set('p2p_cusdetails',modal.querySelector('.tab-pane.active .custbankt,.tab-pane.active .custmmt,.tab-pane.active .custcrt,.tab-pane.active .custp2p')?.innerHTML||'');
   data.set('evidence_type',state.proof.kind==='reference'?'reference':'screenshot');
   if(state.proof.kind==='reference')data.set('transaction_reference',reference.trim());else data.set('screenshot',file);
   try{
    if(state.session.proofRequired){
     const response=await fetch(window.digagesPopupAjax.ajaxurl,{method:'POST',body:data,credentials:'same-origin'}),result=await response.json();
     if(!result.success)throw Error(result.data?.message||result.data||cfg.labels.error);
    }
    const final=new URLSearchParams();for(const key of ['nonce','order_id','order_key','payment_method_title','p2p_cusdetails'])final.set(key,data.get(key));
    final.set('action','digages_update_order_status');final.set('payment_type',(['bank','mobile','crypto','p2p'].find(type=>state.method.id.startsWith('tab-'+type))||''));
    for(const [field,pattern]of [['provider',/bank name|provider|platform/i],['reference',/account number|phone|wallet|account id/i],['holder',/account name|holder/i]])final.set('payment_'+field,state.session.details.rows.find(row=>pattern.test(row.label))?.value||'');
    const saved=await fetch(window.digagesPopupAjax.ajaxurl,{method:'POST',body:final,credentials:'same-origin'}),result=await saved.json();
    if(!result.success||!result.data?.redirect)throw Error(result.data?.message||result.data||cfg.labels.error);
    window.redirectUrl=result.data.redirect;
    phase='success';closeAt=Date.now()+5000;renderSuccess();
   }catch(error){view.feedback.textContent=error.message;}
   finally{busy=false;if(phase!=='success')view.setBusy(false,view.feedback.textContent);}
  }
  function renderSuccess(){busy=false;state.busy=false;state.phase='success';state.result={confirmation:text(modal.querySelector('#step3 .ppsj23'))||cfg.labels.success,message:''};view.setBusy(false,'');render();if(view.autoClose)view.autoClose.textContent=cfg.labels.closes.replace('%s',5);}
  function cancelOrder(){jQuery(modal.querySelector('.digages_add-order-to-cart-button')).data('native-confirm',true).trigger('click').removeData('native-confirm');}
  let expirationHandled=false;
  async function action(name,control){
   if(busy)return;
   if(name==='copy'){try{await navigator.clipboard.writeText(control.dataset.value);control.lastChild.textContent=cfg.labels.copied;}catch(_){view.feedback.textContent=cfg.labels.copyError;}return;}
   if(name==='select'){phase='details';signature='';
    if(control.dataset.methodId.startsWith('account:')){const select=modal.querySelector('#changeSelectionSelect');select.value=control.dataset.methodId.slice(8);jQuery(select).trigger('change');trigger('#proceedToStep1');}
    else trigger('#'+control.dataset.methodId);
   }else if(name==='retry'){loadStarted=Date.now();signature='';phase='loading';state.phase=phase;state.error='';render();jQuery(document).trigger('digages:retry-payment-methods');}
   else if(name==='accounts')trigger('.chaabtnd');
   else if(name==='methods'){phase='methods';state.phase=phase;render();}
   else if(name==='proof'){if(state.session.proofRequired){lastPhase=phase;phase='proof';state.phase=phase;render();}else submit();}
   else if(name==='back'){phase='details';signature='';update();}
   else if(name==='qr'){state.qr=!state.qr;render();}
   else if(name==='close'){
    if(phase==='success'){finish();return;}
    if(cfg.close==='close'){close();return;}
    if(cfg.close==='cancel'){cancelOrder();return;}
    lastPhase=phase;phase='cancel';state.phase=phase;render();
   }else if(name==='continue'){phase=lastPhase||'details';state.phase=phase;render();}
   else if(name==='cancel'){cancelOrder();}
   else if(name==='complete')submit();
   else if(name==='finish')finish();
   else if(name==='remove-file'){file=null;state.proof.file=null;view.renderFile(null);if(view.complete)view.complete.disabled=true;}
   else if(name==='paste'){try{reference=(await navigator.clipboard.readText()).slice(0,190);state.proof.reference=reference;const input=view.body.querySelector('[data-proof-reference]');if(input)input.value=reference;if(view.complete)view.complete.disabled=!reference.trim();}catch(_){view.feedback.textContent=cfg.labels.pasteError;}}
  }
  view.dialog.addEventListener('click',e=>{const control=e.target.closest('[data-action]');if(control){e.preventDefault();action(control.dataset.action,control);}});
  view.dialog.addEventListener('cancel',e=>{e.preventDefault();action('close');});
  view.dialog.addEventListener('input',e=>{if(e.target.matches('[data-proof-reference]')){reference=e.target.value;state.proof.reference=reference;if(view.complete)view.complete.disabled=!reference.trim();}});
  view.dialog.addEventListener('change',e=>{
   if(e.target.matches('[data-proof-mode]')){state.proof.kind=e.target.value;render();}
   if(e.target.matches('[data-proof-file]'))setFile(e.target.files?.[0]);
  });
  function update(){
   if(!modal.isConnected){view.dialog.remove();clearInterval(tick);return;}
   const open=visible(modal);
   if(!open){if(view.dialog.open)view.dialog.close();modal.classList.remove('woodp-canonical-host');signature='';phase='details';loadStarted=0;lastRecordStatus='';return;}
   const id=text(modal.querySelector('.orderNumberDisplay'));
   if(!id)return;
   if(order!==id){expirationHandled=false;order=id;deadline=Date.now()+cfg.minutes*60000;phase='details';signature='';loadStarted=Date.now();}
   modal.classList.add('woodp-canonical-host');
   if(!view.dialog.open)view.dialog.showModal();
   if(['cancel','proof','success','methods','expired'].includes(phase))return;
   const tabs=[...modal.querySelectorAll('#step1 #myTab .nav-linkt')].filter(n=>visible(n.closest('.digages-woodp-nav-linktbg')));
   const selectedTab=tabs.find(n=>n.classList.contains('active'))||tabs[0];
   const paneFor=tab=>{const id=tab?.getAttribute('aria-controls')||tab?.getAttribute('href')?.slice(1);return id?[...modal.querySelectorAll('#step1 #myTabContent .tab-pane')].find(p=>p.id===id):null;};
   const active=paneFor(selectedTab)||modal.querySelector('#step1 #myTabContent .tab-pane.active');
   if(!loadStarted)loadStarted=Date.now();
   const recordStatus=modal.dataset.woodpRecordsStatus||'';
   if(recordStatus==='loading'&&lastRecordStatus!=='loading')loadStarted=Date.now();
   lastRecordStatus=recordStatus;
   const loadFailed=['error','empty'].includes(recordStatus)||Date.now()-loadStarted>=16000;
   const cards=[...(active?.querySelectorAll('.digages-detailspopshow')||[])],card=cards.find(visible)||cards[0];
   const qrImage=card?.nextElementSibling?.querySelector('.digages_woodp_qrcmyImg')||active?.querySelector('.digages_woodp_qrcmyImg');
   const rows=[...(card?.querySelectorAll('.bdttcxt')||[])].map(label=>{const row=label.closest('.rowt')||label.parentElement;return {label:text(label),value:row.querySelector('.digages-woodp-order-currency')&&row.querySelector('.digages-woodp-order-amount')?displayAmount(modal):value(row.querySelector('.bdttcxtw')),copy:!!row.querySelector('[class*="copy"]'),provider:/bank name|platform|provider/i.test(text(label)),emphasis:/amount/i.test(text(label))};}).filter(r=>r.value);
   const rank=row=>/account number|phone|wallet|account id/i.test(row.label)?0:/amount/i.test(row.label)?1:row.provider?2:3;rows.sort((a,b)=>rank(a)-rank(b));
   const accountStep=modal.querySelector('#step4');
   const account=visible(accountStep);
   const nextSignature=JSON.stringify([id,displayAmount(modal),text(modal.querySelector('.tumaz_displayEmail')),rows,tabs.map(n=>[n.id,n.className]),account,card?.dataset,qrImage?.getAttribute('src'),recordStatus,loadFailed]);
   if(signature===nextSignature)return;signature=nextSignature;
   const icon={bank:'bank',mobile:'device-mobile',crypto:'currency-btc',p2p:'users-three'};
   state.methods=tabs.map(tab=>{const pane=paneFor(tab);const candidates=[...(pane?.querySelectorAll('.digages-detailspopshow')||[])];const logoCard=tab.classList.contains('active')?card:(candidates.find(visible)||candidates[0]);return {id:tab.id,name:text(tab),group:tab.id,groupName:text(tab),type:'manual',icon:icon[tab.id.replace('tab-','')],logo:logoCard?.dataset.woodpLogo||''};});
   state.groups=state.methods.map(m=>({id:m.id,label:m.groupName,methods:[m]}));state.method=state.methods.find(m=>m.id===selectedTab?.id)||state.methods[0];
   if(!state.method){phase=loadFailed?'error':'loading';state.error=recordStatus==='empty'?(cfg.labels.noMethods||cfg.labels.error):cfg.labels.error;state.phase=phase;view.summary(displayAmount(modal),text(modal.querySelector('.tumaz_displayEmail')));render();return;}
   state.method.logo=card?.dataset.woodpLogo||'';
   if(card?.querySelector('.chaabtnd'))state.methods.push({...state.method,id:state.method.id+'-additional'});
   const proof=cfg.proof||['file','reference'];state.proof={kind:proof[0]||'file',file,reference};
   state.session={expiresAt:deadline/1000,showTimer:cfg.showTimer,details:{instructions:(card?.dataset.woodpInstructions||cfg.instructions).replaceAll('[Amount]',displayAmount(modal)),rows,logo:card?.dataset.woodpLogo||'',note:cfg.note,qr:{image:qrImage?.getAttribute('src')||'',display:card?.dataset.woodpQrDisplay||'default',link:qrImage?.closest('a')?.href||''}},proofRequired:proof.length>0,proofOptions:proof,proofMaxBytes:cfg.maxBytes};
   state.qr=!!state.session.details.qr.image&&['qrcodefirst','onlyqrcode'].includes(state.session.details.qr.display);
   if(account){state.methods=[...modal.querySelectorAll('#changeSelectionSelect option')].map(o=>({id:'account:'+o.value,name:o.textContent,group:state.method.group,groupName:state.method.groupName,type:'manual',icon:state.method.icon}));phase='accounts';}else phase=['error','empty'].includes(recordStatus)?'error':recordStatus==='loading'?(loadFailed?'error':'loading'):rows.length||state.session.details.qr.image?'details':loadFailed?'error':'loading';
   state.error=recordStatus==='empty'?(cfg.labels.noMethods||cfg.labels.error):cfg.labels.error;
   state.phase=phase;
   view.summary(displayAmount(modal),text(modal.querySelector('.tumaz_displayEmail')));
   render();
  }
  const observer=new MutationObserver(()=>requestAnimationFrame(update));observer.observe(modal,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['class','style','data-woodp-records-status']});
  const tick=setInterval(()=>{
   update();if(!view.dialog.open)return;
   if(phase==='success'){const seconds=Math.max(0,Math.ceil((closeAt-Date.now())/1000));if(view.autoClose)view.autoClose.textContent=cfg.labels.closes.replace('%s',seconds);if(!seconds)finish();}
   else if(deadline){const seconds=Math.max(0,Math.ceil((deadline-Date.now())/1000));view.time.textContent=Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0');if(!seconds&&!busy&&!expirationHandled&&phase!=='expired'&&cfg.expiration!=='none'){expirationHandled=true;if(cfg.expiration==='cancel'){cancelOrder();return;}if(cfg.expiration==='close'){close();return;}phase='expired';state.phase=phase;render();}}
  },500);update();
 }
 function scan(){document.querySelectorAll('#exampleModal').forEach(mount);}
 new MutationObserver(scan).observe(document.body,{childList:true,subtree:true});scan();
})();
