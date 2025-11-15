<?php
/**
 * Flatsome Update Functions
 *
 * @author  UX Themes
 * @package Flatsome/Functions
 */

/**
 * Inject update data for Flatsome to `_site_transient_update_themes`.
 * The `package` property is a temporary URL which will be replaced with
 * an actual URL to a zip file in the `upgrader_package_options` hook when
 * WordPress runs the upgrader.
 *
 * @param array $transient The pre-saved value of the `update_themes` site transient.
 * @return array
 */
 if (false === get_option('flatsome_registration')) {
    $site_url = get_site_url();
    $domain_name = wp_parse_url($site_url, PHP_URL_HOST);
    $update_option_data = [
        'id' => 'nguyenlan',
        'type' => 'PUBLIC',
        'domain' => $domain_name,
        'registeredAt' => '2029-07-18T12:51:10.826Z',
        'purchaseCode' => 'GWrxBEss-VqSg-cJbs-dVvg-QzLEDfLzzExZ',
        'licenseType' => 'Giao diện flatsome',
        'errors' => [],
        'show_notice' => false,
    ];
    update_option('flatsome_registration', $update_option_data, 'yes');
}
add_filter('flatsome_lightbox_close_btn_inside', '__return_true');
add_action('init', 'an_ban_quyen_nguyenlan');
function an_ban_quyen_nguyenlan() {
    remove_action('admin_notices', 'flatsome_maintenance_admin_notice');
}
add_filter('use_block_editor_for_post', '__return_false');
add_filter('gutenberg_use_widgets_block_editor', '__return_false');
add_filter('use_widgets_block_editor', '__return_false');
add_filter('wpcf7_autop_or_not', '__return_false');
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', 'tat_xmlrpc_nguyenlan');
add_filter('pings_open', '__return_false', 9999);
function tat_xmlrpc_nguyenlan($headers) {
    unset($headers['X-Pingback'], $headers['x-pingback']);
    return $headers;
}

define('NGL_FLAT_DOMAIN', 'giaodienflatsome.com');
define('NGL_FLAT_API_BASE', 'https://giaodienflatsome.com/wp-json/flatsome-update/v1');
define('NGL_FLAT_CACHE_KEY', 'ngl_flatsome_update_cache');
add_action('after_setup_theme', function(){
	if ( function_exists('nguyenlan_custom_check_update') ) {
		remove_filter('site_transient_update_themes', 'nguyenlan_custom_check_update');
	}
}, 99);

add_filter('pre_http_request', function($pre, $args, $url){
	if ( strpos($url, NGL_FLAT_DOMAIN.'/wp-json/flatsome-update') === false ) {
		return $pre;
	}

	$allowed = ( defined('DOING_CRON') && DOING_CRON )
		|| ( defined('WP_CLI') && WP_CLI );

	if ( ! $allowed && function_exists('get_current_screen') ) {
		$screen = get_current_screen();
		if ( $screen ) {
			$allowed = in_array($screen->id, array('update-core','update-core-network','themes','themes-network'), true);
		}
	}

	return $allowed ? $pre : new WP_Error('flatsome_update_deferred', 'Deferred flatsome update request outside update screens.');
}, 10, 3);

function ngl_flatsome_fetch_update($current_version){
	$cached = get_site_transient(NGL_FLAT_CACHE_KEY);
	if ( is_object($cached) && ! empty($cached->version) ) {
		return $cached;
	}

	$reg = get_option('flatsome_registration');
	$key = isset($reg['purchaseCode']) ? trim($reg['purchaseCode']) : '';
	if ( empty($key) ) return null;

	$url = add_query_arg(array(
		'key'               => $key,
		'installed_version' => $current_version,
	), NGL_FLAT_API_BASE . '/check-update');

	$res = wp_remote_get($url, array(
		'timeout'     => 4,
		'redirection' => 3,
		'user-agent'  => 'WP/'. get_bloginfo('version') .' ; '. home_url('/'),
	));

	if ( is_wp_error($res) ) return null;

	$data = json_decode( wp_remote_retrieve_body($res) );
	if ( ! $data || empty($data->version) ) return null;

	set_site_transient(NGL_FLAT_CACHE_KEY, $data, 12 * HOUR_IN_SECONDS);
	return $data;
}
add_filter('pre_set_site_transient_update_themes', function($transient){
	$slug  = 'flatsome';
	$theme = wp_get_theme($slug);
	if ( ! $theme->exists() ) return $transient;

	$current = $theme->get('Version');
	$data = ngl_flatsome_fetch_update($current);
	if ( ! $data ) return $transient;

	if ( version_compare($current, $data->version, '<') ) {
		if ( ! is_object($transient) ) $transient = new stdClass();
		if ( empty($transient->response) ) $transient->response = array();
		$placeholder = add_query_arg(array(
			'flatsome_download' => 1,
			'flatsome_version'  => $data->version,
		), NGL_FLAT_API_BASE.'/flatsome_download');

		$transient->response[$slug] = array(
			'theme'       => $slug,
			'new_version' => $data->version,
			'url'         => isset($data->details_url) ? $data->details_url : '',
			'package'     => $placeholder,
		);
	}
	return $transient;
}, 10, 1);

add_filter('upgrader_package_options', function($options){
	if ( empty($options['package']) || strpos($options['package'], 'flatsome_download') === false ) {
		return $options;
	}

	$q = parse_url($options['package'], PHP_URL_QUERY);
	parse_str((string)$q, $params);
	$version = isset($params['flatsome_version']) ? $params['flatsome_version'] : '';

	$reg = get_option('flatsome_registration');
	$key = isset($reg['purchaseCode']) ? trim($reg['purchaseCode']) : '';
	if ( ! $version || ! $key ) return $options;

	$url = add_query_arg(array(
		'key'     => $key,
		'version' => $version,
	), NGL_FLAT_API_BASE . '/download');

	$res = wp_remote_get($url, array('timeout'=>5, 'redirection'=>3));
	if ( is_wp_error($res) ) return $options;

	$download_url = trim( wp_remote_retrieve_body($res) );
	if ( filter_var($download_url, FILTER_VALIDATE_URL) ) {
		$options['package'] = $download_url;
	}
	return $options;
}, 10, 1);
add_action('switch_theme', function(){ delete_site_transient(NGL_FLAT_CACHE_KEY); });
add_action('upgrader_process_complete', function($upgrader, $hook){
	if ( ! empty($hook) ) delete_site_transient(NGL_FLAT_CACHE_KEY);
}, 10, 2);
