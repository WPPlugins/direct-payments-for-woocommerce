/* Direct Payments Pro gates: layout patterned after the Direct Invoices upgrade dialog. */
(function () {
  'use strict';
  const features = {
    html: ['Add Custom HTML','code','Custom HTML is a PRO Feature','Add shortcodes and HTML content to personalize your payment forms.'],
    button: ['Add Custom Button','link','Custom Button is a PRO Feature','Add customizable buttons and create more engaging payment forms.'],
    file: ['Add File Upload','upload-simple','File Upload Field is a PRO Feature','Let customers attach documents, images, and other files.'],
    woocommerce: ['Add WooCommerce Product','storefront','WooCommerce field is a PRO Feature','Integrate WooCommerce products into your payment forms.'],
    recovery: ['Recover Abandoned Payments','envelope','Recover Abandoned Payments is a PRO Feature','Send automated reminders about unfinished payments.'],
    ai: ['AI Auto-confirmation','sparkle','AI Auto-confirmation is a PRO Feature','Automatically verify payments with AI-powered confirmation.'],
    email_confirmation: ['Payment Confirmation by Email','envelope','Email confirmation is a PRO Feature','Approve or cancel payments securely by email.'],
    telegram_confirmation: ['Payment Confirmation via Telegram','telegram-logo','Telegram confirmations are a PRO Feature','Approve or cancel payments from Telegram.'],
    custom_email: ['Custom Email Notifications','envelope-simple','Custom email notifications are a PRO Feature','Customize email recipients for individual payment forms.'],
    qr_display: ['QR Display Options','qr-code','Advanced QR display is a PRO Feature','Choose how QR codes appear in your payment instructions.'],
    forms: ['Additional Payment Forms','files','Unlimited payment forms are a PRO Feature','Create more payment forms without the free-plan limit.'],
    accounts: ['Additional Payment Accounts','wallet','Unlimited payment accounts are a PRO Feature','Add more than one account per payment method.'],
    multiple_methods: ['Multiple Payment Methods','wallet','Multiple payment methods is a PRO Feature','Choose multiple payment methods for your customers at checkout.'],
    multi_currency: ['Multi-currency Forms','currency-circle-dollar','Multi-currency forms are a PRO Feature','Accept payments in multiple currencies on the same form.'],
    fees: ['Payment Method Fees','percent','Payment method fees is a PRO Feature','Add fixed or percentage fees to your payment methods.'],
    time_limit: ['Payment Time Limit','timer','Custom time limits is a PRO Feature','Choose how long customers have to complete their payment.'],
    general: ['Unlock PRO Features','lock-key','This is a PRO Feature','Upgrade to unlock this feature and more payment form options.']
  };
  const upgradeUrl=window.digagesProUpgradeUrl || 'https://digages.com/direct-payments-wp/';
  let overlay, returnFocus;
  function close(){
    if(!overlay || overlay.hidden)return;
    overlay.hidden=true;
    document.body.classList.remove('dpwp-pro-open');
    if(returnFocus?.isConnected)returnFocus.focus();
  }
  function make(){
    if(overlay)return overlay;
    overlay=document.createElement('div');
    overlay.id='dpwp-pro-feature-modal';
    overlay.className='dpwp-pro-modal';
    overlay.hidden=true;
    overlay.innerHTML='<div class="dpwp-pro-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="dpwp-pro-title" aria-describedby="dpwp-pro-description">'+
      '<header class="dpwp-pro-modal-header"><h2 id="dpwp-pro-title"></h2><button type="button" class="dpwp-pro-close" aria-label="Close upgrade dialog"><i class="ph ph-x" aria-hidden="true"></i></button></header>'+
      '<div class="dpwp-pro-modal-body"><div class="dpwp-pro-modal-icon" aria-hidden="true"></div><h3 class="dpwp-pro-modal-heading"></h3><p id="dpwp-pro-description"></p>'+
      '<a class="dpwp-pro-upgrade" href="https://digages.com/direct-payments-wp/" target="_blank" rel="noopener noreferrer">Upgrade to PRO</a></div></div>';
    overlay.querySelector('.dpwp-pro-upgrade').href=upgradeUrl;
    document.body.append(overlay);
    overlay.addEventListener('click',event=>{if(event.target===overlay || event.target.closest('.dpwp-pro-close'))close();});
    overlay.addEventListener('keydown',event=>{
      if(event.key==='Escape'){event.preventDefault();close();return;}
      if(event.key!=='Tab')return;
      const controls=Array.from(overlay.querySelectorAll('button,a[href]')).filter(el=>!el.disabled);
      if(!controls.length)return;
      const first=controls[0],last=controls[controls.length-1];
      if(event.shiftKey&&document.activeElement===first){last.focus();event.preventDefault();}
      else if(!event.shiftKey&&document.activeElement===last){first.focus();event.preventDefault();}
    });
    return overlay;
  }
  function open(key, source){
    const item=features[key]||features.general;
    const node=make();returnFocus=source||document.activeElement;
    node.querySelector('#dpwp-pro-title').textContent=item[0];
    const icon=node.querySelector('.dpwp-pro-modal-icon');
    icon.replaceChildren();
    const element=document.createElement('i');element.className='ph ph-'+item[1];icon.append(element);
    const heading=node.querySelector('.dpwp-pro-modal-heading');
    heading.replaceChildren(document.createTextNode('\uD83D\uDD12 '));
    const proAt=item[2].search(/\bPro\b/i);
    if(proAt>=0){
      heading.append(document.createTextNode(item[2].slice(0,proAt)));
      const token=document.createElement('span');
      token.className='dpwp-pro-inline';
      token.textContent='PRO';
      heading.append(token,document.createTextNode(item[2].slice(proAt+3)));
    }else{
      heading.append(document.createTextNode(item[2]));
    }
    node.querySelector('#dpwp-pro-description').replaceChildren(
       document.createTextNode(item[3]+' '),
       Object.assign(document.createElement('a'),{href:upgradeUrl,target:'_blank',rel:'noopener noreferrer',textContent:'Upgrade to PRO'}),
       document.createTextNode(' to unlock this feature and many more.')
    );
    node.hidden=false;document.body.classList.add('dpwp-pro-open');
    node.querySelector('.dpwp-pro-close').focus();
  }
  document.addEventListener('click',event=>{
    const trigger=event.target.closest?.('[data-dpwp-pro-feature]');
    if(!trigger)return;
    event.preventDefault();event.stopPropagation();event.stopImmediatePropagation();
    open(trigger.dataset.dpwpProFeature,trigger);
  },true);
  window.dpwpProFeatures={open,close};
})();