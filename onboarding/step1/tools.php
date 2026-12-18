<?php defined('ABSPATH') || exit; ?>
<div class="digages-onboard-main-container" data-woodp-step="tools">
<div class="digages-onboard-progress2"></div>
<div class="digages-onboard-container-topme"><div class="digages-onboard-logo-part-container"><img class="digages-onboard-logo-top" src="<?php echo esc_url(plugins_url('../../assets/presentation/brand.svg',__FILE__)); ?>" alt=""><div class="digages-onboard-logo-part">Direct Payments</div></div></div>
<div class="digages-onboard-mainnewconta">
<?php Digages_Admin_Companion_V1::render_tools('direct-payments-for-woocommerce',add_query_arg(array('page'=>'digages-woodp-onboarding','digages_step'=>'success'),admin_url('admin.php')),add_query_arg(array('page'=>'digages-woodp-onboarding','digages_step'=>'methods'),admin_url('admin.php'))); ?>
</div></div>
