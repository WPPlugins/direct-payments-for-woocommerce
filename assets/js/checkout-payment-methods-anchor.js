(function () {
    'use strict';
    var anchor = 'woodp-checkout-payment-methods';

    function revealPaymentMethods() {
        if (window.location.hash !== '#' + anchor) return;
        var section = document.getElementById(anchor);
        if (!section) return;
        section.scrollIntoView({ block: 'start' });
        var control = section.querySelector('.select2-selection') || section.querySelector('select');
        if (control) control.focus({ preventScroll: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', revealPaymentMethods);
    } else {
        revealPaymentMethods();
    }
    // Layout and Select2 enhancement may finish after initial fragment navigation.
    window.addEventListener('load', revealPaymentMethods);
    window.addEventListener('hashchange', revealPaymentMethods);
}());
