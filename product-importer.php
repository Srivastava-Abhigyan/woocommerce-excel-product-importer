<?php
/**
 * Plugin Name: Product Importer
 * Plugin URI: https://xyz.com
 * Description: Import bulk products into WooCommerce by uploading an Excel (.xlsx) file.
 * Version: 1.0.0
 * Author: XYZ
 * Author URI: https://xyz.com
 * License: GPL-2.0+
 * Text Domain: product-importer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PRODUCT_IMPORTER_PATH', plugin_dir_path( __FILE__ ) );
define( 'PRODUCT_IMPORTER_URL', plugin_dir_url( __FILE__ ) );

function product_importer_activation_check() {
    if ( ! class_exists( 'PhpOffice\\PhpSpreadsheet\\IOFactory' ) ) {
        product_importer_log_error( 'Activation failed: PhpSpreadsheet library not found.' );
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            'The Product Importer plugin requires the PhpSpreadsheet library. Please install it via Composer in the plugin root directory:<br><br>' .
            '<code>composer require phpoffice/phpspreadsheet</code><br><br>' .
            'After installing, activate the plugin again.'
        );
    }
}
register_activation_hook( __FILE__, 'product_importer_activation_check' );

function product_importer_log_error( $message ) {
    $log_file = PRODUCT_IMPORTER_PATH . 'product-importer.log';
    $date = date( 'Y-m-d H:i:s' );
    $message = "[{$date}] ERROR: {$message}\n";
    error_log( $message, 3, $log_file );
}

require_once PRODUCT_IMPORTER_PATH . 'includes/class-product-importer-admin.php';

function product_importer_init() {
    if ( is_admin() ) {
        $plugin_admin = new Product_Importer_Admin();
        $plugin_admin->init();
    }
}
add_action( 'plugins_loaded', 'product_importer_init' );

