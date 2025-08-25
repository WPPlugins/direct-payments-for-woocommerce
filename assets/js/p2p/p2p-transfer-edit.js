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
        $('#edit_p2p_name').val(account.p2p_name);
        $('#edit_account_namep').val(account.account_name);
        $('#edit_account_id').val(account.account_id);
       
        // Set values for select elements
        $('#edit_p2p_currency').val(account.p2p_currency);
        $('#edit_p2p_country').val(account.p2p_country);
        $('#edit_account_type').val(account.account_type);
       
        // Trigger change events after a small delay to ensure plugin is ready
        setTimeout(function() {
            $('#edit_p2p_currency').trigger('change');
            $('#edit_p2p_country').trigger('change');
            //$('#edit_account_type').trigger('change');
        }, 150);
    }
   
    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);
        // Edit account button
        if ($target.hasClass('edit-account-p2p')) {
            var savedp2pAccounts = JSON.parse(p2p_transfer_object.savedp2pAccounts);
            const index = $target.data('index');
            populateEditForm(savedp2pAccounts[index]); // Populate the form with the account data
            $('#edit_p2p_account_button').data('index', index); // Store the index in the button for later use
        }
        // Save edited account button
        if ($target.is('#edit_p2p_account_button')) {
            const index = $target.data('index');
            const editedAccountData = {
                action: 'edit_p2p_account',
                p2p_name: $('#edit_p2p_name').val(),
                account_name: $('#edit_account_namep').val(),
                account_id: $('#edit_account_id').val(),
                p2p_currency: $('#edit_p2p_currency').val(),
                p2p_country: $('#edit_p2p_country').val(),
                account_type: $('#edit_account_type').val(),
                index: index,
                p2p_transfer_nonce: $('#p2p_transfer_nonce').val()
            };
            // Send the edited data via AJAX
            $.post(ajaxurl, editedAccountData, function(response) {
                if (response.success) {
                    alert('P2P account updated successfully.');
                    location.reload(); // Reload to update the account list
                } else {
                    alert('An error occurred while updating the account.');
                }
            });
        }
    });
});