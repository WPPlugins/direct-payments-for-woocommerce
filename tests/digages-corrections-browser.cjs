'use strict';
// Browser regression using the production PHP templates and JS/CSS, with synthetic data only.
const cp=require('node:child_process'),fs=require('node:fs'),os=require('node:os'),path=require('node:path'),assert=require('node:assert/strict'),{pathToFileURL}=require('node:url');
const root=path.resolve(__dirname,'../..');
const read=f=>fs.readFileSync(path.join(root,f),'utf8');
const woo='direct-payments-for-woocommerce/',dp='direct-payments-wp/',lib='direct-payments-library/';
const php=cp.spawnSync('php',['-d','xdebug.mode=off',path.join(__dirname,'digages-companion-qa.php')],{encoding:'utf8',timeout:30000});
assert.equal(php.status,0,php.stderr+'\n'+php.stdout);
process.stdout.write(php.stderr);
const fixture=JSON.parse(php.stdout);
const chrome=['C:/Program Files/Google/Chrome/Application/chrome.exe','C:/Program Files (x86)/Google/Chrome/Application/chrome.exe','C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe','C:/Program Files/Microsoft/Edge/Application/msedge.exe'].find(fs.existsSync);
assert(chrome,'A real Chromium browser is required');
const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'digages-correction-browser-'));
const css=f=>'<style>'+read(f)+'</style>';
const script=f=>'<script>'+read(f).replace(/<\/script/gi,'<\\/script')+'</script>';
function run(name,body,styles,scripts,check,bodyClass=''){
 const file=path.join(tmp,name+'.html');
 fs.writeFileSync(file,'<!doctype html><html><head><meta charset="utf-8">'+styles.map(css).join('')+'</head><body class="'+bodyClass+'"><main id="wpcontent">'+body+'</main>'+scripts.map(script).join('')+'<script>document.addEventListener("DOMContentLoaded",()=>{try{const check=(v,m)=>{if(!v)throw Error(m)};('+check.toString()+')(check);document.body.dataset.testStatus="PASS";}catch(e){document.body.dataset.testStatus="FAIL: "+e.message;}});</script></body></html>');
 const result=cp.spawnSync(chrome,['--headless=new','--disable-gpu','--no-first-run','--allow-file-access-from-files','--user-data-dir='+path.join(tmp,'profile-'+name),'--virtual-time-budget=2500','--dump-dom',pathToFileURL(file).href],{encoding:'utf8',timeout:45000,maxBuffer:4*1024*1024});
 assert.equal(result.status,0,result.stderr.slice(0,1000));
 const status=result.stdout.match(/data-test-status="([^"]*)"/)?.[1];assert.equal(status,'PASS',name+': '+status);
 console.log('PASS real browser '+name);
}
const countryOptions='<option value="" selected>All Countries</option><option value="NG">Nigeria</option><option value="US">United States</option><option value="GB">United Kingdom</option>';
const upload='<form id="woodp-payment-method-form"><div class="digages-onboard-addacnt-popup-qr-contain woodp-image-upload" data-upload-kind="logo"><label class="digages-onboard-qr-form-container" for="woodp-logo-file"><span class="digages-onboard-qr-form-container-item1"><span class="digages-onboard-qr-form-container-item1-txt">Upload file</span></span><span class="digages-onboard-qr-form-container-item2">Min: 60x30</span><input id="woodp-logo-file" type="file" class="digages-onboard-qr-form-container-file woodp-image-input" accept="image/jpeg,image/png,image/webp,image/gif"></label><button type="button" class="dpwp-browse-logos" data-woodp-browse-logos>Browse Logo Library</button><div class="woodp-upload-preview-slot"></div></div></form>';
try{
 const pro='direct-payments-for-woocommerce-pro/';
 run('woodp-customize',fixture.customize,[pro+'assets/checkout-preview/checkout.css',pro+'assets/presentation/popup-appearance.css',pro+'assets/css/removenotice.css',pro+'assets/presentation/popup-settings.css'],[pro+'assets/checkout-preview/view.js',pro+'assets/checkout-preview/dialog.js',pro+'assets/presentation/popup-appearance.js'],check=>{
  check(document.querySelector('.digages-woodp-messages-bg-title').innerText==='Customize','Customize page title');
  const panel=document.querySelector('[data-popup-appearance]'),fields=panel.querySelectorAll('[data-popup-value]');
  check(fields.length===6,'Six popup colors');
  check(document.querySelector('[name="woodp_popup_preferences[close]"]')&&document.querySelector('[name="woodp_popup_preferences[expiration]"]'),'Popup preference fields');
  check(!document.querySelector('[name="woodp_popup_preferences[label]"],[name="woodp_popup_preferences[logo]"],[name="woodp_popup_preferences[proof][]"],[data-popup-logo-library],.dpwp-popup-logo-dialog'),'Removed settings and logo dialog');
  check(document.querySelectorAll('.digages-woodp-messages-bg-item').length===10,'Native WOODP settings rows');
  const preferenceRows=[...document.querySelectorAll('[data-popup-preferences] .digages-woodp-messages-bg-item')];
  check(preferenceRows.length===4,'Four aligned preference rows');
  const leftEdges=preferenceRows.map(row=>row.querySelector('.digages-woodp-messages-bg-item-right').getBoundingClientRect().left);
  check(Math.max(...leftEdges)-Math.min(...leftEdges)<1,'Preference controls start at the same x position');
  check([...document.querySelectorAll('.woodp-popup-section')].every(x=>getComputedStyle(x).backgroundColor==='rgba(0, 0, 0, 0)'&&getComputedStyle(x).borderTopWidth==='0px'),'No white cards');
  check(document.querySelector('[data-popup-expiry-minutes]').value==='30','Default expiry');
  const swatch=panel.querySelector('[data-popup-color="primary-background"]'),field=panel.querySelector('[data-popup-value="primary-background"]');
  swatch.value='#112233';swatch.dispatchEvent(new Event('input',{bubbles:true}));check(field.value==='#112233','Color controls synchronize');
  document.querySelector('[data-popup-reset]').click();check(field.value!=='#112233'&&document.querySelector('[data-popup-reset-value]').value==='1','Reset defaults');
  document.querySelector('[data-popup-preview]').click();check([...document.querySelectorAll('dialog')].some(d=>d.open),'Popup preview opens');
 });
 for(const edition of ['direct-payments-for-woocommerce/','direct-payments-for-woocommerce-pro/']){
  run(edition.includes('-pro/')?'woodp-pro-logo':'woodp-logo','<div id="woodp-payment-method-drawer"></div>'+upload+fixture.logo,[edition+'assets/css/phosphoricons/regular/style.css',edition+'assets/presentation/selects.css',edition+'assets/presentation/logos.css',edition+'assets/css/payment-method-dialog.css',edition+'assets/presentation/methods.css'],[edition+'assets/presentation/selects.js',edition+'assets/presentation/logos.js'],check=>{
   const d=document.querySelector('#woodp-logo-library'),field=d.querySelector('[data-woodp-logo-country]'),trigger=d.querySelector('.dpwp-select-trigger');
   document.querySelector('[data-woodp-browse-logos]').click();check(d.open,'logo dialog did not open');check(!!trigger,'select not enhanced');
   const caret=trigger.querySelector('.ph-caret-down');check(caret&&getComputedStyle(caret).display!=='none'&&caret.getBoundingClientRect().width>0,'missing visible down chevron');
   const count=()=>d.querySelectorAll('[data-woodp-logo-grid] button').length;
   check(count()===4,'expected four unfiltered logos');
   trigger.click();const choose=value=>d.querySelector('.dpwp-select-option[data-value="'+value+'"]').click();
   choose('NG');check(count()===2,'Nigeria plus global');
   choose('US');check(count()===3,'Nigeria plus US plus global');check([...field.selectedOptions].map(o=>o.value).join(',')==='NG,US','two simultaneous countries');
   choose('');check(count()===4&&field.value==='','All Countries did not immediately reset results');
   choose('GB');check(count()===2,'UK plus global');
   choose('GB');check(count()===4&&field.value==='','deselect last returns all countries');
   trigger.click();let selected=null;document.querySelector('.woodp-image-upload').addEventListener('woodp:select-logo',e=>selected=e.detail);
   d.querySelector('.woodp-logo-card').click();d.querySelector('[data-woodp-logo-use]').click();check(selected&&selected.name==='Nigeria Bank'&&!d.open,'Use logo callback failed');
   const label=document.querySelector('label[for="woodp-logo-file"]');check(getComputedStyle(label).borderTopWidth==='1px'&&getComputedStyle(label).display==='flex','upload box styles missing');
   check(document.querySelector('#woodp-logo-file').type==='file','native upload input missing');
  },'dpwp-select-ui-onboarding');
 }
 for(const edition of ['direct-payments-wp/','direct-payments-wp-pro/']){
  run(edition.includes('-pro/')?'dpwp-pro-country-gateway':'dpwp-country-gateway',fixture.gateways+upload+'<dialog open><select multiple data-logo-country aria-label="Logo country">'+countryOptions+'</select></dialog>',[edition+'assets/css/phosphoricons/fill/style.css',edition+'assets/css/admin-selects.css',edition+'assets/css/payment-method-dialog.css'],[edition+'assets/js/admin-selects.js'],check=>{
   const field=document.querySelector('[data-logo-country]'),trigger=field.parentElement.querySelector('.dpwp-select-trigger');let observed=[];
   field.addEventListener('input',()=>observed=[...field.selectedOptions].map(o=>o.value));
   trigger.click();const choose=value=>document.querySelector('.dpwp-select-option[data-value="'+value+'"]').click();
   choose('NG');choose('US');check(observed.join(',')==='NG,US','two countries not normalized before input event');
   choose('');check(observed.join(',')===''&&field.selectedOptions.length===1,'All Countries did not reset');
   choose('NG');choose('NG');check(field.selectedOptions.length===1&&field.value==='','last deselection did not restore All');
   const rows=[...document.querySelectorAll('tr[data-type=automatic]')];check(rows.length===2,'Stripe and Paystack rows');
   check(rows.every(r=>!r.innerText.includes('USD')&&!r.innerText.includes('Not connected')&&!r.innerText.includes('Connected')),'currency or status text visible');
   const [stripe,paystack]=rows.map(r=>r.querySelector('.dpwp-connection-dot'));check(stripe.getAttribute('aria-label')==='Connected'&&paystack.getAttribute('aria-label')==='Not connected','accessible status missing');
   check(getComputedStyle(stripe).color==='rgb(22, 163, 106)'&&getComputedStyle(paystack).color==='rgb(156, 163, 175)','incorrect status dot colors');
  },'dpwp-admin');
 }

 for(const edition of ['direct-payments-for-woocommerce/','direct-payments-for-woocommerce-pro/']){
  const pro=edition.includes('-pro/');
  const body='<div class="woodp-payment-method-overlay active"></div><div id="woodp-payment-method-drawer" class="active"><form id="woodp-payment-method-form"><section data-panel-content="details" style="display:none"><label for="qa-required-account">Account Number</label><input id="qa-required-account" name="account_number" required value="12345"></section><section data-panel-content="options" data-dpwp-method-panel-content="options"><div class="woodp-fees-header"><button type="button" class="woodp-add-fee">Add fee</button></div><div class="woodp-fee-list"></div><input name="fees" type="hidden" value="[]"><div><select id="woodp-checkout_option" name="checkout_option"><option value="default">Include under Direct Payments</option><option value="separate">Show separately</option></select></div><div class="woodp-separate-options" style="display:none"><textarea id="woodpcheckoutdescription" name="checkout_description"></textarea><input name="checkout_title" value="Test title"><label class="woodp-radio-row"><input type="radio" name="payment_flow" value="popup" checked><span>Customers open the Direct Payments popup before placing the order.</span></label><label class="woodp-radio-row"><input type="radio" name="payment_flow" value="thankyou"><span>Customers place the order first and view payment instructions on the Thank you page.</span></label></div><div class="woodp-image-upload" data-method-logos><label>Upload file<input type="file" class="woodp-image-input"></label><input name="checkout_logo" type="hidden"><input name="method_logos" type="hidden" value="{}"><div class="woodp-upload-preview-slot"></div></div></section><div class="dpwp-method-form-status" role="status"></div><button id="woodp-save-method" type="submit">Save</button></form></div><script>window.digagesPaymentMethodsAdmin={isPro:'+pro+',records:[],ajaxUrl:"fixture",i18n:{error:"Error"}};window.wp={i18n:{__:(s)=>s},media:()=>{const listeners={};return {on:(e,f)=>{listeners[e]=f},open:()=>{const modal=document.createElement("div");modal.className="media-modal";modal.style.cssText="position:fixed;inset:0;z-index:160000;background:white";document.body.append(modal);listeners.open();window.closeMedia=()=>{modal.remove();listeners.close()};window.selectMedia=()=>{listeners.select();window.closeMedia()};},state:()=>({get:()=>({first:()=>({toJSON:()=>({url:"https://example.test/logo.svg",filename:"Logo"})})})})}}};</script>';
  run(pro?'woodp-pro-options':'woodp-free-options',body,[edition+'assets/presentation/selects.css',edition+'assets/css/payment-method-dialog.css',edition+'assets/presentation/methods.css'],[edition+'assets/js/jquery.min.js',edition+'assets/presentation/selects.js',edition+'assets/presentation/method-logos.js',edition+'assets/js/payment-methods-admin.js'],check=>{
   const form=document.querySelector('#woodp-payment-method-form'),fee=form.querySelector('.woodp-add-fee'),field=form.querySelector('[name=checkout_option]');
   check(!fee.disabled,'Fee enabled in both editions');{fee.click();fee.click();check(form.querySelectorAll('.woodp-fee-row').length===2,'Add fee twice');const rows=[...form.querySelectorAll('.woodp-fee-row')];rows[0].querySelector('input').value='2.50';rows[1].querySelector('.woodp-remove-fee').click();check(form.querySelectorAll('.woodp-fee-row').length===1,'Remove fee');}

   field.nextElementSibling.click();const option=document.querySelector('.dpwp-select-popover:not([hidden]) [data-value=separate]');
   const box=option.getBoundingClientRect();check(option.contains(document.elementFromPoint(box.x+box.width/2,box.y+box.height/2)),'Dropdown option must be above editor');
   option.click();check(field.value==='separate'&&getComputedStyle(form.querySelector('.woodp-separate-options')).display!=='none','Separate checkout fields');
   const radios=[...form.querySelectorAll('.woodp-radio-row')];check(radios.length===2,'Payment flow radio rows');const bounds=radios.map(row=>({radio:row.querySelector('input').getBoundingClientRect(),text:row.querySelector('span').getBoundingClientRect()}));check(bounds.every(b=>Math.abs((b.radio.top+8)-(b.text.top+10))<1),'Radio circles centered on text first line');check(Math.abs(bounds[0].text.left-bounds[1].text.left)<1,'Radio text starts aligned');radios[1].querySelector('input').click();check(new FormData(form).get('payment_flow')==='thankyou','Radio choice works');
   field.nextElementSibling.click();document.querySelector('.dpwp-select-popover:not([hidden]) [data-value=default]').click();check(field.value==='default'&&getComputedStyle(form.querySelector('.woodp-separate-options')).display==='none','Default checkout fields');
   form.querySelector('.woodp-image-upload label').click();const media=document.querySelector('.media-modal');check(!!media&&document.body.classList.contains('woodp-media-picker-open'),'Media opened');
   check(document.elementFromPoint(innerWidth/2,innerHeight/2)===media,'Media sits above payment editor');window.selectMedia();check(!document.body.classList.contains('woodp-media-picker-open'),'Media close restored layer');
   const upload=form.querySelector('.woodp-image-upload');upload.dispatchEvent(new CustomEvent('woodp:select-logo',{bubbles:true,detail:{url:'https://example.test/fixture.svg',name:'Fixture',placement:'checkout'}}));
   check(WoodpMethodLogos.read(upload).checkout.url==='https://example.test/fixture.svg'&&WoodpMethodLogos.read(upload).default.url==='https://example.test/logo.svg','Both independent logos retained');
   check(upload.querySelectorAll('[data-logo-role]').length===2,'Two logo rows shown');check(upload.querySelectorAll('select').length===2&&!upload.querySelector('[data-logo-upload-role]'),'Only row-level selectors');const beforeThird=form.elements.method_logos.value;WoodpMethodLogos.set(upload,'default','https://example.test/third.svg','Third');check(form.elements.method_logos.value===beforeThird,'Adding when full never replaces a logo');
   const saved=JSON.parse(form.elements.method_logos.value);WoodpMethodLogos.reset(form);WoodpMethodLogos.load(form,{method_logos:saved});check(upload.querySelectorAll('[data-logo-role]').length===2,'Two logos restored after reopen');upload.querySelector('[data-logo-role=checkout] .woodp-logo-remove').click();check(!WoodpMethodLogos.read(upload).checkout&&WoodpMethodLogos.read(upload).default.url===saved.default.url,'Remove one keeps other');WoodpMethodLogos.load(form,{method_logos:[]});WoodpMethodLogos.set(upload,'default',saved.default.url,'Default',0);check(WoodpMethodLogos.read(upload).default.url===saved.default.url,'Empty saved array accepts new logo');WoodpMethodLogos.load(form,{checkout_logo:saved.checkout.url,logo_placement:'checkout'});check(WoodpMethodLogos.read(upload).checkout.url===saved.checkout.url,'Legacy logo retained');WoodpMethodLogos.load(form,{method_logos:saved});
   let submitted,request;const original=jQuery.post;jQuery.post=(settings)=>{submitted=new URLSearchParams(settings.data);request=jQuery.Deferred();return request.promise();};
   const save=form.querySelector('#woodp-save-method'),account=form.elements.account_number,status=form.querySelector('.dpwp-method-form-status');
   account.value='';save.click();check(!submitted&&status.textContent.includes('Account Number')&&getComputedStyle(account.closest('section')).display!=='none','Actual Save click reveals invalid hidden field');
   account.value='12345';account.closest('section').style.display='none';form.querySelector('[data-panel-content=options]').style.display='block';
   save.click();check(submitted&&save.disabled&&save.textContent.includes('Saving')&&status.textContent.trim()==='','Actual Save click submits valid hidden fields');request.reject({responseJSON:{data:{message:'Test server failure'}}},'error');check(!save.disabled&&status.textContent==='Test server failure','Server error visible; button restored');
   save.click();check(save.disabled,'Retry saves');request.resolve({success:false,data:{message:'Test validation failure'}});check(!save.disabled&&status.textContent==='Test validation failure','Application error visible; retry restored');
   jQuery.post=original;
   check(submitted&&submitted.get('checkout_option')==='default'&&JSON.parse(submitted.get('method_logos')).default.url===saved.default.url&&JSON.parse(submitted.get('method_logos')).checkout.url===saved.checkout.url,'Options posted');
   check(JSON.parse(submitted.get('fees')).length===1&&JSON.parse(submitted.get('fees'))[0].value==='2.50','Fee posted');
  },'woodp-description-editor-open dpwp-select-ui-onboarding');
 }


 for(const edition of ['direct-payments-for-woocommerce/','direct-payments-for-woocommerce-pro/']){
  const logo='data:image/svg+xml,%3Csvg%20xmlns=%22http://www.w3.org/2000/svg%22%20width=%2216%22%20height=%2216%22%3E%3Crect%20width=%2216%22%20height=%2216%22%20fill=%22blue%22/%3E%3C/svg%3E';
  const body='<script>window.testSidebarLogo='+JSON.stringify(logo)+'</script>';
  run(edition.includes('-pro/')?'woodp-pro-sidebar':'woodp-free-sidebar',body,[edition+'assets/css/phosphoricons/regular/style.css',edition+'assets/checkout-preview/checkout.css'],[edition+'assets/checkout-preview/view.js'],check=>{
   const view=new DigagesCheckout.View({methods:'Payment methods'},()=>document.createElement('div'));document.body.append(view.dialog);
   const bank={id:'bank',group:'bank',icon:'bank'},mobile={id:'mobile',group:'mobile',icon:'device-mobile',logo:window.testSidebarLogo};
   view.navigation([{id:'bank',label:'Bank Transfer',methods:[bank]},{id:'mobile',label:'Mobile Money',methods:[mobile]}],bank,false,true);
   view.dialog.showModal();
   const rows=[...view.nav.querySelectorAll('.dgc-method')];check(rows.length===2,'Sidebar rows rendered');
   check(!rows[0].querySelector('img')&&rows[1].querySelector('img')?.getAttribute('src')===window.testSidebarLogo,'Custom logo only appears on its own sidebar method');
   const centered=row=>{const icon=row.firstElementChild.getBoundingClientRect(),label=row.lastElementChild.getBoundingClientRect();return Math.abs((icon.top+icon.bottom)/2-(label.top+label.bottom)/2)<1;};
   check(rows.every(centered),'Sidebar text and icons vertically centered');
  });
 }


 for(const edition of ['direct-payments-for-woocommerce/','direct-payments-for-woocommerce-pro/']){
  const logo='https://example.test/stripe.svg',other='https://example.test/checkout.svg';
  const options=JSON.stringify({checkout_logo:logo,logo_placement:'default',logo_name:'Stripe',fees:[]});
  const body='<div id="woodp-payment-method-drawer" class="active"><form id="woodp-payment-method-form"><div class="dpwp-method-option-card"><h3>Logo</h3><p>Choose the logos displayed for this payment method.</p><div class="woodp-image-upload" data-method-logos><label>Upload file<input type="file"></label><button type="button" data-woodp-browse-logos>Browse Logo Library</button><input name="method_logos" type="hidden" value="{}"><div class="woodp-upload-preview-slot"></div></div></div><input name="fees" type="hidden" value="[]"><div class="woodp-fee-list"></div></form></div><script type="application/json" data-card-options>'+options+'</script>';
  run(edition.includes('-pro/')?'woodp-pro-gateway-logos':'woodp-free-gateway-logos',body,[edition+'assets/css/payment-method-dialog.css',edition+'assets/presentation/methods.css'],[edition+'assets/presentation/method-logos.js',edition+'assets/presentation/gateway-editor.js'],check=>{
   const form=document.querySelector('#woodp-payment-method-form'),node=WoodpMethodLogos.field(form);
   check(WoodpMethodLogos.read(node).default.url==='https://example.test/stripe.svg','Gateway legacy logo loaded');
   node.dispatchEvent(new CustomEvent('woodp:select-logo',{bubbles:true,detail:{url:'https://example.test/checkout.svg',name:'Second logo',placement:'checkout'}}));
   const data=JSON.parse(new FormData(form).get('method_logos'));check(data.default.url==='https://example.test/stripe.svg'&&data.checkout.url==='https://example.test/checkout.svg','Gateway form posts both logos');
   const rows=[...node.querySelectorAll('[data-logo-role]')];check(rows.length===2,'Gateway shows two logo rows');check(node.querySelectorAll('select').length===2&&node.querySelector('[data-woodp-browse-logos]').disabled,'Only row selectors; no accidental overwrite');
   rows[1].querySelector('select').value='default';rows[1].querySelector('select').dispatchEvent(new Event('change',{bubbles:true}));const swapped=WoodpMethodLogos.read(node);check(swapped.default.url===data.checkout.url&&swapped.checkout.url===data.default.url,'Changing placements swaps rather than loses a logo');
   node.querySelector('[data-logo-role=default] .woodp-logo-remove').click();check(!WoodpMethodLogos.read(node).default&&WoodpMethodLogos.read(node).checkout.url===data.default.url,'Gateway independent removal');
  });
 }

 run('library-admin-country','<select name="dpwpl_countries[]" multiple data-dpwpl-select><option value="all" selected>All Countries</option><option value="NG">Nigeria</option><option value="US">United States</option></select>',[lib+'assets/admin-selects.css'],[lib+'assets/admin-selects.js'],check=>{
  const field=document.querySelector('select'),trigger=document.querySelector('.dpwpl-select-trigger');check(!!trigger,'admin selection not enhanced');trigger.click();
  const choose=v=>document.querySelector('.dpwpl-select-option[data-value="'+v+'"]').click();
  choose('NG');choose('US');check([...field.selectedOptions].map(o=>o.value).join(',')==='NG,US','multiple countries failed');
  choose('all');check(field.selectedOptions.length===1&&field.value==='all','All countries must be exclusive');
 },'dpwpl-screen');
 run('promo-and-free-tools','<div id="promo">'+fixture.promo+'</div><div id="woo">'+fixture.woo+'</div><div id="dpwp">'+fixture.dpwp+'</div><div id="svg">'+fixture.svg+'</div>',[woo+'shared/admin.css'],[],check=>{
  check(document.querySelectorAll('.digages-promo-widget').length===1,'duplicate banner');
  check(getComputedStyle(document.querySelector('.digages-promo-widget')).display!=='none','promo hidden');
  const values=id=>[...document.querySelectorAll('#'+id+' input[name="tools[]"]')].map(x=>x.value);
  check(values('woo').length===9&&!values('woo').includes('direct-payments-for-woocommerce'),'Woo wizard self exclusion');
  check(values('dpwp').length===4&&!values('dpwp').includes('direct-payments-wp')&&!values('dpwp').includes('direct-payments-for-woocommerce'),'DPWP non-Woo filtering');
  check(!values('svg').includes('svg-editor')&&!values('svg').includes('direct-payments-for-woocommerce'),'SVG compatibility');
  const form=document.querySelector('#dpwp form'),box=form.querySelector('input[name="tools[]"]');const count=()=>new FormData(form).getAll('tools[]').length;
  check(count()===4,'checked tools');box.click();check(count()===3,'deselection not respected');
  check(document.querySelector('#dpwp [data-digages-tools-skip]').href.includes('page=finish'),'skip destination');
 });
 console.log('All correction browser fixtures passed.');
}finally{fs.rmSync(tmp,{recursive:true,force:true});}
