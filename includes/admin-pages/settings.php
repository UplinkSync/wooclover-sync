<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <h1>Woo-Clover Sync — Settings</h1>
    <?php
    // Show test results if present in query string
    if ( isset( $_GET['wcs_test'] ) ) {
        if ( $_GET['wcs_test'] === 'success' ) {
            echo '<div class="notice notice-success is-dismissible"><p>Clover credentials validated successfully.</p></div>';
        } else {
            $msg = isset( $_GET['wcs_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['wcs_msg'] ) ) : 'Unknown error';
            echo '<div class="notice notice-error is-dismissible"><p>Credential test failed: ' . esc_html( $msg ) . '</p></div>';
        }
    }
    ?>

    <form method="post" action="options.php">
        <?php
        settings_fields( 'wcs_settings_group' );
        do_settings_sections( 'wcs-settings' );
        submit_button();
        ?>
    </form>

    <h2>Actions</h2>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'wcs_test_credentials', 'wcs_test_nonce' ); ?>
        <input type="hidden" name="action" value="wcs_test_credentials" />
        <?php submit_button( 'Test credentials', 'secondary', 'wcs_test_credentials_button' ); ?>
    </form>
</div>
