<?php
/**
 * Hy Phuc Inventory
 * Khởi tạo cơ sở dữ liệu quản lý tồn kho.
 */

if (!defined('ABSPATH')) {
    exit;
}

function hpi_create_database() {

    global $wpdb;

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    // Khai báo tên các bảng.
    $ingredients  = $wpdb->prefix . 'hpi_ingredients';
    $recipes      = $wpdb->prefix . 'hpi_recipes';
    $recipe_items = $wpdb->prefix . 'hpi_recipe_items';
    $stock_logs   = $wpdb->prefix . 'hpi_stock_logs';
    $reservations = $wpdb->prefix . 'hpi_stock_reservations';
    $batches      = $wpdb->prefix . 'hpi_stock_batches';

    // 1. Bảng quản lý nguyên liệu.
    $sql_ingredients = "CREATE TABLE $ingredients (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        sku varchar(100) NOT NULL,
        name varchar(255) NOT NULL,
        category varchar(100) NOT NULL,
        unit varchar(30) NOT NULL,
        package_unit varchar(30) DEFAULT NULL,
        conversion_rate decimal(15,3) DEFAULT NULL,
        min_stock decimal(15,3) NOT NULL DEFAULT 0,
        is_active tinyint(1) NOT NULL DEFAULT 1,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY sku (sku)
    ) ENGINE=InnoDB $charset_collate;";

    // 2. Bảng công thức pha chế.
    $sql_recipes = "CREATE TABLE $recipes (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        product_id bigint(20) unsigned NOT NULL,
        variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
        size_code varchar(50) NOT NULL DEFAULT '',
        product_type varchar(50) NOT NULL DEFAULT 'drink',
        warning_threshold int(11) unsigned NOT NULL DEFAULT 10,
        is_active tinyint(1) NOT NULL DEFAULT 1,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY product_recipe (product_id,variation_id,size_code)
    ) ENGINE=InnoDB $charset_collate;";

    // 3. Bảng định lượng nguyên liệu.
    $sql_recipe_items = "CREATE TABLE $recipe_items (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        recipe_id bigint(20) unsigned NOT NULL,
        portion_sample varchar(200) DEFAULT NULL,
        ingredient_id bigint(20) unsigned NOT NULL,
        quantity decimal(15,3) NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY recipe_ingredient (recipe_id,ingredient_id),
        KEY ingredient_id (ingredient_id)
    ) ENGINE=InnoDB $charset_collate;";

    // 4. Bảng lịch sử nhập, xuất và điều chỉnh kho.
    $sql_stock_logs = "CREATE TABLE $stock_logs (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        ingredient_id bigint(20) unsigned NOT NULL,
        batch_id bigint(20) unsigned DEFAULT NULL,
        order_id bigint(20) unsigned DEFAULT NULL,
        user_id bigint(20) unsigned DEFAULT NULL,
        action_type varchar(50) NOT NULL,
        quantity_change decimal(15,3) NOT NULL,
        quantity_before decimal(15,3) NOT NULL,
        quantity_after decimal(15,3) NOT NULL,
        event_key varchar(150) DEFAULT NULL,
        note text DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY event_key (event_key),
        KEY ingredient_id (ingredient_id),
        KEY order_id (order_id),
        KEY batch_id (batch_id)
    ) ENGINE=InnoDB $charset_collate;";

    // 5. Bảng giữ chỗ nguyên liệu khi đặt hàng.
    $sql_reservations = "CREATE TABLE $reservations (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint(20) unsigned NOT NULL,
        ingredient_id bigint(20) unsigned NOT NULL,
        batch_id bigint(20) unsigned NOT NULL,
        quantity decimal(15,3) NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'reserved',
        expires_at datetime DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY order_batch (order_id,batch_id),
        KEY ingredient_id (ingredient_id),
        KEY batch_status (batch_id,status),
        KEY status_expiry (status,expires_at)
    ) ENGINE=InnoDB $charset_collate;";

    // 6. Bảng quản lý lô hàng và hạn sử dụng.
    $sql_batches = "CREATE TABLE $batches (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        ingredient_id bigint(20) unsigned NOT NULL,
        batch_code varchar(100) NOT NULL,
        quantity decimal(15,3) NOT NULL DEFAULT 0,
        received_date date NOT NULL,
        expiry_date date DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        note text DEFAULT NULL,
        voided tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY ingredient_expiry (ingredient_id,expiry_date)
    ) ENGINE=InnoDB $charset_collate;";

    // Danh sách các bảng cần tạo.
    $tables = [
        $ingredients  => $sql_ingredients,
        $recipes      => $sql_recipes,
        $recipe_items => $sql_recipe_items,
        $stock_logs   => $sql_stock_logs,
        $reservations => $sql_reservations,
        $batches      => $sql_batches
    ];

    foreach ($tables as $table => $sql) {

        // Tạo hoặc cập nhật bảng.
        dbDelta($sql);

        // Lưu lỗi MySQL nếu có.
        $db_error = $wpdb->last_error;

        // Kiểm tra bảng đã tồn tại chưa.
        $found = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $wpdb->esc_like($table)
            )
        );

        // Kiểm tra không phân biệt chữ hoa, chữ thường.
        if (!$found || strcasecmp($found, $table) !== 0) {

            wp_die(
                '<h2>Lỗi tạo bảng tồn kho</h2>' .
                '<p>Tên bảng: ' . esc_html($table) . '</p>' .
                '<p>Database: ' . esc_html(DB_NAME) . '</p>' .
                '<p>Lỗi MySQL: ' .
                esc_html($db_error ?: $wpdb->last_error
                    ?: 'Không tìm thấy bảng sau khi tạo.') .
                '</p>'
            );
        }
    }

    // Lưu phiên bản database.
    hpi_upgrade_batches();
}
// Bản 1.2 dùng id để phân biệt các lần nhập cùng mã lô.
function hpi_upgrade_batches() {
    global $wpdb;
    if (get_option('hpi_db_version') === '1.2.0') return;
    $table = $wpdb->prefix . 'hpi_stock_batches';
    $fields = $wpdb->get_col("SHOW COLUMNS FROM `$table`");
    $keys = $wpdb->get_col("SHOW INDEX FROM `$table`", 2);
    if (!$fields || !$keys || $wpdb->last_error) return;
    $changes = [];
    if (!in_array('note', $fields, true)) $changes[] = 'ADD COLUMN note text DEFAULT NULL';
    if (!in_array('voided', $fields, true)) $changes[] = 'ADD COLUMN voided tinyint(1) NOT NULL DEFAULT 0';
    if (in_array('ingredient_batch', $keys, true)) $changes[] = 'DROP INDEX ingredient_batch';
    if ($changes && false === $wpdb->query("ALTER TABLE `$table` " . implode(', ', $changes))) return;
    update_option('hpi_db_version', '1.2.0');
}

add_action('admin_init', function () {
    if (current_user_can('manage_options')) hpi_upgrade_batches();
});
add_action('admin_notices', function () {
    if (current_user_can('manage_woocommerce') && get_option('hpi_db_version') !== '1.2.0') {
        echo '<div class="notice notice-error"><p>Kho Hỷ Phúc chưa cập nhật được bảng lô hàng. Hãy đăng nhập quản trị viên và kiểm tra quyền ALTER của MySQL.</p></div>';
    }
});
