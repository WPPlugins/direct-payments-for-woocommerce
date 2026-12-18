(function ($) {
    'use strict';

    var cfg = window.digagesPaymentMethodsAdmin || {};
    var records = Array.isArray(cfg.records) ? cfg.records : [];
    var $drawer = $('#woodp-payment-method-drawer');
    var $overlay = $('.woodp-payment-method-overlay');
    var $form = $('#woodp-payment-method-form');
    var $cryptoLoader = $drawer.find('.woodp-crypto-loader');
    var editingType = '';
    var descriptionEditorId = 'woodpcheckoutdescription';
    var descriptionEditorInitialized = false;
    var savingMethod = false;
    var $status = $form.find('.dpwp-method-form-status');
    if (!$status.length && $form.length) $status = $('<div class="dpwp-method-form-status" role="status" aria-live="polite"></div>').insertBefore($form.find('.digages-onboard-addacnt-popup-footer'));
    // Native validation cannot focus inputs inside inactive tabs. Validate explicitly before AJAX.
    if ($form.length) $form[0].noValidate = true;
    function showSaveStatus(message, error) { $status.text(message || '').toggleClass('is-error', !!error).attr('role', error ? 'alert' : 'status'); }

    function initializeDescriptionEditor() {
        if (descriptionEditorInitialized || !$form.find('.woodp-separate-options').is(':visible')) return;
        if (!window.wp || !window.wp.editor || !window.wp.editor.initialize || !window.wp.editor.getDefaultSettings) return;
        var defaults = window.wp.editor.getDefaultSettings();
        if (!document.getElementById(descriptionEditorId)) return;
        try { window.wp.editor.initialize(descriptionEditorId, {
            tinymce: window.tinymce && defaults.tinymce && defaults.tinymce.plugins ? {height: 160, wpautop: true} : false,
            quicktags: true,
            mediaButtons: false
        });
        descriptionEditorInitialized = true; } catch (error) { console.warn('WOODP description editor fallback',error); }
    }

    function resetDescriptionEditor() {
        if (descriptionEditorInitialized && window.wp && window.wp.editor && window.wp.editor.remove) {
            window.wp.editor.remove(descriptionEditorId);
        }
        descriptionEditorInitialized = false;
    }

    function saveDescriptionEditor() {
        var editor = window.tinymce && window.tinymce.get(descriptionEditorId);
        // The Options panel may be hidden while Visual mode still has unsaved edits.
        // In Text mode the textarea already contains the latest HTML.
        if (editor && editor.initialized && !$('#wp-' + descriptionEditorId + '-wrap').hasClass('html-active')) {
            editor.save();
        }
    }


    var popular = {
        zelle: {type: 'p2p', name: 'Zelle', logo: 'zelle.svg'}, venmo: {type: 'p2p', name: 'Venmo', logo: 'venmo.svg'}, cashapp: {type: 'p2p', name: 'Cash App', logo: 'cashapp.svg'},
        gcash: {type: 'p2p', name: 'GCash', logo: 'gcash.svg'}, applepay: {type: 'p2p', name: 'Apple Pay', logo: 'applepay.svg'}, wise: {type: 'p2p', name: 'Wise', logo: 'wise.svg'},
        googlepay: {type: 'p2p', name: 'Google Pay', logo: 'googlepay.svg'}, mtn: {type: 'mobile', name: 'MTN Mobile Money', logo: 'mtn.svg'},
        mpesa: {type: 'mobile', name: 'M-Pesa', logo: 'mpesa.svg'}, airtel: {type: 'mobile', name: 'Airtel Money', logo: 'airtel.svg'},
        btc: {type: 'crypto', name: 'BTC', logo: 'btc.svg'}, usdt: {type: 'crypto', name: 'USDT', logo: 'usdt.svg'}
    };

    function countType(type) {
        return records.filter(function (record) { return record.type === type; }).length;
    }

    function showFreeLimit(type) {
        var names = {bank: 'bank account', mobile: 'mobile money account', crypto: 'wallet address', p2p: 'peer-to-peer account'};
        var name = names[type] || 'account';
        $('#woodp-chooser-message').html('Free users can add <b>one (1) ' + name + '.</b> <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer">Upgrade to PRO</a> for unlimited accounts. Add other payment methods below.');
        var upgrade = $('.woodp-free-upgrade').get(0);
        if (upgrade && upgrade.scrollIntoView) upgrade.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function formatBytes(bytes) {
        if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function renderIdleUpload($field, url) {
        if ($field.is('[data-method-logos]')) { WoodpMethodLogos.render($field[0],WoodpMethodLogos.read($field[0])); return; }
        var placeholder = $field.data('placeholder') || '';
        var imageUrl = url || placeholder;
        var objectUrl = $field.data('object-url');
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        $field.removeData('object-url').removeClass('is-uploading');
        var $placement = $field.find('.dpwp-logo-settings').detach();
        var $slot = $field.find('.woodp-upload-preview-slot').empty();
        if (imageUrl) {
            var $preview = $('<div class="dpwp-method-upload-file"><img class="woodp-media-preview" alt=""><span><strong></strong><small></small></span><button type="button" class="woodp-upload-remove" aria-label="Remove image"><i class="ph ph-x" aria-hidden="true"></i></button></div>');
            $preview.find('img').attr('src', imageUrl);
            $preview.find('strong').text($field.find('[name=logo_name]').val() || imageUrl.split('/').pop().split('?')[0]);
            var size = Number($field.find('[name=logo_size]').val());
            if (size) $preview.find('small').text(formatBytes(size));
            if ($placement.length) $placement.insertBefore($preview.find('button')).prop('hidden', false);
            $slot.append($preview);
        } else {
            $field.append($placement.prop('hidden', true));
        }
        $field.find('.woodp-image-input').val('');
        $field.find('.woodp-upload-error').prop('hidden', true).text('');
    }

    function resetImageUpload($field) {
        if ($field.is('[data-method-logos]')) { WoodpMethodLogos.reset($form[0]); return; }
        var request = $field.data('upload-request');
        if (request && request.abort) request.abort();
        $field.removeData('upload-request').data('restore-url', '');
        $field.find('[name=checkout_logo],[name=qr_code_url]').val('');
        renderIdleUpload($field, '');
    }

    function setImageUploadValue($field, url, name, size) {
        if ($field.is('[data-method-logos]')) { WoodpMethodLogos.set($field[0],null,url,name,size); return; }
        $field.data('restore-url', url || '');
        $field.find('[name=checkout_logo],[name=qr_code_url]').val(url || '');
        $field.find('[name=logo_name]').val(name || '');
        $field.find('[name=logo_size]').val(size || '');
        renderIdleUpload($field, url || '');
        $field.find('.dpwp-logo-settings').prop('hidden', !url);
    }

    function showUploadSelection($field, file) {
        var objectUrl = URL.createObjectURL(file);
        var $preview = $('<div class="digages-onboard-qr-form-containerbg woodp-upload-selection"><div class="woodp-upload-thumb"><img alt=""></div><div class="digages-onboard-qr-form-container-img"><div class="digages-onboard-qr-form-container-img-item1"><div class="digages-onboard-qr-form-container-img-item1-1"><div class="digages-onboard-qr-form-container-img-item1-txt woodp-upload-name"></div><div class="woodp-upload-status"><div class="digages-onboard-qrupload-progress"><div class="digages-onboard-qrprogress-bar-container"><div class="digages-onboard-qrprogress-bar woodp-upload-progress-bar"></div></div></div></div></div></div><button type="button" class="digages-onboard-qr-form-container-img-item2 woodp-upload-remove" aria-label="Cancel upload"><i class="ph ph-x"></i></button></div></div>');
        $preview.find('.woodp-upload-thumb img').attr('src', objectUrl);
        $preview.find('.woodp-upload-name').text(file.name).attr('title', file.name);
        $field.data('object-url', objectUrl).addClass('is-uploading');
        $field.find('.woodp-upload-preview-slot').empty().append($preview);
    }

    function uploadImage($field, file) {
        var restoreUrl = $field.find('[name=checkout_logo],[name=qr_code_url]').val() || '';
        var formData = new FormData();
        $field.data('restore-url', restoreUrl);
        formData.append('action', 'digages_woodp_upload_payment_image');
        formData.append('nonce', cfg.nonce || '');
        formData.append('kind', $field.data('upload-kind') || 'image');
        formData.append('image', file);
        showUploadSelection($field, file);
        var request = $.ajax({
            url: cfg.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = $.ajaxSettings.xhr();
                if (xhr.upload) {
                    xhr.upload.addEventListener('progress', function (event) {
                        if (event.lengthComputable) $field.find('.woodp-upload-progress-bar').css('width', ((event.loaded / event.total) * 100) + '%');
                    });
                }
                return xhr;
            }
        }).done(function (response) {
            if (!response || !response.success || !response.data || !response.data.url) {
                var message = response && response.data && response.data.message ? response.data.message : 'Image upload failed.';
                renderIdleUpload($field, restoreUrl);
                $field.find('[name=checkout_logo],[name=qr_code_url]').val(restoreUrl);
                $field.find('.woodp-upload-error').prop('hidden', false).text(message);
                return;
            }
            setImageUploadValue($field, response.data.url, file.name, file.size);
            $field.data('restore-url', response.data.url).removeClass('is-uploading');
        }).fail(function (xhr, status) {
            if (status === 'abort') return;
            renderIdleUpload($field, restoreUrl);
            $field.find('[name=checkout_logo],[name=qr_code_url]').val(restoreUrl);
            $field.find('.woodp-upload-error').prop('hidden', false).text(wp.i18n.__("Image upload failed. Please try again.", "direct-payments-for-woocommerce"));
        }).always(function () {
            $field.removeData('upload-request');
        });
        $field.data('upload-request', request);
    }

    function filterPaymentTable(type) {
        var $recordRows = $('.woodp-payment-method-table tbody tr[data-type]');
        var $matchingRows = type === 'all' ? $recordRows : $recordRows.filter('[data-type="' + type + '"]');
        $recordRows.each(function () {
            $(this).toggle(type === 'all' || $(this).data('type') === type);
        });
        $('.woodp-empty-state-row').hide();
        if (!$matchingRows.length) {
            $('.woodp-empty-state-row[data-empty-for="' + type + '"]').show();
        }
    }

    function openDrawer() {
        $form.find('select').each(function(){this.dispatchEvent(new Event('dpwp-select-refresh'));});
        $drawer.toggleClass('is-choosing', $form[0].style.display === 'none');
        $drawer.addClass('active').attr('aria-hidden', 'false');
        $('body').addClass('woodp-description-editor-open');
        $overlay.addClass('active');
        $('body').addClass('no-scroll');
    }

    function closeDrawer() {
        $drawer.removeClass('active').attr('aria-hidden', 'true');
        $('body').removeClass('woodp-description-editor-open');
        $overlay.removeClass('active');
        $('body').removeClass('no-scroll');
        $('.woodp-record-menu').hide();
    }

    function nextPaint(callback) {
        var requestFrame = window.requestAnimationFrame || function (frameCallback) {
            return window.setTimeout(frameCallback, 16);
        };
        requestFrame(callback);
    }

    function runCryptoTask(task, waitForDrawer) {
        var taskStarted = false;
        var transitionFallback;

        $drawer.attr('aria-busy', 'true');
        $cryptoLoader.prop('hidden', false);

        function startTask() {
            if (taskStarted) return;
            taskStarted = true;
            $drawer.off('transitionend.woodpCryptoLoader');
            if (transitionFallback) window.clearTimeout(transitionFallback);

            // Give the open drawer and its loader two paints before the large
            // cryptocurrency list is built on the main thread.
            nextPaint(function () {
                nextPaint(function () {
                    window.setTimeout(function () {
                        try {
                            task();
                        } finally {
                            nextPaint(function () {
                                $cryptoLoader.prop('hidden', true);
                                $drawer.removeAttr('aria-busy');
                            });
                        }
                    }, waitForDrawer ? 80 : 0);
                });
            });
        }

        if (waitForDrawer) {
            $drawer.on('transitionend.woodpCryptoLoader', function (event) {
                var originalEvent = event.originalEvent || event;
                if (event.target === $drawer[0] && (!originalEvent.propertyName || originalEvent.propertyName === 'right')) {
                    startTask();
                }
            });
            transitionFallback = window.setTimeout(startTask, 450);
        } else {
            startTask();
        }
    }

    function resetForm() {
        resetDescriptionEditor();
        $form.find('option[data-woodp-legacy-currency]').remove();
        $form[0].reset();
        showSaveStatus('', false);
		var checkoutDefaults = cfg.checkoutDefaults || {};
		$form.find('[name="checkout_title"]').val(checkoutDefaults.title || '');
		$form.find('[name="checkout_description"]').val(checkoutDefaults.description || '');
        $form.find('[name="record_index"]').val('');
        $form.find('[name="fees"]').val('[]');
        $form.find('[name="qr_code_url"],[name="checkout_logo"]').val('');
        $form.find('.woodp-image-upload').each(function () { resetImageUpload($(this)); });
        $form.find('.woodp-fee-list').empty();
        $('#woodp-save-method').text(wp.i18n.__("Add Method", "direct-payments-for-woocommerce"));
        $('#woodp-drawer-title').text(wp.i18n.__("Add Payment Method", "direct-payments-for-woocommerce"));
        editingType = '';
        showPanel('details');
    }

    function startAdd(type, preset) {
        resetForm();
        $('#woodp-method-chooser').hide();
        $drawer.removeClass('is-choosing');
        $form.css('display', 'flex');
        $form.find('[name="account_type"]').val(type);
        setType(type);
        if (preset) {
            if (type === 'crypto') {
                $form.find('[name="crypto_currency"]').val(preset.name);
            } else {
                $form.find('[name="provider_name"]').val(preset.name);
            }
            if(preset.currency && $form.find('[name="currency"] option').toArray().some(o=>o.value===preset.currency))$form.find('[name="currency"]').val(preset.currency).trigger('change');
            if(Array.isArray(preset.countries))$form.find('.woodp-countries').val(preset.countries.length?preset.countries.map(function(c){return c==='all'?'':c;}):['']).trigger('change');
            if (preset.logo_url || (preset.logo && cfg.payiconsUrl)) {
                setImageUploadValue($form.find('.woodp-image-upload').filter(function () {
                    return $(this).find('[name="checkout_logo"]').length > 0;
                }).first(), preset.logo_url || cfg.payiconsUrl + preset.logo);
            }
        }
    }

    function openChooser() {
        resetForm();
        $form.hide();
        var $message = $('#woodp-chooser-message');
        $message.text($message.data('default') || 'Choose a payment method to get started. You can customize it in the next step.');
        $('#woodp-method-chooser').css('display', 'flex');
        openDrawer();
    }

    function showPanel(panel) {
        $form.find('[data-panel-content]').hide();
        $form.find('[data-panel-content="' + panel + '"]').show();
        $form.find('[data-panel]').removeClass('digages-onboard-addacnt-popup-tab-active').attr('aria-selected', 'false');
        $form.find('[data-panel="' + panel + '"]').addClass('digages-onboard-addacnt-popup-tab-active').attr('aria-selected', 'true');
        if (panel === 'options') toggleSeparateOptions();
    }

    function setType(type, skipCryptoToggle) {
        var labels = {bank: wp.i18n.__("Bank Name", "direct-payments-for-woocommerce"), mobile: wp.i18n.__("Mobile Money Provider", "direct-payments-for-woocommerce"), p2p: wp.i18n.__("P2P Platform", "direct-payments-for-woocommerce")};
        $('.woodp-bank-field,.woodp-mobile-field,.woodp-p2p-field,.woodp-crypto-field').hide().find(':input').prop('disabled', true);
        $('.woodp-noncrypto-field,.woodp-provider-field,.woodp-account-holder-field').show().find(':input').prop('disabled', false);
        if (type === 'bank') {
            $('.woodp-bank-field').show().find(':input').prop('disabled', false);
        } else if (type === 'mobile') {
            $('.woodp-mobile-field').show().find(':input').prop('disabled', false);
        } else if (type === 'p2p') {
            $('.woodp-p2p-field').show().find(':input').prop('disabled', false);
        } else if (type === 'crypto') {
            $('.woodp-crypto-field').show().find(':input').prop('disabled', false);
            $('.woodp-noncrypto-field,.woodp-provider-field,.woodp-account-holder-field').hide().find(':input').prop('disabled', true);
        }
        if (labels[type]) {
            var labelNode = $('.woodp-provider-field .woodp-field-label').contents().filter(function () { return this.nodeType === 3; }).get(0);
            if (labelNode) labelNode.textContent = labels[type];
        }
        if (type === 'crypto' && !skipCryptoToggle) toggleCryptoCurrencyControl();
    }

    function setCryptoSelection(value, symbol) {
        var $select = $form.find('.woodp-crypto-select');
        var normalized = String(symbol || value || '').toLowerCase();
        var legacyIds = {btc: 'bitcoin', usdt: 'tether', eth: 'ethereum'};
        var expectedId = legacyIds[String(value || '').toLowerCase()] || String(value || '').toLowerCase();
        var matched = false;
        if (expectedId) {
            $select.val(expectedId);
            matched = String($select.val() || '').toLowerCase() === expectedId;
        }
        if (!matched) {
            $select.find('option').each(function () {
                if (String($(this).data('symbol') || '').toLowerCase() === normalized) {
                    $select.val(this.value);
                    matched = true;
                    return false;
                }
            });
        }
        if (matched) {
            $select.trigger('change');
            var selectInstance = $select.data('paramquerydigagespqSelect') || $select.data('paramquery-digagespqSelect');
            if (selectInstance && typeof selectInstance.refreshData === 'function') {
                selectInstance.refreshData();
            } else if (selectInstance && typeof selectInstance.refresh === 'function') {
                selectInstance.refresh();
            }
        }
    }

    function toggleCryptoCurrencyControl() {
        var auto = $form.find('[name="conversion_option"]').val() === 'auto';
        var $textWrap = $form.find('.woodp-crypto-currency-text');
        var $selectWrap = $form.find('.woodp-crypto-currency-select');
        var $text = $textWrap.find('[name="crypto_currency"]');
        var $select = $selectWrap.find('.woodp-crypto-select');
        if (auto) {
            if ($text.val()) setCryptoSelection($text.val(), $text.val());
            $textWrap.hide();
            $text.prop('disabled', true).prop('required', false);
            $selectWrap.show();
            $select.prop('disabled', false).prop('required', true).trigger('change');
        } else {
            if (!$text.val()) $text.val($select.find('option:selected').data('symbol') || '');
            $selectWrap.hide();
            $select.prop('disabled', true).prop('required', false);
            $textWrap.show();
            $text.prop('disabled', false).prop('required', true);
        }
    }

    function addFee(fee) {
        fee = fee || {type: 'fixed', value: ''};
        $form.find('.woodp-fee-list').append('<div class="tumaz_mob_tab_menu2 woodp-fee-row"><span class="woodp-fee-select-wrap"><select class="digages_general_form_selectqr woodp-fee-type"><option value="fixed">Fixed</option><option value="percentage">Percentage</option></select><i class="ph ph-caret-down" aria-hidden="true"></i></span><input type="number" min="0" step="0.01" class="digages-onboard-addacnt-popup-input woodp-fee-value" placeholder="Enter value"><button type="button" class="digages_currency_single_save woodp-remove-fee"><img src="' + (cfg.minusIcon || '') + '" alt="Remove"></button></div>');
        var $row = $form.find('.woodp-fee-row').last();
        $row.find('select').val(fee.type || 'fixed');
        $row.find('input').val(fee.value ?? '');
        $row.find('select').each(function(){this.dispatchEvent(new Event('dpwp-select-refresh'));});
    }

    function collectFees() {
        var fees = [];
        $form.find('.woodp-fee-row').each(function () {
            var value = $(this).find('.woodp-fee-value').val();
            if (value !== '') fees.push({type: $(this).find('.woodp-fee-type').val(), value: value});
        });
        $form.find('[name="fees"]').val(JSON.stringify(fees));
    }

    function getQr(account, type) {
        if (type === 'bank') return account.qr_code_url || '';
        return account[type + '_qr_code_url'] || '';
    }

    function getDisplay(account, type) {
		if (!cfg.isPro) return 'default';
        if (type === 'bank') return account.display || 'default';
        return account[type + '_display'] || 'default';
    }

    function getQrLink(account, type) {
        if (type === 'bank') return account.bank_qrcodeurl || '';
        return account[type + '_qrcodeurl'] || '';
    }

    function populateEdit(record) {
        resetForm();
        var account = record.account || {};
        editingType = record.type;
        $('#woodp-method-chooser').hide();
        $drawer.removeClass('is-choosing');
        $form.css('display', 'flex');
        $('#woodp-drawer-title').text(wp.i18n.__("Edit Payment Method", "direct-payments-for-woocommerce"));
        $('#woodp-save-method').text(wp.i18n.__("Save", "direct-payments-for-woocommerce"));
        showPanel('details');
        openDrawer();
        $form.find('[name="record_index"]').val(record.index);
        $form.find('[name="account_type"]').val(record.type);
        setType(record.type, true);
        var map = {
            currency: account.bank_currency || account.mobile_currency || account.p2p_currency || '',
            provider_name: account.bank_name || account.mobile_name || account.p2p_name || '', account_name: account.account_name || '',
            account_number: account.account_number || '', sort_code: account.sort_code || '', iban: account.iban || '',
            bic_swift: account.bic_swift || '', routing_number: account.routing_number || '', phone_number: account.phone_number || '',
            network_name: account.account_name || '', wallet_address: account.phone_number || '',
            account_id: account.account_id || '', id_type: account.account_type || '', conversion_option: account.conversion_option || 'none',
            qr_code_url: getQr(account, record.type), qr_display: getDisplay(account, record.type), qr_link: getQrLink(account, record.type),
            checkout_option: account.checkout_option || 'default', checkout_title: account.checkout_title || '',
            payment_instructions: account.payment_instructions || '', checkout_description: account.checkout_description || '', checkout_logo: account.checkout_logo || '', logo_placement: account.logo_placement || 'default'
        };
        // Preserve the currency of an existing account even if the store currency list changed.
        var $currency = $form.find('[name="currency"]');
        if (map.currency && !$currency.find('option').toArray().some(function(option){ return option.value === map.currency; })) {
            $('<option>').val(map.currency).text(map.currency).attr('data-woodp-legacy-currency','1').appendTo($currency);
        }
        if (!map.currency && record.type !== 'crypto') map.currency = $currency.val() || '';
        $.each(map, function (name, value) { $form.find('[name="' + name + '"]').val(value); });
        if (record.type === 'crypto') {
            $form.find('.woodp-crypto-currency-text [name="crypto_currency"]').val(account.crypto_symbol || account.crypto_name || '');
            toggleCryptoCurrencyControl();
            if ((account.conversion_option || 'none') === 'auto') {
                setCryptoSelection(account.crypto_name || '', account.crypto_symbol || '');
            }
        }
        $form.find('[name="payment_flow"][value="' + (account.payment_flow || 'popup') + '"]').prop('checked', true);
        $form.find('.woodp-countries option').prop('selected', false);
        var countries = account.bank_country || account.mobile_country || account.crypto_country || account.p2p_country || ['all'];
        if (!Array.isArray(countries)) countries = [countries];
        countries.forEach(function (country) { country=country==='all'?'':country; $form.find('.woodp-countries option[value="' + country + '"]').prop('selected', true); });
        var qr = getQr(account, record.type);
        setImageUploadValue($form.find('[name="qr_code_url"]').closest('.woodp-image-upload'), qr);
        if (WoodpMethodLogos.field($form[0])) WoodpMethodLogos.load($form[0],account); else setImageUploadValue($form.find('[name="checkout_logo"]').closest('.woodp-image-upload'), account.checkout_logo || '', account.logo_name || '', account.logo_size || '');
        (Array.isArray(account.fees) ? account.fees : []).forEach(addFee);
        toggleSeparateOptions();
        $form.find('select').each(function(){this.dispatchEvent(new Event('dpwp-select-refresh'));});
    }

    function toggleSeparateOptions() {
        $form.find('.woodp-separate-options').toggle($form.find('[name="checkout_option"]').val() === 'separate');
        initializeDescriptionEditor();
    }

    $(document).on('click', '.woodp-add-payment-method', openChooser);
    $(document).on('click', '.woodp-add-type', function () {
        openDrawer();
        startAdd($(this).data('type'));
    });
    $(document).on('woodp:open-method-editor', function (event) {
        var request = event.originalEvent && event.originalEvent.detail || {};
        if (request.type && request.index !== undefined) {
            var record = records.find(function (item) { return item.type === request.type && String(item.index) === String(request.index); });
            if (!record) return;
            var openRecord = function () { populateEdit(record); if (request.panel === 'qr') showPanel('qr'); };
            if (record.type === 'crypto') { openDrawer(); runCryptoTask(openRecord, true); } else { openRecord(); }
        } else { openChooser(); startAdd(request.type || 'bank'); }
    });
    $(document).on('woodp:select-logo', '.woodp-image-upload', function (event) {
        var selected = event.originalEvent && event.originalEvent.detail;
        if (selected && selected.url && this.matches('[data-method-logos]')) { WoodpMethodLogos.set(this,selected.placement,selected.url,selected.name); return; }
        if (selected && selected.url) { $(this).find('[name=logo_placement]').val(selected.placement === 'default' ? 'default' : 'checkout'); setImageUploadValue($(this), selected.url, selected.name); }
    });
    $(document).on('click', '.woodp-close-drawer,.woodp-payment-method-overlay', closeDrawer);
    $(document).on('click', '.woodp-method-back', openChooser);
    $(document).on('click', '.woodp-choose-type', function () { startAdd($(this).data('type')); });
    $(document).on('click', '.woodp-popular-method', function () { var preset = $(this).data('method-preset') || popular[$(this).data('popular')]; if (preset) startAdd(preset.type, preset); });
    $(document).on('click', '[data-panel]', function () { showPanel($(this).data('panel')); });
    $(document).on('keydown', '[data-panel]', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            showPanel($(this).data('panel'));
        }
    });
    $(document).on('change', '#woodp-account_type', function () {
        var type = $(this).val();
        if (editingType && type !== editingType) {
            alert(wp.i18n.__("To change the account type, add a new payment method and remove this one.", "direct-payments-for-woocommerce"));
            $(this).val(editingType);
            return;
        }
        setType(type);
    });
    $(document).on('change', '[name="checkout_option"]', toggleSeparateOptions);
	$(document).on('click change', '#woodp-qr_display', function () {
		if (!cfg.isPro) $('.woodp-qr-upgrade-message').prop('hidden', false);
	});
    $(document).on('change', '[name="conversion_option"]', function () {
        if ($(this).val() === 'auto') {
            runCryptoTask(toggleCryptoCurrencyControl);
        } else {
            toggleCryptoCurrencyControl();
        }
    });
    $(document).on('change', '.woodp-crypto-select', function () {
        $form.find('[name="crypto_symbol"]').val($(this).find('option:selected').data('symbol') || '');
    });
    $(document).on('click', '.woodp-crypto-help', function () {
        var $disclaimer = $('.woodp-crypto-disclaimer');
        if (!$disclaimer.parent().is('body')) {
            $disclaimer.appendTo(document.body);
        }
        $disclaimer.css('display', 'flex').attr('aria-hidden', 'false');
    });
    $(document).on('click', '.woodp-close-disclaimer', function () { $('.woodp-crypto-disclaimer').hide().attr('aria-hidden', 'true'); });
    $(document).on('click', '#woodp-payment-method-form .woodp-add-fee', function () { addFee(); });
    $(document).on('click', '.woodp-remove-fee', function () { $(this).closest('.woodp-fee-row').remove(); });

    // Use the same WordPress media picker as DPWP: existing attachments and uploads.
    document.addEventListener('click', function(event) {
        const trigger=event.target.closest('.woodp-image-upload label');
        if(!trigger || !window.wp?.media) return;
        event.preventDefault(); event.stopImmediatePropagation();
        const field=jQuery(trigger).closest('.woodp-image-upload');
        const role=field.is('[data-method-logos]')?WoodpMethodLogos.next(field[0]):null;
        if(field.is('[data-method-logos]')&&!role)return;
        const frame=wp.media({title:'Choose image',library:{type:'image'},multiple:false});
        frame.on('select',function(){const image=frame.state().get('selection').first().toJSON();if(field.is('[data-method-logos]'))WoodpMethodLogos.set(field[0],role,image.url,image.filename||image.title,image.filesizeInBytes||0);else setImageUploadValue(field,image.url,image.filename||image.title,image.filesizeInBytes||0);});
        frame.on('open',function(){document.body.classList.add('woodp-media-picker-open');});
        frame.on('close',function(){document.body.classList.remove('woodp-media-picker-open');});
        document.body.classList.add('woodp-media-picker-open');
        frame.open();
    },true);
    $(document).on('change', '.woodp-image-input', function () {
        var file = this.files && this.files[0];
        if (!file) return;
        if (!/^image\//.test(file.type)) {
            $(this).closest('.woodp-image-upload').find('.woodp-upload-error').prop('hidden', false).text(wp.i18n.__("Only image files are supported.", "direct-payments-for-woocommerce"));
            this.value = '';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            $(this).closest('.woodp-image-upload').find('.woodp-upload-error').prop('hidden', false).text(wp.i18n.__("The image must be 5MB or smaller.", "direct-payments-for-woocommerce"));
            this.value = '';
            return;
        }
        uploadImage($(this).closest('.woodp-image-upload'), file);
    });
    $(document).on('click', '.woodp-upload-remove', function () {
        var $field = $(this).closest('.woodp-image-upload');
        var request = $field.data('upload-request');
        if (request && request.abort) {
            request.abort();
            setImageUploadValue($field, $field.data('restore-url') || '');
        } else {
            setImageUploadValue($field, '');
        }
    });

    function validateMethodForm() {
        var invalid = Array.from($form[0].elements).find(function (field) {
            return field.willValidate && !field.validity.valid;
        });
        if (!invalid) return true;
        var panel = invalid.closest('[data-panel-content]');
        if (panel) showPanel(panel.dataset.panelContent);
        if (invalid.closest('details')) invalid.closest('details').open = true;
        var label = invalid.labels && invalid.labels.length ? invalid.labels[0].textContent.trim().replace(/\s*\*\s*$/, '') : (invalid.name || 'Payment method');
        showSaveStatus(label + ': ' + invalid.validationMessage, true);
        var trigger = invalid.nextElementSibling;
        if (trigger && trigger.classList.contains('dpwp-select-trigger')) trigger.focus();
        else if (invalid.getClientRects().length) { invalid.focus(); invalid.reportValidity(); }
        return false;
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        if (savingMethod) return;
        showSaveStatus('', false);
        if ($form.find('.woodp-image-upload.is-uploading').length) {
            showSaveStatus(wp.i18n.__("Please wait for the image upload to finish.", "direct-payments-for-woocommerce"), true);
            return;
        }
        if (!validateMethodForm()) return;
        try {
            saveDescriptionEditor();
            collectFees();
        } catch (error) {
            console.error('WOODP payment method preparation failed', error);
            showSaveStatus(wp.i18n.__("Could not prepare the payment method. Please check the description and try again.", "direct-payments-for-woocommerce"), true);
            return;
        }
        var $button = $('#woodp-save-method');
        var originalLabel = $button.text();
        var fallback = cfg.i18n && cfg.i18n.error || 'Could not save the payment method. Please try again.';
        savingMethod = true;
        $button.prop('disabled', true).text(wp.i18n.__("Saving…", "direct-payments-for-woocommerce"));

        $.post({url:cfg.ajaxUrl,data:$form.serialize(),dataType:'json',timeout:30000}).done(function (response) {
            if (response && response.success) {
                showSaveStatus(response.data && response.data.message || 'Payment method saved.', false);
                window.location.reload();
            } else showSaveStatus(response && response.data && response.data.message || fallback, true);
        }).fail(function (xhr, reason) {
            showSaveStatus(xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message || (reason === 'timeout' ? 'The save request timed out. Reload the payment methods page to check whether it was saved.' : fallback), true);
        }).always(function () { savingMethod = false; $button.prop('disabled', false).text(originalLabel); });
    });

    $(document).on('click', '.woodp-payment-method-tabs [data-filter]', function (event) {
        event.preventDefault();
        var type = $(this).data('filter');
        $('.woodp-payment-method-tabs [data-filter]').removeAttr('style');
        $(this).attr('style', 'color:#1d2327 !important;border-bottom:2px solid #1d2327;padding-bottom:12px;');
        filterPaymentTable(type);
    });
    $(document).on('click', '.woodp-record-menu-trigger', function (event) {
        event.stopPropagation();
        var $button = $(this);
        var $menu = $button.data('woodp-menu');
        if (!$menu || !$menu.length) {
            $menu = $button.siblings('.woodp-record-menu').appendTo(document.body);
            $button.data('woodp-menu', $menu);
        }
        var wasVisible = $menu.is(':visible');
        $('.woodp-record-menu').hide();
        if (wasVisible) return;
        var rect = this.getBoundingClientRect();
        var width = $menu.outerWidth() || 200;
        var left = Math.max(8, Math.min(window.innerWidth - width - 8, rect.right - width));
        $menu.css({position: 'fixed', top: rect.bottom + 4, left: left, right: 'auto', zIndex: 100000}).show();
        var height = $menu.outerHeight() || 0;
        if (rect.bottom + 4 + height > window.innerHeight) $menu.css('top', Math.max(8, rect.top - height - 4));
    });
    $(document).on('click', function () { $('.woodp-record-menu').hide(); });
    $(window).on('scroll resize', function () { $('.woodp-record-menu').hide(); });
    $(document).on('click', '.woodp-edit-record', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $('.woodp-record-menu').hide();
        var type = $(this).data('type'), index = Number($(this).data('index'));
        var record = records.find(function (item) { return item.type === type && Number(item.index) === index; });
        if (record && record.type === 'crypto') {
            openDrawer();
            runCryptoTask(function () { populateEdit(record); }, true);
        } else if (record) {
            populateEdit(record);
        }
    });
    $(document).on('click', '.woodp-edit-qr', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $('.woodp-record-menu').hide();
        var type = $(this).data('type'), index = Number($(this).data('index'));
        var record = records.find(function (item) { return item.type === type && Number(item.index) === index; });
        if (record && record.type === 'crypto') {
            openDrawer();
            runCryptoTask(function () {
                populateEdit(record);
                showPanel('qr');
            }, true);
        } else if (record) {
            populateEdit(record);
            showPanel('qr');
        }
    });
    $(document).on('click', '.woodp-delete-record', function () {
        if (!window.confirm(cfg.i18n.confirmDelete)) return;
        $.post(cfg.ajaxUrl, {action: 'digages_woodp_delete_payment_method', nonce: cfg.nonce, account_type: $(this).data('type'), record_index: $(this).data('index')}, function (response) { if (response.success) window.location.reload(); });
    });
    $(document).on('change', '.woodp-record-toggle', function () {
        var control = this, enabled = control.checked;
        control.disabled = true;
        $.post(cfg.ajaxUrl, {action: 'digages_woodp_toggle_payment_method', nonce: cfg.nonce, account_type: $(control).data('type'), record_index: $(control).data('index'), enabled: enabled ? 1 : 0}).done(function(response){
            if (!response || !response.success) { control.checked = !enabled; alert(response && response.data && response.data.message ? response.data.message : cfg.i18n.error); }
        }).fail(function(xhr){ control.checked = !enabled; var data = xhr.responseJSON && xhr.responseJSON.data; alert(data && data.message ? data.message : cfg.i18n.error); }).always(function(){control.disabled = false;});
    });

    $form.find('[data-panel-content]').addClass('digages-onboard-addacnt-popup-content');
    $('.woodp-fees-header').find('label').addClass('digages-onboard-addacnt-popup-input-containtxt2');
    $('.woodp-add-fee,.woodp-remove-fee').addClass('digages_currency_single_save');
    $('.woodp-radio-row').find('span').removeClass('digages-onboard-addacnt-popup-input-containtxt');
    filterPaymentTable('all');
}(jQuery));
