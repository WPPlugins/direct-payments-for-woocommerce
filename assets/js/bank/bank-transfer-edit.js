jQuery(document).ready(function($) {
    // Check if the plugin is available 

    if (typeof $.fn.digagespqSelect === 'function') {
        
        // Function to initialize digagespqSelect
        function initializeDigagesSelect() {
            // Find select elements that haven't been initialized yet
            $("select.digages_general_form_select").each(function() {
                const $this = $(this);
                
                // Check if this element has already been initialized
                // Most jQuery UI widgets add a data attribute when initialized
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
    
    // Your existing form population and event handling code
    function populateEditForm(account) {
        $('#edit_bank_name').val(account.bank_name);
        
        // Set values for select elements
        $('#edit_bank_currency').val(account.bank_currency);
        $('#edit_bank_country').val(account.bank_country);
        
        // Trigger change events after a small delay to ensure plugin is ready
        setTimeout(function() {
            $('#edit_bank_currency').trigger('change');
            $('#edit_bank_country').trigger('change');
        }, 150);
        
        $('#edit_account_name').val(account.account_name);
        $('#edit_account_number').val(account.account_number);
        $('#edit_sort_code').val(account.sort_code);
        $('#edit_iban').val(account.iban);
        $('#edit_bic_swift').val(account.bic_swift);
        $('#edit_routing_number').val(account.routing_number);
    }

    // Your event delegation code
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Edit account button
        if ($target.hasClass('edit-account-bank')) {
            var savedBankAccounts = JSON.parse(bank_transfer_object.savedBankAccounts); 
            const index = $target.data('index');
            
            populateEditForm(savedBankAccounts[index]);
            $('#edit_bank_account_button').data('index', index);
        }

        // Save edited account button
        if ($target.is('#edit_bank_account_button')) {
            const index = $target.data('index');
            const editedAccountData = {
                action: 'edit_bank_account',
                bank_name: $('#edit_bank_name').val(),
                bank_currency: $('#edit_bank_currency').val(),
                bank_country: $('#edit_bank_country').val(),
                account_name: $('#edit_account_name').val(),
                account_number: $('#edit_account_number').val(),
                sort_code: $('#edit_sort_code').val(),
                iban: $('#edit_iban').val(),
                bic_swift: $('#edit_bic_swift').val(),
                routing_number: $('#edit_routing_number').val(),
                index: index,
                bank_transfer_nonce: $('#bank_transfer_nonce').val()
            };

            $.post(ajaxurl, editedAccountData, function(response) {
                if (response.success) {
                    alert('Bank account updated successfully.');
                    location.reload();
                } else {
                    alert('An error occurred while updating the account.');
                }
            });
        }
    });
});