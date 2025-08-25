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
        $('#edit_crypto_name').val(account.crypto_name);
        $('#edit_account_namec').val(account.account_name);
        $('#edit_phone_numberc').val(account.phone_number); 
        $('#edit_crypto_country').val(account.crypto_country);
        
        // Trigger change events after a small delay to ensure plugin is ready
        setTimeout(function() {
            $('#edit_crypto_country').trigger('change');
            $('#edit_crypto_name').trigger('change');
        }, 150);
        
        $('#edit_sort_code').val(account.sort_code);
        $('#edit_iban').val(account.iban);
        $('#edit_bic_swift').val(account.bic_swift);
    }

    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Edit account button
        if ($target.hasClass('edit-account-crypto')) {
            var savedcryptoAccounts = JSON.parse(crypto_transfer_object.savedcryptoAccounts); 
            const index = $target.data('index');
            populateEditForm(savedcryptoAccounts[index]);
            $('#edit_crypto_account_button').data('index', index);
        }

        // Save edited account button
        if ($target.is('#edit_crypto_account_button')) {
            const index = $target.data('index');
            
            // Define selectedOption properly
            const selectedOption = $('#edit_crypto_name').find('option:selected');
            
            const editedAccountData = {
                action: 'edit_crypto_account',
                crypto_name: $('#edit_crypto_name').val(),
                account_name: $('#edit_account_namec').val(),
                crypto_symbol: selectedOption.data('symbol'),
                phone_number: $('#edit_phone_numberc').val(),
                crypto_country: $('#edit_crypto_country').val(),
                sort_code: $('#edit_sort_code').val(),
                iban: $('#edit_iban').val(),
                bic_swift: $('#edit_bic_swift').val(),
                index: index,
                crypto_transfer_nonce: $('#crypto_transfer_nonce').val()
            };

            $.post(ajaxurl, editedAccountData, function(response) {
                if (response.success) {
                    alert('Crypto currency updated successfully.');
                    location.reload();
                } else {
                    alert('An error occurred while updating the account.');
                }
            });
        }
    });
});