(function(){
'use strict';
function bind(){
 const panel=document.querySelector('[data-popup-preferences]'),catalogNode=document.querySelector('[data-popup-logo-catalog]');
 if(!panel||!catalogNode?.textContent)return false;if(panel.dataset.bound)return true;panel.dataset.bound='1';
 const input=panel.querySelector('[data-popup-logo]'),preview=panel.querySelector('[data-popup-logo-preview]'),remove=panel.querySelector('[data-popup-logo-remove]');
 const setLogo=url=>{input.value=url;preview.replaceChildren();if(url){const img=document.createElement('img');img.src=url;img.alt='';preview.append(img);}remove.hidden=!url;};
 const library=document.querySelector('.dpwp-popup-logo-dialog'),grid=library.querySelector('[data-popup-logo-grid]'),search=library.querySelector('input');
 let catalog=[];try{catalog=JSON.parse(catalogNode.textContent);}catch(_){}
 function draw(){grid.replaceChildren();const query=search.value.trim().toLowerCase();for(const logo of catalog.filter(item=>(item.name||'').toLowerCase().includes(query)).slice(0,200)){const button=document.createElement('button');button.type='button';const img=document.createElement('img');img.src=logo.url;img.alt='';const title=document.createElement('span');title.textContent=logo.name;button.append(img,title);button.addEventListener('click',()=>{setLogo(logo.url);library.close();});grid.append(button);}}
 panel.querySelector('[data-popup-logo-library]').addEventListener('click',()=>{draw();library.showModal();search.focus();});search.addEventListener('input',draw);
 library.querySelector('[data-popup-library-close]').addEventListener('click',()=>library.close());
 panel.querySelector('[data-popup-logo-upload]').addEventListener('click',()=>{if(!window.wp?.media)return;const frame=wp.media({title:'Choose payment method logo',multiple:false,library:{type:'image'}});frame.on('select',()=>setLogo(frame.state().get('selection').first().toJSON().url));frame.open();});remove.addEventListener('click',()=>setLogo(''));
 const proofs=Array.from(panel.querySelectorAll('[name="woodp_popup_preferences[proof][]"]'));
 const update=()=>{const count=proofs.filter(field=>field.checked).length;panel.querySelector('[data-proof-summary]').textContent=count+' selected';proofs[0]?.setCustomValidity('');};
 for(const field of proofs)field.addEventListener('change',update);update();
 const details=panel.querySelector('.dpwp-proof-select');document.addEventListener('click',event=>{if(!details.contains(event.target))details.open=false;});
 return true;
}
if(!bind()){const observer=new MutationObserver(()=>{if(bind())observer.disconnect();});observer.observe(document.documentElement,{childList:true,subtree:true,characterData:true});document.addEventListener('DOMContentLoaded',()=>{bind();observer.disconnect();},{once:true});}
})();
