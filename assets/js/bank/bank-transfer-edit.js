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
    
    // QR Code functionality variables
    let currentEditUploadXHR = null;
    let editUploadedFileData = null;

    // Tab switching functionality for edit modal
    function switchEditTab(activeTab) {
        // Remove active class from all tabs and add to clicked tab
        $('.digages-onboard-addacnt-popup-tab-click').removeClass('digages-onboard-addacnt-popup-tab-active');
        $(activeTab).addClass('digages-onboard-addacnt-popup-tab-active');
        
        // Hide all tab content and show the relevant one
        if ($(activeTab).hasClass('edit-pop-tab-qrcode')) {
            $('.edit-pop-tab-accntdetails-show').css('display', 'none');
            $('.edit-pop-tab-qrcode-show').css('display', 'block');
        } else if ($(activeTab).hasClass('edit-pop-tab-accntdetails')) {
            $('.edit-pop-tab-qrcode-show').css('display', 'none');
            $('.edit-pop-tab-accntdetails-show').css('display', 'block');
        }
    }

    // Reset file upload state for edit modal
    function resetEditFileUpload() {
        $('#edit_qrcode').val('');
        $('#edit-file-upload-container').html(`<img src="${bankTransferData.placeholder}" />`);
        editUploadedFileData = null;
        if (currentEditUploadXHR) {
            currentEditUploadXHR.abort();
            currentEditUploadXHR = null;
        }
    }

    // Create file upload preview container if it doesn't exist for edit modal
    function ensureEditUploadContainer() {
        // if ($('#edit-file-upload-container').length === 0) {
        //     $('#edit_qrcode').after('<div id="edit-file-upload-container"></div>');
        // }
    }

    // Show image preview for edit modal
    function showEditImagePreview(file) {
        ensureEditUploadContainer();
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewHtml = `
            
            
            <div class="digages-onboard-qr-form-containerbg">
                <div><img src="${e.target.result}" /></div> 

                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${file.name}</div> 
                                <div  id="editdigages-onboard-qr-file-detailsw"><span class="file-size">135 KB</span></div> 
                            </div>
                        </div>  

                        <div  id="editdigages-onboard-qr-file-detailsr"> 
                            <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                                <span class="icon-trash delete-edit-upload"></span>
                            </div> 
                        </div>
                        
                    </div>  
            </div>   
            `;
            $('#edit-file-upload-container').html(previewHtml);
            
            // Start upload after preview
            uploadEditFile(file);
        };
        reader.readAsDataURL(file);
    }

    // Upload file with progress bar for edit modal
    function uploadEditFile(file) {
        const formData = new FormData();
        formData.append('action', 'upload_qr_code');
        formData.append('qrcode', file);
        formData.append('bank_transfer_nonce', $('#bank_transfer_nonce').val());

        // Show progress bar
        
        
        const progressHtmlw = `<div class="digages-onboard-qrupload-progress upload-progress">
                                    <div class="digages-onboard-qrprogress-bar-container">
                                        <div class="digages-onboard-qrprogress-bar"></div>
                                    </div> 
                                </div>`;
        const progressHtmlr = ` 
        <div class="cancel-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>
        `; 
            $('#editdigages-onboard-qr-file-detailsr').html(progressHtmlr);
            $('#editdigages-onboard-qr-file-detailsw').html(progressHtmlw); 

        // Create XMLHttpRequest for progress tracking
        currentEditUploadXHR = $.ajaxSettings.xhr();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = currentEditUploadXHR;
                if (xhr.upload) {
                    xhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            const percentComplete = (e.loaded / e.total) * 100;
                            $('.digages-onboard-qrprogress-bar').css('width', percentComplete + '%'); 
                        }
                    }, false);
                }
                return xhr;
            },
            success: function(response) {
                $('.upload-progress').remove();
                if (response.success) {
                    editUploadedFileData = response.data;
                    showEditUploadSuccess(file, response.data);
                } else {
                    showEditUploadError(response.data.message || 'Upload failed');
                }
            },
            error: function(xhr, status, error) {
                $('.upload-progress').remove();
                if (status !== 'abort') {
                    showEditUploadError('Upload failed: ' + error);
                }
            },
            complete: function() {
                currentEditUploadXHR = null;
            }
        });
    }

    // Show upload success with file size and delete option for edit modal
    function showEditUploadSuccess(file, fileData) {
        let fileSize = (file.size / 1024).toFixed(2) + ' KB';
        if (file.size >= 1024 * 1024) {
            fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
        }

        
        const successHtmlw = `<div>${fileSize}</div>`;
        const successHtmlr = ` 
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-edit-upload"></span>
                        </div>   `; 
            $('#editdigages-onboard-qr-file-detailsr').html(successHtmlr);
            $('#editdigages-onboard-qr-file-detailsw').html(successHtmlw);
 
    }

    // Show upload error for edit modal
    function showEditUploadError(message) {
        const errorHtml = `
            <div class="upload-error" style="color: #f44336; margin: 10px 0;">
                Error: ${message} 
            </div>
        `;
        $('#edit-file-upload-container').append(errorHtml);
    }

    // Form population function with QR code support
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
        $('#edit_bank_qrcodeurl').val(account.bank_qrcodeurl);
        
        // Populate QR code data if exists
        if (account.qr_code_url) {
            editUploadedFileData = {
                url: account.qr_code_url,
                filename: account.qr_code_filename || 'qrcode.png'
            };
            $('#edit_display').val(account.display || 'default');
            
            // Show existing QR code preview
            ensureEditUploadContainer();
            const previewHtml = `
            <div class="digages-onboard-qr-form-containerbg">
                <div><img src="${account.qr_code_url}" /></div>

                <div id="digages-onboard-qr-file-details">                
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.qr_code_filename || 'qrcode.png'}</div> 
                            <div><span class="file-size">135 KB</span></div> 
                            </div>
                        </div>  

                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-edit-upload"></span>
                        </div> 
                        
                    </div>
                </div>
            </div> 
            `;
            $('#edit-file-upload-container').html(previewHtml);
        } else {
            // Reset QR code fields if no QR code exists
            resetEditFileUpload();
            $('#edit_display').val('default');
        }
    }

    // Client-side form validation for edit modal
    function validateEditForm() {
        const requiredFields = ['#edit_bank_name', '#edit_account_name', '#edit_account_number', '#edit_bank_currency', '#edit_bank_country'];
        let isValid = true;
        
        // Check if we're on QR code tab and require file upload
        if ($('.edit-pop-tab-qrcode').hasClass('digages-onboard-addacnt-popup-tab-active')) {
            if (!editUploadedFileData) {
                alert(wp.i18n.__("Please upload a QR code image.", "direct-payments-for-woocommerce"));
                return false;
            }
        } else {
            // Validate required fields for account details tab
            requiredFields.forEach(function(field) {
                if (!$(field).val()) {
                    isValid = false;
                }
            });
            
            if (!isValid) {
                alert(wp.i18n.__("Please fill in all required fields: Bank Name, Account Name, and Account Number.", "direct-payments-for-woocommerce"));
                return false;
            }
        }
        
        return isValid;
    }

    // Event delegation for all click and change events
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Tab switching for edit modal
        if ($target.hasClass('edit-pop-tab-qrcode')) {
            e.preventDefault();
            switchEditTab($target);
        }

        if ($target.hasClass('edit-pop-tab-accntdetails')) {
            e.preventDefault();
            switchEditTab($target);
        }

        // Edit account button
        if ($target.hasClass('edit-account-bank')) {
            var savedBankAccounts = JSON.parse(bank_transfer_object.savedBankAccounts); 
            const index = $target.data('index');
            
            populateEditForm(savedBankAccounts[index]);
            $('#edit_bank_account_button').data('index', index);
            
            // Reset to account details tab when opening
            switchEditTab($('.edit-pop-tab-accntdetails'));
        }

        // Save edited account button
        if ($target.is('#edit_bank_account_button')) {
            if (validateEditForm()) {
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
                    bank_qrcodeurl: $('#edit_bank_qrcodeurl').val(),
                    index: index,
                    bank_transfer_nonce: $('#bank_transfer_nonce').val()
                };

                // Add QR code data if uploaded
                if (editUploadedFileData) {
                    editedAccountData.qr_code_url = editUploadedFileData.url;
                    editedAccountData.qr_code_filename = editUploadedFileData.filename;
                    editedAccountData.display = $('#edit_display').val();
                }

                $.post(ajaxurl, editedAccountData, function(response) {
                    if (response.success) {
                        alert(wp.i18n.__("Bank account updated successfully.", "direct-payments-for-woocommerce"));
                        location.reload();
                    } else {
                        alert('An error occurred while updating the account: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'));
                    }
                });
            }
        }

        // Cancel edit upload button
        if ($target.hasClass('cancel-edit-upload')) {
            if (currentEditUploadXHR) {
                currentEditUploadXHR.abort();
                currentEditUploadXHR = null;
            }
            $('.upload-progress').remove();
        }

        // Delete uploaded file button for edit modal
        if ($target.hasClass('delete-edit-upload')) {
            if (confirm(wp.i18n.__("Are you sure you want to delete this uploaded file?", "direct-payments-for-woocommerce"))) {
                resetEditFileUpload();
            }
        }

        // Retry upload button for edit modal
        if ($target.hasClass('retry-edit-upload')) {
            $('.upload-error').remove();
            const fileInput = $('#edit_qrcode')[0];
            if (fileInput.files.length > 0) {
                showEditImagePreview(fileInput.files[0]);
            }
        }
    });

    // File input change event for edit modal
    $(document).on('change', '#edit_qrcode', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert(wp.i18n.__("Please select a valid image file.", "direct-payments-for-woocommerce"));
                $(this).val('');
                return;
            }
            
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert(wp.i18n.__("File size must be less than 5MB.", "direct-payments-for-woocommerce"));
                $(this).val('');
                return;
            }
            
            showEditImagePreview(file);
        }
    });

    // Initialize edit tabs - ensure Account Details tab is active by default
    $('.edit-pop-tab-qrcode-show').css('display', 'none');
    $('.edit-pop-tab-accntdetails-show').css('display', 'block');
});