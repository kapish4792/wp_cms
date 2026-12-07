<?php
/**
 * Plugin Name: DNA Headless CMS
 * Description: Self-contained headless CMS core: Custom Fields with location rules, built-in SEO, clean REST API (/wp-json/cms/v1/), API caching, and frontend redirect to WP Admin.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DNA_CMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'DNA_CMS_URL', plugin_dir_url( __FILE__ ) );
define( 'DNA_CMS_VERSION', '1.0.0' );

require_once DNA_CMS_PATH . 'includes/class-dna-seo.php';
require_once DNA_CMS_PATH . 'includes/class-dna-custom-fields.php';
require_once DNA_CMS_PATH . 'includes/class-dna-taxonomies.php';
require_once DNA_CMS_PATH . 'includes/class-dna-rest-api.php';

/**
 * Initialize modules.
 */
add_action(
	'plugins_loaded',
	function () {
		DNA_CMS_SEO::init();
		DNA_CMS_Custom_Fields::init();
		DNA_CMS_Taxonomies::init();
		DNA_CMS_REST_API::init();
	}
);

/**
 * Disable public WordPress frontend rendering and redirect to WP Admin
 * (or to HEADLESS_FRONTEND_URL if defined in wp-config.php).
 */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( defined( 'HEADLESS_FRONTEND_URL' ) && HEADLESS_FRONTEND_URL ) {
			wp_redirect( HEADLESS_FRONTEND_URL, 302 );
			exit;
		}

		wp_safe_redirect( admin_url(), 302 );
		exit;
	}
);

/**
 * Enqueue admin scripts and styles for Custom Fields builder & media pickers.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		if ( in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'dna-cms-admin', DNA_CMS_URL . 'assets/admin.css', array(), DNA_CMS_VERSION );
			wp_enqueue_script( 'dna-cms-admin', DNA_CMS_URL . 'assets/admin.js', array( 'jquery' ), DNA_CMS_VERSION, true );
		}
	}
);
