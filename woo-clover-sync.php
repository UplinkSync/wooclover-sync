<?php
/**
 * Plugin Name: Woo-Clover Sync
 * Description: Sync WooCommerce products, inventory and orders with Clover POS.
 * Version: 0.1.0
 * Author: Doug Irwin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

// Define plugin constants.
define( 'WCS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCS_PLUGIN_FILE', __FILE__ );

// Include focused files. Prefer organized includes, fall back to legacy paths.
$inc_base = WCS_PLUGIN_DIR . 'includes/';

// Map of organized => legacy paths. If organized exists, load it; otherwise load legacy.
$map = array(
    $inc_base . 'setup/class-wcs-activator.php' => $inc_base . 'class-wcs-activator.php',
    // admin stays at includes/
    $inc_base . 'class-wcs-admin.php' => $inc_base . 'class-wcs-admin.php',
    $inc_base . 'api/class-wcs-rest.php' => $inc_base . 'class-wcs-rest.php',
    $inc_base . 'db/class-wcs-db.php' => $inc_base . 'class-wcs-db.php',
    $inc_base . 'api/class-wcs-client.php' => $inc_base . 'class-wcs-client.php',
    $inc_base . 'utils/class-wcs-crypto.php' => $inc_base . 'class-wcs-crypto.php',
    $inc_base . 'api/class-wcs-service.php' => $inc_base . 'class-wcs-service.php',
);

foreach ( $map as $preferred => $fallback ) {
    if ( file_exists( $preferred ) ) {
        require_once $preferred;
    } elseif ( file_exists( $fallback ) ) {
        require_once $fallback;
    }
}

/**
 * In Playground-style environments, the request origin can differ from siteurl.
 * Use relative admin-ajax/admin-post URLs to avoid CORS failures.
 */
if ( ! function_exists( 'wcs_is_cross_origin_admin_url' ) ) {
    function wcs_is_cross_origin_admin_url() {
        $req_host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        if ( $req_host === '' ) {
            return false;
        }

        $req_scheme = is_ssl() ? 'https' : 'http';
        $req_port = isset( $_SERVER['SERVER_PORT'] ) ? (string) $_SERVER['SERVER_PORT'] : '';

        $site_url = get_option( 'siteurl' );
        $site = wp_parse_url( $site_url );
        $site_host = isset( $site['host'] ) ? $site['host'] : '';
        $site_scheme = isset( $site['scheme'] ) ? $site['scheme'] : '';
        $site_port = isset( $site['port'] ) ? (string) $site['port'] : '';

        if ( $site_host === '' || $site_scheme === '' ) {
            return false;
        }

        if ( $site_port === '' ) {
            $site_port = $site_scheme === 'https' ? '443' : '80';
        }
        if ( $req_port === '' ) {
            $req_port = $req_scheme === 'https' ? '443' : '80';
        }

        return $site_host !== $req_host || $site_scheme !== $req_scheme || $site_port !== $req_port;
    }
}

if ( ! function_exists( 'wcs_filter_admin_url_relative_endpoints' ) ) {
    function wcs_filter_admin_url_relative_endpoints( $url, $path, $blog_id ) {
        if ( empty( $path ) ) {
            return $url;
        }

        $is_ajax = strpos( $path, 'admin-ajax.php' ) !== false;
        $is_post = strpos( $path, 'admin-post.php' ) !== false;

        if ( ! $is_ajax && ! $is_post ) {
            return $url;
        }

        if ( ! wcs_is_cross_origin_admin_url() ) {
            return $url;
        }

        return wp_make_link_relative( $url );
    }
}

add_filter( 'admin_url', 'wcs_filter_admin_url_relative_endpoints', 10, 3 );

register_activation_hook( __FILE__, array( 'WCS_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCS_Activator', 'deactivate' ) );

add_action( 'plugins_loaded', function() {
    if ( is_admin() ) {
        new WCS_Admin();
    }

    new WCS_REST();
} );
