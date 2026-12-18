jQuery(document).ready(function($) {
    // Modal controls (utility function, no delegation needed)
    function toggleModal(show, action, index = null) {
        $('#add_account_modal').toggle(show);
        $('#save_mobile_account_button').data('action', action).data('index', index);
        if (show && action === 'add') {
            $('#add_account_modal form')[0].reset(); // Reset form for adding new account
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
        $('#mobile_qrcode').val('');
        $('#mobile-file-upload-container').html(`<img src="${mobileTransferData.placeholder}" />`);
        uploadedFileData = null;
        if (currentUploadXHR) {
            currentUploadXHR.abort();
            currentUploadXHR = null;
        }
    }

    // Create file upload preview container if it doesn't exist
    function ensureUploadContainer() {
        // Uncomment if needed to dynamically create container
        // if ($('#mobile-file-upload-container').length === 0) {
        //     $('#mobile_qrcode').after('<div id="mobile-file-upload-container"></div>');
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
                            <div id="mobile-digages-onboard-qr-file-detailsw"><span class="file-size">${(file.size / 1024).toFixed(2)} KB</span></div> 
                        </div>
                    </div>  
                    <div id="mobile-digages-onboard-qr-file-detailsr"> 
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div> 
                    </div>
                </div>  
            </div>  
            `;
            $('#mobile-file-upload-container').html(previewHtml);
            
            // Start upload after preview
            uploadFile(file);
        };
        reader.readAsDataURL(file);
    }

    // Upload file with progress bar
    function uploadFile(file) {
        const formData = new FormData();
        formData.append('action', 'mobile_upload_qr_code');
        formData.append('mobile_qrcode', file);
        formData.append('mobile_transfer_nonce', mobileTransferData.nonce);

        // Show progress bar
        const progressHtmlw = `<div class="digages-onboard-qrupload-progress upload-progress">
                                    <div class="digages-onboard-qrprogress-bar-container">
                                        <div class="digages-onboard-qrprogress-bar"></div>
                                    </div> 
                                </div>`;
        const progressHtmlr = `<div class="cancel-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>`;
        $('#mobile-digages-onboard-qr-file-detailsr').html(progressHtmlr);
        $('#mobile-digages-onboard-qr-file-detailsw').html(progressHtmlw);

        // Create XMLHttpRequest for progress tracking
        currentUploadXHR = $.ajaxSettings.xhr();
        
        $.ajax({
            url: mobileTransferData.ajaxUrl,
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
        $('#mobile-digages-onboard-qr-file-detailsr').html(successHtmlr);
        $('#mobile-digages-onboard-qr-file-detailsw').html(successHtmlw);
    }

    // Show upload error
    function showUploadError(message) {
        const errorHtml = `
            <div class="upload-error" style="color: #f44336; margin: 10px 0;">
                Error: ${message} 
            </div>
        `;
        $('#mobile-digages-onboard-qr-file-details').append(errorHtml);
    }

    // Populate form fields with account data for editing (utility function, no delegation)
    function populateForm(account) {
        $('#mobile_name').val(account.mobile_name);
        $('#account_namem').val(account.account_name);
        $('#phone_numberm').val(account.phone_number); 
        $('#mobile_currency').val(account.mobile_currency);
        $('#mobile_country').val(account.mobile_country);
        $('#mobile_qrcodeurl').val(account.mobile_qrcodeurl);

        
        // Populate QR code data if exists
        if (account.mobile_qr_code_url) {
            uploadedFileData = {
                url: account.mobile_qr_code_url,
                filename: account.mobile_qr_code_filename || 'qrcode.png'
            };
            $('#mobile_display').val(account.mobile_display || 'default');

            // Show existing QR code preview
            ensureUploadContainer();
            const previewHtml = `
                <div class="digages-onboard-qr-form-containerbg">
                    <div><img src="${account.mobile_qr_code_url}" /></div>
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.mobile_qr_code_filename || 'qrcode.png'}</div>
                                <div><span class="file-size">${(account.file_size || 135).toFixed(2)} KB</span></div>
                            </div>
                        </div>
                        <div class="delete-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-upload"></span>
                        </div>
                    </div>
                </div>
            `;
            $('#mobile-file-upload-container').html(previewHtml);
        }

    }

    // Client-side form validation (utility function, no delegation)
    function validateForm() {
        const requiredFields = ['#mobile_name', '#account_namem', '#phone_numberm'];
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
                alert(wp.i18n.__("Please fill in all required fields: mobile Name, Account Name, and Phone Number.", "direct-payments-for-woocommerce"));
                return false;
            }
       // }

        return isValid;
    }

    // Save account via AJAX (utility function, no delegation)
    function saveAccount(action, index) {
        const accountData = {
            action: action === 'edit' ? 'edit_mobile_account' : 'save_mobile_account',
            mobile_name: $('#mobile_name').val(),
            account_name: $('#account_namem').val(),
            mobile_currency: $('#mobile_currency').val(),
            mobile_country: $('#mobile_country').val(),
            mobile_qrcodeurl: $('#mobile_qrcodeurl').val(),
            phone_number: $('#phone_numberm').val(), 
            index: index,
            mobile_transfer_nonce: mobileTransferData.nonce // Use localized nonce
        };

        
        // Add QR code data if uploaded
        if (uploadedFileData) {
            accountData.mobile_qr_code_url = uploadedFileData.url;
            accountData.mobile_qr_code_filename = uploadedFileData.filename;
            accountData.mobile_display = $('#mobile_display').val();
        }


        $.post(mobileTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("Mobile account saved successfully.", "direct-payments-for-woocommerce"));
                location.reload(); // Reload page to refresh the account list
            } else {
                alert('An error occurred while saving the mobile account: ' + response.data.message);
            }
        });
    }

    // Delete account via AJAX (utility function, no delegation)
    function deleteAccount(index) {
        const accountData = {
            action: 'delete_mobile_account',
            index: index,
            mobile_transfer_nonce: mobileTransferData.nonce // Use localized nonce
        };

        $.post(mobileTransferData.ajaxUrl, accountData, function(response) {
            if (response.success) {
                alert(wp.i18n.__("Mobile account deleted successfully.", "direct-payments-for-woocommerce"));
                location.reload(); // Reload page to refresh the account list
            } else {
                alert('An error occurred while deleting the mobile account: ' + response.data.message);
            }
        });
    }
 

    // Event delegation for all click events
    $(document).on('click', function(e) {
        const $target = $(e.target);

        // Add mobile account button
        if ($target.is('#add_account_button')) {
            toggleModal(true, 'add'); // Show modal for adding a new account
        }

        // Edit account button
        if ($target.hasClass('edit-account')) {
            const index = $target.data('index');
            populateForm(savedmobileAccounts[index]);
            toggleModal(true, 'edit', index); // Show modal for editing the account
        }

        // Save mobile account button
        if ($target.is('#save_mobile_account_button')) {
            if (validateForm()) {
                const action = $target.data('action');
                const index = $target.data('index');
                saveAccount(action, index);
                toggleModal(false); // Hide modal after saving
            }
        }

        // Delete account button
        if ($target.hasClass('delete-account-mobile')) {
            const index = $target.data('index');
            if (confirm(wp.i18n.__("Are you sure you want to delete this mobile account?", "direct-payments-for-woocommerce"))) {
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
            const fileInput = $('#mobile_qrcode')[0];
            if (fileInput.files.length > 0) {
                showImagePreview(fileInput.files[0]);
            }
        }

    });

    

    // File input change event
    $(document).on('change', '#mobile_qrcode', function(e) {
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


