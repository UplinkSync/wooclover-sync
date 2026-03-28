<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCS_Activator {
    public static function activate() {
        require_once WCS_PLUGIN_DIR . 'includes/db/class-wcs-db.php';
        WCS_DB::create_tables();
    }

    public static function deactivate() {
        // Optionally clear scheduled hooks here.
    }
}
