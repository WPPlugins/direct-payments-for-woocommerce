jQuery(document).ready(function($) {
    // Check if the plugin is available
    if (typeof $.fn.digagespqSelect === 'function') {
        //console.log('digagespqSelect is available');
        // Your original code here
        $(".digages_general_form_select").each(function () {
            var $select = $(this);
            var isActiveMethods = $select.hasClass('digages-active-payment-methods-select');
            var limitConfig = window.digagesActivePaymentMethods || {};
            var limit = isActiveMethods ? parseInt(limitConfig.limit || 0, 10) : 0;
            $select.digagespqSelect({
                checkbox: true,
                width: isActiveMethods ? '400px' : null,
                rowHt: isActiveMethods ? 32 : 25,
                maxHeight: isActiveMethods ? 208 : 300
            }).on("change", function(evt) {
                var val = $(this).val() || [];
                if (!Array.isArray(val)) val = [val];
                if (isActiveMethods && limit > 0 && val.length > limit && !$select.data('digages-limit-adjusting')) {
                    var previous = $select.data('digages-selected-values') || [];
                    var added = val.filter(function (value) { return previous.indexOf(value) === -1; });
                    var selected = added.length ? added.slice(-limit) : val.slice(-limit);
                    $select.data('digages-limit-adjusting', true);
                    $select.val(selected);
                    var currentInstance = $select.data('paramquerydigagespqSelect') || $select.data('paramquery-digagespqSelect');
                    if (currentInstance && typeof currentInstance.refreshData === 'function') {
                        currentInstance.refreshData();
                    }
                    val = selected;
                    $select.removeData('digages-limit-adjusting');
                }
                $select.data('digages-selected-values', val.slice());
            });

            var initialValues = $select.val() || [];
            if (!Array.isArray(initialValues)) initialValues = [initialValues];
            if (limit > 0 && initialValues.length > limit) {
                initialValues = initialValues.slice(0, limit);
                $select.val(initialValues);
                var initialInstance = $select.data('paramquerydigagespqSelect') || $select.data('paramquery-digagespqSelect');
                if (initialInstance && typeof initialInstance.refreshData === 'function') {
                    initialInstance.refreshData();
                }
            }
            $select.data('digages-selected-values', initialValues.slice());

            if (isActiveMethods) {
                var instance = $select.data('paramquerydigagespqSelect') || $select.data('paramquery-digagespqSelect');
                if (instance && instance.$popupCont) {
                    instance.$popupCont.addClass('digages-active-payment-methods-popup');
                }
            }
        });
    } else {
        console.error('digagespqSelect plugin is not loaded');
    }
});
