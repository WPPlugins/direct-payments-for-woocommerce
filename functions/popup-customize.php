<?php
/** Popup color roles shared by settings, previews, and frontend instances. */
if (!defined('ABSPATH')) { exit; }

function woodp_popup_color_groups() {
    return array(
        'surfaces'=>array('label'=>'Backgrounds and borders','colors'=>array(
            'background'=>array('Popup background','#f7f9fb'),
            'sidebar-background'=>array('Sidebar background','#ffffff'),
            'card-background'=>array('Payment details background','#ffffff'),
            'list-background'=>array('Method list background','#ffffff'),
            'border'=>array('General borders','#e8eaed'),
            'backdrop'=>array('Overlay background','#000000'),
        )),
        'text'=>array('label'=>'Text and links','colors'=>array(
            'ink'=>array('Main text','#24292e'),
            'email'=>array('Customer email','#6b7280'),
            'label'=>array('Payment detail labels','#8a9099'),
            'value'=>array('Payment detail values','#24292e'),
            'instructions'=>array('Payment instructions','#24292e'),
            'note'=>array('Additional instructions','#24292e'),
            'amount'=>array('Payment summary amount','@accent'),
            'timer-text'=>array('Expiration text','#24292e'),
            'timer'=>array('Expiration countdown','@accent'),
            'link'=>array('Links and receipt email','@accent'),
            'text-button'=>array('QR and back links','#283340'),
            'focus'=>array('Focus outline','@accent'),
            'footer'=>array('Automatic close text','#828992'),
        )),
        'sidebar'=>array('label'=>'Sidebar and method states','colors'=>array(
            'sidebar-heading'=>array('Sidebar heading','#24292e'),
            'method-text'=>array('Method text','#68717c'),
            'method-active-text'=>array('Selected method text','#24292e'),
            'method-active-background'=>array('Selected method background','#f7f9fb'),
            'method-hover-text'=>array('Method hover text','#24292e'),
            'method-hover-background'=>array('Method hover background','#f7f9fb'),
        )),
        'buttons'=>array('label'=>'Buttons and controls','colors'=>array(
            'button-color'=>array('Button background color','#222222'),
            'button-text-color'=>array('Button text color','#ffffff'),
            'primary-background'=>array('Primary button background','@accent'),
            'primary-text'=>array('Primary button text','#ffffff'),
            'primary-border'=>array('Primary button border','@accent'),
            'primary-hover-background'=>array('Primary button hover background','@accent'),
            'primary-hover-text'=>array('Primary button hover text','#ffffff'),
            'secondary-background'=>array('Secondary button background','#ffffff'),
            'secondary-text'=>array('Secondary button text','#24292e'),
            'secondary-border'=>array('Secondary button border','#dadde2'),
            'secondary-hover-background'=>array('Secondary button hover background','#f5f6f7'),
            'secondary-hover-text'=>array('Secondary button hover text','#24292e'),
            'control-background'=>array('Copy button background','#ffffff'),
            'control-text'=>array('Copy and change button text','#30343b'),
            'control-border'=>array('Copy and change button border','#eeeef0'),
            'control-hover-background'=>array('Copy and change button hover background','#f5f6f7'),
            'change-background'=>array('Change button background','#f5f6f7'),
            'close'=>array('Desktop close icon','#ffffff'),
            'mobile-control'=>array('Mobile close and back icons','#69717b'),
        )),
        'proof'=>array('label'=>'Receipt and reference fields','colors'=>array(
            'field-background'=>array('Reference field background','#ffffff'),
            'field-text'=>array('Reference field text','#29323d'),
            'field-border'=>array('Reference field border','#e8eaed'),
            'placeholder'=>array('Reference placeholder','#757575'),
            'choice-accent'=>array('Proof selection indicator','@accent'),
            'proof-label'=>array('Proof selection labels','#49515b'),
            'upload-background'=>array('Upload field background','#ffffff'),
            'upload-text'=>array('Upload field text','#24292e'),
            'upload-icon'=>array('Upload icon','#717a85'),
            'upload-muted'=>array('Upload size limit','#7c8490'),
            'helper'=>array('Field help text','#4c5663'),
            'file-preview-background'=>array('Receipt thumbnail background','#f0f3f8'),
            'file-preview-icon'=>array('Receipt thumbnail icon','#74809c'),
            'file-meta'=>array('Receipt file size','#55606c'),
        )),
        'status'=>array('label'=>'Success, errors, and cancellation','colors'=>array(
            'success'=>array('Success icon','#18a67e'),
            'success-check'=>array('Success tick','#ffffff'),
            'warning'=>array('Warning and expired icons','#92979d'),
            'error'=>array('Error messages','#a82d2d'),
            'cancel'=>array('Cancel payment text','#e52424'),
            'remove'=>array('Remove receipt icon','#e43636'),
            'loading'=>array('Loading text','#717a85'),
            'security'=>array('Secure payment note','#717a85'),
        )),
    );
}

function woodp_popup_opacity_fields() {
    return array(
        'backdrop-opacity'=>array('Overlay opacity',44),
        'disabled-opacity'=>array('Disabled primary button opacity',42),
        'method-disabled-opacity'=>array('Inactive method opacity',45),
    );
}

function woodp_popup_appearance_defaults() {
    $accent = '#222222';
    if (strlen($accent) === 4) { $accent = '#'.$accent[1].$accent[1].$accent[2].$accent[2].$accent[3].$accent[3]; }
    $accent = strtolower($accent);
    $defaults = array();
    foreach (woodp_popup_color_groups() as $group) {
        foreach ($group['colors'] as $key=>$field) {
            $defaults[$key] = $field[1] === '@accent' ? $accent : $field[1];
        }
    }
    $defaults['icon-color'] = 'dark';
    foreach (woodp_popup_opacity_fields() as $key=>$field) { $defaults[$key] = $field[1]; }
    return $defaults;
}

function woodp_popup_icon_colors() {
    return array('light'=>'#f5f7fa', 'dark'=>'#30343b');
}

function woodp_popup_free_color_fields() {
    return array('icon-color', 'button-color', 'button-text-color');
}

function woodp_popup_appearance_clean($values) {
    if (!is_array($values)) { return new WP_Error('popup_colors',__('Choose valid popup colors.','direct-payments-for-woocommerce')); }
    $defaults = woodp_popup_appearance_defaults();
    $opacities = woodp_popup_opacity_fields();
    $clean = array();
    foreach ($values as $key=>$value) {
        if (!array_key_exists($key,$defaults)) { continue; }
        if ($key === 'icon-color') {
            if (!is_string($value) || !isset(woodp_popup_icon_colors()[$value])) {
                return new WP_Error('popup_icon_color',__('Choose Light or Dark for popup icons.','direct-payments-for-woocommerce'));
            }
            $clean[$key] = $value;
        } elseif (isset($opacities[$key])) {
            if (!is_scalar($value) || !preg_match('/^\d{1,3}$/D',(string)$value) || (int)$value > 100) {
                return new WP_Error('popup_opacity',__('Opacity must be between 0 and 100.','direct-payments-for-woocommerce'));
            }
            $clean[$key] = (int)$value;
        } else {
            $color = is_string($value) ? sanitize_hex_color($value) : null;
            if (!$color) { return new WP_Error('popup_color',__('Use a valid hex color for every popup color.','direct-payments-for-woocommerce')); }
            if (strlen($color) === 4) { $color = '#'.$color[1].$color[1].$color[2].$color[2].$color[3].$color[3]; }
            $clean[$key] = strtolower($color);
        }
    }
    return $clean;
}

function woodp_popup_appearance_values() {
    $saved = woodp_popup_appearance_clean(get_option('woodp_popup_appearance',array()));
    $values=woodp_popup_appearance_defaults(); $accent=sanitize_hex_color((get_option('woocommerce_digages_direct_payments_settings',array())['accent_color'] ?? ''));
    if($accent)foreach(woodp_popup_color_groups() as $group)foreach($group['colors'] as $key=>$field)if($field[1]==='@accent')$values[$key]=$accent;
    return array_merge($values,is_wp_error($saved) ? array() : $saved);
}

function woodp_popup_appearance_variables() {
    $saved = woodp_popup_appearance_clean(get_option('woodp_popup_appearance',array()));
    if (is_wp_error($saved)) { return array(); }
    $variables = array();
    $opacities = woodp_popup_opacity_fields();
    foreach (woodp_popup_appearance_values() as $key=>$value) {
        if ($key === 'icon-color') { $value = woodp_popup_icon_colors()[$value]; }
        $variables['--dgc-'.$key] = isset($opacities[$key]) ? (string)($value/100) : $value;
    }
    return $variables;
}

/** Common design colors map to the component's internal roles. */
function woodp_popup_basic_color_relations() {
    return array('primary-background'=>array('primary-border','primary-hover-background','amount','timer','link','focus','choice-accent'),
        'card-background'=>array('sidebar-background','list-background','secondary-background','control-background','field-background','upload-background'),
        'ink'=>array('value','instructions','note','timer-text','sidebar-heading','method-active-text','method-hover-text','secondary-text','secondary-hover-text','field-text','upload-text','proof-label','file-meta'),
        'email'=>array('label','method-text','footer','helper','upload-muted'));
}

function woodp_save_popup_appearance($data) {
    $submitted = $data['woodp_popup_theme'] ?? null;
    $free_fields = array_flip(woodp_popup_free_color_fields());
    if (!DIGAGES_DIRECT_PAYMENTS_IS_PRO && is_array($submitted)) {
        $submitted = array_intersect_key($submitted, $free_fields);
    }
    $clean = woodp_popup_appearance_clean($submitted);
    if (is_wp_error($clean)) { return $clean; }
    $defaults = woodp_popup_appearance_defaults();
    $reset = !empty($data['woodp_popup_reset']);
    if ($reset) {
        $reset_defaults = DIGAGES_DIRECT_PAYMENTS_IS_PRO ? $defaults : array_intersect_key($defaults, $free_fields);
        $clean = array_merge($reset_defaults, $clean);
    }
    $current = woodp_popup_appearance_values();
    if(!empty($data['woodp_popup_design_colors'])) {
        foreach(woodp_popup_basic_color_relations() as $key=>$targets) {
            if(isset($clean[$key]) && ($clean[$key]!==($reset?$defaults[$key]:$current[$key])))foreach($targets as $target)$clean[$target]=$clean[$key];
        }
    }
    if(isset($clean['primary-background'])){$gateway=(array)get_option('woocommerce_digages_direct_payments_settings',array());$gateway['accent_color']=$clean['primary-background'];update_option('woocommerce_digages_direct_payments_settings',$gateway);}
    $saved = woodp_popup_appearance_clean(get_option('woodp_popup_appearance',array()));
    if (is_wp_error($saved)) { $saved = array(); }
    foreach ($clean as $key=>$value) {
        if ($value === $defaults[$key]) { unset($saved[$key]); }
        else { $saved[$key] = $value; }
    }
    if (!update_option('woodp_popup_appearance',$saved,false) && get_option('woodp_popup_appearance',array()) !== $saved) {
        return new WP_Error('popup_save',__('Could not save the popup colors. Please try again.','direct-payments-for-woocommerce'));
    }
    return true;
}

function woodp_popup_appearance_settings() {
    $values = woodp_popup_appearance_values();
    $defaults = woodp_popup_appearance_defaults();
    woodp_settings_card_start('Popup Colors','','popup','<button type="button" class="button-link" data-popup-preview disabled><i class="ph ph-eye" aria-hidden="true"></i><span>'.esc_html__('Preview Popup','direct-payments-for-woocommerce').'</span></button>');
    echo '<div class="digages-woodp-messages-bg dpwp-popup-appearance" data-popup-appearance>';
    $basic=array('primary-background'=>'Accent Color','background'=>'Background color','card-background'=>'Alt Background color','ink'=>'Text Color','email'=>'Secondary Text Color','border'=>'Stroke Color','button-color'=>'Button background color','button-text-color'=>'Button text color');
    $free_fields = woodp_popup_free_color_fields();
    if (!DIGAGES_DIRECT_PAYMENTS_IS_PRO) {
        echo '<p class="woodp-popup-pro">'.esc_html__('Full popup color customization','direct-payments-for-woocommerce').' <b>(PRO)</b></p>';
    }
    foreach($basic as $key=>$label) {
        $locked = !DIGAGES_DIRECT_PAYMENTS_IS_PRO && !in_array($key, $free_fields, true);
        $disabled = disabled($locked, true, false);
        $control = '<div class="dpwp-popup-color-control"><input type="color" data-popup-color="'.esc_attr($key).'" aria-label="'.esc_attr($label).' color picker" value="'.esc_attr($values[$key]).'"'.$disabled.'><input type="text" id="dpwp-popup-'.esc_attr($key).'" name="woodp_popup_theme['.esc_attr($key).']" data-popup-value="'.esc_attr($key).'" value="'.esc_attr($values[$key]).'" pattern="#[a-fA-F0-9]{6}" maxlength="7" required'.$disabled.'></div>';
        woodp_setting_row('dpwp-popup-'.$key, $label, $control);
    }
    $select = '<select id="dpwp-popup-icon-color" name="woodp_popup_theme[icon-color]" data-popup-icon-color>';
    $select .= '<option value="light"'.selected($values['icon-color'], 'light', false).'>'.esc_html__('Light','direct-payments-for-woocommerce').'</option>';
    $select .= '<option value="dark"'.selected($values['icon-color'], 'dark', false).'>'.esc_html__('Dark','direct-payments-for-woocommerce').'</option></select>';
    woodp_setting_row('dpwp-popup-icon-color', 'Icon Color', $select, 'Choose Light for dark backgrounds or Dark for light backgrounds.');
    echo '<input type="hidden" name="woodp_popup_design_colors" value="1"><input type="hidden" name="woodp_popup_reset" value="0" data-popup-reset-value><p data-popup-appearance-status role="status">'.esc_html__('Loading popup preview…','direct-payments-for-woocommerce').'</p>';
    $preview = array(
        'defaults'=>$defaults,
        'variables'=>woodp_popup_appearance_variables(),
        'relations'=>woodp_popup_basic_color_relations(),
        'iconColors'=>woodp_popup_icon_colors(),
        'canResetAll'=>DIGAGES_DIRECT_PAYMENTS_IS_PRO,
        'expiryMinutes'=>woodp_popup_expiry_minutes(),
        'proofOptions'=>woodp_popup_preferences()['proof'],
        'labels'=>woodp_checkout_labels(),
        'accent'=>$values['primary-background'],
        'exampleBank'=>__('Example Bank','direct-payments-for-woocommerce'),
        'exampleBankAlt'=>__('Example Savings Account','direct-payments-for-woocommerce'),
        'exampleMobile'=>__('Example Mobile Money','direct-payments-for-woocommerce'),
        'exampleAccount'=>__('Demo account','direct-payments-for-woocommerce'),
        'exampleAccountLabel'=>__('Account','direct-payments-for-woocommerce'),
        'exampleMethodLabel'=>__('Payment method','direct-payments-for-woocommerce'),
        'exampleQr'=>plugins_url('../assets/img/qrcode.svg',__FILE__),
        'previewInstructions'=>__('Transfer to the account details below','direct-payments-for-woocommerce'),
        'previewNote'=>__('Preview only. No payment will be created.','direct-payments-for-woocommerce'),
        'resetNotice'=>__('Default colors restored. Save changes to apply them.','direct-payments-for-woocommerce'),
    );
    echo '<script type="application/json" data-popup-appearance-config>'.wp_json_encode($preview,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script></div>';
    woodp_settings_save(false,'<button type="button" class="button" data-popup-reset disabled>'.esc_html__('Reset to default','direct-payments-for-woocommerce').'</button>');
}


function woodp_popup_preferences() {
    $saved=(array)get_option('woodp_popup_preferences',array());
    $gateway=(array)get_option('woocommerce_digages_direct_payments_settings',array());
    $defaults=array('label'=>($gateway['title'] ?? 'Direct Payments'),'logo'=>'','display'=>'inline','proof'=>array('file','reference'),'close'=>'confirm','show_timer'=>true,'expiration'=>'expire');
    $values=array_merge($defaults,$saved);
    $values['label']=$gateway['title'] ?? $values['label'];
    $evidence=digages_payment_evidence_settings();
    $values['proof']=array_merge($evidence['screenshots']?array('file'):array(),$evidence['reference']?array('reference'):array());
    foreach(array('display'=>array('inline','dropdown'),'close'=>array('confirm','close','cancel'),'expiration'=>array('none','close','expire','cancel')) as $key=>$allowed) {
        if(!in_array($values[$key],$allowed,true))$values[$key]=$defaults[$key];
    }
    $values['label']=sanitize_text_field($values['label']) ?: $defaults['label'];
    $values['logo']=esc_url_raw($values['logo'],array('http','https'));
    $values['show_timer']=(bool)$values['show_timer'];
    return $values;
}
function woodp_save_popup_preferences($data) {
    $current=woodp_popup_preferences();
    $raw=$data['woodp_popup_preferences'] ?? array();
    if(!is_array($raw))return new WP_Error('popup_preferences',__('Invalid popup preferences.','direct-payments-for-woocommerce'));
    foreach(array('display','close','expiration') as $key) {
        if(isset($raw[$key])&&!is_scalar($raw[$key]))return new WP_Error('popup_preferences',__('Invalid popup preference.','direct-payments-for-woocommerce'));
    }
    foreach(array('display'=>array('inline','dropdown'),'close'=>array('confirm','close','cancel'),'expiration'=>array('none','close','expire','cancel')) as $key=>$allowed) {
        if(isset($raw[$key])&&!in_array($raw[$key],$allowed,true))return new WP_Error('popup_preferences',__('Choose an available popup option.','direct-payments-for-woocommerce'));
    }
    $minutes=filter_var($data['woodp_popup_expiry_minutes'] ?? null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1,'max_range'=>525600)));
    if(DIGAGES_DIRECT_PAYMENTS_IS_PRO && $minutes===false)return new WP_Error('popup_expiry',__('Enter a whole number of minutes between 1 and 525600.','direct-payments-for-woocommerce'));
    $values=array_merge($current,array_intersect_key($raw,array_flip(array('display','close','expiration'))));
    // Timer visibility and actions are Free; only custom duration requires Pro.
    $values['show_timer']=!empty($raw['show_timer']);
    $result=DIGAGES_DIRECT_PAYMENTS_IS_PRO ? woodp_save_popup_timing($data) : true;
    if(is_wp_error($result))return $result;
    if(!update_option('woodp_popup_preferences',$values,false)&&get_option('woodp_popup_preferences',array())!==$values)return new WP_Error('popup_save',__('Could not save the popup preferences.','direct-payments-for-woocommerce'));
    return true;
}
function woodp_popup_preferences_settings() {
    $values=woodp_popup_preferences();
    woodp_settings_card_start('Popup Preferences','','popup_preferences');
    echo '<div class="digages-woodp-messages-bg dpwp-popup-preferences" data-popup-preferences>';
    $select=function($key,$label,$options,$help='')use($values){$html='<select id="dpwp-popup-'.$key.'" name="woodp_popup_preferences['.$key.']"'.'>';foreach($options as $value=>$text)$html.='<option value="'.esc_attr($value).'" '.selected($values[$key],$value,false).'>'.esc_html__($text,'direct-payments-for-woocommerce').'</option>';woodp_setting_row('dpwp-popup-'.$key,$label,$html.'</select>',$help);};
    $select('close','Payment popup close action',array('confirm'=>'Show exit confirmation','close'=>'Close popup','cancel'=>'Cancel order and restore cart'),'Choose what happens when a customer clicks the X icon during payment');
    woodp_setting_row('woodp-popup-show-timer','Show payment timer','<label class="dpwp-popup-timer-check"><input id="woodp-popup-show-timer" type="checkbox" name="woodp_popup_preferences[show_timer]" value="1" '.checked($values['show_timer'],true,false).'><span>'.esc_html__('Display a countdown at the bottom of the checkout popup.','direct-payments-for-woocommerce').'</span></label>');
    echo '<div class="dpwp-popup-timer-options">';
    woodp_setting_row('woodp_popup_expiry_minutes','Time limit','<div class="dpwp-popup-duration"><input id="woodp_popup_expiry_minutes" type="number" name="woodp_popup_expiry_minutes" min="1" max="525600" step="1" required data-popup-expiry-minutes '.disabled(!DIGAGES_DIRECT_PAYMENTS_IS_PRO,true,false).' value="'.esc_attr(woodp_popup_expiry_minutes()).'"><span>'.esc_html__('Minutes','direct-payments-for-woocommerce').'</span></div>');
    $select('expiration','Payment expiration action',array('none'=>'Do nothing','close'=>'Close popup','expire'=>'Show expired message','cancel'=>'Cancel order and restore cart'),'This action applies only if the payment has not been completed.');
    echo '</div></div>';woodp_settings_save();

}

function woodp_popup_expiry_minutes() {
    $minutes = filter_var(get_option('woodp_popup_expiry_minutes',30),FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1,'max_range'=>525600)));
    return $minutes === false ? 30 : $minutes;
}

function woodp_save_popup_timing($data) {
    if(!DIGAGES_DIRECT_PAYMENTS_IS_PRO)return true;
    $minutes = filter_var($data['woodp_popup_expiry_minutes'] ?? null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1,'max_range'=>525600)));
    if ($minutes === false) {
        return new WP_Error('popup_expiry',__('Enter a whole number of minutes between 1 and 525600.','direct-payments-for-woocommerce'));
    }
    if (!update_option('woodp_popup_expiry_minutes',$minutes,false) && (string)get_option('woodp_popup_expiry_minutes','') !== (string)$minutes) {
        return new WP_Error('popup_save',__('Could not save the popup expiry. Please try again.','direct-payments-for-woocommerce'));
    }
    return true;
}


function woodp_checkout_labels() {
    return array(
        'pay'=>__('Pay','direct-payments-for-woocommerce'), 'payWith'=>__('PAY WITH','direct-payments-for-woocommerce'),
        'choose'=>__('How will you like to pay?','direct-payments-for-woocommerce'),
        'copy'=>__('Copy','direct-payments-for-woocommerce'), 'copied'=>__('Copied','direct-payments-for-woocommerce'),
        'copyError'=>__('Copy is unavailable. Select and copy the value.','direct-payments-for-woocommerce'),
        'change'=>__('Change','direct-payments-for-woocommerce'), 'changeMethod'=>__('Change payment method','direct-payments-for-woocommerce'),
        'details'=>__('Show payment details','direct-payments-for-woocommerce'), 'qr'=>__('Show QR code','direct-payments-for-woocommerce'),
        'madePayment'=>__('I have made this payment','direct-payments-for-woocommerce'),
        'complete'=>__('Complete payment','direct-payments-for-woocommerce'), 'payNow'=>__('Pay now','direct-payments-for-woocommerce'),
        'upload'=>__('Upload Receipt','direct-payments-for-woocommerce'), 'reference'=>__('Enter Transaction Reference','direct-payments-for-woocommerce'),
        'referencePlaceholder'=>__('Enter reference number','direct-payments-for-woocommerce'),
        'referenceHelp'=>__('Enter the transaction reference or payment ID provided by your payment provider.','direct-payments-for-woocommerce'),
        'uploadHelp'=>__('Upload an image or PDF of your payment receipt.','direct-payments-for-woocommerce'),
        'chooseFile'=>__('Choose file','direct-payments-for-woocommerce'), 'maxSize'=>__('Max size','direct-payments-for-woocommerce'),
        'removeFile'=>__('Remove receipt','direct-payments-for-woocommerce'), 'paste'=>__('Paste','direct-payments-for-woocommerce'),
        'pasteError'=>__('Paste from the clipboard into the reference field.','direct-payments-for-woocommerce'),
        'back'=>__('Back to payment details','direct-payments-for-woocommerce'),
        'close'=>__('Close window','direct-payments-for-woocommerce'), 'closeLabel'=>__('Close payment','direct-payments-for-woocommerce'),
        'incomplete'=>__("Your payment hasn't been completed yet. Select how you'd like to proceed.",'direct-payments-for-woocommerce'),
        'continue'=>__('Continue with payment','direct-payments-for-woocommerce'),
        'cancel'=>__('Cancel order and restore cart','direct-payments-for-woocommerce'),
        'expires'=>__('Payment expires in','direct-payments-for-woocommerce'),
        'expired'=>__('This payment session has expired. Close it and start a new payment.','direct-payments-for-woocommerce'),
        'success'=>__('Success! Thank you for your payment.','direct-payments-for-woocommerce'),
        'successBody'=>__("We'll confirm your payment soon. The receipt will be sent to",'direct-payments-for-woocommerce'),
        'verified'=>__('Your payment has been confirmed. Thank you!','direct-payments-for-woocommerce'),
        'closes'=>__('Window closes in %s seconds','direct-payments-for-woocommerce'),
        'loading'=>__('Preparing payment…','direct-payments-for-woocommerce'),
        'saving'=>__('Submitting your payment…','direct-payments-for-woocommerce'),
        'error'=>__('The payment could not be completed. Please try again.','direct-payments-for-woocommerce'),
        'retry'=>__('Try again','direct-payments-for-woocommerce'),
        'uploadError'=>__('Choose a valid receipt within the file size limit.','direct-payments-for-woocommerce'),
        'qrUnavailable'=>__('The QR image could not load. Use the payment details.','direct-payments-for-woocommerce'),
        'cardSecurity'=>__('Card details are securely handled by Stripe.','direct-payments-for-woocommerce'),
        'gatewayContinue'=>__('Continue to secure payment','direct-payments-for-woocommerce'),
        'testMode'=>__('Test mode','direct-payments-for-woocommerce'),
    );
}

function woodp_popup_url() { return wp_nonce_url(admin_url('admin.php?page=direct-payments-customize'),'digages_direct_payments_nonce'); }
function woodp_settings_card_start($title,$description='',$section='',$actions='') {
    echo '<section class="woodp-popup-section"><div class="woodp-popup-section-title"><h2>'.esc_html__($title,'direct-payments-for-woocommerce').'</h2>'.$actions.'</div><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="woodp_popup_save"><input type="hidden" name="section" value="'.esc_attr($section).'">';
    wp_nonce_field('woodp_popup_save');
}
function woodp_settings_save($unused=false,$extra='') {
    echo '<div class="woodp-popup-save"><button class="trddbtn" type="submit">'.esc_html__('Save changes','direct-payments-for-woocommerce').'</button> '.$extra.'</div></form></section>';
}
function woodp_setting_row($id,$label,$control,$help='') {
    echo '<div class="digages-woodp-messages-bg-item"><div class="digages-woodp-messages-bg-item-left"><label for="'.esc_attr($id).'">'.esc_html__($label,'direct-payments-for-woocommerce').($id==='woodp_popup_expiry_minutes'&&!DIGAGES_DIRECT_PAYMENTS_IS_PRO?' <span style="color:#6d61df">(PRO)</span>':'').'</label></div><div class="digages-woodp-messages-bg-item-right">'.$control.($help?'<p class="description">'.esc_html__($help,'direct-payments-for-woocommerce').'</p>':'').'</div></div>';
}
add_action('admin_menu',function(){add_submenu_page(null,__('Customize','direct-payments-for-woocommerce'),__('Customize','direct-payments-for-woocommerce'),'manage_woocommerce','direct-payments-customize','woodp_render_popup_customize');});
function woodp_render_popup_customize() {
    if(!current_user_can('manage_woocommerce')) { return; }
    // Existing header and navigation require this nonce for read-only navigation.
    if(empty($_GET['_wpnonce'])) { $_GET['_wpnonce']=wp_create_nonce('digages_direct_payments_nonce'); }
    digages_direct_payments_page_content();
    echo '<div class="wrap woodp-popup-settings"><h1 class="digages-woodp-messages-bg-title">'.esc_html__('Customize','direct-payments-for-woocommerce').'</h1>';
    if(isset($_GET['saved'])) { $message=get_transient('woodp_popup_error_'.get_current_user_id());delete_transient('woodp_popup_error_'.get_current_user_id());echo '<div class="notice '.($message?'notice-error':'notice-success').' inline"><p>'.esc_html($message?:__('Settings saved.','direct-payments-for-woocommerce')).'</p></div>'; }
    woodp_popup_preferences_settings();
    woodp_popup_appearance_settings();
    echo '</div>';
}
add_action('admin_post_woodp_popup_save',function(){
    if(!current_user_can('manage_woocommerce')) { wp_die('Unauthorized.','',array('response'=>403)); }
    check_admin_referer('woodp_popup_save');
    $data=wp_unslash($_POST);$section=sanitize_key($data['section'] ?? '');
    if($section==='popup_preferences') { $result=woodp_save_popup_preferences($data); }
    elseif($section==='popup') { $result=woodp_save_popup_appearance($data); }
    else { wp_die('This setting is unavailable.','',array('response'=>403)); }
    if(is_wp_error($result)) { set_transient('woodp_popup_error_'.get_current_user_id(),$result->get_error_message(),120); }
    wp_safe_redirect(add_query_arg('saved',is_wp_error($result)?'0':'1',woodp_popup_url()));exit;
});
add_action('admin_enqueue_scripts',function(){
    if(($_GET['page'] ?? '')!=='direct-payments-customize') { return; }
    $url=plugins_url('../assets/',__FILE__);$dir=dirname(__DIR__).'/assets/';
    wp_dequeue_script('digages-auto-all-select-js');
    wp_dequeue_script('digages-woodp-script-admincurrencies');
    wp_enqueue_style('woodp-popup-preview',$url.'checkout-preview/checkout.css',array(),digages_woodp_asset_version($dir.'checkout-preview/checkout.css'));
    wp_enqueue_style('woodp-popup-icons',$url.'css/phosphoricons/regular/style.css',array(),digages_woodp_asset_version());
    wp_enqueue_script('woodp-popup-view',$url.'checkout-preview/view.js',array(),digages_woodp_asset_version($dir.'checkout-preview/view.js'),true);
    wp_enqueue_script('woodp-popup-dialog',$url.'checkout-preview/dialog.js',array('woodp-popup-view'),digages_woodp_asset_version($dir.'checkout-preview/dialog.js'),true);
    foreach(array('popup-appearance') as $asset) { wp_enqueue_script('woodp-'.$asset,$url.'presentation/'.$asset.'.js',array('woodp-popup-dialog'),digages_woodp_asset_version($dir.'presentation/'.$asset.'.js'),true); }
    wp_enqueue_style('woodp-popup-appearance',$url.'presentation/popup-appearance.css',array(),digages_woodp_asset_version($dir.'presentation/popup-appearance.css'));
    wp_enqueue_style('woodp-native-settings', $url.'css/removenotice.css',array(),digages_woodp_asset_version($dir.'css/removenotice.css'));
    wp_enqueue_style('woodp-popup-settings',$url.'presentation/popup-settings.css',array('woodp-popup-appearance'),digages_woodp_asset_version($dir.'presentation/popup-settings.css'));
},1200);
add_filter('woocommerce_gateway_title',function($title,$id){return $id==='digages_direct_payments'?woodp_popup_preferences()['label']:$title;},20,2);
add_filter('woocommerce_gateway_icon',function($icon,$id){$logo=woodp_popup_preferences()['logo'];return $id==='digages_direct_payments'&&$logo?'<img src="'.esc_url($logo).'" alt="" style="max-height:28px;width:auto">':$icon;},20,2);
/** Map the same six design color roles onto Woo's production view adapter. */
function woodp_popup_production_css() {
    if(!DIGAGES_DIRECT_PAYMENTS_IS_PRO) { return ''; }
    $v=woodp_popup_appearance_values();$css='';
    $rules=array(
        'primary-background'=>array('#exampleModal'=> '--woodp-accent'),
        'background'=>array('#exampleModal .digages-woodp-pop-main-container,#exampleModal .digages_popmodal2,#exampleModal .digages_popmodal .nav-linkt.active'=>'background-color'),
        'card-background'=>array('#exampleModal .digages_popmodal,#exampleModal .digages-detailspopshow,#exampleModal .file-input-container,#exampleModal .digages_woodp_qrcimgBox,#exampleModal .digages-cancel-payment-dialog'=>'background-color'),
        'ink'=>array('#exampleModal,#exampleModal .woodp-ui-summary,#exampleModal .digages-detailspopshow .bdttcxtw,#exampleModal .digages_popmodal .nav-linkt.active,#exampleModal .digages_popmodal .rsdsd,#exampleModal .digages_popmodal .lpllx'=>'color'),
        'email'=>array('#exampleModal .woodp-ui-email,#exampleModal .digages-detailspopshow .bdttcxt,#exampleModal .digages_popmodal .nav-linkt,#exampleModal .ppsj,#exampleModal .digages-woodp-payment-popup-instructions'=>'color'),
        'border'=>array('#exampleModal .digages-detailspopshow,#exampleModal .file-input-container,#exampleModal .digages_popmodal .rsdsd,#exampleModal .digages_popmodal .lpllx'=>'border-color'),
    );
    foreach($rules as$key=>$selectors) { foreach($selectors as$selector=>$property) { $css.=$selector.'{'.$property.':'.$v[$key].'!important}'; } }
    return $css;
}
add_action('wp_enqueue_scripts',function(){
    wp_add_inline_style('woodp-design-checkout',woodp_popup_production_css());
    wp_localize_script('woodp-design-checkout','woodpPopupPreferences',array_merge(woodp_popup_preferences(),array('minutes'=>woodp_popup_expiry_minutes(),'expires'=>__('Payment expires in','direct-payments-for-woocommerce'),'expired'=>__('This payment session has expired. Close it and open your payment again.','direct-payments-for-woocommerce'))));
    wp_enqueue_script('woodp-popup-behavior',plugins_url('../assets/presentation/popup-behavior.js',__FILE__),array('woodp-design-checkout'),digages_woodp_asset_version(dirname(__DIR__).'/assets/presentation/popup-behavior.js'),true);
},1100);
