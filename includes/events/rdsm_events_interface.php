<?php


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface RDSMEventsInterface {
  public function register_hooks();
}
