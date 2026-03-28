<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Simple Clover API client with OAuth token refresh support.
 * - Reads credentials from `wcs_settings` option.
 * - Refreshes access token automatically on expiry or 401 responses.
 */
class WCS_Client {
    const API_BASE = 'https://api.clover.com';
    const TOKEN_URL = 'https://www.clover.com/oauth/token';

    private $opts;

    public function __construct() {
        $this->opts = get_option( 'wcs_settings', array() );
    }

    private function save_tokens( $access_token, $refresh_token, $expires_in ) {
        $opts = get_option( 'wcs_settings', array() );
        $opts['access_token'] = $access_token;
        if ( $refresh_token ) {
            $opts['refresh_token'] = $refresh_token;
        }
        $opts['token_expires_at'] = time() + (int) $expires_in - 60;
        update_option( 'wcs_settings', $opts );
        $this->opts = $opts;
    }

    /**
     * Get a valid access token, refreshing if needed.
     * Returns access token string or false.
     */
    public function get_access_token() {
        if ( ! empty( $this->opts['access_token'] ) && ! empty( $this->opts['token_expires_at'] ) && time() < (int) $this->opts['token_expires_at'] ) {
            return $this->opts['access_token'];
        }

        // Try refresh if we have a refresh token
        if ( ! empty( $this->opts['refresh_token'] ) ) {
            $ref = $this->refresh_token();
            if ( $ref ) {
                return $ref;
            }
        }

        return ! empty( $this->opts['access_token'] ) ? $this->opts['access_token'] : false;
    }

    /**
     * Refresh access token using Clover token endpoint.
     * Returns new access token string or false on failure.
     */
    public function refresh_token() {
        if ( empty( $this->opts['client_id'] ) || empty( $this->opts['client_secret'] ) || empty( $this->opts['refresh_token'] ) ) {
            return false;
        }

        $body = array(
            'grant_type' => 'refresh_token',
            'client_id' => $this->opts['client_id'],
            'client_secret' => $this->opts['client_secret'],
            'refresh_token' => $this->opts['refresh_token'],
        );

        $resp = wp_remote_post( self::TOKEN_URL, array( 'body' => $body, 'timeout' => 20 ) );
        if ( is_wp_error( $resp ) ) {
            return false;
        }

        $code = wp_remote_retrieve_response_code( $resp );
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );

        if ( $code >= 200 && $code < 300 && ! empty( $body['access_token'] ) ) {
            $this->save_tokens( $body['access_token'], isset( $body['refresh_token'] ) ? $body['refresh_token'] : $this->opts['refresh_token'], isset( $body['expires_in'] ) ? $body['expires_in'] : 3600 );
            return $body['access_token'];
        }

        return false;
    }

    /**
     * Make an authenticated request to Clover API. Retries once on 401 after refresh.
     * Returns WP HTTP response or WP_Error.
     */
    public function request( $method, $path, $args = array(), $attempts = 0 ) {
        $url = rtrim( self::API_BASE, '/' ) . '/' . ltrim( $path, '/' );

        $token = $this->get_access_token();
        $headers = array( 'Accept' => 'application/json' );
        if ( $token ) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        if ( ! isset( $args['headers'] ) ) {
            $args['headers'] = $headers;
        } else {
            $args['headers'] = array_merge( $headers, $args['headers'] );
        }

        $args['method'] = $method;
        $args['timeout'] = isset( $args['timeout'] ) ? $args['timeout'] : 20;

        $resp = wp_remote_request( $url, $args );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $code = wp_remote_retrieve_response_code( $resp );
        if ( $code == 401 && $attempts === 0 ) {
            // Try refreshing token and retry once
            if ( $this->refresh_token() ) {
                return $this->request( $method, $path, $args, $attempts + 1 );
            }
        }

        return $resp;
    }

    /**
     * Example helper: list items for a merchant.
     */
    public function list_items( $merchant_id, $params = array() ) {
        $path = '/v3/merchants/' . rawurlencode( $merchant_id ) . '/items';
        if ( ! empty( $params ) ) {
            $path .= '?' . http_build_query( $params );
        }
        return $this->request( 'GET', $path );
    }
}
