<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( __DIR__ ) . 'product-importer.php';

if ( ! class_exists( 'PhpOffice\\PhpSpreadsheet\\IOFactory' ) ) {
    // require_once plugin_dir_path( __DIR__ ) . '/wp-content/plugins/product-importer/vendor/autoload.php'; 
    require_once 'C:\xampp\htdocs\device\wordpress\wp-content\plugins\product-importer\vendor\autoload.php';
}

use PhpOffice\PhpSpreadsheet\IOFactory;

class Product_Importer_Admin {

    public function init() {
        add_action( 'admin_menu', array( $this, 'add_plugin_admin_menu' ) );
        add_action( 'admin_post_product_importer_upload', array( $this, 'handle_file_upload' ) );
    }

    public function add_plugin_admin_menu() {
        add_menu_page(
            'Product Importer',
            'Product Importer',
            'manage_options',
            'product-importer',
            array( $this, 'display_admin_page' ),
            'dashicons-upload',
            56
        );
    }

    public function display_admin_page() {
        ?>
        <div class="wrap">
            <h1>Product Importer</h1>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="product_importer_upload">
                <?php wp_nonce_field( 'product_importer_upload_verify' ); ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Upload Excel File (.xlsx)</th>
                        <td><input type="file" name="product_import_file" accept=".xlsx" required></td>
                    </tr>
                </table>
                <?php submit_button( 'Import Products' ); ?>
            </form>
        </div>
        <?php
    }

    public function handle_file_upload() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized user' );
        }

        check_admin_referer( 'product_importer_upload_verify' );

        if ( empty( $_FILES['product_import_file'] ) || $_FILES['product_import_file']['error'] !== UPLOAD_ERR_OK ) {
            wp_die( 'File upload error' );
        }

        $file = $_FILES['product_import_file'];

        $file_type = wp_check_filetype( $file['name'] );
        if ( $file_type['ext'] !== 'xlsx' ) {
            wp_die( 'Invalid file type. Please upload an Excel .xlsx file.' );
        }

        $upload_dir = wp_upload_dir();
        $target_path = $upload_dir['basedir'] . '/product-importer-uploads/';
        if ( ! file_exists( $target_path ) ) {
            wp_mkdir_p( $target_path );
        }
        $target_file = $target_path . basename( $file['name'] );

        if ( ! move_uploaded_file( $file['tmp_name'], $target_file ) ) {
            wp_die( 'Failed to move uploaded file.' );
        }

        $result = $this->import_products_from_excel( $target_file );

        unlink( $target_file );
        $redirect_url = add_query_arg( 'product_importer_result', urlencode( $result ), admin_url( 'admin.php?page=product-importer' ) );
        wp_redirect( $redirect_url );
        exit;
    }

    private function import_products_from_excel( $file_path ) {
        if ( ! class_exists( 'PhpOffice\\PhpSpreadsheet\\IOFactory' ) ) {
            return 'PhpSpreadsheet library not found. Please install it via Composer.';
        }

        try {
            $spreadsheet = IOFactory::load( $file_path );
        } catch ( Exception $e ) {
            return 'Error loading Excel file: ' . $e->getMessage();
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        $header = array_map( 'strtolower', $rows[0] );
        $required_columns = array( 'sku', 'name', 'description', 'price', 'stock', 'categories', 'image_urls' );

        foreach ( $required_columns as $col ) {
            if ( ! in_array( $col, $header ) ) {
                return "Missing required column: $col";
            }
        }

        $sku_index = array_search( 'sku', $header );
        $name_index = array_search( 'name', $header );
        $desc_index = array_search( 'description', $header );
        $price_index = array_search( 'price', $header );
        $stock_index = array_search( 'stock', $header );
        $cat_index = array_search( 'categories', $header );
        $img_index = array_search( 'image_urls', $header );

        $imported = 0;
        $errors = array();

        for ( $i = 1; $i < count( $rows ); $i++ ) {
            $row = $rows[$i];

            $sku = sanitize_text_field( $row[$sku_index] );
            $name = sanitize_text_field( $row[$name_index] );
            $description = wp_kses_post( $row[$desc_index] );
            $price = floatval( $row[$price_index] );
            $stock = intval( $row[$stock_index] );
            $categories = array_map( 'trim', explode( ',', $row[$cat_index] ) );
            $image_urls = array_map( 'trim', explode( ',', $row[$img_index] ) );

            if ( empty( $sku ) || empty( $name ) ) {
                $errors[] = "Row $i: SKU and Name are required.";
                continue;
            }

            $existing_id = wc_get_product_id_by_sku( $sku );
            if ( $existing_id ) {
                $product = wc_get_product( $existing_id );
            } else {
                $product = new WC_Product_Simple();
                $product->set_sku( $sku );
            }

            $product->set_name( $name );
            $product->set_description( $description );
            $product->set_price( $price );
            $product->set_regular_price( $price );
            $product->set_stock_quantity( $stock );
            $product->set_manage_stock( true );
            $product->set_stock_status( $stock > 0 ? 'instock' : 'outofstock' );
            $product->save();

            if ( ! empty( $categories ) ) {
                $cat_ids = array();
                foreach ( $categories as $cat_name ) {
                    $term = get_term_by( 'name', $cat_name, 'product_cat' );
                    if ( $term ) {
                        $cat_ids[] = intval( $term->term_id );
                    } else {
                        $new_term = wp_insert_term( $cat_name, 'product_cat' );
                        if ( ! is_wp_error( $new_term ) ) {
                            $cat_ids[] = intval( $new_term['term_id'] );
                        }
                    }
                }
                if ( ! empty( $cat_ids ) ) {
                    wp_set_object_terms( $product->get_id(), $cat_ids, 'product_cat' );
                }
            }

            if ( ! empty( $image_urls ) ) {
                $this->set_product_images( $product->get_id(), $image_urls );
            }

            $imported++;
        }

        $result = "Imported $imported products.";
        if ( ! empty( $errors ) ) {
            $result .= ' Errors: ' . implode( '; ', $errors );
        }

        return $result;
    }

    private function set_product_images( $product_id, $image_urls ) {
        if ( empty( $image_urls ) ) {
            product_importer_log_error( "No image URLs provided for product ID $product_id" );
            return;
        }

        // Ensure we work with an array of URLs
        if ( is_string( $image_urls ) ) {
            $image_urls_array = array_map( 'trim', explode( ',', $image_urls ) );
        } elseif ( is_array( $image_urls ) ) {
            $image_urls_array = array_map( 'trim', $image_urls );
        } else {
            product_importer_log_error( "Unexpected type for image URLs for product ID $product_id" );
            return;
        }

        $image_ids = array();

        foreach ( $image_urls_array as $url ) {
            $url = esc_url_raw( $url );

            if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
                product_importer_log_error( "Invalid image URL: $url for product ID $product_id" );
                continue;
            }

            $tmp = download_url( $url );

            if ( is_wp_error( $tmp ) ) {
                product_importer_log_error( "Failed to download image from URL: $url | Error: " . $tmp->get_error_message() );
                continue;
            }

            $filename = basename( parse_url( $url, PHP_URL_PATH ) );
            $file_info = wp_check_filetype( $filename );
            $ext = $file_info['ext'];

            if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif' ), true ) ) {
                @unlink( $tmp );
                product_importer_log_error( "Invalid image file type ($ext) for URL: $url" );
                continue;
            }

            $file_array = array(
                'name'     => $filename,
                'tmp_name' => $tmp,
            );

            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';

            $attachment_id = media_handle_sideload( $file_array, $product_id );

            if ( is_wp_error( $attachment_id ) ) {
                @unlink( $tmp );
                product_importer_log_error( "Media sideload error for $url: " . $attachment_id->get_error_message() );
                continue;
            }

            $image_ids[] = $attachment_id;
        }

        if ( ! empty( $image_ids ) ) {
            set_post_thumbnail( $product_id, $image_ids[0] );

            if ( count( $image_ids ) > 1 ) {
                $gallery_ids = array_slice( $image_ids, 1 );
                update_post_meta( $product_id, '_product_image_gallery', implode( ',', $gallery_ids ) );
            }

            error_log( "Successfully set images for product ID $product_id" );
        } else {
            error_log( "No valid images were set for product ID $product_id" );
        }
    }

}
