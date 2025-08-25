jQuery(document).ready(function($) {
    // Check if the plugin is available
    if (typeof $.fn.digagespqSelect === 'function') {
        //console.log('digagespqSelect is available');
        // Your original code here
        $(".digages_general_form_select").digagespqSelect({ 
            checkbox: true
        }).on("change", function(evt) {
            var val = $(this).val(); 
        });
    } else {
        console.error('digagespqSelect plugin is not loaded');
    }
});