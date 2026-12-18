/* DPWP checkout controller with a WooCommerce order service. */
(()=>{'use strict';const cfg=window.woodpCardPayment;if(!cfg)return;let stripe,elements,payment;
 async function post(action){const data=new URLSearchParams({action,nonce:cfg.nonce,order_id:cfg.orderId,order_key:cfg.orderKey});const response=await fetch(cfg.ajaxUrl,{method:'POST',body:data,credentials:'same-origin'}),json=await response.json();if(!json.success)throw Error(json.data?.message||cfg.labels.error);return json.data;}
 const dialog=new DigagesCheckout.Dialog({labels:cfg.labels,theme:cfg.theme,prepare:()=>post('woodp_card_prepare'),complete:()=>post('woodp_card_confirm'),gateway:{
  async mount(method,session,host){if(cfg.provider!=='stripe'){host.textContent=cfg.labels.gatewayContinue;return;}stripe=Stripe(session.publishableKey);elements=stripe.elements({clientSecret:session.clientSecret,appearance:DigagesCheckout.StripeUI.appearance(cfg)});payment=elements.create('payment',DigagesCheckout.StripeUI.paymentOptions(session));payment.mount(host);},
  async pay(method,session){if(cfg.provider==='paystack'){location.assign(session.authorizationUrl);return;}const result=await stripe.confirmPayment({elements,confirmParams:{return_url:session.returnUrl,payment_method_data:{billing_details:{email:session.email,name:session.name}}},redirect:'if_required'});if(result.error)throw Error(result.error.message);return post('woodp_card_confirm');},
  unmount(){payment?.destroy();payment=null;}
 },onFinish:result=>{if(result?.redirect)location.assign(result.redirect);}});
 const open=()=>dialog.open({methods:[{id:cfg.provider,type:cfg.provider,name:cfg.provider==='stripe'?'Stripe':'Paystack',group:cfg.provider,groupName:cfg.provider==='stripe'?'Stripe':'Paystack',icon:'credit-card'}]});
 document.querySelector('[data-woodp-card-open]')?.addEventListener('click',open);
 if(cfg.returned)post('woodp_card_confirm').then(result=>location.assign(result.redirect)).catch(()=>open());else open();
})();
