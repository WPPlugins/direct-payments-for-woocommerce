/* DPWP logo-library view; WooCommerce only adapts the selected image to its existing form. */
(()=>{'use strict';
 const dialog=document.getElementById('woodp-logo-library');if(!dialog)return;
 const catalog=JSON.parse(dialog.querySelector('[data-woodp-logo-catalog]').textContent);
 const find=s=>dialog.querySelector(s),grid=find('[data-logo-grid]'),country=find('[data-logo-country]'),search=find('[data-logo-search]'),size=find('[data-logo-page-size]'),selection=find('[data-logo-selection]'),placement=find('[data-logo-library-placement]');
 let page=0,selected,opener,target;
 function draw(){
  const query=search.value.trim().toLowerCase(),countries=[...country.selectedOptions].map(o=>o.value).filter(Boolean);
  const items=catalog.filter(item=>item.name.toLowerCase().includes(query)&&(!countries.length||!item.countries.length||countries.some(code=>item.countries.includes(code))));
  const perPage=Number(size.value);page=Math.max(0,Math.min(page,Math.ceil(items.length/perPage)-1));grid.replaceChildren();
  for(const item of items.slice(page*perPage,(page+1)*perPage)){
   const button=document.createElement('button');button.type='button';button.className='dpwp-logo-card woodp-logo-card';button.setAttribute('aria-pressed',String(item===selected));
   const img=document.createElement('img');img.src=item.url;img.alt='';const label=document.createElement('span');label.textContent=item.name;button.append(img,label);
   button.addEventListener('click',()=>{
    selected=item;grid.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));selection.hidden=false;
    find('[data-logo-name]').textContent=item.name;find('[data-logo-info]').title=item.name;
    const author=item.author||{},authorLink=find('[data-logo-author]');authorLink.textContent=author.name||'';authorLink.removeAttribute('href');if(author.url)authorLink.href=author.url;
    find('[data-logo-attribution]').hidden=!author.name;find('[data-logo-verified]').toggleAttribute('hidden',author.verified!==true||!author.name);
    function dimensions(w,h){const known=w>0&&h>0;find('[data-logo-dimensions]').textContent=known?w+'px × '+h+'px':'';find('[data-logo-dimensions]').hidden=!known;find('[data-logo-meta-divider]').hidden=!known||!author.name;}
    dimensions(item.width,item.height);const preview=find('[data-logo-preview]');preview.onload=()=>{if(selected===item&&!(item.width>0&&item.height>0))dimensions(preview.naturalWidth,preview.naturalHeight);};preview.src=item.url;
   });grid.append(button);
  }
  find('[data-logo-empty]').hidden=Boolean(items.length);find('[data-logo-page="-1"]').disabled=page===0;find('[data-logo-page="1"]').disabled=(page+1)*perPage>=items.length;
 }
 function reset(){page=0;selected=undefined;selection.hidden=true;draw();}
 document.addEventListener('click',event=>{const trigger=event.target.closest('[data-woodp-browse-logos]');if(!trigger)return;opener=trigger;target=trigger.closest('.woodp-image-upload');if(!target||target.classList.contains('is-uploading')||(target.matches('[data-method-logos]')&&!window.WoodpMethodLogos.next(target)))return;
  search.value='';[...country.options].forEach(o=>o.selected=o.value==='');country.dispatchEvent(new Event('change',{bubbles:true}));country.dispatchEvent(new Event('dpwp-select-refresh'));size.value='15';placement.value=target.matches('[data-method-logos]')?window.WoodpMethodLogos.next(target):'checkout';reset();dialog.showModal();});
 search.addEventListener('input',reset);country.addEventListener('change',reset);size.addEventListener('change',reset);
 dialog.querySelectorAll('[data-logo-page]').forEach(button=>button.addEventListener('click',()=>{page+=Number(button.dataset.logoPage);selected=undefined;selection.hidden=true;draw();find('.dpwp-logo-library-body').scrollTop=0;}));
 find('[data-logo-use]').addEventListener('click',()=>{if(!selected||!target)return;target.dispatchEvent(new CustomEvent('woodp:select-logo',{bubbles:true,detail:{url:selected.url,name:selected.name,placement:placement.value}}));dialog.close();});
 find('.dpwp-logo-library-close').addEventListener('click',()=>dialog.close());dialog.addEventListener('close',()=>opener?.focus());dialog.addEventListener('keydown',e=>{if(e.key==='Escape')e.stopPropagation();});draw();
})();
