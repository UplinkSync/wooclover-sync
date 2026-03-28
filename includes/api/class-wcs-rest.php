<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_REST {
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes() {
        register_rest_route( 'wcs/v1', '/clover-webhook', array(
            'methods' => 'POST',
            'callback' => array( $this, 'handle_webhook' ),
            'permission_callback' => '__return_true',
        ) );
    }

    public function handle_webhook( $request ) {
        $body = $request->get_body();
        $data = json_decode( $body, true );

        $opts = get_option( 'wcs_settings', array() );
        $secret = isset( $opts['webhook_secret'] ) ? $opts['webhook_secret'] : '';

        // Basic validation: check secret header if provided
        $header = isset( $_SERVER['HTTP_X_CLOVER_SIGNATURE'] ) ? $_SERVER['HTTP_X_CLOVER_SIGNATURE'] : '';
        if ( $secret && $header ) {
            // TODO: verify signature using secret if Clover provides one
        }

        // TODO: process event types (e.g., ITEM_UPDATED, ORDER_CREATED)

        return rest_ensure_response( array( 'success' => true ) );
    }
}
