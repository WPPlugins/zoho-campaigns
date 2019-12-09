<?php 	
	$zmhub_domname = 'com';
	if(get_option('zmhub_domname'))
	{
		$zmhub_domname = get_option('zmhub_domname');
	}
?>
var cmpid;
var c_value = document.cookie;
var c_start = c_value.indexOf(' zc_rid=');
if (c_start == -1) {
	c_start = c_value.indexOf('zc_rid=');
}
if (c_start == -1) {
	cmpid = null;
}
else {
	c_start = c_value.indexOf('=', c_start) + 1;
	var c_end = c_value.indexOf(';', c_start);
	if (c_end == -1) {
		c_end = c_value.length;
	}
	cmpid = unescape(c_value.substring(c_start,c_end));
}
var xhr = new XMLHttpRequest();
xhr.open('GET', 'https://campaigns.zoho.'<?php echo $zmhub_domname;?>'/ua/ecommercetracking.zc?service=Woocommerce&zc_rid='+cmpid+'&order_id='+Shopify.checkout.order_id);
xhr.send();
})(); 
(function(){
var zccmpurl = new URL(document.location.href);
var cmp_id =  zccmpurl.search.split('zc_rid=')[1];
if (cmp_id != undefined) {
	document.cookie = 'zc_rid=' + cmp_id + ';max-age=10800;path=/';
}
})();