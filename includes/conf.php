<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
echo '<input type="hidden" name="mh-ajax-nonce" id="mh-ajax-nonce" value="' . esc_attr( wp_create_nonce( 'mh-ajax-nonce' ) ) . '" />';

$zcwc_error_msg = get_option( 'zcwc_error_msg' );
$zcwc_display_error = '';
if ( ! empty( $zcwc_error_msg ) ) {
    if ( $zcwc_error_msg == 1 ) {
        $zcwc_display_error = 'No Accounts Found for this user in Zoho Campaigns. Kindly create an account in Zoho Campaigns and try again.';
    } else {
        $zcwc_display_error = $zcwc_error_msg;
    }
}

$zcwc_saved_domain = get_option( 'zcwc_domname', 'com' );
if ( ! in_array( $zcwc_saved_domain, ZohoCampaign_Admin::zcwc_get_allowed_domains(), true ) ) {
    $zcwc_saved_domain = 'com';
}
$zcwc_saved_client_id = ZohoCampaign_Admin::zcwc_decrypt_credential( get_option( 'zcwc_client_id', '' ) );
$zcwc_redirect_uri    = ZohoCampaign_Admin::zcwc_get_redirect_uri();
$zcwc_console_url     = ( $zcwc_saved_domain === 'ca' )
    ? 'https://api-console.zohocloud.ca/'
    : 'https://api-console.zoho.' . $zcwc_saved_domain . '/';
?>
<div class="zhmalertmsg redband" <?php echo empty( $zcwc_display_error ) ? 'style="display:none"' : ''; ?> onclick="closeBand()">
    <p><?php echo esc_html( $zcwc_display_error ); ?></p>
    <button type="button"><img src="<?php echo esc_url( plugins_url( '../assets/images/close.svg', __FILE__ ) ); ?>"></button>
</div>
<div class="zmhcontainer">
    <div class="zmhtextland zcwc-oauth-landing">
        <img src="<?php echo esc_url( plugins_url( '../assets/images/zc_campaigns_logo.svg', __FILE__ ) ); ?>" class="landlogo">
        <h1 class="landtit tc">Zoho Campaigns</h1>
        <p class="tc zcwc-oauth-intro">Connect WordPress with your Zoho Campaigns account, import your signup forms from Zoho Campaigns and embed them in your webpages. Make the best out of sophisticated automation for your WooCommerce store.</p>

        <div class="zcwc-oauth-card">
            <h2>Configure Zoho OAuth Credentials</h2>
            <p class="zcwc-oauth-help">
                Create a <strong>Server-based Application</strong> in the
                <a id="zcwc_api_console_link" href="<?php echo esc_url( $zcwc_console_url ); ?>" target="_blank" rel="noopener noreferrer">Zoho API Console</a>
                using the Authorized Redirect URI below, then enter your Client ID and Client Secret.
            </p>

            <div class="zcwc-oauth-field">
                <label for="zcwc_domain">Domain</label>
                <select id="zcwc_domain" name="zcwc_domain">
                    <option value="com" <?php selected( $zcwc_saved_domain, 'com' ); ?>>zoho.com (US)</option>
                    <option value="eu" <?php selected( $zcwc_saved_domain, 'eu' ); ?>>zoho.eu (EU)</option>
                    <option value="in" <?php selected( $zcwc_saved_domain, 'in' ); ?>>zoho.in (IN)</option>
                    <option value="com.au" <?php selected( $zcwc_saved_domain, 'com.au' ); ?>>zoho.com.au (AU)</option>
                    <option value="jp" <?php selected( $zcwc_saved_domain, 'jp' ); ?>>zoho.jp (JP)</option>
                    <option value="ca" <?php selected( $zcwc_saved_domain, 'ca' ); ?>>zohocloud.ca (CA)</option>
                </select>
            </div>

            <div class="zcwc-oauth-field">
                <label for="zcwc_redirect_uri">Authorized Redirect URI</label>
                <div class="zcwc-oauth-copy-row">
                    <input type="text" id="zcwc_redirect_uri" value="<?php echo esc_url( $zcwc_redirect_uri ); ?>" readonly="readonly" />
                    <button type="button" id="zcwc_copy_redirect_uri" class="zcwc-oauth-copy-btn">Copy</button>
                </div>
                <span id="zcwc_copy_msg" class="zcwc-oauth-copy-msg" style="display:none;">Copied to clipboard</span>
            </div>

            <div class="zcwc-oauth-field">
                <label for="zcwc_client_id">Client ID <span class="zcwc-required" aria-hidden="true">*</span></label>
                <input type="text" id="zcwc_client_id" name="zcwc_client_id" value="<?php echo esc_attr( $zcwc_saved_client_id ); ?>" placeholder="Enter your Zoho OAuth Client ID" autocomplete="off" required="required" aria-required="true" />
            </div>

            <div class="zcwc-oauth-field">
                <label for="zcwc_client_secret">Client Secret <span class="zcwc-required" aria-hidden="true">*</span></label>
                <input type="password" id="zcwc_client_secret" name="zcwc_client_secret" value="" placeholder="Enter your Zoho OAuth Client Secret" autocomplete="new-password" required="required" aria-required="true" />
            </div>

            <div class="zmhbtncont zcwc-oauth-actions">
                <button type="button" class="zmhbtn zmhpri zmhconnect" name="zh-submit" id="submit" value="Connect">Connect</button>
            </div>
        </div>
    </div>
</div>
