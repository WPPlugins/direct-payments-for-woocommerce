jQuery(document).ready(function($) {
    // Modal controls (utility function, no delegation needed)
    function toggleModal(show, action, index = null) {
        $('#add_account_modal').toggle(show);
        $('#save_p2p_account_button').data('action', action).data('index', index);
        if (show && action === 'add') {
            $('#add_account_modal form')[0].reset(); // Reset form for adding new account
        }
    }

    
    // File upload variables
    let currentUploadXHR = null;
    let uploadedFileData = null;

    // Reset file upload state
    function resetFileUpload() {
        $('#p2p_qrcode').val('');
        $('#p2p-file-upload-container').html(`<img src="${p2pTransferData.placeholder}" />`);
        uploadedFileData = null;
        if (currentUploadXHR) {
            currentUploadXHR.abort();
            currentUploadXHR = null;
        }
    }

    // Create file upload preview container if it doesn't exist
    function ensureUploadContainer() {
        // Uncomment if needed to dynamically create container
        // if ($('#p2p-file-upload-container').length === 0) {
        //     $('#p2p_qrcode').after('<div id="p2p-file-upload-container"></div>');
        // }
    }

    // Show image preview
    function showImagePreview(file) {
        ensureUploadContainer();
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewHtml = `
            <div class="digages-onboard-qr-form-containerbg">
                <div><img src="${e.target.result}" /></div> 
                <div class="digages-onboard-qr-form-container-img">
                    <div class="digages-onboard-qr-form-container-img-item1">
                        <div class="digages-onboard-qr-form-container-img-item1-1">
                            <div class="digages-onboard-qr-form-container-img-item1-txt">${file.name}</div> 
                            <div id="p2p-digages-onboard-qr-file-detailsw"><span class="file-size">${(file.size / 1024).toFixed(2)} KB</span></div> 
                        </div>
                    </div>  
                    <div id="p2p-digages-onboard-qr-file-detailsr"> 
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div> 
                    </div>
                </div>  
            </div>  
            `;
            $('#p2p-file-upload-container').html(previewHtml);
            
            // Start upload after preview
            uploadFile(file);
        };
        reader.readAsDataURL(file);
    }

    // Upload file with progress bar
    function uploadFile(file) {
        const formData = new FormData();
        formData.append('action', 'p2p_upload_qr_code');
        formData.append('p2p_qrcode', file);
        formData.append('p2p_transfer_nonce', p2pTransferData.nonce);

        // Show progress bar
        const progressHtmlw = `<div class="digages-onboard-qrupload-progress upload-progress">
                                    <div class="digages-onboard-qrprogress-bar-container">
                                        <div class="digages-onboard-qrprogress-bar"></div>
                                    </div> 
                                </div>`;
        const progressHtmlr = `<div class="cancel-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>`;
        $('#p2p-digages-onboard-qr-file-detailsr').html(progressHtmlr);
        $('#p2p-digages-onboard-qr-file-detailsw').html(progressHtmlw);

        // Create XMLHttpRequest for progress tracking
        currentUploadXHR = $.ajaxSettings.xhr();
        
        $.ajax({
            url: p2pTransferData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = currentUploadXHR;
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
                    uploadedFileData = response.data;
                    showUploadSuccess(file, response.data);
                } else {
                    showUploadError(response.data.message || 'Upload failed');
                }
            },
            error: function(xhr, status, error) {
                $('.upload-progress').remove();
                if (status !== 'abort') {
                    showUploadError('Upload failed: ' + error);
                }
            },
            complete: function() {
                currentUploadXHR = null;
            }
        });
    }

    // Show upload success with file size and delete option
    function showUploadSuccess(file, fileData) {
        let fileSize = (file.size / 1024).toFixed(2) + ' KB';
        if (file.size >= 1024 * 1024) {
            fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
        }

        const successHtmlw = `<div>${fileSize}</div>`;
        const successHtmlr = `<div class="delete-upload digages-onboard-qr-form-container-img-item2">
                                <span class="icon-trash delete-upload"></span>
                            </div>`;
        $('#p2p-digages-onboard-qr-file-detailsr').html(successHtmlr);
        $('#p2p-digages-onboard-qr-file-detailsw').html(successHtmlw);
    }

    // Show upload error
    function showUploadError(message) {
        const errorHtml = `
            <div class="upload-error" style="color: #f44336; margin: 10px 0;">
                Error: ${message} 
            </div>
        `;
        $('#p2p-digages-onboard-qr-file-details').append(errorHtml);
    }


    // Populate form fields with account data for editing (utility function, no delegation)
    function populateForm(account) {
        $('#p2p_name').val(account.p2p_name);
        $('#account_namep').val(account.account_name);
        $('#account_id').val(account.account_id);
        $('#account_type').val(account.account_type); 
        $('#p2p_currency').val(account.p2p_currency);
        $('#p2p_country').val(account.p2p_country);
        $('#p2p_qrcodeurl').val(account.p2p_qrcodeurl);

        
        // Populate QR code data if exists
        if (account.p2p_qr_code_url) {
            uploadedFileData = {
                url: account.p2p_qr_code_url,
                filename: account.p2p_qr_code_filename || 'qrcode.png'
            };
            $('#p2p_display').val(account.p2p_display || 'default');

            // Show existing QR code preview
            ensureUploadContainer();
            const previewHtml = `
                <div class="digages-onboard-qr-form-containerbg">
                    <div><img src="${account.p2p_qr_code_url}" /></div>
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.p2p_qr_code_filename || 'qrcode.png'}</div>
                                <div><span class="file-size">${(account.file_size || 135).toFixed(2)} KB</span></div>
                            </div>
                        </div>
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div>
                    </div>
                </div>
            `;
            $('#p2p-file-upload-container').html(previewHtml);
        }

    }

    // Client-side form validation (utility function, no delegation)
    function validateForm() {
        const requiredFields = ['#p2p_name', '#account_namep', '#account_id'];
        let isValid = true;
        requiredFields.forEach(function(field) {
            if (!$(field).val()) {
                isValid = false;
                alert(wp.i18n.__("Please fill in all required fields: P2P Platform, Account Name, and ID.", "direct-payments-for-woocommerce"));
            }
        });
        return isValid;
    }

    // Save account via AJAX (utility function, no delegation)
    function saveAccount(action, index) {
        const accountData = {
            action: action === 'edit' ? 'edit_p2p_account' : 'save_p2p_account',
            p2p_name: $('#p2p_name').val(),
            account_name: $('#account_namep').val(),
            account_id: $('#account_id').val(),
            p2p_currency: $('#p2p_currency').val(),
            p2p_country: $('#p2p_country').val(),
            p2p_qrcodeurl: $('#p2p_qrcodeurl').val(),
            account_type: $('#account_type').val(), 
            index: index,
            p2p_transfer_nonce: p2pTransferData.nonce // Use localized nonce
        }; 

        // Add QR code data if uploaded
        if (uploadedFileData) {
            accountData.p2p_qr_code_url = uploadedFileData.url;
            accountData.p2p_qr_code_filename = uploadedFileData.filename;
            accountData.p2p_display = $('#p2p_display').val();
        }


        $.post(p2pTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("P2P account saved successfully.", "direct-payments-for-woocommerce"));
                location.reload(); // Reload page to refresh the account list
            } else {
                alert('An error occurred while saving the P2P account: ' + response.data.message);
            }
        });
    }

    // Delete account via AJAX (utility function, no delegation)
    function deleteAccount(index) {
        const accountData = {
            action: 'delete_p2p_account',
            index: index,
            p2p_transfer_nonce: p2pTransferData.nonce // Use localized nonce
        };

        $.post(p2pTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("P2P account deleted successfully.", "direct-payments-for-woocommerce"));
                location.reload(); // Reload page to refresh the account list
            } else {
                alert('An error occurred while deleting the P2P account: ' + response.data.message);
            }
        });
    }
 

    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Add P2P account button
        if ($target.is('#add_account_button')) {
            toggleModal(true, 'add'); // Show modal for adding a new account
        }

        // Edit account button
        if ($target.hasClass('edit-account')) {
            const index = $target.data('index');
            populateForm(savedp2pAccounts[index]);
            toggleModal(true, 'edit', index); // Show modal for editing the account
        }

        // Save P2P account button
        if ($target.is('#save_p2p_account_button')) {
            if (validateForm()) {
                const action = $target.data('action');
                const index = $target.data('index');
                saveAccount(action, index);
                toggleModal(false); // Hide modal after saving
            }
        }

        // Delete account button
        if ($target.hasClass('delete-account-p2p')) {
            const index = $target.data('index');
            if (confirm(wp.i18n.__("Are you sure you want to delete this P2P account?", "direct-payments-for-woocommerce"))) {
                deleteAccount(index); // Delete account
            }
        }
        
        

        // Cancel upload button
        if ($target.hasClass('cancel-upload')) {
            if (currentUploadXHR) {
                currentUploadXHR.abort();
                currentUploadXHR = null;
            }
            $('.upload-progress').remove();
        }

        // Delete uploaded file button
        if ($target.hasClass('delete-upload')) {
            if (confirm(wp.i18n.__("Are you sure you want to delete this uploaded file?", "direct-payments-for-woocommerce"))) {
                resetFileUpload();
            }
        }

        // Retry upload button
        if ($target.hasClass('retry-upload')) {
            $('.upload-error').remove();
            const fileInput = $('#p2p_qrcode')[0];
            if (fileInput.files.length > 0) {
                showImagePreview(fileInput.files[0]);
            }
        }
    });

    // File input change event
    $(document).on('change', '#p2p_qrcode', function(e) {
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
            
            showImagePreview(file);
        }
    });

    // Initialize tabs - ensure Account Details tab is active by default
    $('.pop-tab-qrcode-show').css('display', 'none');
    $('.pop-tab-accntdetails-show').css('display', 'block');

});