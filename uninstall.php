<?php
/**
 * Zoho Campaigns Uninstall
 *
 * Uninstalling Zoho Campaigns deletes user data, settings, tables, and options.
 *
 * @package Zoho Campaigns\Uninstaller
 * @version 2.1.9
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once dirname( __FILE__ ) . '/includes/class.zcwc.php';

function zcwc_dummy_get_parsed_val($key,$value) {
		if ( ! current_user_can( 'manage_options' ) ) {
			die();
		}
		return zcwc_read_option_value( $key, $value );
	}

if ( ! defined( 'ZC4WP__ACCOUNTS_URL' ) ) {
	define( 'ZC4WP__ACCOUNTS_URL', 'https://accounts.zoho.' );
}
if ( ! defined( 'ZC4WP__ACCOUNTS_URL_CA' ) ) {
	define( 'ZC4WP__ACCOUNTS_URL_CA', 'https://accounts.zohocloud.' );
}
if ( ! defined( 'ZC4WP__CAMPAIGN_URL' ) ) {
	define( 'ZC4WP__CAMPAIGN_URL', 'https://campaigns.zoho.' );
}
if ( ! defined( 'ZC4WP__CAMPAIGN_URL_CA' ) ) {
	define( 'ZC4WP__CAMPAIGN_URL_CA', 'https://campaigns.zohocloud.' );
}
if ( ! class_exists( 'ZohoCampaign_Admin' ) ) {
	require_once dirname( __FILE__ ) . '/includes/admin/class.zcwc-admin.php';
}
$zcwc_access_token = zcwc_dummy_get_parsed_val( 'zcwc_token_details', 'access_token' );
if ( class_exists( 'ZohoCampaign_Admin' ) && current_user_can( 'manage_options' ) ) {
	$fresh_token = ZohoCampaign_Admin::zcwc_get_access_token();
	if ( ! empty( $fresh_token ) ) {
		$zcwc_access_token = $fresh_token;
	}
}

global $wpdb, $wp_version;
$headarray = array('Authorization' => 'Zoho-oauthtoken '. $zcwc_access_token );
$query_string = http_build_query(['integrationIdDigest' => zcwc_dummy_get_parsed_val('zcwc_intergration_details','integration_digest')]);
$zcwc_domname = 'com';
if(get_option('zcwc_domname'))
{
	$zcwc_domname = get_option('zcwc_domname');
}
$campaign_url = ZC4WP__CAMPAIGN_URL;
if($zcwc_domname=='ca')	{
		$campaign_url = ZC4WP__CAMPAIGN_URL_CA;
}
$url= $campaign_url . $zcwc_domname . '/api/v2/woocommerce/deny?' . $query_string;
			$response = wp_remote_request( $url, array(
		    'method'      => 'POST',
		    'headers'     => $headarray
		    ) );

// Revoke Zoho OAuth refresh token on uninstall.
$zcwc_refresh_token = zcwc_dummy_get_parsed_val( 'zcwc_token_details', 'refresh_token' );
if ( ! empty( $zcwc_refresh_token ) ) {
	$accounts_url = defined( 'ZC4WP__ACCOUNTS_URL' ) ? ZC4WP__ACCOUNTS_URL : 'https://accounts.zoho.';
	if ( $zcwc_domname === 'ca' ) {
		$accounts_url = defined( 'ZC4WP__ACCOUNTS_URL_CA' ) ? ZC4WP__ACCOUNTS_URL_CA : 'https://accounts.zohocloud.';
	}
	$revoke_url = esc_url_raw( $accounts_url . $zcwc_domname . '/oauth/v2/token/revoke' );
	wp_remote_post( $revoke_url, array(
		'method'      => 'POST',
		'timeout'     => 15,
		'redirection' => 5,
		'httpversion' => '1.0',
		'blocking'    => true,
		'body'        => array( 'token' => $zcwc_refresh_token ),
	) );
}

delete_option('zcwc_store_stats');
delete_option('zcwc_integration');
delete_option('zcwc_intergration_details');
delete_option('zcwc_error_msg');
delete_option('zcwc_optin_setting');

//Remove Meta values
$wp_user_query = new WP_User_Query(array('role' => 'Customer'));
$users = $wp_user_query->get_results();
if (!empty($users)) {
    foreach ($users as $user)
    {
      delete_user_meta( $user->id, 'zcwc_newsletter_subscription', true );
    }
}
// Remove tables
global $wpdb;
$table_name = $wpdb->prefix . 'zcwc_forms';
$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS {$table_name}"));
// Remove options
delete_option('zcwc_script');
delete_option('zcwc_script_setting');
delete_option('zcwc_connect_time');
delete_option('zcwc_user_email');
delete_option('zcwc_rated');
delete_option('zcwc_domname');
delete_option('zcwc_user');
delete_option('zcwc_token_details');
delete_option('zcwc_auth_type');
delete_option('zcwc_client_id');
delete_option('zcwc_client_secret');
?>
