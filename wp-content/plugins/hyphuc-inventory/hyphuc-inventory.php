<?php

/**
 * Plugin Name: Hy Phuc Inventory
 * Description: Quản lý tồn kho nguyên liệu, công thức pha chế, cảnh báo tồn kho và kiểm soát khả năng đặt món.
 * Version: 2.4.5
 * Author: Nhóm Trà Hỷ Phúc
 * Text Domain: hyphuc-inventory
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

// Thông tin plugin.
define('HPI_VERSION', '2.4.5');
define('HPI_FILE', __FILE__);
define('HPI_PATH', plugin_dir_path(__FILE__));
define('HPI_URL', plugin_dir_url(__FILE__));

// Ngưỡng cảnh báo tồn kho.
define('HPI_DRINK_THRESHOLD', 10);
define('HPI_TOPPING_THRESHOLD', 5);
define('HPI_DESSERT_THRESHOLD', 3);
define('HPI_DRY_TEA_THRESHOLD', 16);

// Màu sắc hiển thị.
define('HPI_COLOR_AVAILABLE', '#21854B');
define('HPI_COLOR_WARNING', '#C99A06');
define('HPI_COLOR_OUT_OF_STOCK', '#DC3545');
define('HPI_COLOR_DISABLED', '#454545');

// Nạp database.
require_once HPI_PATH . 'includes/database.php';

register_activation_hook(
    HPI_FILE,
    'hpi_create_database'
);

// Khởi tạo plugin.
function hpi_init()
{
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'hpi_woocommerce_notice');
        return;
    }

    require_once HPI_PATH . 'includes/capacity.php';
    require_once HPI_PATH . 'includes/storefront.php';
    require_once HPI_PATH . 'includes/orders.php';
    if (is_admin()) {

        require_once HPI_PATH . 'includes/admin.php';

        require_once HPI_PATH . 'includes/ingredients.php';

        require_once HPI_PATH . 'includes/stock-in.php';
        require_once HPI_PATH . 'includes/actions.php';
        require_once HPI_PATH . 'includes/recipes.php';
        require_once HPI_PATH . 'includes/import.php';
        require_once HPI_PATH . 'includes/bulk.php';
        require_once HPI_PATH . 'includes/reports.php';
    }
}

add_action('plugins_loaded', 'hpi_init', 20);

// Cảnh báo WooCommerce.
function hpi_woocommerce_notice()
{
    echo '<div class="notice notice-error"><p>';

    echo esc_html(
        'Hy Phuc Inventory yêu cầu WooCommerce được kích hoạt.'
    );

    echo '</p></div>';
}

// Nạp CSS và JavaScript.
function hpi_load_admin_styles($hook)
{
    $page = isset($_GET['page'])
        ? sanitize_key(wp_unslash($_GET['page']))
        : '';

    $allowed_pages = [
        'hyphuc-inventory',
        'hpi-ingredients',
        'hpi-stock-in', 'hpi-recipes', 'hpi-import', 'hpi-bulk', 'hpi-expiry', 'hpi-history'
    ];

    if (!in_array($page, $allowed_pages, true)) {
        return;
    }

    // Nạp CSS quản trị.
    $css_file = HPI_PATH . 'assets/admin.css';

    if (file_exists($css_file)) {

        wp_enqueue_style(
            'hpi-admin-style',
            HPI_URL . 'assets/admin.css',
            [],
            filemtime($css_file)
        );
    }

    // Nạp JavaScript nhập kho.
    if ($page === 'hpi-recipes') {
        wp_enqueue_script('hpi-recipes', HPI_URL . 'assets/recipes.js', [], HPI_VERSION, true);
    }
    if ($page === 'hpi-stock-in') {

        $js_file = HPI_PATH . 'assets/stock-in.js';

        if (file_exists($js_file)) {

            wp_enqueue_script(
                'hpi-stock-in-script',
                HPI_URL . 'assets/stock-in.js',
                [],
                HPI_VERSION,
                true
            );
        }
    }
}

add_action(
    'admin_enqueue_scripts',
    'hpi_load_admin_styles'
);