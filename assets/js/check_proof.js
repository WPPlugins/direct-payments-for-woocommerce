(function () {
    'use strict';

    function paymentEvidenceInputs() {
        return {
            screenshot: document.getElementById('woocommerce_digages_direct_payments_enable_payment_proof') || document.querySelector('input[type="checkbox"].digages_enable_payment_proof'),
            reference: document.getElementById('woocommerce_digages_direct_payments_enable_transaction_reference') || document.querySelector('input[type="checkbox"].digages_enable_transaction_reference'),
            none: document.getElementById('woocommerce_digages_direct_payments_payment_proof_none') || document.querySelector('input[type="checkbox"].digages_payment_proof_none')
        };
    }

    function syncEvidenceInputs(changed) {
        var fields = paymentEvidenceInputs();
        if (!fields.screenshot || !fields.reference || !fields.none) { return; }

        if (changed === fields.none && fields.none.checked) {
            fields.screenshot.checked = false;
            fields.reference.checked = false;
        } else if ((changed === fields.screenshot || changed === fields.reference) && changed.checked) {
            fields.none.checked = false;
        }

        if (!fields.screenshot.checked && !fields.reference.checked) {
            fields.none.checked = true;
        }

    }

    document.addEventListener('change', function (event) {
        var fields = paymentEvidenceInputs();
        if (event.target !== fields.screenshot && event.target !== fields.reference && event.target !== fields.none) { return; }
        syncEvidenceInputs(event.target);
    });

    function init() { syncEvidenceInputs(null); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
