<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <h1>Woo-Clover Sync — Overview</h1>
    <?php
    // Compute stats for the last 30 days
    $stats = $this->get_sales_stats( 30 );

    if ( isset( $stats['error'] ) && $stats['error'] === 'woocommerce_missing' ) {
        echo '<div class="notice notice-warning"><p>WooCommerce not detected. Sales stats require WooCommerce to be active.</p></div>';
    } else {
        $online = floatval( $stats['online_total'] );
        $instore = floatval( $stats['instore_total'] );
        $combined = $online + $instore;
        $online_pct = $combined > 0 ? round( ( $online / $combined ) * 100, 1 ) : 0;
        $instore_pct = $combined > 0 ? round( ( $instore / $combined ) * 100, 1 ) : 0;
        ?>
        <h2>Sales (last 30 days)</h2>
        <table class="widefat fixed striped">
            <thead><tr><th>Channel</th><th>Amount</th><th>Share</th></tr></thead>
            <tbody>
                <tr><td>Online sales</td><td><?php echo function_exists( 'wc_price' ) ? wc_price( $online ) : esc_html( number_format_i18n( $online, 2 ) ); ?></td><td><?php echo esc_html( $online_pct ); ?>%</td></tr>
                <tr><td>In-store (Clover)</td><td><?php echo function_exists( 'wc_price' ) ? wc_price( $instore ) : esc_html( number_format_i18n( $instore, 2 ) ); ?></td><td><?php echo esc_html( $instore_pct ); ?>%</td></tr>
                <tr><td><strong>Total</strong></td><td><strong><?php echo function_exists( 'wc_price' ) ? wc_price( $combined ) : esc_html( number_format_i18n( $combined, 2 ) ); ?></strong></td><td></td></tr>
            </tbody>
        </table>
        <?php
    }
    ?>
    <hr />
    <p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wcs-pending-orders' ) ); ?>">View pending online orders</a></p>
</div>
