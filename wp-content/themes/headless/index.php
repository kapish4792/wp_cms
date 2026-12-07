<?php
/**
 * Minimal headless stub template.
 * Redirects any direct frontend hit to WP Admin.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_safe_redirect( admin_url(), 302 );
exit;
