<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
function digages_direct_orders_page_callback() {
    
$digages_page_title = "Direct Payments";
    include_once(plugin_dir_path(__FILE__) . 'header.php');
    include_once(plugin_dir_path(__FILE__) . 'report.php');
?>
<?php
include_once(plugin_dir_path(__FILE__) . 'bulkaction.php'); //this line sends bulk marked orders    
include_once(plugin_dir_path(__FILE__) . 'sqlcall.php'); //this line adds all the sql/database function
include_once(plugin_dir_path(__FILE__) . 'desktopview.php'); //this line displays the desktop orders
include_once(plugin_dir_path(__FILE__) . 'mobileview.php'); //this line displays the desktop orders
include_once(plugin_dir_path(__FILE__) . 'orderpopup.php'); //this line displays the order popup modal view

echo '</form>';


//include_once(plugin_dir_path(__FILE__) . 'autocancel.php'); //this line displays the order popup modal view

include_once(plugin_dir_path(__FILE__) . 'autotest.php'); //this line displays the order popup modal view

}
?>