/* Wizard navigation and presentation; the shared account editor owns account controls. */
(()=>{'use strict';
 const manager=document.getElementById('woodp-wizard-method-manager');if(manager)document.body.append(manager);
 const root=document.getElementById('digages-content');if(!root)return;
 const cfg=window.woodpWizardDesign||{steps:{}},steps=Object.entries(cfg.steps);
 function navigate(event,page){event.preventDefault();event.stopPropagation();if(typeof window.digagesLoadOnboardingPage==='function')window.digagesLoadOnboardingPage(page);}
 root.addEventListener('click',event=>{
  const menuToggle=event.target.closest('.dropdown-toggle');
  if(menuToggle){const menu=menuToggle.parentElement.querySelector('.action-dropdown'),opening=menu&&getComputedStyle(menu).display==='none';root.querySelectorAll('.action-dropdown').forEach(item=>item.style.display='none');if(menu)menu.style.display=opening?'block':'none';event.preventDefault();event.stopImmediatePropagation();return;}
  const trigger=event.target.closest('.digages-onboard-addacnt-popup-trigger');if(!trigger)return;
  root.querySelectorAll('.action-dropdown').forEach(item=>item.style.display='none');
  const accordion=trigger.closest('details'),name=(trigger.dataset.target||'')+' '+trigger.className;
  const type=accordion?.dataset.woodpAccountType||(name.includes('bank')?'bank':name.includes('mobile')?'mobile':name.includes('crypto')?'crypto':'p2p');
  const request={type};if(trigger.dataset.index!==undefined)request.index=trigger.dataset.index;if(trigger.dataset.tab==='qrcode')request.panel='qr';
  event.preventDefault();event.stopImmediatePropagation();
  document.dispatchEvent(new CustomEvent('woodp:open-method-editor',{detail:request}));
 },true);
 document.addEventListener('click',event=>{if(!event.target.closest('.dropdown-toggle,.action-dropdown'))root.querySelectorAll('.action-dropdown').forEach(menu=>menu.style.display='none');});
 root.addEventListener('keydown',event=>{if((event.key==='Enter'||event.key===' ')&&event.target.matches('.dropdown-toggle')){event.preventDefault();event.target.click();}});
 function decorate(){
  const stage=root.querySelector('[data-woodp-step]')||root;if(stage.dataset.woodpDesignReady)return;stage.dataset.woodpDesignReady='true';window.scrollTo(0,0);
  const step=stage.dataset.woodpStep||'home';
  stage.querySelectorAll('.digages-onboard-skip-setup-top,.digages-onboard-skip-setup>a').forEach(link=>{if(step!=='success')link.textContent=cfg.skip||'Skip';});
  if(step==='home'){stage.querySelector(':scope>div:first-child')?.classList.add('digages-onboard-logo-holder');return;}
  if(step==='addaccountsmain')Array.from(stage.querySelectorAll('details')).slice(0,4).forEach((item,index)=>item.dataset.woodpAccountType=['bank','mobile','crypto','p2p'][index]);
  stage.querySelectorAll('.dropdown-toggle').forEach(toggle=>{toggle.setAttribute('role','button');toggle.setAttribute('tabindex','0');toggle.setAttribute('aria-label','Account actions');});
  const index=steps.findIndex(([id])=>id===step);if(index<0)return;
  const header=stage.querySelector('.digages-onboard-container-topme');
  if(header){const back=document.createElement('button');back.type='button';back.className='woodp-wizard-back';const icon=document.createElement('i');icon.className='ph ph-caret-left';icon.setAttribute('aria-hidden','true');back.append(icon,document.createTextNode(cfg.back||'Back'));back.addEventListener('click',e=>navigate(e,index?steps[index-1][0]:'home'));header.prepend(back);}
  const nav=document.createElement('nav');nav.className='woodp-wizard-steps';nav.setAttribute('aria-label','Setup steps');
  steps.forEach(([id,label],at)=>{const button=document.createElement('button');button.type='button';const icon=document.createElement('i');icon.className='ph '+(at<index?'ph-check':'ph-circle');icon.setAttribute('aria-hidden','true');const text=document.createElement('span');text.textContent=label;button.append(icon,text);button.disabled=at>=index;if(at===index)button.setAttribute('aria-current','step');if(at<index)button.className='is-complete';button.addEventListener('click',e=>navigate(e,id));nav.append(button);});
  stage.insertBefore(nav,stage.querySelector('.digages-onboard-mainnewconta'));
  const progress=stage.querySelector('[class^="digages-onboard-progress"]');if(progress){const percent=Math.round(100*(index+1)/steps.length);progress.style.setProperty('width',percent+'%','important');progress.setAttribute('role','progressbar');progress.setAttribute('aria-valuemin','0');progress.setAttribute('aria-valuemax','100');progress.setAttribute('aria-valuenow',String(percent));}
 }
 new MutationObserver(decorate).observe(root,{childList:true,subtree:true});decorate();
})();
