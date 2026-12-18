/* Host events for the DPWP editor shell. */
(()=>{'use strict';const form=document.getElementById('woodp-payment-method-form');if(!form)return;
 const options=JSON.parse(document.querySelector('[data-card-options]').textContent);
 function addFee(fee = {type: 'fixed', value: ''}) {
  const row = document.createElement('div');
  row.className = 'woodp-fee-row';
  row.innerHTML = '<span class="woodp-fee-select-wrap">' +
   '<select class="digages_general_form_selectqr woodp-fee-type" aria-label="Fee type">' +
   '<option value="fixed">Fixed</option><option value="percentage">Percentage</option></select>' +
   '<i class="ph ph-caret-down" aria-hidden="true"></i></span>' +
   '<input type="number" min="0" step="0.01" class="digages-onboard-addacnt-popup-input woodp-fee-value" aria-label="Fee amount" placeholder="Enter value">' +
   '<button type="button" class="woodp-remove-fee" aria-label="Remove fee"><i class="ph ph-x" aria-hidden="true"></i></button>';
  row.querySelector('select').value = fee.type;
  row.querySelector('input').value = fee.value;
  row.querySelector('button').addEventListener('click', () => row.remove());
  form.querySelector('.woodp-fee-list').append(row);
 }
 for(const fee of options.fees||[])addFee(fee);
 form.querySelector('.woodp-add-fee')?.addEventListener('click',()=>addFee());
 form.addEventListener('submit',()=>{form.elements.fees.value=JSON.stringify([...form.querySelectorAll('.woodp-fee-row')].map(row=>({type:row.querySelector('select').value,value:row.querySelector('input').value})).filter(fee=>fee.value!==''));});
 WoodpMethodLogos.load(form,options);
 form.addEventListener('click',event=>{const tab=event.target.closest('[data-card-panel]');if(tab){for(const button of form.querySelectorAll('[data-card-panel]'))button.setAttribute('aria-selected',String(button===tab));for(const panel of form.querySelectorAll('[data-dpwp-method-panel-content]'))panel.hidden=panel.dataset.dpwpMethodPanelContent!==tab.dataset.cardPanel;}});
 form.addEventListener('change',event=>{if(event.target.name.endsWith('_mode'))for(const panel of form.querySelectorAll('[data-card-mode]'))panel.hidden=panel.dataset.cardMode!==event.target.value;});
 form.addEventListener('click',event=>{const upload=event.target.closest('[data-method-logos] label');if(!upload)return;event.preventDefault();const node=upload.closest('[data-method-logos]'),role=WoodpMethodLogos.next(node);if(!role)return;const frame=wp.media({title:'Choose image',library:{type:'image'},multiple:false});frame.on('select',()=>{const image=frame.state().get('selection').first().toJSON();WoodpMethodLogos.set(node,role,image.url,image.filename||image.title,image.filesizeInBytes||0);});frame.on('open',()=>document.body.classList.add('woodp-media-picker-open'));frame.on('close',()=>document.body.classList.remove('woodp-media-picker-open'));document.body.classList.add('woodp-media-picker-open');frame.open();});
 form.addEventListener('woodp:select-logo',event=>{WoodpMethodLogos.set(WoodpMethodLogos.field(form),event.detail.placement,event.detail.url,event.detail.name);});
form.querySelector('.dpwp-paystack-test')?.addEventListener('click',async event=>{const button=event.currentTarget,status=form.querySelector('[data-gateway-test-status]'),mode=form.querySelector('[name=paystack_mode]:checked')?.value||'test';button.disabled=true;status.textContent='Testing connection…';const data=new URLSearchParams({action:'woodp_test_paystack',_wpnonce:form.elements._wpnonce.value,mode,secret:form.elements['secret_'+mode]?.value||''});try{const response=await fetch(window.ajaxurl,{method:'POST',body:data,credentials:'same-origin'}),result=await response.json();status.textContent=result.data?.message||'The connection could not be tested.';}catch(_){status.textContent='The connection could not be tested. Please try again.';}finally{button.disabled=false;}});
})();
