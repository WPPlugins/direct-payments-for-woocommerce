<?php
/** Declarative catalog schema shared with the optional Direct Payments Library publisher. */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('DPWPL_Catalog_Schema', false)) {
    final class DPWPL_Catalog_Schema {
        const VERSION = 1;
        /** ISO country values are authoritative; region remains for older consumers. */
        public static function country_options() {
            static $countries;
            if ($countries === null) { $countries = json_decode(file_get_contents(dirname(__DIR__).'/assets/country-options.json'), true) ?: array(); }
            return $countries;
        }
        public static function country_codes($entry) {
            $options = self::country_options();
            if (array_key_exists('countries', $entry)) {
                if (!is_array($entry['countries'])) { return new WP_Error('invalid_countries', 'Select valid countries.'); }
                $codes = array();
                foreach ($entry['countries'] as $code) {
                    if (!is_string($code)) { return new WP_Error('invalid_countries', 'Select valid countries.'); }
                    $code = strtoupper(trim($code));
                    if ($code === 'ALL') { return array(); }
                    if (!isset($options[$code])) { return new WP_Error('invalid_countries', 'Select valid countries.'); }
                    $codes[] = $code;
                }
                return array_values(array_unique($codes));
            }
            $region = is_scalar($entry['region'] ?? '') ? (string)($entry['region'] ?? '') : '';
            $aliases = array('usa'=>'US','us'=>'US','united states'=>'US','uk'=>'GB','united kingdom'=>'GB');
            foreach ($options as $code=>$name) { $aliases[strtolower($name)]=$code; $aliases[strtolower(preg_replace('/ \(.*\)$/','',$name))]=$code; $aliases[strtolower($code)]=$code; }
            $codes = array();
            foreach (preg_split('/[,;|]+/', $region) as $label) { $label=strtolower(trim($label)); if (isset($aliases[$label])) { $codes[]=$aliases[$label]; } }
            return array_values(array_unique($codes));
        }

        public static function text($value, $limit = 200) {
            return is_scalar($value) ? substr(sanitize_text_field((string)$value), 0, $limit) : '';
        }
        public static function field_options($field) {
            if (($field['type'] ?? '') === 'file') {
                $types = $field['file_types'] ?? array('pdf','jpg','jpeg','png');
                if (is_string($types)) { $types = explode(',', $types); }
                if (!is_array($types)) { return new WP_Error('file_types', 'Choose valid file extensions.'); }
                $types = array_values(array_unique(array_map(function($value){return is_scalar($value)?strtolower(ltrim(trim((string)$value),'.')):'';},$types)));
                $size = $field['max_size'] ?? 5;
                if (!$types || array_diff($types,array('pdf','jpg','jpeg','png','webp','gif','txt')) || !is_numeric($size) || !is_finite((float)$size) || (float)$size < .1 || (float)$size > 10) { return new WP_Error('file_options','Choose PDF, JPG, PNG, WebP, GIF or TXT files and a size between 0.1 and 10 MB.'); }
                return array('file_types'=>$types,'max_size'=>(float)$size);
            }
            if (($field['type'] ?? '') === 'button') {
                $raw = is_scalar($field['url'] ?? '') ? trim((string)($field['url'] ?? '')) : '';
                $url = esc_url_raw($raw,array('http','https'));
                if ($raw !== '' && ($url === '' || wp_parse_url($url,PHP_URL_USER) || wp_parse_url($url,PHP_URL_PASS))) { return new WP_Error('button_url','Enter a valid button link.'); }
                return array('url'=>$url,'new_tab'=>!empty($field['new_tab']),'background'=>sanitize_hex_color($field['background']??'')?:'#000000','color'=>sanitize_hex_color($field['color']??'')?:'#ffffff',
                    'button_width'=>min(($field['button_width_unit']??'px')==='percent'?100:1200,absint($field['button_width']??0)),
                    'button_width_unit'=>in_array($field['button_width_unit']??'',array('percent','px'),true)?$field['button_width_unit']:(empty($field['button_width'])?'percent':'px'),
                    'button_height'=>min(300,max(24,absint($field['button_height']??44))),
                    'radius'=>min(200,absint($field['radius']??2)),
                    'border_color'=>sanitize_hex_color($field['border_color']??'')?:'#000000',
                    'border_width'=>min(12,absint($field['border_width']??0)),
                    'font_size'=>min(48,max(10,absint($field['font_size']??14))),
                    'font_weight'=>in_array((int)($field['font_weight']??500),array(400,500,600,700,800),true)?(int)$field['font_weight']:500);
            }
            if (($field['type'] ?? '') === 'woocommerce') {
                return array('products'=>array(),'multiple_products'=>!empty($field['multiple_products']),'show_images'=>!isset($field['show_images'])||!empty($field['show_images']),'show_prices'=>!isset($field['show_prices'])||!empty($field['show_prices']),'allow_quantity'=>!empty($field['allow_quantity']));
            }
            return array();
        }
        public static function normalize($catalog) {
            if (!is_array($catalog) || ($catalog['schema'] ?? null) !== self::VERSION || !isset($catalog['forms'], $catalog['methods']) || !is_array($catalog['forms']) || !is_array($catalog['methods']) || count($catalog['forms']) > 300 || count($catalog['methods']) > 300) {
                return new WP_Error('invalid_catalog', 'The catalog must use schema 1 and contain forms and methods arrays (up to 300 each).');
            }
            $clean = array('schema'=>self::VERSION, 'forms'=>array(), 'methods'=>array());
            foreach (array('forms','methods') as $kind) {
                $seen = array();
                foreach ($catalog[$kind] as $entry) {
                    $item = self::entry($entry, $kind);
                    if (is_wp_error($item)) { return $item; }
                    if (isset($seen[$item['id']])) { return new WP_Error('duplicate_id', 'Every entry must have a unique stable ID within its catalog.'); }
                    $seen[$item['id']] = true;
                    $clean[$kind][] = $item;
                }
            }
            return $clean;
        }
        public static function entry($entry, $kind) {
            if (!is_array($entry) || !is_string($entry['id'] ?? null) || !preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/D', $entry['id']) || empty($entry['name']) || !is_scalar($entry['name'])) {
                return new WP_Error('invalid_entry', 'Provide a name and a stable ID using lowercase letters, numbers, hyphens, or underscores.');
            }
            $out = array('id'=>$entry['id'], 'name'=>self::text($entry['name'], 120));
            if (!$out['name']) { return new WP_Error('invalid_name', 'An entry name is required.'); }
            if ($kind === 'methods') {
                $type = $entry['type'] ?? '';
                if (!is_string($type) || !in_array($type, array('bank','mobile','crypto','p2p','automatic'), true) || ($type === 'automatic' && !in_array($entry['id'],array('stripe','paystack'),true))) {
                    return new WP_Error('invalid_method', 'Choose a manual payment type. Stripe and Paystack are the supported automatic integrations.');
                }
                $out['type'] = $type;
                $countries = self::country_codes($entry);
                if (is_wp_error($countries)) { return $countries; }
                $out['countries'] = $countries;
                $labels = self::country_options();
                $out['region'] = array_key_exists('countries',$entry) ? ($countries ? implode(', ',array_intersect_key($labels,array_flip($countries))) : 'Worldwide') : self::text($entry['region'] ?? '', 180);
                $out['currency'] = strtoupper(self::text($entry['currency'] ?? '', 8));
                if ($out['currency'] && !preg_match('/^[A-Z0-9]{3,8}$/D', $out['currency'])) { return new WP_Error('invalid_currency', 'Enter a valid currency code.'); }
                $out['logo_url'] = is_string($entry['logo_url'] ?? null) ? esc_url_raw($entry['logo_url'], array('https','http')) : '';
                $out['instructions'] = is_string($entry['instructions'] ?? null) ? wp_kses_post(substr($entry['instructions'], 0, 5000)) : '';
                return $out;
            }
            $out['description'] = self::text($entry['description'] ?? '', 400);
            $out['category'] = sanitize_key(self::text($entry['category'] ?? 'general', 60)) ?: 'general';
            $out['category_label'] = self::text($entry['category_label'] ?? ucfirst($out['category']), 100);
            if (isset($entry['legacy_index']) && is_numeric($entry['legacy_index']) && (int)$entry['legacy_index'] >= 0 && (int)$entry['legacy_index'] < 25) { $out['legacy_index'] = (int)$entry['legacy_index']; }
            $defaults = $entry['defaults'] ?? array();
            if (!is_array($defaults)) { return new WP_Error('invalid_defaults', 'Form defaults must be an object.'); }
            $out['defaults'] = array('submit_text'=>self::text($defaults['submit_text'] ?? 'Make payment', 100));
            if (isset($defaults['amount'])) {
                if (!is_scalar($defaults['amount']) || !is_numeric($defaults['amount']) || !is_finite((float)$defaults['amount']) || (float)$defaults['amount'] < 0 || (float)$defaults['amount'] > 99999999.99) { return new WP_Error('invalid_amount', 'The amount must be between 0 and 99,999,999.99.'); }
                $out['defaults']['amount'] = (float)$defaults['amount'];
            }
            if (!empty($defaults['currency'])) {
                $currency = strtoupper(self::text($defaults['currency'], 8));
                if (!preg_match('/^[A-Z]{3}$/D', $currency)) { return new WP_Error('invalid_currency', 'Use a three-letter form currency code.'); }
                $out['defaults']['currency'] = $currency;
            }
            if ((array_key_exists('builder_fields', $entry) && !is_array($entry['builder_fields'])) || count($entry['builder_fields'] ?? array()) > 60) { return new WP_Error('invalid_fields', 'Use up to 60 form fields.'); }
            $out['builder_fields'] = array(); $seen = array();
            foreach ($entry['builder_fields'] ?? array() as $field) {
                if (!is_array($field)) { return new WP_Error('invalid_field', 'Each field must be an object.'); }
                $id = sanitize_key(self::text($field['id'] ?? '', 80));
                $type = self::text($field['type'] ?? 'text', 20);
                if (!$id || isset($seen[$id]) || !in_array($type, array('text','email','tel','number','textarea','select','radio','checkbox','date','country','address','html','spacer','file','button','woocommerce'), true)) { return new WP_Error('invalid_field', 'Fields need unique IDs and supported field types.'); }
                $seen[$id] = true;
                $core=array('first_name'=>'text','last_name'=>'text','email'=>'email','amount'=>'number');
                if(isset($core[$id])){$type=$core[$id];$field['required']=true;}
                $choices = $field['choices'] ?? array();
                if (!is_array($choices) || count($choices) > 100) { return new WP_Error('invalid_choices', 'Use up to 100 choices per field.'); }
                $out['builder_fields'][] = array('id'=>$id, 'type'=>$type, 'label'=>self::text($field['label'] ?? '', 200), 'placeholder'=>self::text($field['placeholder'] ?? '', 200), 'help'=>self::text($field['help'] ?? '', 400), 'required'=>!empty($field['required']), 'width'=>($field['width'] ?? '') === 'half' ? 'half' : 'full', 'choices'=>array_values(array_map(array(__CLASS__,'text'), $choices)), 'html'=>is_string($field['html'] ?? null) ? wp_kses_post(substr($field['html'], 0, 5000)) : '',
                 'spacer_height'=>min(500,max(4,absint($field['spacer_height']??24))),
                 'spacer_style'=>in_array($field['spacer_style']??'none',array('none','solid','dashed','dotted'),true)?($field['spacer_style']??'none'):'none',
                 'spacer_color'=>sanitize_hex_color($field['spacer_color']??'')?:'#dcdcde',
                 'spacer_margin_top'=>min(200,absint($field['spacer_margin_top']??0)),
                 'spacer_margin_bottom'=>min(200,absint($field['spacer_margin_bottom']??0)));
                $options = self::field_options(array_merge($field,array('type'=>$type)));
                if (is_wp_error($options)) { return $options; }
                $out['builder_fields'][count($out['builder_fields'])-1] = array_merge(end($out['builder_fields']),$options);
            }
            if (count(array_filter($out['builder_fields'],function($field){return $field['type']==='file';}))>5) { return new WP_Error('file_limit','Use up to five file upload fields per form.'); }
            if (isset($entry['button']) && is_array($entry['button'])) {
                $out['button']=array('background'=>sanitize_hex_color($entry['button']['background']??'')?:'#000000','color'=>sanitize_hex_color($entry['button']['color']??'')?:'#ffffff','radius'=>min(200,absint($entry['button']['radius']??2)),'full_width'=>!empty($entry['button']['full_width']),
                 'width'=>min(($entry['button']['width_unit']??'px')==='percent'?100:1200,absint($entry['button']['width']??0)),
                 'width_unit'=>in_array($entry['button']['width_unit']??'',array('percent','px'),true)?$entry['button']['width_unit']:(empty($entry['button']['width'])?'percent':'px'),
                 'height'=>min(300,max(24,absint($entry['button']['height']??44))),
                 'border_color'=>sanitize_hex_color($entry['button']['border_color']??'')?:'#000000',
                 'border_width'=>min(12,absint($entry['button']['border_width']??0)),
                 'font_size'=>min(48,max(10,absint($entry['button']['font_size']??14))),
                 'font_weight'=>in_array((int)($entry['button']['font_weight']??500),array(400,500,600,700,800),true)?(int)$entry['button']['font_weight']:500);
            }
            return $out;
        }
    }
}
