(()=>{'use strict';
 const overrides=window.woodpFrontendMessages;
 if(overrides&&window.wp?.hooks){wp.hooks.addFilter('i18n.gettext','woodp/frontend-messages',(translated,text,domain)=>{
  if(domain!=='direct-payments-for-woocommerce')return translated;
  if(Object.hasOwn(overrides,text))return overrides[text];
  // Legacy button templates translate complete HTML strings; change their text nodes only.
  if(text.includes('<')){const template=document.createElement('template');template.innerHTML=translated;const walker=document.createTreeWalker(template.content,NodeFilter.SHOW_TEXT);let node,changed=false;while((node=walker.nextNode())){const key=node.textContent.trim();if(Object.hasOwn(overrides,key)){node.textContent=node.textContent.replace(key,overrides[key]);changed=true;}}if(changed)return template.innerHTML;}
  return translated;
 });}
 function start(){const search=document.querySelector('[data-woodp-message-search]');if(!search)return;const filter=()=>{const query=search.value.trim().toLocaleLowerCase();document.querySelectorAll('.woodp-message-group').forEach(group=>{let matches=0;group.querySelectorAll('.woodp-message-field').forEach(field=>{const match=!query||(field.textContent+' '+field.querySelector('textarea').value).toLocaleLowerCase().includes(query);field.hidden=!match;if(match)matches++;});group.hidden=matches===0;if(query)group.open=matches>0;});};search.addEventListener('input',filter);filter();}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
