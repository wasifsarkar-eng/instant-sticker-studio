<?php
/**
 * Plugin Name: Instant Sticker Studio
 * Description: WooCommerce sticker configurator shortcode with upload, dynamic pricing, and cart/order metadata support.
 * Version: 1.0.8
 * Author: Muhammad Wasif
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: instant-sticker-studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ISS_VERSION', '1.0.8' );
define( 'ISS_PLUGIN_FILE', __FILE__ );
define( 'ISS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ISS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once ISS_PLUGIN_DIR . 'includes/class-iss-upload.php';
require_once ISS_PLUGIN_DIR . 'includes/class-iss-cart.php';
require_once ISS_PLUGIN_DIR . 'includes/class-iss-shortcode.php';
require_once ISS_PLUGIN_DIR . 'includes/class-iss-settings.php';

function iss_activate() {
	ISS_Settings::maybe_seed_defaults();
}

register_activation_hook( __FILE__, 'iss_activate' );

function iss_bootstrap() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	ISS_Settings::init();
	ISS_Upload::init();
	ISS_Cart::init();
	ISS_Shortcode::init();
}

add_action( 'plugins_loaded', 'iss_bootstrap' );
