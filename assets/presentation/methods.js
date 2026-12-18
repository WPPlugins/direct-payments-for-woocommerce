/* View-only behavior shared by the chooser and editor. Existing save handlers own all data. */
(() => {
 'use strict';
 const chooser=document.getElementById('woodp-method-chooser'),drawer=document.getElementById('woodp-payment-method-drawer'),form=document.getElementById('woodp-payment-method-form');
 if(!chooser||!form)return;
 chooser.addEventListener('click',event=>{const control=event.target.closest('[data-type="stripe"],[data-type="paystack"]');if(!control)return;event.preventDefault();event.stopImmediatePropagation();const url=new URL(window.digagesPaymentMethodsAdmin.gatewayUrl);url.searchParams.set('provider',control.dataset.type);location.assign(url);},true);
 const cards=[...chooser.querySelectorAll('.woodp-popular-method')],custom=[...chooser.querySelectorAll('.dpwp-method-blank-grid [data-type]')],search=chooser.querySelector('[data-woodp-method-search]'),country=chooser.querySelector('[data-woodp-method-country]'),size=chooser.querySelector('[data-woodp-method-size]'),prev=chooser.querySelector('[data-woodp-method-prev]'),next=chooser.querySelector('[data-woodp-method-next]');
 let type='all',page=0,showCustom=false;
 function render(){
  const selected=[...country.selectedOptions].map(o=>o.value).filter(Boolean),query=search.value.trim().toLocaleLowerCase(),active=Boolean(query||selected.length),region=[...country.selectedOptions].filter(o=>o.value).map(o=>o.textContent).join(', ');
  const filtered=cards.filter(card=>(type==='all'||card.dataset.methodType===type)&&(!query||card.textContent.toLocaleLowerCase().includes(query)||card.dataset.methodCountries.split(' ').some(code=>[...country.options].some(o=>o.value===code&&o.textContent.toLocaleLowerCase().includes(query))))&&(!selected.length||!card.dataset.methodCountries||selected.some(code=>card.dataset.methodCountries.split(' ').includes(code))));
  const perPage=Number(size.value);page=Math.max(0,Math.min(page,Math.ceil(filtered.length/perPage)-1));
  cards.forEach(c=>c.hidden=true);filtered.slice(page*perPage,(page+1)*perPage).forEach(c=>c.hidden=false);
  chooser.classList.toggle('is-searching',active);chooser.classList.toggle('is-category',type!=='all'&&!active&&filtered.length>0);
  chooser.querySelector('.woodp-chooser-empty').hidden=filtered.length>0;
  chooser.querySelector('.woodp-ui-search-results').hidden=!active||!filtered.length;
  chooser.querySelector('[data-woodp-query]').textContent='“'+(query||region)+'”';
  chooser.querySelector('[data-woodp-search-back]').hidden=!active;
  chooser.querySelector('[data-woodp-search-clear]').hidden=!query;
  chooser.querySelector('[data-woodp-search-submit]').hidden=!query;
  chooser.querySelector('[data-woodp-custom-toggle]').setAttribute('aria-expanded',String(showCustom));
  chooser.querySelector('.woodp-custom-types').hidden=(active&&filtered.length>0&&!showCustom)||type==='automatic';
  custom.forEach(c=>{c.hidden=filtered.length>0&&!active&&type!=='all'&&c.dataset.type!==type;});
  chooser.querySelectorAll('[data-custom-label]').forEach(c=>{c.hidden=type==='all'||active;});
  chooser.querySelector('.dpwp-chooser-pagination').hidden=!filtered.length;
  chooser.querySelector('.woodp-preset-grid').classList.toggle('has-custom-options',!chooser.querySelector('.woodp-custom-types').hidden);
  chooser.querySelector('[data-woodp-method-count]').textContent=filtered.length?`${page*perPage+1} – ${Math.min((page+1)*perPage,filtered.length)} of ${filtered.length}`:'0';
  prev.disabled=page===0;next.disabled=(page+1)*perPage>=filtered.length;
  chooser.querySelectorAll('[data-woodp-method-filter]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.woodpMethodFilter===type)));
 }
 chooser.addEventListener('click',e=>{const f=e.target.closest('[data-woodp-method-filter]');if(f){type=f.dataset.woodpMethodFilter;page=0;render();}if(e.target.closest('[data-woodp-custom-toggle]')){showCustom=!showCustom;render();}if(e.target.closest('[data-woodp-search-clear],[data-woodp-search-back]')){search.value='';country.value='';country.dispatchEvent(new Event('dpwp-select-refresh'));page=0;showCustom=false;render();}if(e.target.closest('[data-woodp-search-submit]'))render();});
 search.addEventListener('input',()=>{page=0;showCustom=false;render();});country.addEventListener('change',()=>{page=0;render();});size.addEventListener('change',()=>{page=0;render();});prev.addEventListener('click',()=>{page--;render();});next.addEventListener('click',()=>{page++;render();});render();
 const definitions={bank:['Bank Account','Bank Transfer','bank','Transfer to your bank account.'],mobile:['Mobile Money','Mobile Money','device-mobile','Receive payments through your mobile money account.'],p2p:['P2P Platform','Peer-to-Peer','users-three','Receive payments through your peer-to-peer account.'],crypto:['Crypto','Crypto','graph','Receive cryptocurrency payments to your wallet.']};
 function summary(){
  const type=form.elements.account_type.value,def=definitions[type]||definitions.bank,provider=form.elements.provider_name.value.trim(),name=provider||def[0];
  const set=(sel,value)=>{const node=form.querySelector(sel);if(node&&node.textContent!==value)node.textContent=value;};
  set('[data-woodp-summary-name]',name);set('[data-woodp-summary-type]',def[1]);set('[data-woodp-summary-help]',def[3]);
  const icon=form.querySelector('[data-woodp-summary-icon] i');icon.className='ph ph-'+def[2];
  const editing=Boolean(form.elements.record_index.value);if(drawer.classList.contains('is-editing')!==editing)drawer.classList.toggle('is-editing',editing);
 }
 let queued=false;new MutationObserver(()=>{if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;summary();});}).observe(drawer,{attributes:true,attributeFilter:['class','style']});
 form.addEventListener('input',summary);form.addEventListener('change',summary);summary();
})();
