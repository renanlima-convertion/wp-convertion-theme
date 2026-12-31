<?php
/** Bootstrap do tema. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'CONVERTION_BASE_VERSION', '1.0.1' );
define( 'CONVERTION_BASE_DIR', get_template_directory() );
define( 'CONVERTION_BASE_URI', get_template_directory_uri() );

require_once CONVERTION_BASE_DIR . '/inc/setup.php';
require_once CONVERTION_BASE_DIR . '/inc/assets.php';
require_once CONVERTION_BASE_DIR . '/inc/integration.php';
require_once CONVERTION_BASE_DIR . '/inc/contract.php';
require_once CONVERTION_BASE_DIR . '/inc/updates.php';
