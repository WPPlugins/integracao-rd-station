<?php


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RDSMAssetsLoader {
  private static $src_url;

  public static function load_assets() {
    self::$src_url = RDSM_ASSETS_URL;

    add_action('admin_enqueue_scripts', array(get_class(), 'settings_page_style'));
    add_action('admin_enqueue_scripts', array(get_class(), 'settings_page_scripts'));
    add_action('admin_enqueue_scripts', array(get_class(), 'form_integrations_style'));
    add_action('admin_enqueue_scripts', array(get_class(), 'post_page_scripts'));
  }

  private static function get_version($file) {
    $file_path = plugin_dir_path(__FILE__) . 'assets' . $file;
    return file_exists($file_path) ? filemtime($file_path) : false;
  }

  private static function enqueue_ajax_helper($hook, $dependent_handles = array()) {
    wp_enqueue_script(
      'rdsm_ajax_helper',
      self::$src_url . '/js/rdsm_ajax.js',
      array('jquery'),
      self::get_version('/js/rdsm_ajax.js'),
      true
    );

    if ( class_exists( 'RDSMSecurityHelper', false ) ) {
      wp_localize_script(
        'rdsm_ajax_helper',
        'rdsmAdmin',
        RDSMSecurityHelper::get_admin_ajax_config()
      );
    }

    foreach ($dependent_handles as $handle) {
      wp_enqueue_script($handle);
    }
  }

  public static function form_integrations_style($hook) {
    $screen = get_current_screen();
    if ('post.php' != $hook && 'post-new.php' != $hook) return;

    wp_enqueue_style(
      'rd_admin_style',
      self::$src_url . '/styles/admin.css',
      array(),
      self::get_version('/styles/admin.css')
    );
  }

  public static function settings_page_scripts($hook) {
    global $rdsm_settings_page;
    if ($hook != $rdsm_settings_page) return;

    self::enqueue_ajax_helper($hook);

    $scripts = array(
      'rdsm_general_settings_script' => '/js/general_settings.js',
      'rdsm_tracking_code_script' => '/js/tracking_code.js',
      'rdsm_authorization_script' => '/js/authorization.js',
      'rdsm_woocommerce_fields_script' => '/js/woocommerce_fields.js',
      'rdsm_log_file_script' => '/js/log_file.js',
    );

    foreach ($scripts as $handle => $file) {
      wp_enqueue_script(
        $handle,
        self::$src_url . $file,
        array('jquery', 'rdsm_ajax_helper'),
        self::get_version($file),
        true
      );
    }
  }

  public static function settings_page_style($hook) {
    global $rdsm_settings_page;
    if ($hook != $rdsm_settings_page) return;

    wp_enqueue_style(
      'rdsm_settings_style',
      self::$src_url . '/styles/settings.css',
      array(),
      self::get_version('/styles/settings.css')
    );
  }

  public static function post_page_scripts($hook) {
    if ('post.php' != $hook && 'post-new.php' != $hook) return;

    wp_enqueue_script(
      'rdsm_ajax_helper',
      self::$src_url . '/js/rdsm_ajax.js',
      array('jquery'),
      self::get_version('/js/rdsm_ajax.js'),
      true
    );

    if ( class_exists( 'RDSMSecurityHelper', false ) ) {
      wp_localize_script(
        'rdsm_ajax_helper',
        'rdsmAdmin',
        RDSMSecurityHelper::get_admin_ajax_config()
      );
    }

    wp_enqueue_script(
      'rdsm_custom_fields_page_script',
      self::$src_url . '/js/custom_fields.js',
      array('jquery', 'rdsm_ajax_helper'),
      self::get_version('/js/custom_fields.js'),
      true
    );
  }
}
