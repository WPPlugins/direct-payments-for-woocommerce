function digagesInitSelects() {
    jQuery(function($) {
        if (typeof $.fn.digagespqSelect === 'function') {
            $(".digages_general_form_select").digagespqSelect({
                checkbox: true
            }).on("change", function(evt) {
                var val = $(this).val(); 
            });
            console.log('dsdsdss');
 
            // force reflow to apply CSS
            setTimeout(() => {
                $(".digagespq-select").addClass("force-style");
            }, 50);

        } else {
            console.error('digagespqSelect plugin is not loaded');
        }
    });
}

// Run once on first load
digagesInitSelects();
