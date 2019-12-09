<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class ZohoCampaign {

	public static function zcwc_form_sc($attr) {
	  if( isset( $attr['id'] ) ) {
	    $sc_id = $attr['id'] ; 
	    return self::zcwc_form_post($sc_id); 
		}
	}

	public static function zcwc_find_footer_tracking_codes() {
	   if(!is_admin()){
	   		echo "<script> 
					(function(){
						var zccmpurl = new URL(document.location.href);
						var cmp_id =  zccmpurl.search.split('zc_rid=')[1];
						if (cmp_id != undefined) {
							document.cookie = 'zc_rid=' + cmp_id + ';max-age=10800;path=/';
						}
					})();
				</script>";
	    }
    }

	public static function zcwc_plugin_activation()
	{
		ZohoCampaign_Admin::zcwc_create_mhforms_table();
		wp_schedule_event( time(), 'daily','zcwc_refresh_forms_event' );
	}

	public static function zcwc_plugin_deactivation()
	{
		wp_clear_scheduled_hook( 'zcwc_refresh_forms_event' );
	}

	public static function zcwc_form_post($id)
	{
		global $wpdb, $table_prefix;
	    $tblname = $table_prefix . 'zcwc_forms';
		$sql = "SELECT * FROM $tblname WHERE id = $id and status = 2";
		$zmh_form = $wpdb->get_row($sql,ARRAY_A);
		if($zmh_form){
			$response = wp_remote_get($zmh_form['url']);
			if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) != 200 || isset($response_body['error']) )
				return false;
			else if(strpos($response['body'], 'signupFormContainer') != false)
			{
				if($zmh_form['form_type'] == 'Long Form')
					return str_replace("absolute", "" , str_replace("fixed", "", $response['body']));
				else
					return $response['body'];
			}
			else return false; 
		}
	}

	public static function zcwc_get_product($product_id){
        if(function_exists('wc_get_product')){
            return wc_get_product($product_id);
        }else{
            return get_product($product_id);
        }
    }

	public static function zcwc_checkout_started()
	{
		global $woocommerce;
	  	$current_user = wp_get_current_user();
		if (is_user_logged_in())
		{
	    	$user_id = $current_user->ID;
	    	$items = $woocommerce->cart->get_cart();
	    	$product_arr = array();
	        foreach($items as $key ) { 
	        	$product = $key['data'];
	            array_push($product_arr,$product->get_id());
	        } 
	        $a = array('id' => $user_id, 'total_price' => $woocommerce->cart->total, 'checkout_url' => wc_get_checkout_url(), 'line_items' => $product_arr,'id' => $user_id,'currency' => get_woocommerce_currency());
			$zcwc_domname = 'com';
			$id="";
			$od="";
			if(get_option('zcwc_domname'))
			{
				$zcwc_domname = get_option('zcwc_domname');
			}
			if(get_option('zcwc_intergration_details')!=null)
			{
				$mh_Object = unserialize(get_option('zcwc_intergration_details'));
				if(isset($mh_Object['hook_digest']))
				{
				 	$id = $mh_Object['hook_digest'];
				}
				if(isset($mh_Object['org_digest']))
				{
				 	$od = $mh_Object['org_digest'];
				}		
			}
	        $zcwc_cart_action = 'cart.updated';
	        if(empty($product_arr))
	        {
	        	$zcwc_cart_action = 'cart.deleted';
	        }
	    	$headarray = array('Content-type' => 'application/json', 'x-wc-webhook-topic' => $zcwc_cart_action ,'x-wc-webhook-referer' => 'zoho campaign plugin');
	    	$query_string = http_build_query(['id' => $id, 'od' => $od]);
			$url= ZC4WP__CAMPAIGN_URL. $zcwc_domname . '/ua/ecommercecallback.zc?' . $query_string;
			$response = wp_remote_request( $url, array(
		    'method'      => 'POST',
		    'body'        => json_encode($a,true),
		    'headers'     => $headarray,
		    'data_format' => 'body',
		    ) );	
	    }
	}
	
	public static function zcwc_get_parsed_val($key,$value) {
		 $mh_Object = unserialize(get_option($key));
		 if(isset($mh_Object[$value]))
		 {
		 	return $mh_Object[$value];
		 }	
		 else return false;
	}
	public static function zcwc_custom_checkout_field($checkout) {
			if (is_user_logged_in() && get_option("zcwc_integration") != null && intval(get_option("zcwc_integration")) == 3) {
		    $current_user = wp_get_current_user();
		    $checked = self::zcwc_get_parsed_val('zcwc_optin_setting', 'check');
		    if ($checked == 'hidden') {
		      return;
		    }
		    $default_checked = $checked == 'checked';
		    $label = self::zcwc_get_parsed_val('zcwc_optin_setting', 'label');
	        $status = get_user_meta($current_user->ID, 'zcwc_newsletter_subscription', true);
	        if ((bool) $status) {
	            return;
	        }
	        else
	        {
	        	echo '<div id="zc-optin-field">';
				woocommerce_form_field( 'zc_optin_checkbox', array(
				'type'  => 'checkbox',
				'label' => __('&nbsp'.$label),
		        ), $default_checked);
		   		 echo '</div>';
	        }
 		}
	}
	public static function zcwc_track_order_event_action($order_id,$recurrence)
	{
		$logger = new WC_Logger();
        $logger->add('zcwc_track_order_event_action_logger_order_id', $order_id);
		$zcwc_domname = 'com';
		if(get_option('zcwc_domname'))
		{
			$zcwc_domname = get_option('zcwc_domname');
		}
	   	if($recurrence < 2 && isset($_COOKIE["zc_rid"]))
	   	{
	    	$query_string = http_build_query(['service' => 'WooCommerce', 'zc_rid' => $_COOKIE["zc_rid"] ,'order_id' => $order_id]);
			$url= ZC4WP__CAMPAIGN_URL. $zcwc_domname . '/ua/ecommercetracking.zc?' . $query_string;
			$logger->add('zcwc_track_order_event_action_url', $url);
			$response = wp_remote_request( $url, array(
		    'method'      => 'GET',
		    'timeout'     => 45,
		    'redirection' => 5,
		    'httpversion' => '1.0',
		    'blocking'    => true,
		    'body'		  => '',
		    ) );
		    $logger->add('zcwc_track_order_event_action_response', $response);
		    if( wp_remote_retrieve_response_code( $response ) != 200 && $recurrence < 1) {
		    	wp_schedule_single_event( time() + 720, 'zcwc_track_order_event_hook' , array($order_id,$recurrence + 1));
		    }
		}
	}
	public static function zcwc_order_placed($order_id)
	{
		if(isset($_COOKIE["zc_rid"])){
			wp_schedule_single_event( time() + 120, 'zcwc_track_order_event_hook' , array($order_id, 0));
		}
	}
}
?>