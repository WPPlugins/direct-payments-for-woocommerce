<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
?> 
<div class="digages-container digages-body-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

<div class="container text-start">
<div class="rowt rowt-colts-2 rowt-colts-sm-2 rowt-colts-md-2">

<div class="colt rrwtp">
<label for="bank_name"><?php esc_html_e( 'Bank Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
<input type="text" id="bank_name" name="bank_name" class="form-control regular-text">
</div>

<div class="colt rrwtp">
<label for="account_name"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
<input type="text" id="account_name" name="account_name" class="form-control regular-text">
</div>

<div class="colt rrwtp">
<label for="account_number"><?php esc_html_e( 'Account Number', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
<input type="text" id="account_number" name="account_number" class="form-control regular-text">
</div>

<div class="colt">
<label for="sort_code"><?php esc_html_e( 'Sort Code', 'direct-payments-for-woocommerce' ); ?></label>
<input type="text" id="sort_code" name="sort_code" class="form-control regular-text">
</div>

<div class="colt">    
<label for="iban">IBAN</label>
<input type="text" id="iban" name="iban" class="form-control regular-text">
</div>

<div class="colt">
<label for="bic_swift"><?php esc_html_e( 'BIC/Swift', 'direct-payments-for-woocommerce' ); ?></label>
<input type="text" id="bic_swift" name="bic_swift" class="form-control regular-text">
</div>

</div>
</div>

<!-- Routing Number -->
<div class="container text-start">
<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">

<div class="colt">
<label for="routing_number"><?php esc_html_e( 'Routing Number', 'direct-payments-for-woocommerce' ); ?></label>
<input type="text" id="routing_number" name="routing_number" class="form-control regular-text">
</div>

</div>
</div>
<!-- Routing Number -->


</div>
</div>

<div class="tumafontbtm"></div>
<div class="digages-container digages-btm-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

<div class="modal-footer">
<button type="button" class="trddbtn22" id="save_bank_account_button"><?php esc_html_e( 'Save changes', 'direct-payments-for-woocommerce' ); ?></button>
<div class="tumazz_closse d-sm-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>"><?php esc_html_e( 'Close', 'direct-payments-for-woocommerce' ); ?></div>
</div>
 
</div>
</div>
 
