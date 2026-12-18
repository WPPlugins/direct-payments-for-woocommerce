/* Two independent logo slots, using the existing payment-method upload row. */
(function(){
 'use strict';
 const roles=['default','checkout'];
 const label=role=>role==='default'?'Checkout logo':'Popup Logo';
 const field=form=>form?.querySelector('[data-method-logos]');
 function normalize(value){const result={};for(const role of roles)if(value?.[role]?.url)result[role]=value[role];return result;}
 function read(node){try{return normalize(JSON.parse(node.querySelector('[name=method_logos]').value));}catch(_){return {};}}
 function fromAccount(account){if(account.method_logos&&typeof account.method_logos==='object')return normalize(account.method_logos);const result={};if(account.checkout_logo)result[account.logo_placement==='checkout'?'checkout':'default']={url:account.checkout_logo,name:account.logo_name||'',size:account.logo_size||0};return result;}
 function next(node){const data=read(node);return roles.find(role=>!data[role]?.url)||null;}
 function render(node,data){
  data=normalize(data);
  node.querySelector('[name=method_logos]').value=JSON.stringify(data);
  const slot=node.querySelector('.woodp-upload-preview-slot');slot.replaceChildren();
  for(const role of roles){const entry=data[role];if(!entry?.url)continue;
   const row=document.createElement('div');row.className='dpwp-method-upload-file';row.dataset.logoRole=role;
   const img=document.createElement('img');img.src=entry.url;img.alt='';
   const name=document.createElement('span'),strong=document.createElement('strong');strong.textContent=entry.name||entry.url.split('/').pop().split('?')[0];name.append(strong);
   if(entry.size){const small=document.createElement('small');small.textContent=Math.max(1,Math.round(entry.size/1024))+' KB';name.append(small);}
   const select=document.createElement('select');select.dataset.noEnhance='';select.setAttribute('aria-label','Logo placement');for(const r of roles){const o=document.createElement('option');o.value=r;o.textContent=label(r);select.append(o);}select.value=role;
   select.addEventListener('change',()=>{const other=select.value;if(other===role)return;const current=read(node),previous=current[other];current[other]=current[role];if(previous?.url)current[role]=previous;else delete current[role];render(node,current);});
   const remove=document.createElement('button');remove.type='button';remove.className='woodp-logo-remove';remove.setAttribute('aria-label','Remove '+label(role));remove.textContent='×';remove.addEventListener('click',()=>{const current=read(node);delete current[role];render(node,current);});
   row.append(img,name,select,remove);slot.append(row);
  }
  const full=!next(node);
  const browse=node.querySelector('[data-woodp-browse-logos]');if(browse)browse.disabled=full;
  const input=node.querySelector('input[type=file]');if(input)input.disabled=full;
  const upload=node.querySelector('label');if(upload){upload.setAttribute('aria-disabled',String(full));upload.title=full?'Remove a logo before adding another.':'';}

 }
 function set(node,role,url,name,size){if(!node||!url)return;const data=read(node),available=next(node);if(!available)return;const destination=roles.includes(role)&&!data[role]?.url?role:available;data[destination]={url,name:name||'',size:Number(size)||0};render(node,data);}
 window.WoodpMethodLogos={field,read,fromAccount,next,render,set,load(form,account){const node=field(form);if(node)render(node,fromAccount(account||{}));},reset(form){const node=field(form);if(node)render(node,{});}};
})();