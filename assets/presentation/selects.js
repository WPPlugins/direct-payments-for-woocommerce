/* Shared searchable Select UI. Native selects remain the value source for WordPress and onboarding forms. */
(() => {
 'use strict';
 document.addEventListener('click',function(event){const option=event.target.closest('.dpwp-select-option');if(!option)return;const popup=option.closest('.dpwp-select-popover');const instance=[...instances].find(x=>x.popup===popup);if(!instance||!instance.select.hasAttribute('data-free-payment-methods'))return;const value=option.dataset.value;const selected=[...instance.select.selectedOptions].filter(o=>o.value);if(selected.length&&!selected.some(o=>o.value===value)){event.preventDefault();event.stopImmediatePropagation();window.dpwpProFeatures?.open('multiple_methods',instance.button);}},true);
 const SIZE=40;
 let current=null;
 const instances=new Set();
 function close(widget){
   if(!widget)return;
   if(typeof widget.popup.hidePopover==='function'&&widget.popup.matches(':popover-open'))widget.popup.hidePopover();widget.popup.hidden=true;widget.button.setAttribute('aria-expanded','false');
   if(current===widget)current=null;
 }
 function options(select){
   return Array.from(select.options).map(opt=>({value:opt.value,label:opt.textContent.trim(),disabled:opt.disabled,selected:opt.selected}));
 }
 function label(select){
   const selected=options(select).filter(o=>o.selected);
   if(select.multiple)return selected.length ? (selected.length<=2?selected.map(o=>o.label).join(', '):selected.length+' selected') : (select.dataset.placeholder||'Choose options');
   return selected[0]?.label||select.dataset.placeholder||select.options[0]?.textContent||'Choose an option';
 }
 function enhance(select){
   if(select.dataset.dpwpSelectEnhanced||select.closest('.dpwp-enhanced-select')||select.dataset.noEnhance!==undefined)return;
   if(select.closest('.wp-editor-wrap,.select2-container,.select2-selection,[data-product-results],.dpwp-currency-options'))return;
   if(select.classList.contains('select2-hidden-accessible')||select.classList.contains('woocommerce-product-search'))return;
   if(select.id==='wp-admin-bar-search')return;
   const paymentMethods=select.hasAttribute('data-payment-methods');
   const showCheckboxes=select.multiple||paymentMethods;
   if(select.closest('#wpadminbar,#adminmenuwrap,#screen-meta, .wp-core-ui .media-modal'))return;
   const root=document.createElement('div');root.className='dpwp-enhanced-select'+(select.multiple?' is-multiple':'');
   select.before(root);root.append(select);
   select.dataset.dpwpSelectEnhanced='1';
   select.classList.add('dpwp-native-select');
   select.tabIndex=-1;
   if(select.hasAttribute('aria-label'))select.setAttribute('aria-hidden','true');
   const button=document.createElement('button');button.type='button';button.className='dpwp-select-trigger';
   button.setAttribute('aria-haspopup','listbox');button.setAttribute('aria-expanded','false');
   const caption=document.createElement('span');caption.className='dpwp-select-caption';button.append(caption);
   const caret=document.createElement('i');caret.className='ph ph-caret-down';caret.setAttribute('aria-hidden','true');button.append(caret);
   const popup=document.createElement('div');
   popup.className='dpwp-select-popover'+(paymentMethods?' dpwp-payment-method-options':'');
   popup.hidden=true;
   const search=document.createElement('input');
   search.type='search';
   search.className='dpwp-select-search';
   search.placeholder=paymentMethods?'Search payment methods':'Search options';
   search.setAttribute('aria-label',search.placeholder);
   const list=document.createElement('div');list.className='dpwp-select-options';list.setAttribute('role','listbox');if(select.multiple)list.setAttribute('aria-multiselectable','true');
   const empty=document.createElement('div');empty.className='dpwp-select-empty';empty.hidden=true;empty.textContent='No options found';
   popup.append(search,list,empty);root.append(button);const dialog=select.closest('dialog');(dialog||document.body).append(popup);if(dialog&&typeof popup.showPopover==='function')popup.setAttribute('popover','manual');
   const instance={root,select,button,popup,list,search,empty,offset:0,items:[],query:''};if(dialog)dialog.addEventListener('close',()=>close(instance));
   const placePopup=()=>{
     if(popup.hidden)return;
     const rect=button.getBoundingClientRect();
     const vw=document.documentElement.clientWidth, vh=window.innerHeight;
     const width=Math.min(400,Math.max(rect.width,220),Math.max(180,vw-16));
     let left=Math.min(Math.max(8,rect.left),Math.max(8,vw-width-8));
     const below=vh-rect.bottom-10,above=rect.top-10;
     const up=below<180 && above>below;
     const height=Math.min(322,Math.max(120,up?above:below));
     popup.style.position='fixed';
     popup.style.width=width+'px';
     popup.style.left=left+'px';
     popup.style.right='auto';
     popup.style.maxHeight=height+'px';
     popup.style.top=up?'auto':Math.max(8,rect.bottom+3)+'px';
     popup.style.bottom=up?Math.max(8,vh-rect.top+3)+'px':'auto';
     list.style.maxHeight=Math.max(40,height-70)+'px';
   };
   const update=()=>{
     caption.textContent=label(select);
     const name=select.getAttribute('aria-label');
     if(name)button.setAttribute('aria-label',name+': '+caption.textContent);
     button.disabled=select.disabled;
     root.classList.toggle('is-disabled',select.disabled);
   };
   function append(reset){
     if(reset){instance.offset=0;list.replaceChildren();}
     const matches=instance.items.filter(item=>
       (!paymentMethods||item.value!=='') &&
       (!instance.query||(item.label+' '+item.value).toLowerCase().includes(instance.query))
     );
     const chunk=matches.slice(instance.offset,instance.offset+SIZE);
     const fragment=document.createDocumentFragment();
     for(const item of chunk){
       const option=document.createElement('button');option.type='button';option.className='dpwp-select-option';
       option.setAttribute('role','option');option.setAttribute('aria-selected',String(item.selected));
       option.disabled=item.disabled;option.dataset.value=item.value;
       if(showCheckboxes){
         const check=document.createElement('span');
         check.className='dpwp-select-check';
         check.textContent=item.selected?'✓':'';
         check.setAttribute('aria-hidden','true');
         option.append(check);
       }
       option.append(document.createTextNode(item.label));
       fragment.append(option);
     }
     list.append(fragment);instance.offset+=chunk.length;
     empty.hidden=matches.length!==0;
     list.dataset.hasMore=String(instance.offset<matches.length);
   }
   const refresh=()=>{instance.items=options(select);update();if(!popup.hidden)append(true);};
   select.addEventListener('dpwp-select-refresh',refresh);
   select.addEventListener('change',()=>{
     if(select.multiple && select.matches('[data-method-country],[data-logo-country]')){const previous=select._countrySelection||[''],values=[...select.selectedOptions].map(o=>o.value);if(values.includes('')&&values.length>1){for(const option of select.options)option.selected=previous.includes('')?option.value!=='':option.value==='';}select._countrySelection=[...select.selectedOptions].map(o=>o.value);}

     if(!paymentMethods){refresh();return;}
     instance.items=options(select);
     update();
     // Keep the search, scroll position and keyboard focus while selections change.
     const selected=new Set(Array.from(select.selectedOptions,option=>option.value));
     for(const row of list.children){
       const checked=selected.has(row.dataset.value);
       row.setAttribute('aria-selected',String(checked));
       row.querySelector('.dpwp-select-check').textContent=checked?'✓':'';
     }
   });
   button.addEventListener('click',()=>{
     if(select.disabled)return;
     if(current && current!==instance)close(current);
     popup.hidden=!popup.hidden;button.setAttribute('aria-expanded',String(!popup.hidden));
     if(!popup.hidden){if(popup.hasAttribute('popover'))popup.showPopover();current=instance;instance.query='';search.value='';refresh();placePopup();search.focus();}
     else{if(typeof popup.hidePopover==='function'&&popup.matches(':popover-open'))popup.hidePopover();if(current===instance)current=null;}
   });
   search.addEventListener('input',()=>{instance.query=search.value.trim().toLowerCase();append(true);});
   list.addEventListener('scroll',()=>{
     if(list.dataset.hasMore==='true'&&list.scrollTop+list.clientHeight>=list.scrollHeight-42)append(false);
   },{passive:true});
   list.addEventListener('click',event=>{
     const option=event.target.closest('.dpwp-select-option');if(!option||option.disabled)return;
     const selected=Array.from(select.options).find(o=>o.value===option.dataset.value);if(!selected)return;
     if(select.multiple && select.matches('[data-method-country],[data-logo-country]')){
       // Normalize All Countries before input/change listeners filter the grid.
       if(selected.value===''){for(const item of select.options)item.selected=item.value==='';}
       else{selected.selected=!selected.selected;for(const item of select.options){if(item.value==='')item.selected=![...select.selectedOptions].some(o=>o.value!=='');}}
       select._countrySelection=[...select.selectedOptions].map(o=>o.value);
     }else if(select.multiple){selected.selected=!selected.selected;}
     else{select.value=selected.value;}
     select.dispatchEvent(new Event('input',{bubbles:true}));
     select.dispatchEvent(new Event('change',{bubbles:true}));
     if(!select.multiple&&!paymentMethods){close(instance);button.focus();}
   });
   const onKeydown=event=>{
     if(event.key==='Escape'){if(!popup.hidden){event.stopPropagation();event.preventDefault();close(instance);button.focus();}}
     if(popup.hidden)return;
     if(event.key==='ArrowDown'||event.key==='ArrowUp'){
       event.preventDefault();const valid=Array.from(list.querySelectorAll('.dpwp-select-option:not(:disabled)'));
       if(!valid.length)return;
       const index=valid.indexOf(document.activeElement);
       valid[(index+(event.key==='ArrowDown'?1:-1)+valid.length)%valid.length].focus();
     }
   };
   root.addEventListener('keydown',onKeydown);
   popup.addEventListener('keydown',onKeydown);
   window.addEventListener('resize',placePopup);
   window.addEventListener('scroll',placePopup,true);
   const watcher=new MutationObserver(()=>refresh());
   watcher.observe(select,{childList:true,subtree:true,attributes:true,attributeFilter:['selected','disabled']});
   instance.dispose=()=>{
     close(instance);
     watcher.disconnect();
     popup.remove();
     window.removeEventListener('resize',placePopup);
     window.removeEventListener('scroll',placePopup,true);
     instances.delete(instance);
   };
   instances.add(instance);
   refresh();
 }
 function scan(root){
   if(!document.body?.classList.contains('dpwp-admin')&&!document.body?.classList.contains('dpwp-select-ui-onboarding'))return;
   const selects=root.querySelectorAll?.('select')||[];
   selects.forEach(enhance);
   if(root.matches?.('select'))enhance(root);
 }
 document.addEventListener('click',event=>{if(current&&!current.root.contains(event.target)&&!current.popup.contains(event.target))close(current);},true);
 const start=()=>{
   scan(document);
   let scheduled=false;
   const observer=new MutationObserver(records=>{
     if(scheduled)return;
     if(records.every(x=>!x.addedNodes.length&&!x.removedNodes.length))return;
     scheduled=true;
     requestAnimationFrame(()=>{
       scheduled=false;
       instances.forEach(instance=>{if(!instance.root.isConnected)instance.dispose();});
       scan(document);
     });
   });
   observer.observe(document.getElementById('wpcontent')||document.body,{childList:true,subtree:true});
   window.dpwpRefreshSelects=()=>scan(document);
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();