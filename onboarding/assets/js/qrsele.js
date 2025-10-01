
 
document.addEventListener('DOMContentLoaded', function () {
    // Delegated click event
    document.addEventListener('click', function (e) {
        if (e.target && e.target.matches('select.digages_general_form_selectqr')) {
            // Reset all option values to "default"
            e.target.querySelectorAll('option').forEach(function (opt) {
                opt.value = 'default';
            });

            // Remove any existing message
            let existingMsg = e.target.parentNode.querySelector('.digages-select-msg');
            if (existingMsg) {
                existingMsg.remove();
            }

            // Append new message
            let msg = document.createElement('div');
            msg.className = 'digages-select-msg';
            msg.innerHTML = '<a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank">Upgrade to PRO</a> to change QR code display options and unlock all features.';
            e.target.insertAdjacentElement('afterend', msg);
        }
    });

    // Delegated change event
    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches('select.digages_general_form_selectqr')) {
            // Remove any existing message
            let existingMsg = e.target.parentNode.querySelector('.digages-select-msg');
            if (existingMsg) {
                existingMsg.remove();
            }

            // Append new message
            let msg = document.createElement('div');
            msg.className = 'digages-select-msg';
            msg.innerHTML = '<a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank">Upgrade to PRO</a> to change QR code display options and unlock all features.';
            e.target.insertAdjacentElement('afterend', msg);
        }
    });
});