<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_Crypto {
    const CIPHER = 'AES-256-CBC';

    private static function get_key() {
        if ( defined( 'AUTH_KEY' ) && defined( 'SECURE_AUTH_SALT' ) ) {
            return hash( 'sha256', AUTH_KEY . SECURE_AUTH_SALT );
        }
        if ( function_exists( 'wp_salt' ) ) {
            return hash( 'sha256', wp_salt( 'auth' ) );
        }
        return hash( 'sha256', 'wcs_fallback_secret' );
    }

    public static function encrypt( $plaintext ) {
        if ( $plaintext === '' || $plaintext === null ) {
            return '';
        }
        $key = self::get_key();
        $ivlen = openssl_cipher_iv_length( self::CIPHER );
        $iv = openssl_random_pseudo_bytes( $ivlen );
        $cipher = openssl_encrypt( $plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );
        if ( $cipher === false ) {
            return '';
        }
        return base64_encode( $iv . $cipher );
    }

    public static function decrypt( $encoded ) {
        if ( empty( $encoded ) ) {
            return '';
        }
        $data = base64_decode( $encoded );
        if ( $data === false ) {
            return '';
        }
        $key = self::get_key();
        $ivlen = openssl_cipher_iv_length( self::CIPHER );
        $iv = substr( $data, 0, $ivlen );
        $cipher = substr( $data, $ivlen );
        $plain = openssl_decrypt( $cipher, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );
        return $plain === false ? '' : $plain;
    }
}
