/* Local popup previews share the production component and never send payment requests. */
(function () {
    'use strict';
    function start() {
        const panel = document.querySelector('[data-popup-appearance]');
        if (!panel) return false;
        if (panel.dataset.popupAppearanceBound) return true;
        const definition = panel.querySelector('[data-popup-appearance-config]');
        if (!definition?.textContent) return false;
        let config;
        try { config = JSON.parse(definition.textContent); }
        catch (_) { return false; }
        if (!document.querySelector('[data-popup-reset]') || !document.querySelector('[data-popup-preview]')) return false;
        panel.dataset.popupAppearanceBound = '1';
        const fields = Array.from(panel.querySelectorAll('[data-popup-value]'));
        const iconColor = panel.querySelector('[data-popup-icon-color]');
        let variables = {...config.variables};
        const status = panel.querySelector('[data-popup-appearance-status]');
        const methods = [
            {id:'bank',type:'manual',group:'bank',groupName:config.exampleBank,name:config.exampleBank,icon:'bank'},
            {id:'bank-alt',type:'manual',group:'bank',groupName:config.exampleBank,name:config.exampleBankAlt,icon:'bank'},
            {id:'mobile',type:'manual',group:'mobile',groupName:config.exampleMobile,name:config.exampleMobile,icon:'device-mobile'},
        ];
        function theme() {
            const values = {...variables};
            for (const field of fields) {
                if (/^#[a-f\d]{6}$/i.test(field.value)) values['--dgc-'+field.dataset.popupValue] = field.value;
            }

            const selectedIconColor = config.iconColors?.[iconColor?.value];
            if (selectedIconColor) values['--dgc-icon-color'] = selectedIconColor;
            return values;
        }
        const expiryInput = document.querySelector('[data-popup-expiry-minutes]');
        function expiryMinutes() {
            const value = Number(expiryInput?.value ?? config.expiryMinutes);
            return Number.isInteger(value) && value >= 1 && value <= 525600 ? value : 30;
        }
        const preview = new DigagesCheckout.Dialog({
            labels:config.labels,accent:config.accent,
            prepare:async method => ({
                showTimer:document.querySelector('[name="woodp_popup_preferences[show_timer]"]')?.checked ?? true,
                expirationAction:document.querySelector('[name="woodp_popup_preferences[expiration]"]')?.value || 'expire',
                proofOptions:config.proofOptions || [],
                amount:50,currency:'USD',email:'customer@example.com',proofRequired:true,proofMaxBytes:2097152,expiresAt:Math.floor(Date.now()/1000)+expiryMinutes()*60,
                details:{instructions:config.previewInstructions,rows:[
                    {label:config.exampleMethodLabel,value:method.name,provider:true},
                    {label:config.exampleAccountLabel,value:config.exampleAccount,copy:true},
                    {label:config.labels.pay,value:'$50.00',emphasis:true,copy:true},
                ],qr:{image:config.exampleQr},note:config.previewNote},
            }),
            complete:async () => ({confirmation:config.labels.success,message:config.labels.successBody,receiptEmail:'customer@example.com'}),
        });
        panel.addEventListener('input', event => {
            const control = event.target;
            if (control.matches('[data-popup-color]')) {
                const field = fields.find(item => item.dataset.popupValue === control.dataset.popupColor);
                if (field) field.value = control.value;
            } else if (control.matches('[data-popup-value]') && /^#[a-f\d]{6}$/i.test(control.value)) {
                const swatch = panel.querySelector('[data-popup-color="'+control.dataset.popupValue+'"]');
                if (swatch) swatch.value = control.value;
            }
            const source = control.matches('[data-popup-color]') ? control.dataset.popupColor : control.dataset.popupValue;
            const value = fields.find(item=>item.dataset.popupValue===source)?.value;
            if (/^#[a-f\d]{6}$/i.test(value)) {
                for(const key of config.relations[source] || []) variables['--dgc-'+key] = value;
            }
            DigagesCheckout.applyTheme(preview.view.dialog,theme());
            status.textContent = '';
        });
        iconColor?.addEventListener('change', () => {
            DigagesCheckout.applyTheme(preview.view.dialog,theme());
            status.textContent = '';
        });
        document.querySelector('[data-popup-reset]').addEventListener('click', () => {
            for (const field of fields) {
                if (field.disabled) continue;
                const key = field.dataset.popupValue;
                field.value = config.defaults[key];
                panel.querySelector('[data-popup-color="'+key+'"]').value = field.value;
            }
            if (iconColor) iconColor.value = config.defaults['icon-color'];
            if (config.canResetAll) {
                variables={};
                for(const [key,value] of Object.entries(config.defaults))variables['--dgc-'+key]=typeof value==='number'?String(value/100):value;
            }
            panel.querySelector('[data-popup-reset-value]').value='1';
            DigagesCheckout.applyTheme(preview.view.dialog,theme());
            status.textContent = config.resetNotice;
        });
        document.querySelector('[data-popup-preview]').addEventListener('click', async () => {
            if (!panel.closest('form').reportValidity() || (expiryInput && !expiryInput.reportValidity())) return;
            DigagesCheckout.applyTheme(preview.view.dialog,theme());
            preview.options.closeAction=document.querySelector('[name="woodp_popup_preferences[close]"]')?.value || 'confirm';
            await preview.open({methods,selected:'bank',showSidebar:true,amount:'$50.00',email:'customer@example.com'});

        });
        for (const field of fields) {
            if (/^#[a-f\d]{6}$/i.test(field.value)) panel.querySelector('[data-popup-color="'+field.dataset.popupValue+'"]').value = field.value;
        }
        document.querySelector('[data-popup-preview]').disabled = false;
        document.querySelector('[data-popup-reset]').disabled = false;
        status.textContent = '';
        return true;
    }
    // Initialize when this panel is parsed, independently of unrelated footer widgets.
    if (!start()) {
        const observer = new MutationObserver(() => { if (start()) observer.disconnect(); });
        observer.observe(document.documentElement, {childList:true,subtree:true,characterData:true});
        document.addEventListener('DOMContentLoaded', () => { start();observer.disconnect(); }, {once:true});
    }
})();
