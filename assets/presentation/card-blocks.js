(()=>{'use strict';if(!window.wc?.wcBlocksRegistry||!window.wp?.element)return;
 const create=wp.element.createElement;
 for(const provider of ['stripe','paystack']){
  const name='woodp_'+provider,settings=wc.wcSettings.getSetting(name+'_data',null);if(!settings)continue;
  const content=create('p',null,settings.description);
  wc.wcBlocksRegistry.registerPaymentMethod({name,paymentMethodId:name,gatewayId:name,label:create('span',null,settings.title,settings.icon?create('img',{src:settings.icon,alt:'',style:{maxHeight:'28px',maxWidth:'96px',marginLeft:'8px',verticalAlign:'middle'}}):null),ariaLabel:settings.title,content,edit:content,
   canMakePayment:({billingAddress,cartTotals})=>(settings.countries.includes('all')||settings.countries.includes(billingAddress.country))&&(!settings.currencies.length||settings.currencies.includes(cartTotals.currency_code)),supports:{features:settings.supports}});
 }
})();
