jQuery(document).ready(function ($) {
    function fetchReport(timeRange = 'All', currency = 'All') {
        $.ajax({
            url: digagesDirectPayment.ajax_url,
            method: 'POST',
            data: {
                action: 'digages_direct_payment_report_woodp',
                time_range: timeRange,
                currency: currency,
                nonce: digagesDirectPayment.nonce // Include the nonce here
            },
            success: function (response) {
                if (response) {
                    $('#report-confirmed').text(response.confirmed);
                    $('#report-pending').text(response.pending);
                    $('#report-records').text(response.records);
                } else {
                    alert(wp.i18n.__("No data available.", "direct-payments-for-woocommerce"));
                }
            },
            error: function () {
                alert(wp.i18n.__("Failed to fetch the report.", "direct-payments-for-woocommerce"));
            },
        });
    }

    // Fetch report on page load with initial values
    let initialTimeRange = $('#time_range').val();
    let initialCurrency = $('#currency').val();
    fetchReport(initialTimeRange, initialCurrency);

    // Fetch report when dropdowns change
    $('#time_range, #currency').on('change', function () {
        let timeRange = $('#time_range').val();
        let currency = $('#currency').val();
        fetchReport(timeRange, currency);
    });
});

//remember selected option

document.addEventListener('DOMContentLoaded', function() {
    
    // Get the select element
    var timeRangeSelect = document.getElementById('time_range');
    
    // Check if the element exists
    if (timeRangeSelect) {
        // Load the saved option on page load
        var savedOption = sessionStorage.getItem('time_range_selected');
        
        if (savedOption) {
            timeRangeSelect.value = savedOption;
            // Trigger change event
            var event = new Event('change', { bubbles: true });
            timeRangeSelect.dispatchEvent(event);
        }
        
        // Save the selected option whenever it changes
        timeRangeSelect.addEventListener('change', function() {
            sessionStorage.setItem('time_range_selected', this.value);
        });
    }
});

