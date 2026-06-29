<?php


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$setup = new RDCustomPostType('rdgf');
$setup->acronym = 'GF';
$setup->name = 'Gravity Forms';
$setup->plugin_path = 'gravityforms/gravityforms.php';
$setup->init();
