<?php
/**
 * Quản lý nguyên liệu Trà Hỷ Phúc.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Đăng ký menu quản lý nguyên liệu.
add_action('admin_menu', 'hpi_register_ingredients_menu', 20);

function hpi_register_ingredients_menu() {

    add_submenu_page(
        'hyphuc-inventory',
        'Quản lý nguyên liệu',
        'Nguyên liệu',
        'manage_woocommerce',
        'hpi-ingredients',
        'hpi_render_ingredients'
    );
}

// Danh sách nhóm nguyên liệu.
function hpi_ingredient_categories() {

    return [
        'Trà nền',
        'Hoa, lá và gia vị',
        'Hạt và ngũ cốc',
        'Trái cây khô',
        'Trái cây tươi',
        'Sữa và kem',
        'Đường, siro và chất tạo ngọt',
        'Topping chế biến sẵn',
        'Trà khô túi lọc',
        'Món tráng miệng',
        'Nguyên liệu khác'
    ];
}

// Đơn vị sử dụng.
function hpi_ingredient_units() {

    return [
        'g',
        'kg', 'l', 'hạt', 'miếng', 'cái', 'túi lọc',
        'ml',
        'hộp',
        'hũ',
        'phần',
        'túi'
    ];
}

// Đơn vị nhập kho.
function hpi_package_units() {

    return [
        'Bịch',
        'Lon', 'Khay',
        'Hộp',
        'Túi',
        'Hũ',
        'Chai',
        'Thùng',
        'Gói',
        'Can',
        'Kg',
        'Lít',
        'Phần'
    ];
}

// Xử lý lưu nguyên liệu.
add_action(
    'admin_post_hpi_save_ingredient',
    'hpi_save_ingredient'
);

function hpi_save_ingredient() {

    if (!current_user_can('manage_woocommerce')) {
        wp_die('Bạn không có quyền chỉnh sửa nguyên liệu.');
    }

    check_admin_referer('hpi_save_ingredient');

    global $wpdb;

    $table = $wpdb->prefix . 'hpi_ingredients';

    $id = absint($_POST['ingredient_id'] ?? 0);

    $sku = strtoupper(
        sanitize_text_field(
            wp_unslash($_POST['sku'] ?? '')
        )
    );

    $name = sanitize_text_field(
        wp_unslash($_POST['ingredient_name'] ?? '')
    );

    $category = sanitize_text_field(
        wp_unslash($_POST['category'] ?? '')
    );

    $unit = sanitize_text_field(
        wp_unslash($_POST['unit'] ?? '')
    );

    $package_unit = sanitize_text_field(
        wp_unslash($_POST['package_unit'] ?? '')
    );

    $conversion_rate = sanitize_text_field(
        wp_unslash($_POST['conversion_rate'] ?? '')
    );

    $min_stock = sanitize_text_field(
        wp_unslash($_POST['min_stock'] ?? '')
    );

    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Kiểm tra thông tin đầu vào.
    if ($sku === '' || $name === '') {
        wp_die('Vui lòng nhập đầy đủ mã và tên nguyên liệu.');
    }

    if (!preg_match('/^[A-Z0-9_-]{1,100}$/', $sku)) {
        wp_die('Mã SKU chỉ được chứa chữ, số, dấu - và _.');
    }

    if (
        !in_array($category, hpi_ingredient_categories(), true)
        || !in_array($unit, hpi_ingredient_units(), true)
        || !in_array($package_unit, hpi_package_units(), true)
    ) {
        wp_die('Nhóm hoặc đơn vị nguyên liệu không hợp lệ.');
    }

    if (
        !preg_match('/^\d{1,12}(\.\d{1,3})?$/', $conversion_rate)
        || (float) $conversion_rate <= 0
    ) {
        wp_die('Hệ số quy đổi phải lớn hơn 0.');
    }

    if (!preg_match('/^\d{1,12}(\.\d{1,3})?$/', $min_stock)) {
        wp_die('Ngưỡng cảnh báo không hợp lệ.');
    }

    // Kiểm tra trùng SKU.
    $existing_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM $table
             WHERE sku = %s AND id != %d",
            $sku,
            $id
        )
    );

    if ($existing_id) {
        wp_die('Mã SKU đã tồn tại. Vui lòng sử dụng mã khác.');
    }

    $data = [
        'sku'             => $sku,
        'name'            => $name,
        'category'        => $category,
        'unit'            => $unit,
        'package_unit'    => $package_unit,
        'conversion_rate' => $conversion_rate,
        'min_stock'       => $min_stock,
        'is_active'       => $is_active
    ];

    if ($id > 0) {

        $old = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $id
            )
        );

        if (!$old) {
            wp_die('Không tìm thấy nguyên liệu.');
        }

        // Tránh thay đổi đơn vị làm sai dữ liệu đã nhập.
        if ($old->unit !== $unit || $old->sku !== $sku) {

            $batches = $wpdb->prefix . 'hpi_stock_batches';
            $items = $wpdb->prefix . 'hpi_recipe_items';

            $used = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT
                    (SELECT COUNT(*) FROM $batches
                     WHERE ingredient_id = %d)
                    +
                    (SELECT COUNT(*) FROM $items
                     WHERE ingredient_id = %d)",
                    $id,
                    $id
                )
            );

            if ($used === null || (int) $used > 0) {
                wp_die(
                    'Không thể đổi mã hoặc đơn vị khi nguyên liệu đã có lô hàng hoặc công thức.'
                );
            }
        }

        $result = $wpdb->update(
            $table,
            $data,
            ['id' => $id]
        );

    } else {

        $result = $wpdb->insert($table, $data);
    }

    if ($result === false) {
        wp_die('Không thể lưu nguyên liệu vào database.');
    }

    wp_safe_redirect(
        admin_url('admin.php?page=hpi-ingredients&saved=1')
    );

    exit;
}

// Hiển thị giao diện quản lý nguyên liệu.
function hpi_render_ingredients() {

    if (!current_user_can('manage_woocommerce')) {
        wp_die('Bạn không có quyền truy cập.');
    }

    global $wpdb;

    $table = $wpdb->prefix . 'hpi_ingredients';

    $edit_id = absint($_GET['edit'] ?? 0);

    $ingredient = null;

    if ($edit_id > 0) {

        $ingredient = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $edit_id
            )
        );

        if (!$ingredient) {
            wp_die('Không tìm thấy nguyên liệu cần sửa.');
        }
    }

    $search = sanitize_text_field(
        wp_unslash($_GET['search'] ?? '')
    );

    if ($search !== '') {

        $keyword = '%' . $wpdb->esc_like($search) . '%';

        $ingredients = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table
                 WHERE name LIKE %s OR sku LIKE %s
                 ORDER BY id DESC",
                $keyword,
                $keyword
            )
        );

    } else {

        $ingredients = $wpdb->get_results(
            "SELECT * FROM $table ORDER BY id DESC"
        );
    }

    ?>

    <div class="wrap hpi-dashboard">

        <?php if (isset($_GET['changed'])) : ?>
        <div class="notice notice-success is-dismissible"><p>Đã cập nhật dữ liệu kho.</p></div>
    <?php endif; ?>
    <h1>Quản lý nguyên liệu</h1>

        <p class="hpi-description">
            Quản lý thông tin nguyên liệu và quy cách nhập kho.
        </p>

        <?php if (isset($_GET['saved'])) : ?>

            <div class="notice notice-success is-dismissible">
                <p>Đã lưu nguyên liệu thành công.</p>
            </div>

        <?php endif; ?>

        <div class="hpi-panel">

            <h2>
                <?php
                echo $ingredient
                    ? 'Chỉnh sửa nguyên liệu'
                    : 'Thêm nguyên liệu mới';
                ?>
            </h2>

            <form method="post"
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <?php wp_nonce_field('hpi_save_ingredient'); ?>

                <input type="hidden"
                       name="action"
                       value="hpi_save_ingredient">

                <input type="hidden"
                       name="ingredient_id"
                       value="<?php echo esc_attr($edit_id); ?>">

                <div class="hpi-form-grid">

                    <div class="hpi-field">
                        <label for="hpi-sku">Mã nguyên liệu</label>

                        <input type="text"
                               id="hpi-sku"
                               name="sku"
                               maxlength="100"
                               placeholder="NL-TRA-001"
                               value="<?php echo esc_attr($ingredient->sku ?? ''); ?>"
                               required>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-name">Tên nguyên liệu</label>

                        <input type="text"
                               id="hpi-name"
                               name="ingredient_name"
                               maxlength="255"
                               placeholder="Nhập tên nguyên liệu"
                               value="<?php echo esc_attr($ingredient->name ?? ''); ?>"
                               required>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-category">
                            Nhóm nguyên liệu
                        </label>

                        <select id="hpi-category"
                                name="category" required>

                            <option value="">Chọn nhóm</option>

                            <?php foreach (hpi_ingredient_categories() as $category) : ?>

                                <option
                                    value="<?php echo esc_attr($category); ?>"
                                    <?php selected(hpi_group($ingredient), $category); ?>>

                                    <?php echo esc_html($category); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-unit">
                            Đơn vị sử dụng
                        </label>

                        <select id="hpi-unit"
                                name="unit" required>

                            <option value="">Chọn đơn vị</option>

                            <?php foreach (hpi_ingredient_units() as $unit) : ?>

                                <option
                                    value="<?php echo esc_attr($unit); ?>"
                                    <?php selected($ingredient->unit ?? '', $unit); ?>>

                                    <?php echo esc_html($unit); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-package">
                            Đơn vị nhập kho
                        </label>

                        <select id="hpi-package"
                                name="package_unit" required>

                            <option value="">Chọn đơn vị nhập</option>

                            <?php foreach (hpi_package_units() as $package) : ?>

                                <option
                                    value="<?php echo esc_attr($package); ?>"
                                    <?php selected($ingredient->package_unit ?? '', $package); ?>>

                                    <?php echo esc_html($package); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-rate">
                            Hệ số quy đổi
                        </label>

                        <input type="number"
                               id="hpi-rate"
                               name="conversion_rate"
                               min="0.001"
                               step="0.001"
                               placeholder="Ví dụ 500"
                               value="<?php echo esc_attr($ingredient->conversion_rate ?? ''); ?>"
                               required>

                        <small>
                            Ví dụ 1 bịch = 500 g thì nhập 500.
                        </small>
                    </div>

                    <div class="hpi-field">
                        <label for="hpi-min">
                            Ngưỡng cảnh báo nguyên liệu
                        </label>

                        <input type="number"
                               id="hpi-min"
                               name="min_stock"
                               min="0"
                               step="0.001"
                               value="<?php echo esc_attr($ingredient->min_stock ?? 0); ?>"
                               required>

                        <small>
                            Tính theo đơn vị sử dụng của nguyên liệu.
                        </small>
                    </div>

                    <div class="hpi-field">
                        <label>Trạng thái</label>

                        <label class="hpi-status-check">
                            <input type="checkbox"
                                   name="is_active"
                                   value="1"
                                   <?php checked((int) ($ingredient->is_active ?? 1), 1); ?>>

                            Đang sử dụng
                        </label>
                    </div>

                </div>

                <div class="hpi-form-actions">

                    <button type="submit" class="hpi-save-btn">
                        <?php
                        echo $ingredient
                            ? 'Lưu thay đổi'
                            : '+ Thêm nguyên liệu';
                        ?>
                    </button>

                    <?php if ($ingredient) : ?>

                        <a class="button"
                           href="<?php echo esc_url(admin_url('admin.php?page=hpi-ingredients')); ?>">
                            Hủy chỉnh sửa
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

        <div class="hpi-panel">

            <h2>Danh sách nguyên liệu</h2>

            <form method="get" class="hpi-search">

                <input type="hidden"
                       name="page"
                       value="hpi-ingredients">

                <input type="search"
                       name="search"
                       placeholder="Tìm tên hoặc mã nguyên liệu..."
                       value="<?php echo esc_attr($search); ?>">

                <button class="button" type="submit">
                    Tìm kiếm
                </button>

                <a class="button"
                   href="<?php echo esc_url(admin_url('admin.php?page=hpi-ingredients')); ?>">
                    Xem tất cả
                </a>

            </form>

            <table class="widefat striped">

                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã SKU</th>
                        <th>Tên nguyên liệu</th>
                        <th>Nhóm</th>
                        <th>Quy cách</th>
                        <th>Ngưỡng cảnh báo</th>
                        <th>Trạng thái</th>
                        <th>Chỉnh sửa</th><th>Xóa</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($wpdb->last_error) : ?>

                        <tr>
                            <td colspan="9">
                                Không thể đọc dữ liệu nguyên liệu.
                            </td>
                        </tr>

                    <?php elseif (empty($ingredients)) : ?>

                        <tr>
                            <td colspan="9">
                                Chưa có nguyên liệu phù hợp.
                            </td>
                        </tr>

                    <?php else : ?>

                        <?php foreach ($ingredients as $index => $item) : ?>

                            <tr>
                                <td>
                                    <?php echo esc_html($index + 1); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($item->sku); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo esc_html($item->name); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo esc_html(hpi_group($item)); ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        '1 ' . $item->package_unit .
                                        ' = ' . (float) $item->conversion_rate .
                                        ' ' . $item->unit
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        (float) $item->min_stock .
                                        ' ' . $item->unit
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php if ($item->is_active) : ?>

                                        <span class="hpi-green">
                                            Đang sử dụng
                                        </span>

                                    <?php else : ?>

                                        <span class="hpi-red">
                                            Ngừng sử dụng
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a class="button"
                                       href="<?php echo esc_url(
                                           add_query_arg(
                                               [
                                                   'page' => 'hpi-ingredients',
                                                   'edit' => $item->id
                                               ],
                                               admin_url('admin.php')
                                           )
                                       ); ?>">
                                        Chỉnh sửa
                                    </a>
                                </td>

                            <td><?php hpi_delete_button('ingredient', $item->id, $item->name); ?></td>
                    </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <?php
}