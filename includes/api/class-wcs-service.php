<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_Service {
    private $opts;

    public function __construct() {
        $this->opts = get_option( 'wcs_settings', array() );
    }

    private function decrypt_field( $name ) {
        if ( empty( $this->opts[ $name ] ) ) {
            return '';
        }
        if ( class_exists( 'WCS_Crypto' ) ) {
            return WCS_Crypto::decrypt( $this->opts[ $name ] );
        }
        return $this->opts[ $name ];
    }

    public function get_merchant_id() {
        return $this->decrypt_field( 'merchant_id' );
    }

    public function get_api_key() {
        return $this->decrypt_field( 'api_key' );
    }

    /**
     * Generic request helper. Uses OAuth access token if available via WCS_Client,
     * otherwise falls back to x-api-key header using stored API key.
     */
    public function request( $method, $path, $args = array() ) {
        if ( ! class_exists( 'WCS_Client' ) ) {
            return new WP_Error( 'no_client', 'Clover client not available' );
        }

        $client = new WCS_Client();
        $token = $client->get_access_token();

        if ( ! isset( $args['headers'] ) ) {
            $args['headers'] = array();
        }

        if ( $token ) {
            $args['headers']['Authorization'] = 'Bearer ' . $token;
        } else {
            $api_key = $this->get_api_key();
            if ( $api_key ) {
                $args['headers']['x-api-key'] = $api_key;
            }
        }

        return $client->request( $method, $path, $args );
    }

    public function list_items( $params = array() ) {
        $merchant = $this->get_merchant_id();
        if ( empty( $merchant ) ) {
            return new WP_Error( 'no_merchant', 'Merchant ID not configured' );
        }
        if ( ! class_exists( 'WCS_Client' ) ) {
            return new WP_Error( 'no_client', 'Clover client not available' );
        }
        $client = new WCS_Client();
        return $client->list_items( $merchant, $params );
    }
}
