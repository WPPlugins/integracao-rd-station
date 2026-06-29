<?php


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once(RDSM_SRC_DIR . '/events/rdsm_events_interface.php');
require_once(RDSM_SRC_DIR . '/helpers/rdsm_log_file_helper.php');

class RDSMLogFile implements RDSMEventsInterface {

  public function register_hooks() {
    add_action('wp_ajax_rdsm-log-file', array($this, 'load_log_file'));
    add_action('wp_ajax_rdsm-clear-log-file', array($this, 'clear_log_file'));
    add_action('wp_ajax_rdsm_get_log_by_filter', array($this, 'get_log_by_filter'));
  }

  public function load_log_file() {
    RDSMSecurityHelper::verify_admin_ajax( 'rdsm-log-file-nonce', 'rdsm_log_file_nonce' );

    wp_send_json(RDSMLogFileHelper::get_log_file());
  }

  public function clear_log_file() {
    RDSMSecurityHelper::verify_admin_ajax( 'rdsm-clear-log-file-nonce', 'rdsm_clear_log_file_nonce' );

    wp_send_json(RDSMLogFileHelper::clear_log_file());
  }

  public function get_log_by_filter() {
    RDSMSecurityHelper::verify_admin_ajax( 'rdsm-get-log-by-filter-nonce', 'rdsm_get_log_by_filter_nonce' );

    $filter = isset($_REQUEST['filter']) ? sanitize_text_field(wp_unslash($_REQUEST['filter'])) : 'all';
    $logs = RDSMLogFileHelper::get_filtered_logs($filter);

    wp_send_json_success(implode("\n", $logs));
  }
}
