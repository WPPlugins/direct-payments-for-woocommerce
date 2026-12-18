/* Pure view adapter. It does not submit, cancel, price, or create WooCommerce orders. */
(() => {
    'use strict';
    function mount(modal) {
        if (modal.dataset.woodpDesignMounted) return;
        modal.dataset.woodpDesignMounted = 'true';
        function proofChoices() {
            const select = modal.querySelector('#digagesCheckoutEvidenceType');
            if (!select || select.dataset.woodpDesignReady) return;
            select.dataset.woodpDesignReady = 'true';
            const fieldset = document.createElement('fieldset'); fieldset.className = 'woodp-ui-proof-modes';
            const legend = document.createElement('legend'); legend.className = 'woodp-ui-sr-only'; legend.textContent = [...select.options].map(option => option.textContent).join(' / '); fieldset.append(legend);
            [...select.options].forEach(option => {
                const label = document.createElement('label'), input = document.createElement('input');
                input.type = 'radio'; input.name = 'woodp-ui-proof-mode'; input.value = option.value; input.checked = select.value === option.value;
                input.addEventListener('change', () => { if (input.checked) { select.value = input.value; select.dispatchEvent(new Event('change', {bubbles:true})); } });
                label.append(input, document.createTextNode(option.textContent)); fieldset.append(label);
            });
            select.addEventListener('change', () => { fieldset.querySelectorAll('input').forEach(input => { input.checked = input.value === select.value; }); });
            const wrapper = select.closest('.custom-select') || select;
            wrapper.classList.add('woodp-ui-proof-select'); wrapper.before(fieldset);
        }

        function detailsPresentation() {
            const cfg=window.woodpCheckoutDesign||{};
            modal.querySelectorAll('.digagescopybank-button,.digagesmobcopy-button,.digagescrypcopy-button').forEach(button=>{
                if(!button.dataset.copyLabel){button.dataset.copyLabel=cfg.copy||'Copy';button.setAttribute('role','button');button.tabIndex=0;button.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();button.click();}});}
            });
            modal.querySelectorAll('.digages-detailspopshow').forEach(card=>{
                if(card.dataset.woodpRowsReady)return;
                const wrapper=card.firstElementChild?.matches('.rowt')?card:card.firstElementChild;if(!wrapper)return;
                const rows=[...wrapper.children];
                if(!rows.some(row=>row.querySelector('.bdttcxt')))return;
                card.dataset.woodpRowsReady='true';
                rows.forEach(row=>{row.classList.add('woodp-ui-detail-row');const label=row.querySelector('.bdttcxt');if(label&&label.textContent.trim()===(cfg.amount||'AMOUNT'))row.classList.add('woodp-ui-amount-row');});
                const rank=row=>{const value=row.querySelector('.bdttcxt')?.textContent.trim();return value===(cfg.accountNumber||'ACCOUNT NUMBER')?0:value===(cfg.amount||'AMOUNT')?1:value===(cfg.bankName||'BANK NAME')?2:3;};
                if(rows.some(row=>rank(row)===0))rows.sort((a,b)=>rank(a)-rank(b)).forEach(row=>wrapper.append(row));
            });
            const dialog=modal.querySelector('.digages-cancel-payment-dialog');
            const panel=[...modal.querySelectorAll('.step .digages_popmodal2')].find(p=>p.getBoundingClientRect().width&&p.getBoundingClientRect().height);
            if(dialog&&panel){
                let summary=dialog.querySelector('.woodp-ui-summary');
                if(!summary){summary=panel.querySelector('.woodp-ui-summary')?.cloneNode(true);if(summary)dialog.prepend(summary);const warning=document.createElement('span');warning.className='woodp-ui-warning';warning.setAttribute('aria-hidden','true');warning.textContent='!';dialog.querySelector('#digages-cancel-payment-title').before(warning);}
                if(summary)for(const sel of ['.woodp-ui-amount','.woodp-ui-email']){const text=panel.querySelector(sel)?.textContent||'',target=summary.querySelector(sel);if(target&&target.textContent!==text)target.textContent=text;}
                const rect=panel.getBoundingClientRect();for(const [prop,val] of [['--woodp-dialog-left',rect.left+'px'],['--woodp-dialog-top',rect.top+'px'],['--woodp-dialog-height',rect.height+'px'],['--woodp-dialog-width',rect.width+'px']]){if(dialog.style.getPropertyValue(prop)!==val)dialog.style.setProperty(prop,val);}
            }
        }

        function accountChoices(){
            const select=modal.querySelector('#changeSelectionSelect'),step=modal.querySelector('#step4');
            if(!select||!step||!select.options.length)return;
            const signature=[...select.options].map(o=>o.value+'|'+o.textContent).join('\n');
            let list=step.querySelector('.woodp-ui-account-list');if(list?.dataset.options===signature)return;
            if(!list){list=document.createElement('div');list.className='woodp-ui-account-list';select.closest('.custom-select').parentNode.after(list);}
            list.dataset.options=signature;list.replaceChildren();
            [...select.options].forEach(option=>{const button=document.createElement('button');button.type='button';button.className='woodp-ui-account-choice';const icon=document.createElement('i');icon.className='bi bi-bank';icon.setAttribute('aria-hidden','true');const label=document.createElement('span');label.textContent=option.textContent;button.append(icon,label);button.addEventListener('click',()=>{select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));modal.querySelector('#proceedToStep1').click();});list.append(button);});
            step.classList.add('woodp-ui-account-picker');
        }
        function update() {
            proofChoices();
            accountChoices();
            modal.querySelectorAll('.digages_popmodal2').forEach(panel => {
                let summary = panel.querySelector('.woodp-ui-summary');
                if (!summary) {
                    summary = document.createElement('header');
                    summary.className = 'woodp-ui-summary';
                    // Copy the existing order context rather than maintaining a second payment state.
                    const amount = document.createElement('p');
                    amount.append(document.createTextNode((window.woodpCheckoutDesign?.pay || 'Pay') + ' '));
                    const strong = document.createElement('strong');
                    strong.className = 'woodp-ui-amount'; amount.append(strong);
                    const email = document.createElement('p'); email.className = 'woodp-ui-email';
                    const order = document.createElement('p'); order.className = 'woodp-ui-order';
                    summary.append(amount, email, order); panel.prepend(summary);
                    panel.querySelectorAll('.dvvcsb').forEach(node => node.classList.add('woodp-legacy-summary'));
                }
                const currency = modal.querySelector('.digages-woodp-order-currency')?.textContent || '';
                const total = modal.querySelector('.digages-woodp-order-amount')?.textContent || '';
                const email = modal.querySelector('.tumaz_displayEmail')?.textContent || '';
                const order = modal.querySelector('.orderNumberDisplay')?.textContent || '';
                const values = [['.woodp-ui-amount', `${currency} ${total}`.trim()], ['.woodp-ui-email', email], ['.woodp-ui-order', order ? `#${order}` : '']];
                values.forEach(([selector, value]) => { const node = summary.querySelector(selector); if (node.textContent !== value) node.textContent = value; });
            });
            modal.querySelectorAll('.nav-linkt .tumaz_mob_tab_menu').forEach(label => {
                if (label.querySelector('.woodp-method-icon')) return;
                const id = label.closest('.nav-linkt').id;
                const icon = document.createElement('i'); icon.className = 'bi woodp-method-icon ' + (id.includes('bank') ? 'bi-bank' : id.includes('mobile') ? 'bi-phone' : id.includes('crypto') ? 'bi-currency-bitcoin' : 'bi-wallet2'); icon.setAttribute('aria-hidden','true'); label.prepend(icon);
            });
            modal.querySelectorAll('#step2 .nav-linkt,#step3 .nav-linkt').forEach(link => { if (link.getAttribute('aria-disabled') !== 'true') { link.setAttribute('aria-disabled','true'); link.tabIndex = -1; } });
            detailsPresentation();
            const links = [...modal.querySelectorAll('#step1 #myTab .digages-woodp-nav-linktbg')].filter(node => getComputedStyle(node).display !== 'none');
            const single = links.length <= 1;
            if (modal.classList.contains('woodp-ui-single') !== single) modal.classList.toggle('woodp-ui-single', single);
        }
        let queued = false;
        new MutationObserver(() => {
            if (queued) return;
            queued = true;
            requestAnimationFrame(() => { queued = false; update(); });
        }).observe(modal, {childList:true, subtree:true, characterData:true, attributes:true, attributeFilter:['class','style','open']});
        window.addEventListener('resize',()=>requestAnimationFrame(update));
        update();
    }
    function scan() { document.querySelectorAll('#exampleModal').forEach(mount); }
    // Blocks checkout and AJAX checkout refreshes can replace the entire popup.
    new MutationObserver(scan).observe(document.body, {childList:true, subtree:true});
    scan();
})();
