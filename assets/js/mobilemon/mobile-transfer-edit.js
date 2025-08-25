jQuery(document).ready(function($) {
    // Check if the plugin is available
    if (typeof $.fn.digagespqSelect === 'function') {
       
        // Function to initialize digagespqSelect
        function initializeDigagesSelect() {
            // Find select elements that haven't been initialized yet
            $("select.digages_general_form_select").each(function() {
                const $this = $(this);
               
                // Check if this element has already been initialized
                if (!$this.data('digagespqSelect') && !$this.hasClass('digagespqSelect-processed')) {
                    try {
                        $this.digagespqSelect({
                            checkbox: true
                        }).on("change", function(evt) {
                            var val = $(this).val();
                        });
                       
                        // Mark as processed to avoid re-initialization
                        $this.addClass('digagespqSelect-processed');
                    } catch (e) {
                        console.log('Failed to initialize digagespqSelect on element:', $this, e);
                    }
                }
            });
        }
       
        // Initialize immediately
        initializeDigagesSelect();
       
        // Run the initialization check every 100ms
        setInterval(function() {
            initializeDigagesSelect();
        }, 100);
       
    } else {
        console.error('digagespqSelect plugin is not loaded');
    }
   
    // Function to populate the edit form with the selected account data
    function populateEditForm(account) {
        $('#edit_mobile_name').val(account.mobile_name);
        $('#edit_account_namem').val(account.account_name);
        $('#edit_phone_numberm').val(account.phone_number);
        $('#edit_mobile_currency').val(account.mobile_currency);
        $('#edit_mobile_country').val(account.mobile_country);
        $('#edit_sort_code').val(account.sort_code);
        $('#edit_iban').val(account.iban);
        $('#edit_bic_swift').val(account.bic_swift);
       
        // Trigger change events after a small delay to ensure plugin is ready
        setTimeout(function() {
            $('#edit_mobile_currency').trigger('change');
            $('#edit_mobile_country').trigger('change');
        }, 150);
    }
   
    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);
        // Edit account button
        if ($target.hasClass('edit-account-mobile')) {
            var savedmobileAccounts = JSON.parse(mobile_transfer_object.savedMobileAccounts);
            const index = $target.data('index');
            populateEditForm(savedmobileAccounts[index]); // Populate the form with the account data
            $('#edit_mobile_account_button').data('index', index); // Store the index in the button for later use
        }
        // Save edited account button
        if ($target.is('#edit_mobile_account_button')) {
            const index = $target.data('index');
            const editedAccountData = {
                action: 'edit_mobile_account',
                mobile_name: $('#edit_mobile_name').val(),
                account_name: $('#edit_account_namem').val(),
                mobile_currency: $('#edit_mobile_currency').val(),
                mobile_country: $('#edit_mobile_country').val(),
                phone_number: $('#edit_phone_numberm').val(),
                index: index,
                mobile_transfer_nonce: $('#mobile_transfer_nonce').val()
            };
            // Send the edited data via AJAX
            $.post(ajaxurl, editedAccountData, function(response) {
                if (response.success) {
                    alert('Mobile account updated successfully.');
                    location.reload(); // Reload to update the account list
                } else {
                    alert('An error occurred while updating the account.');
                }
            });
        }
    });
});