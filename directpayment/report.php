<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly
// phpcs:disable
include_once(plugin_dir_path(__FILE__) . 'reportholder.php');   
$setupimg = plugins_url('../assets/img/setupblue.svg', __FILE__);
$currency = get_woocommerce_currency();
$currencysign = digages_woodp_get_currency_symbol($currency); // Call a function to return the sign
//echo $currencysign;
// phpcs:enable
?> 
<div class="tumaz-direct-container">
<div class="wrap"> 

<div class="container-fluid text-start digage_reportbg">
<div class="rowt">

<!-- report top select part-->
<div class="colt-12 colt-sm-12 colts-md-12 colts-lg-12 digage_head_reportbg"> 
<div class="rowt revenue-report-filters">
<!-- Report select -->
<div class="colt-7 colt-sm-7 colts-md-7 colts-lg-7">
<div class="rowt"> 

<div class="colt-2t colt-sm-2t colts-md-2t colts-lg-2t digages-settings-overviewtext">
<?php esc_html_e( 'Overview', 'direct-payments-for-woocommerce' ); ?>

</div>

<div class="colt-5 colt-sm-5 colts-md-5 colts-lg-5">
 <span class="digages_record_date_selectbg">
 <select name="time_range" id="time_range" class="digages_record_date_select"> 
        <option value="today" selected><?php esc_html_e( 'Today', 'direct-payments-for-woocommerce' ); ?></option>
        <option value="yesterday"><?php esc_html_e( 'Yesterday', 'direct-payments-for-woocommerce' ); ?></option>
        <option value="last_7_days"><?php esc_html_e( 'Last 7 days', 'direct-payments-for-woocommerce' ); ?></option>
        <option value="this_month"><?php esc_html_e( 'This Month', 'direct-payments-for-woocommerce' ); ?></option>
        <option value="this_year"><?php esc_html_e( 'This Year', 'direct-payments-for-woocommerce' ); ?></option>
        <option value="all_time"><?php esc_html_e( 'All Time', 'direct-payments-for-woocommerce' ); ?></option> 
    </select>
</span>
</div>

</div>
</div>


<!-- Report select -->
<div class="colt-5 colt-sm-5 colts-md-5 colts-lg-5 text-end"> 
    <div class="digages-dashboard-setup-cont">
    
        <div class="digages-dashboard-setup-cont-setuptxt digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="addform" id="add-new-form">
         <?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?> 
        <img src="<?php echo wp_kses_post($setupimg); ?>" style="pointer-events: none;" />
        <?php
        // phpcs:enable 
        ?> Setup </div> 

        <div>
        <span class="digages_record_date_selectbg">
        <select name="currency" id="currency" class="digages_record_date_select">
                <option value="<?php echo wp_kses_post($currency); ?>" selected><?php echo wp_kses_post($currency. ' ('.$currencysign.')'); ?></option>
                <!-- Add more currencies as needed -->
            </select>
        </span>
        </div>
    </div>

</div>


</div>
</div>

<!-- report top select part-->


<!-- report details part-->
<div class="colt-12 colt-sm-12 colts-md-12 colts-lg-12 digage_head2_reportbg">
<div class="container text-center revenue-report-results">
<div class="rowt">
<!-- Report fetch -->
<div class="colt-12 colt-sm-4 colts-md-4 colts-lg-4">
    <div class="digages-report_fetchtxt"><i class="bi bi-check-circle-fill complticn"></i>  <?php esc_html_e( 'Confirmed Payments', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="digages-report_fetch"><?php echo wp_kses_post($currencysign); ?><span id="report-confirmed"><?php echo esc_html(number_format($confirmed_data['total_amount'], 2)); ?></span></div>
</div>


<!-- Report fetch -->
<div class="colt-12 colt-sm-4 colts-md-4 colts-lg-4">
    <div class="digages-report_fetchtxt"><span class="digages-report_fetchharsh">#</span> <?php esc_html_e( 'Total Orders', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="digages-report_fetch"><span id="report-records"><?php echo esc_html($total_records); ?></span></div>
</div>


<!-- Report fetch -->
<div class="colt-12 colt-sm-4 colts-md-4 colts-lg-4">
    <div class="digages-report_fetchtxt"><i class="bi bi-clock-fill pendingicn"></i> <?php esc_html_e( 'Pending Confirmation', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="digages-report_fetch"><?php echo wp_kses_post($currencysign); ?><span id="report-pending"><?php echo esc_html(number_format($pending_data['total_amount'], 2)); ?></span></div>
</div>

 

</div>
</div>
</div>


</div>
</div>
</div>
</div>


<?php
include_once(plugin_dir_path(__FILE__) . 'pop.php'); 
?>
