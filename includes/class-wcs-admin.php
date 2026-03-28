<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_Admin {
    private $options_key = 'wcs_settings';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_wcs_test_credentials', array( $this, 'handle_test_credentials' ) );
    }

    public function add_admin_menu() {
        // Top-level menu points to Overview by default
        add_menu_page(
            'Woo-Clover Sync',
            'Clover Sync',
            'manage_options',
            'wcs-overview',
            array( $this, 'overview_page' ),
            'dashicons-update'
        );

        // Submenu pages
        add_submenu_page( 'wcs-overview', 'Overview', 'Overview', 'manage_options', 'wcs-overview', array( $this, 'overview_page' ) );
        add_submenu_page( 'wcs-overview', 'Pending Online Orders', 'Pending online orders', 'manage_options', 'wcs-pending-orders', array( $this, 'pending_orders_page' ) );
        add_submenu_page( 'wcs-overview', 'Settings', 'Settings', 'manage_options', 'wcs-settings', array( $this, 'settings_page' ) );
    }

    public function register_settings() {
        // Only register the configuration inputs (Merchant ID and API Key).
        register_setting( 'wcs_settings_group', $this->options_key, array( $this, 'sanitize_settings' ) );

        // Configuration subsection
        add_settings_section( 'wcs_configuration_section', 'Configuration', function() {
            echo '<p>Store your Clover access details. Merchant ID and API Key are stored encrypted.</p>';
        }, 'wcs-settings' );

        add_settings_field( 'merchant_id', 'Merchant ID', array( $this, 'field_input' ), 'wcs-settings', 'wcs_configuration_section', array('name' => 'merchant_id', 'type' => 'password') );
        add_settings_field( 'api_key', 'API Key', array( $this, 'field_input' ), 'wcs-settings', 'wcs_configuration_section', array('name' => 'api_key', 'type' => 'password') );
    }

    public function field_input( $args ) {
        $opts = get_option( $this->options_key, array() );
        $name = $args['name'];
        $type = isset( $args['type'] ) ? $args['type'] : 'text';
        $value = isset( $opts[ $name ] ) ? $opts[ $name ] : '';

        // Decrypt merchant_id and api_key for display when possible
        if ( in_array( $name, array( 'merchant_id', 'api_key' ), true ) && ! empty( $value ) && class_exists( 'WCS_Crypto' ) ) {
            $decrypted = WCS_Crypto::decrypt( $value );
            if ( $decrypted !== '' ) {
                $value = $decrypted;
            }
        }

        $value = esc_attr( $value );
        printf( '<input type="%s" name="%s[%s]" value="%s" class="regular-text" />', esc_attr( $type ), esc_attr( $this->options_key ), esc_attr( $name ), $value );
    }

    /**
     * Sanitize + encrypt settings before saving.
     */
    public function sanitize_settings( $input ) {
        $out = array();
        $crypto = class_exists( 'WCS_Crypto' ) ? new WCS_Crypto() : null;

        $fields = array( 'merchant_id', 'api_key' );

        foreach ( $fields as $f ) {
            if ( isset( $input[ $f ] ) ) {
                $val = trim( $input[ $f ] );
                if ( $crypto ) {
                    $out[ $f ] = $val !== '' ? $crypto->encrypt( $val ) : '';
                } else {
                    $out[ $f ] = sanitize_text_field( $val );
                }
            }
        }

        return $out;
    }

    // Settings page is rendered via includes/admin-pages/settings.php template.

    /**
     * Handle test credentials action (admin-post)
     */
    public function handle_test_credentials() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Forbidden', '', array( 'response' => 403 ) );
        }

        if ( ! isset( $_POST['wcs_test_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['wcs_test_nonce'] ), 'wcs_test_credentials' ) ) {
            wp_die( 'Invalid nonce', '', array( 'response' => 400 ) );
        }

        $service = new WCS_Service();

        $resp = $service->list_items( array( 'limit' => 1 ) );
        if ( is_wp_error( $resp ) ) {
            $args = array( 'wcs_test' => 'error', 'wcs_msg' => rawurlencode( $resp->get_error_message() ) );
        } else {
            $code = wp_remote_retrieve_response_code( $resp );
            if ( $code >= 200 && $code < 300 ) {
                $args = array( 'wcs_test' => 'success' );
            } else {
                $body = wp_remote_retrieve_body( $resp );
                $args = array( 'wcs_test' => 'error', 'wcs_msg' => rawurlencode( substr( $body, 0, 200 ) ) );
            }
        }

        $redirect = add_query_arg( $args, admin_url( 'admin.php?page=wcs-settings' ) );
        wp_safe_redirect( $redirect );
        exit;
    }

    /**
     * Enqueue admin assets (JS/CSS) for plugin pages.
     */
    public function enqueue_assets( $hook ) {
        // Only load on our plugin pages
        $screen = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        $allowed = array( 'wcs-overview', 'wcs-pending-orders', 'wcs-settings' );
        if ( ! in_array( $screen, $allowed, true ) ) {
            return;
        }

        $base = WCS_PLUGIN_DIR . 'assets/';
        wp_register_style( 'wcs-admin', plugins_url( 'assets/css/wcs-admin.css', WCS_PLUGIN_FILE ), array(), '0.1.0' );
        wp_enqueue_style( 'wcs-admin' );

        wp_register_script( 'wcs-admin', plugins_url( 'assets/js/wcs-admin.js', WCS_PLUGIN_FILE ), array( 'jquery' ), '0.1.0', true );
        wp_enqueue_script( 'wcs-admin' );
    }

    /**
     * Overview page loader (includes template file).
     */
    public function overview_page() {
        $file = WCS_PLUGIN_DIR . 'includes/admin-pages/overview.php';
        if ( file_exists( $file ) ) {
            include $file;
        } else {
            echo '<div class="notice notice-error"><p>Missing overview template.</p></div>';
        }
    }

    /**
     * Pending orders page loader.
     */
    public function pending_orders_page() {
        $file = WCS_PLUGIN_DIR . 'includes/admin-pages/pending-orders.php';
        if ( file_exists( $file ) ) {
            include $file;
        } else {
            echo '<div class="notice notice-error"><p>Missing pending orders template.</p></div>';
        }
    }

    /**
     * Settings page loader (template contains configuration form and test).
     */
    public function settings_page() {
        $file = WCS_PLUGIN_DIR . 'includes/admin-pages/settings.php';
        if ( file_exists( $file ) ) {
            include $file;
        } else {
            echo '<div class="notice notice-error"><p>Missing settings template.</p></div>';
        }
    }

    /**
     * Helper: compute online vs in-store sales totals over $days days.
     */
    public function get_sales_stats( $days = 30 ) {
        if ( ! function_exists( 'wc_get_orders' ) ) {
            return array( 'error' => 'woocommerce_missing' );
        }

        $since_ts = strtotime( "-{$days} days" );
        $args = array(
            'limit'  => -1,
            'status' => array( 'completed', 'processing', 'on-hold' ),
        );

        $orders = wc_get_orders( $args );
        $online_total = 0.0;
        $instore_total = 0.0;

        foreach ( $orders as $order ) {
            $created = $order->get_date_created();
            if ( ! $created || $created->getTimestamp() < $since_ts ) {
                continue;
            }

            $is_clover = false;
            if ( $order->get_meta( 'wcs_clover_order' ) ) {
                $is_clover = true;
            } elseif ( $order->get_meta( '_clover_order_id' ) ) {
                $is_clover = true;
            } elseif ( method_exists( $order, 'get_payment_method' ) && $order->get_payment_method() === 'clover' ) {
                $is_clover = true;
            }

            $total = floatval( $order->get_total() );
            if ( $is_clover ) {
                $instore_total += $total;
            } else {
                $online_total += $total;
            }
        }

        return array( 'online_total' => $online_total, 'instore_total' => $instore_total );
    }
}
