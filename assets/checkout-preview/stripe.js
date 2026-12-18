/* Stripe's hosted fields use the same visual tokens as the DPWP popup. */
(function () {
    'use strict';
    const checkout = (window.DigagesCheckout = window.DigagesCheckout || {});
    checkout.StripeUI = {
        appearance(config = {}) {
            const theme = config.theme || {};
            const color = (key, fallback) => /^#[a-f\d]{3}(?:[a-f\d]{3})?$/i.test(theme[key] || '') ? theme[key] : fallback;
            const primary = color('--dgc-primary-background', config.accent || '#7060df');
            const border = color('--dgc-field-border', '#e8eaed');
            const focus = color('--dgc-focus', primary);
            return {
                theme: 'stripe',
                variables: {
                    fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
                    fontSizeBase: '14px', fontSizeSm: '13px', fontLineHeight: '1.5',
                    spacingUnit: '4px', gridRowSpacing: '16px', gridColumnSpacing: '12px',
                    borderRadius: '4px', colorPrimary: primary,
                    colorBackground: color('--dgc-field-background', '#ffffff'),
                    colorText: color('--dgc-field-text', color('--dgc-ink', '#24292e')),
                    colorTextSecondary: color('--dgc-helper', '#717a85'),
                    colorTextPlaceholder: color('--dgc-placeholder', '#727983'),
                    colorDanger: color('--dgc-error', '#b32d2e'),
                    colorSuccess: color('--dgc-success', '#008a52'),
                    colorWarning: color('--dgc-warning', '#996800'),
                },
                rules: {
                    '.Input': {padding: '10px 12px', borderColor: border, boxShadow: 'none'},
                    '.Input:focus': {borderColor: focus, boxShadow: '0 0 0 1px ' + focus},
                    '.Label': {fontSize: '13px', fontWeight: '400', color: color('--dgc-label', '#24292e')},
                    '.Tab': {padding: '12px', borderColor: border, boxShadow: 'none'},
                    '.Tab--selected': {borderColor: primary, boxShadow: '0 0 0 1px ' + primary},
                },
            };
        },
        paymentOptions(session = {}) {
            return {
                layout: 'tabs',
                // Link's optional signup panel is unsuitable for this compact card popup.
                wallets: {link: 'never'},
                fields: {billingDetails: {name: 'never', email: 'never'}},
                defaultValues: {billingDetails: this.billingDetails(session)},
            };
        },
        billingDetails(session = {}) {
            return {name: session.name || '', email: session.email || ''};
        },
    };
})();
