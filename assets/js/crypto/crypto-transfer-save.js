jQuery(document).ready(function($) {
    // Modal controls (utility function, no delegation needed)
    function toggleModal(show, action, index = null) {
        $('#add_account_modal').toggle(show);
        $('#save_crypto_account_button').data('action', action).data('index', index);
        if (show && action === 'add') {
            $('#add_account_modal form')[0].reset(); // Reset form for adding new account
            resetFileUpload(); // Reset file upload when opening modal
        }
    }

    // Tab switching functionality
    function switchTab(activeTab) {
        // Remove active class from all tabs and add to clicked tab
        $('.digages-onboard-addacnt-popup-tab-click').removeClass('digages-onboard-addacnt-popup-tab-active');
        $(activeTab).addClass('digages-onboard-addacnt-popup-tab-active');
        
        // Hide all tab content and show the relevant one
        if ($(activeTab).hasClass('pop-tab-qrcode')) {
            $('.pop-tab-accntdetails-show').css('display', 'none');
            $('.pop-tab-qrcode-show').css('display', 'block');
        } else if ($(activeTab).hasClass('pop-tab-accntdetails')) {
            $('.pop-tab-qrcode-show').css('display', 'none');
            $('.pop-tab-accntdetails-show').css('display', 'block');
        }
    }

    // File upload variables
    let currentUploadXHR = null;
    let uploadedFileData = null;

    // Reset file upload state
    function resetFileUpload() {
        $('#crypto_qrcode').val('');
        $('#crypto-file-upload-container').html(`<img src="${cryptoTransferData.placeholder}" />`);
        uploadedFileData = null;
        if (currentUploadXHR) {
            currentUploadXHR.abort();
            currentUploadXHR = null;
        }
    }

    // Create file upload preview container if it doesn't exist
    function ensureUploadContainer() {
        // Uncomment if needed to dynamically create container
        // if ($('#crypto-file-upload-container').length === 0) {
        //     $('#crypto_qrcode').after('<div id="crypto-file-upload-container"></div>');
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
                            <div id="crypto-digages-onboard-qr-file-detailsw"><span class="file-size">${(file.size / 1024).toFixed(2)} KB</span></div> 
                        </div>
                    </div>  
                    <div id="crypto-digages-onboard-qr-file-detailsr"> 
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div> 
                    </div>
                </div>  
            </div>  
            `;
            $('#crypto-file-upload-container').html(previewHtml);
            
            // Start upload after preview
            uploadFile(file);
        };
        reader.readAsDataURL(file);
    }

    // Upload file with progress bar
    function uploadFile(file) {
        const formData = new FormData();
        formData.append('action', 'crypto_upload_qr_code');
        formData.append('crypto_qrcode', file);
        formData.append('crypto_transfer_nonce', cryptoTransferData.nonce);

        // Show progress bar
        const progressHtmlw = `<div class="digages-onboard-qrupload-progress upload-progress">
                                    <div class="digages-onboard-qrprogress-bar-container">
                                        <div class="digages-onboard-qrprogress-bar"></div>
                                    </div> 
                                </div>`;
        const progressHtmlr = `<div class="cancel-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>`;
        $('#crypto-digages-onboard-qr-file-detailsr').html(progressHtmlr);
        $('#crypto-digages-onboard-qr-file-detailsw').html(progressHtmlw);

        // Create XMLHttpRequest for progress tracking
        currentUploadXHR = $.ajaxSettings.xhr();
        
        $.ajax({
            url: cryptoTransferData.ajaxUrl,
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
        $('#crypto-digages-onboard-qr-file-detailsr').html(successHtmlr);
        $('#crypto-digages-onboard-qr-file-detailsw').html(successHtmlw);
    }

    // Show upload error
    function showUploadError(message) {
        const errorHtml = `
            <div class="upload-error" style="color: #f44336; margin: 10px 0;">
                Error: ${message} 
            </div>
        `;
        $('#crypto-digages-onboard-qr-file-details').append(errorHtml);
    }

    // Populate form fields with account data for editing
    function populateForm(account) {
        $('#crypto_name').val(account.crypto_name);
        $('#account_namec').val(account.account_name);
        $('#phone_numberc').val(account.phone_number);
        $('#crypto_country').val(account.crypto_country);
        $('#crypto_qrcodeurl').val(account.crypto_qrcodeurl);

        // Populate QR code data if exists
        if (account.crypto_qr_code_url) {
            uploadedFileData = {
                url: account.crypto_qr_code_url,
                filename: account.crypto_qr_code_filename || 'qrcode.png'
            };
            $('#crypto_display').val(account.crypto_display || 'default');

            // Show existing QR code preview
            ensureUploadContainer();
            const previewHtml = `
                <div class="digages-onboard-qr-form-containerbg">
                    <div><img src="${account.crypto_qr_code_url}" /></div>
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.crypto_qr_code_filename || 'qrcode.png'}</div>
                                <div><span class="file-size">${(account.file_size || 135).toFixed(2)} KB</span></div>
                            </div>
                        </div>
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div>
                    </div>
                </div>
            `;
            $('#crypto-file-upload-container').html(previewHtml);
        }
    }

    // Client-side form validation
    function validateForm() {
        const requiredFields = ['#crypto_name', '#account_namec', '#phone_numberc'];
        let isValid = true;

        // // Check if we're on QR code tab and require file upload
        // if ($('.pop-tab-qrcode').hasClass('digages-onboard-addacnt-popup-tab-active')) {
        //     if (!uploadedFileData) {
        //         alert('Please upload a QR code image.');
        //         return false;
        //     }
        // } else {
            // Validate required fields for account details tab
            requiredFields.forEach(function(field) {
                if (!$(field).val()) {
                    isValid = false;
                }
            });

            if (!isValid) {
                alert(wp.i18n.__("Please fill in all required fields: Crypto Name, Account Name, and Phone Number.", "direct-payments-for-woocommerce"));
                return false;
            }
        //}

        return isValid;
    }

    // Save account via AJAX
    function saveAccount(action, index) {
        let crypto_symbol = $('#crypto_name option:selected').data('symbol') 
                 || '';
        const accountData = {
            action: action === 'edit' ? 'edit_crypto_account' : 'save_crypto_account', 
            crypto_name: $('#crypto_name').val(),
            crypto_symbol: crypto_symbol,
            account_name: $('#account_namec').val(),
            crypto_country: $('#crypto_country').val(),
            crypto_qrcodeurl: $('#crypto_qrcodeurl').val(),
            phone_number: $('#phone_numberc').val(),
            index: index,
            crypto_transfer_nonce: cryptoTransferData.nonce
        };

        // Add QR code data if uploaded
        if (uploadedFileData) {
            accountData.crypto_qr_code_url = uploadedFileData.url;
            accountData.crypto_qr_code_filename = uploadedFileData.filename;
            accountData.crypto_display = $('#crypto_display').val();
        }

        $.post(cryptoTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("Cryptocurrency saved successfully.", "direct-payments-for-woocommerce"));
                location.reload();
            } else {
                alert('An error occurred while saving the Cryptocurrency: ' + response.data.message);
            }
        });
    }

    // Delete account via AJAX
    function deleteAccount(index) {
        const accountData = {
            action: 'delete_crypto_account',
            index: index,
            crypto_transfer_nonce: cryptoTransferData.nonce
        };

        $.post(cryptoTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("Cryptocurrency deleted successfully.", "direct-payments-for-woocommerce"));
                location.reload();
            } else {
                alert('An error occurred while deleting the Cryptocurrency: ' + response.data.message);
            }
        });
    }

    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Tab switching
        if ($target.hasClass('pop-tab-qrcode') || $target.hasClass('pop-tab-accntdetails')) {
            e.preventDefault();
            switchTab($target);
        }

        // Add crypto account button
        if ($target.is('#add_crypto_account_button')) {
            toggleModal(true, 'add');
        }

        // Edit account button
        if ($target.hasClass('edit-account')) {
            const index = $target.data('index');
            populateForm(savedcryptoAccounts[index]);
            toggleModal(true, 'edit', index);
        }

        // Save crypto account button
        if ($target.is('#save_crypto_account_button')) {
            if (validateForm()) {
                const action = $target.data('action');
                const index = $target.data('index');
                saveAccount(action, index);
                toggleModal(false);
            }
        }

        // Delete account button
        if ($target.hasClass('delete-account-crypto')) {
            const index = $target.data('index');
            if (confirm(wp.i18n.__("Are you sure you want to delete this Cryptocurrency?", "direct-payments-for-woocommerce"))) {
                deleteAccount(index);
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
            const fileInput = $('#crypto_qrcode')[0];
            if (fileInput.files.length > 0) {
                showImagePreview(fileInput.files[0]);
            }
        }
    });

    // File input change event
    $(document).on('change', '#crypto_qrcode', function(e) {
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