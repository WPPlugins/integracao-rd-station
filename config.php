<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'RDSM_PLUGIN_DIR' ) ) {
	define( 'RDSM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

define( 'RDSM_ASSETS_URL', plugin_dir_url( __FILE__ ) . 'assets' );
define( 'RDSM_SRC_DIR', RDSM_PLUGIN_DIR . 'includes' );

// URIs
define( 'RDSM_LEGACY_API_URL', 'https://app.rdstation.com.br/api/1.3' );
define( 'RDSM_API_URL', 'https://api.rd.services' );
define( 'RDSM_REFRESH_TOKEN_URL', 'https://wp.rd.services/prod/oauth/refresh' );

// Endpoints
define( 'RDSM_CONVERSIONS', '/conversions' );
define( 'RDSM_EVENTS', '/platform/events' );
define( 'RDSM_CONTACTS', '/platform/contacts/' );
define( 'RDSM_TRACKING_CODE', '/marketing/tracking_code' );
define( 'RDSM_CONTACTS_FIELDS', '/platform/contacts/fields' );

// Caminho padrão; resolução de fallback e proteção rodam em plugins_loaded.
if ( ! defined( 'RDSM_LOG_FILE_PATH' ) ) {
	$default_path = WP_CONTENT_DIR . '/rdstation_logs';

	if ( ! is_dir( $default_path ) ) {
		wp_mkdir_p( $default_path );
	}

	define( 'RDSM_LOG_FILE_PATH', $default_path );
}

define( 'RDSM_LOG_FILE_LIMIT', 20000 );
