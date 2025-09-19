
 <?php // phpcs:disable ?>
<?php
    
$oopsimage_urlz = plugins_url('../assets/img/oops.svg', __FILE__); 
      $nocurrenyinstructions = get_option('digages_popup_messages_method', 'Oops! This payment method doesn’t support the selected currency. Please change payment method or currency');
    
    $exchange_rate = digages_get_currency_exchange_rate($selected_currency, $currency_rates);
    $decimals = digages_get_currency_decimals($selected_currency, $currency_rates);

    $nocurrenyinstructionshtml = '
    <div class="digages-woodp-no-currency-textw">
    <div><span class=""><img src="'. ($oopsimage_urlz) .'" /></span></div>
    <div>' . ($nocurrenyinstructions) . '</div>
    </div>'    
    ;
     
    ?>
    
<?php // phpcs:enable ?> 
