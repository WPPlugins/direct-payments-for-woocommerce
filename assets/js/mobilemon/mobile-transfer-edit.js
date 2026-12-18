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
   
    
    
    // ================== QR Code Upload ==================
    let currentEditUploadXHR = null;
    let editUploadedFileData = null;

    function resetEditFileUpload() {
        $('#mobile_edit_qrcode').val('');
        $('#edit-mobile-file-upload-container').html(`<img src="${mobileTransferData.placeholder}" />`);
        editUploadedFileData = null;
        if (currentEditUploadXHR) {
            currentEditUploadXHR.abort();
            currentEditUploadXHR = null;
        }
    }

    function ensureEditUploadContainer() {}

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
                                <div id="editmobile-digages-onboard-qr-file-detailsw"><span class="file-size">${(file.size/1024).toFixed(2)} KB</span></div> 
                            </div>
                        </div>  
                        <div id="editmobile-digages-onboard-qr-file-detailsr"> 
                            <div class="delete-edit-upload digages-onboard-qr-form-container-img-item2">
                                <span class="icon-trash delete-edit-upload delete-edit-upload"></span>
                            </div> 
                        </div>
                    </div>  
                </div>`;
            $('#edit-mobile-file-upload-container').html(previewHtml);
            uploadEditFile(file);
        };
        reader.readAsDataURL(file);
    }

    function uploadEditFile(file) {
        const formData = new FormData();
        formData.append('action', 'mobile_upload_qr_code');
        formData.append('mobile_qrcode', file);
        formData.append('mobile_transfer_nonce', mobileTransferData.nonce);

        const progressHtmlw = `
            <div class="digages-onboard-qrupload-progress upload-progress">
                <div class="digages-onboard-qrprogress-bar-container">
                    <div class="digages-onboard-qrprogress-bar"></div>
                </div>
            </div>`;
        const progressHtmlr = `<div class="cancel-edit-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>`;
        $('#editmobile-digages-onboard-qr-file-detailsr').html(progressHtmlr);
        $('#editmobile-digages-onboard-qr-file-detailsw').html(progressHtmlw);

        currentEditUploadXHR = $.ajaxSettings.xhr();
        $.ajax({
            url: mobileTransferData.ajaxUrl,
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

    function showEditUploadSuccess(file, fileData) {
        let fileSize = (file.size / 1024).toFixed(2) + ' KB';
        if (file.size >= 1024 * 1024) {
            fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
        }
        const successHtmlw = `<div>${fileSize}</div>`;
        const successHtmlr = `<div class="delete-edit-upload digages-onboard-qr-form-container-img-item2"><span class="icon-trash delete-edit-upload delete-edit-upload"></span></div>`;
        $('#editmobile-digages-onboard-qr-file-detailsr').html(successHtmlr);
        $('#editmobile-digages-onboard-qr-file-detailsw').html(successHtmlw);
    }

    function showEditUploadError(message) {
        const errorHtml = `<div class="upload-error" style="color: #f44336; margin: 10px 0;">Error: ${message}</div>`;
        $('#edit-mobile-file-upload-container').append(errorHtml);
    }

    // ================== Populate Edit Form ==================

    // Function to populate the edit form with the selected account data
    function populateEditForm(account) {
        $('#edit_mobile_name').val(account.mobile_name);
        $('#edit_account_namem').val(account.account_name);
        $('#edit_phone_numberm').val(account.phone_number);
        $('#edit_mobile_currency').val(account.mobile_currency);
        $('#edit_mobile_country').val(account.mobile_country);
        $('#edit_mobile_qrcodeurl').val(account.mobile_qrcodeurl);
        $('#edit_sort_code').val(account.sort_code);
        $('#edit_iban').val(account.iban);
        $('#edit_bic_swift').val(account.bic_swift);
       
        // Trigger change events after a small delay to ensure plugin is ready
        setTimeout(function() {
            $('#edit_mobile_currency').trigger('change');
            $('#edit_mobile_country').trigger('change');
        }, 150);

        if (account.mobile_qr_code_url) {
            editUploadedFileData = {
                url: account.mobile_qr_code_url,
                filename: account.mobile_qr_code_filename || 'qrcode.png'
            };
            $('#mobile_edit_display').val(account.mobile_display || 'default');
            ensureEditUploadContainer();
            const previewHtml = `
                <div class="digages-onboard-qr-form-containerbg">
                    <div><img src="${account.mobile_qr_code_url}" /></div>
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.mobile_qr_code_filename || 'qrcode.png'}</div>
                                <div><span class="file-size">135 KB</span></div>
                            </div>
                        </div>
                        <div class="delete-edit-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-edit-upload delete-edit-upload"></span>
                        </div>
                    </div>
                </div>`;
            $('#edit-mobile-file-upload-container').html(previewHtml);
        }

    } 
   
    
    // ================== Events ==================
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
                mobile_qrcodeurl: $('#edit_mobile_qrcodeurl').val(),
                phone_number: $('#edit_phone_numberm').val(),
                index: index,
                mobile_transfer_nonce: $('#mobile_transfer_nonce').val()
            };
                if (editUploadedFileData) {
                    editedAccountData.mobile_qr_code_url = editUploadedFileData.url;
                    editedAccountData.mobile_qr_code_filename = editUploadedFileData.filename;
                    editedAccountData.mobile_display = $('#mobile_edit_display').val();
                }
            // Send the edited data via AJAX
            $.post(ajaxurl, editedAccountData, function(response) {
                if (response.success) {
                    alert(wp.i18n.__("Mobile account updated successfully.", "direct-payments-for-woocommerce"));
                    location.reload(); // Reload to update the account list
                } else {
                    alert(wp.i18n.__("An error occurred while updating the account.", "direct-payments-for-woocommerce"));
                }
            });
        }
        

        if ($target.hasClass('cancel-edit-upload')) {
            if (currentEditUploadXHR) {
                currentEditUploadXHR.abort();
                currentEditUploadXHR = null;
            }
            $('.upload-progress').remove();
        }

        if ($target.hasClass('delete-edit-upload')) {
            if (confirm(wp.i18n.__("Delete uploaded file?", "direct-payments-for-woocommerce"))) resetEditFileUpload();
        }

        if ($target.hasClass('retry-edit-upload')) {
            $('.upload-error').remove();
            const fileInput = $('#mobile_edit_qrcode')[0];
            if (fileInput.files.length > 0) {
                showEditImagePreview(fileInput.files[0]);
            }
        }


    });

    
    $(document).on('change', '#mobile_edit_qrcode', function(e) {
        const file = e.target.files[0];
        if (file) {
            if (!file.type.startsWith('image/')) {
                alert(wp.i18n.__("Please select a valid image file.", "direct-payments-for-woocommerce"));
                $(this).val('');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert(wp.i18n.__("File must be less than 5MB.", "direct-payments-for-woocommerce"));
                $(this).val('');
                return;
            }
            showEditImagePreview(file);
        }
    });

    // Default tab
    $('.pop-tab-qrcode-show').css('display', 'none');
    $('.pop-tab-accntdetails-show').css('display', 'block');


});