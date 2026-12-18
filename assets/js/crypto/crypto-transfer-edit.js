jQuery(document).ready(function($) {
    // ================== Select Init ==================
    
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
        $('#crypto_edit_qrcode').val('');
        $('#edit-crypto-file-upload-container').html(`<img src="${cryptoTransferData.placeholder}" />`);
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
                                <div id="editcrypto-digages-onboard-qr-file-detailsw"><span class="file-size">${(file.size/1024).toFixed(2)} KB</span></div> 
                            </div>
                        </div>  
                        <div id="editcrypto-digages-onboard-qr-file-detailsr"> 
                            <div class="delete-edit-upload digages-onboard-qr-form-container-img-item2">
                                <span class="icon-trash delete-edit-upload"></span>
                            </div> 
                        </div>
                    </div>  
                </div>`;
            $('#edit-crypto-file-upload-container').html(previewHtml);
            uploadEditFile(file);
        };
        reader.readAsDataURL(file);
    }

    function uploadEditFile(file) {
        const formData = new FormData();
        formData.append('action', 'crypto_upload_qr_code');
        formData.append('crypto_qrcode', file);
        formData.append('crypto_transfer_nonce', cryptoTransferData.nonce);

        const progressHtmlw = `
            <div class="digages-onboard-qrupload-progress upload-progress">
                <div class="digages-onboard-qrprogress-bar-container">
                    <div class="digages-onboard-qrprogress-bar"></div>
                </div>
            </div>`;
        const progressHtmlr = `<div class="cancel-edit-upload digages-onboard-qr-form-container-img-item2"><i class="bi bi-x-lg"></i></div>`;
        $('#editcrypto-digages-onboard-qr-file-detailsr').html(progressHtmlr);
        $('#editcrypto-digages-onboard-qr-file-detailsw').html(progressHtmlw);

        currentEditUploadXHR = $.ajaxSettings.xhr();
        $.ajax({
            url: cryptoTransferData.ajaxUrl,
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
        const successHtmlr = `<div class="delete-edit-upload digages-onboard-qr-form-container-img-item2"><span class="icon-trash delete-edit-upload"></span></div>`;
        $('#editcrypto-digages-onboard-qr-file-detailsr').html(successHtmlr);
        $('#editcrypto-digages-onboard-qr-file-detailsw').html(successHtmlw);
    }

    function showEditUploadError(message) {
        const errorHtml = `<div class="upload-error" style="color: #f44336; margin: 10px 0;">Error: ${message}</div>`;
        $('#edit-crypto-file-upload-container').append(errorHtml);
    }

    // ================== Populate Edit Form ==================
    function populateEditForm(account) {
        $('#edit_crypto_name').val(account.crypto_name);
        $('#edit_account_namec').val(account.account_name);
        $('#edit_phone_numberc').val(account.phone_number); 
        $('#edit_crypto_country').val(account.crypto_country);
        $('#edit_crypto_qrcodeurl').val(account.crypto_qrcodeurl);

        setTimeout(function() {
            $('#edit_crypto_country').trigger('change');
            $('#edit_crypto_name').trigger('change');
        }, 150);

        if (account.crypto_qr_code_url) {
            editUploadedFileData = {
                url: account.crypto_qr_code_url,
                filename: account.crypto_qr_code_filename || 'qrcode.png'
            };
            $('#crypto_edit_display').val(account.crypto_display || 'default');
            ensureEditUploadContainer();
            const previewHtml = `
                <div class="digages-onboard-qr-form-containerbg">
                    <div><img src="${account.crypto_qr_code_url}" /></div>
                    <div class="digages-onboard-qr-form-container-img">
                        <div class="digages-onboard-qr-form-container-img-item1">
                            <div class="digages-onboard-qr-form-container-img-item1-1">
                                <div class="digages-onboard-qr-form-container-img-item1-txt">${account.crypto_qr_code_filename || 'qrcode.png'}</div>
                                <div><span class="file-size">135 KB</span></div>
                            </div>
                        </div>
                        <div class="delete-edit-upload digages-onboard-qr-form-container-img-item2">
                            <span class="icon-trash delete-edit-upload"></span>
                        </div>
                    </div>
                </div>`;
            $('#edit-crypto-file-upload-container').html(previewHtml);
        }
    }

    function validateEditForm() {
        const requiredFields = ['#edit_crypto_name', '#edit_account_namec', '#edit_phone_numberc'];
        let isValid = true;
        if ($('.pop-tab-qrcode').hasClass('digages-onboard-addacnt-popup-tab-active')) {
            if (!editUploadedFileData) {
                alert(wp.i18n.__("Please upload a QR code image.", "direct-payments-for-woocommerce"));
                return false;
            }
        } else {
            requiredFields.forEach(function(field) {
                if (!$(field).val()) isValid = false;
            });
            if (!isValid) {
                alert(wp.i18n.__("Please fill in all required fields.", "direct-payments-for-woocommerce"));
                return false;
            }
        }
        return true;
    }

    // ================== Events ==================
    $(document).on('click', function(e) {
        const $target = $(e.target);

        if ($target.hasClass('edit-account-crypto')) {
            const savedcryptoAccounts = cryptoTransferData.savedcryptoAccounts;
            const index = $target.data('index');
            populateEditForm(savedcryptoAccounts[index]);
            $('#edit_crypto_account_button').data('index', index);
        }

        if ($target.is('#edit_crypto_account_button')) {
            if (validateEditForm()) {
                const index = $target.data('index');
                const selectedOption = $('#edit_crypto_name').find('option:selected');
                let crypto_symbol = $('#edit_crypto_name option:selected').data('symbol') 
                        || '';
                const editedAccountData = {
                    action: 'edit_crypto_account',
                    crypto_name: $('#edit_crypto_name').val(),
                    account_name: $('#edit_account_namec').val(),
                    crypto_symbol: crypto_symbol,
                    phone_number: $('#edit_phone_numberc').val(),
                    crypto_country: $('#edit_crypto_country').val(),
                    crypto_qrcodeurl: $('#edit_crypto_qrcodeurl').val(),
                    index: index,
                    crypto_transfer_nonce: $('#crypto_transfer_nonce').val()
                };
                if (editUploadedFileData) {
                    editedAccountData.crypto_qr_code_url = editUploadedFileData.url;
                    editedAccountData.crypto_qr_code_filename = editUploadedFileData.filename;
                    editedAccountData.crypto_display = $('#crypto_edit_display').val();
                }
                $.post(cryptoTransferData.ajaxUrl, editedAccountData, function(response) {
                    if (response.success) {
                        alert(wp.i18n.__("Crypto account updated successfully.", "direct-payments-for-woocommerce"));
                        location.reload();
                    } else {
                        alert('Error updating account: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'));
                    }
                });
            }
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
            const fileInput = $('#crypto_edit_qrcode')[0];
            if (fileInput.files.length > 0) {
                showEditImagePreview(fileInput.files[0]);
            }
        }
    });

    $(document).on('change', '#crypto_edit_qrcode', function(e) {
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
