<?php

/**
 * Chức năng nhập kho nguyên liệu Hỷ Phúc.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Đăng ký menu nhập kho.
add_action('admin_menu', 'hpi_register_stock_in_menu', 21);

function hpi_register_stock_in_menu()
{
    add_submenu_page(
        'hyphuc-inventory',
        'Nhập kho nguyên liệu',
        'Nhập kho',
        'manage_woocommerce',
        'hpi-stock-in',
        'hpi_render_stock_in'
    );
}

// Kiểm tra ngày tháng hợp lệ.
function hpi_valid_stock_date($date)
{
    $value = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    return $value && $value->format('Y-m-d') === $date;
}

// Đăng ký xử lý nhập kho.
add_action(
    'admin_post_hpi_save_stock_in',
    'hpi_save_stock_in'
);

function hpi_save_stock_in()
{
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Bạn không có quyền nhập kho.');
    }

    $request = sanitize_key($_POST['hpi_request'] ?? '');
    if (!wp_is_uuid($request, 4)) wp_die('Vui lòng tải lại trang nhập kho.');
    check_admin_referer('hpi_save_stock_in_' . $request);

    global $wpdb;

    $ingredients = $wpdb->prefix . 'hpi_ingredients';
    $batches = $wpdb->prefix . 'hpi_stock_batches';
    $logs = $wpdb->prefix . 'hpi_stock_logs';

    // Nhận thông tin từ biểu mẫu.
    $ingredient_id = absint($_POST['ingredient_id'] ?? 0);

    $package_quantity = sanitize_text_field(
        wp_unslash($_POST['package_quantity'] ?? '')
    );

    $received_date = sanitize_text_field(
        wp_unslash($_POST['received_date'] ?? '')
    );

    $expiry_date = sanitize_text_field(
        wp_unslash($_POST['expiry_date'] ?? '')
    );

    $note = sanitize_textarea_field(
        wp_unslash($_POST['note'] ?? '')
    );

    // Kiểm tra dữ liệu.
    if (!$ingredient_id || get_option('hpi_db_version') !== '1.2.0') {
        wp_die('Vui lòng kiểm tra nguyên liệu và phiên bản kho.');
    }
    if (
        !preg_match('/^\d{1,9}(\.\d{1,3})?$/', $package_quantity)
        || (float) $package_quantity <= 0
    ) {
        wp_die('Số lượng nhập phải lớn hơn 0.');
    }

    if (
        !hpi_valid_stock_date($received_date)
        || $received_date > current_time('Y-m-d')
    ) {
        wp_die('Ngày nhập kho không hợp lệ.');
    }

    if (
        !hpi_valid_stock_date($expiry_date)
        || $expiry_date < $received_date
        || $expiry_date < current_time('Y-m-d')
    ) {
        wp_die('Hạn sử dụng không hợp lệ hoặc đã hết hạn.');
    }

    // Bắt đầu giao dịch database.
    if ($wpdb->query('START TRANSACTION') === false) {
        wp_die('Không thể bắt đầu giao dịch nhập kho.');
    }

    try {

        // Khóa nguyên liệu trong lúc nhập kho.
        $ingredient = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $ingredients
                 WHERE id = %d AND is_active = 1
                 FOR UPDATE",
                $ingredient_id
            )
        );

        if (!$ingredient) {
            throw new Exception(
                'Nguyên liệu không tồn tại hoặc đã ngừng sử dụng.'
            );
        }

        // Quy cách riêng của lần nhập, không cập nhật danh mục nguyên liệu.
        $pack = $_POST['hpi_pack'] ?? '';
        $rate = $_POST['hpi_rate'] ?? '';
        if (!is_string($pack) || !$pack || !in_array($pack, array_merge(hpi_package_units(), [$ingredient->package_unit]), true)) {
            throw new Exception('Vui lòng chọn bao bì hợp lệ.');
        }
        if (!is_string($rate) || !preg_match('/^[0-9]{1,9}([.][0-9]{1,3})?$/D', $rate) || (float)$rate <= 0) {
            throw new Exception('Lượng mỗi bao bì phải lớn hơn 0, tối đa 3 chữ số thập phân.');
        }

        // Tạo lại mã ở máy chủ từ SKU đã khóa.
        $batch_code = hpi_code($ingredient->sku);
        if (strlen($batch_code) > 100) throw new Exception('Mã lô vượt 100 ký tự.');
        if (($_POST['batch_code'] ?? '') !== $batch_code) throw new Exception('Mã lô chưa đồng bộ. Hãy tải lại trang.');
        // Tính số lượng theo đơn vị sử dụng.
        $quantity = round(
            (float) $package_quantity
            * (float) $rate,
            3
        );

        if ($quantity <= 0 || $quantity >= 1000000000000) {
            throw new Exception(
                'Số lượng sau quy đổi không hợp lệ.'
            );
        }

        // Tính tổng tồn vật lý trước khi nhập.
        $stock_before = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(quantity), 0)
                 FROM $batches
                 WHERE ingredient_id = %d",
                $ingredient_id
            )
        );

        if ($stock_before === null) {
            throw new Exception(
                'Không thể kiểm tra tồn kho hiện tại.'
            );
        }

        $stock_after = round(
            (float) $stock_before + $quantity,
            3
        );

        if ($stock_after >= 1000000000000) {
            throw new Exception(
                'Tổng tồn kho vượt giới hạn lưu trữ.'
            );
        }

        // Lưu lô hàng.
        $insert_batch = $wpdb->insert(
            $batches,
            [
                'ingredient_id' => $ingredient_id,
                'batch_code'    => $batch_code,
                'quantity'      => $quantity,
                'received_date' => $received_date,
                'expiry_date'   => $expiry_date,
                'note'          => $note
            ],
            ['%d', '%s', '%f', '%s', '%s', '%s']
        );

        if ($insert_batch === false) {
            throw new Exception(
                'Không thể lưu lô hàng. Hãy kiểm tra mã lô.'
            );
        }

        $batch_id = $wpdb->insert_id;

        // Ghi chú đầy đủ quy cách lúc nhập.
        $log_note = sprintf(
            'Nhập %s %s, quy đổi %s %s/%s. %s',
            $package_quantity,
            $pack,
            (float) $rate,
            $ingredient->unit,
            $pack,
            $note
        );

        // Lưu lịch sử nhập kho.
        $insert_log = $wpdb->insert(
            $logs,
            [
                'ingredient_id'   => $ingredient_id,
                'batch_id'        => $batch_id,
                'user_id'         => get_current_user_id(),
                'action_type'     => 'stock_in',
                'quantity_change' => $quantity,
                'quantity_before' => $stock_before,
                'quantity_after'  => $stock_after,
                'event_key'       => 'stock_in_' . $request,
                'note'            => $log_note
            ],
            [
                '%d', '%d', '%d', '%s', '%f',
                '%f', '%f', '%s', '%s'
            ]
        );

        if ($insert_log === false) {
            throw new Exception(
                'Không thể ghi lịch sử hoặc phiếu đã được lưu. Vui lòng kiểm tra danh sách nhập kho.'
            );
        }

        // Xác nhận giao dịch.
        if ($wpdb->query('COMMIT') === false) {
            throw new Exception(
                'Không thể xác nhận giao dịch nhập kho.'
            );
        }

    } catch (Throwable $e) {

        $wpdb->query('ROLLBACK');

        wp_die(
            esc_html(
                $e instanceof Exception
                    ? $e->getMessage()
                    : 'Đã xảy ra lỗi khi nhập kho.'
            )
        );
    }

    wp_safe_redirect(
        admin_url('admin.php?page=hpi-stock-in&success=1&receipt=' . (int)$batch_id)
    );

    exit;
}

// Giao diện nhập kho.
function hpi_render_stock_in()
{
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Bạn không có quyền truy cập.');
    }

    global $wpdb;

    $ingredients_table = $wpdb->prefix . 'hpi_ingredients';
    $batches_table = $wpdb->prefix . 'hpi_stock_batches';

    if (get_option('hpi_db_version') !== '1.2.0') return;
    $ingredients = $wpdb->get_results(
        "SELECT * FROM $ingredients_table
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $batches = $wpdb->get_results(
        "SELECT b.*, i.name, i.unit
         FROM $batches_table b
         INNER JOIN $ingredients_table i
         ON b.ingredient_id = i.id
         WHERE b.voided = 0
         ORDER BY b.id DESC
         LIMIT 30"
    );

    ?>

    <div class="wrap hpi-dashboard">

        <?php if (isset($_GET['changed'])) : ?>
        <div class="notice notice-success is-dismissible"><p>Đã cập nhật dữ liệu kho.</p></div>
    <?php endif; ?>
    <h1>Nhập kho nguyên liệu</h1>

        <p class="hpi-description">
            Quản lý số lượng nhập, lô hàng và hạn sử dụng.
        </p>

        <?php if (isset($_GET['success'])) : ?>

            <div class="notice notice-success is-dismissible">
                <p>Nhập kho nguyên liệu thành công.</p>
            </div>

        <?php endif; ?>

        <?php if (!empty($_GET['edit_batch'])) :
            hpi_edit_panel(absint($_GET['edit_batch']));
        else : ?>
        <div class="hpi-panel">

            <h2>Thông tin nhập kho</h2>

            <?php if (empty($ingredients)) : ?>

                <p>
                    Chưa có nguyên liệu đang sử dụng.
                    Vui lòng thêm nguyên liệu trước khi nhập kho.
                </p>

                <a class="button button-primary"
                   href="<?php echo esc_url(
                       admin_url('admin.php?page=hpi-ingredients')
                   ); ?>">
                    Thêm nguyên liệu
                </a>

            <?php else : ?>

                <form method="post"
                      action="<?php echo esc_url(
                          admin_url('admin-post.php')
                      ); ?>">

                    <?php $request = wp_generate_uuid4(); wp_nonce_field('hpi_save_stock_in_' . $request); ?>
                    <input type="hidden" name="hpi_request" value="<?php echo esc_attr($request); ?>">

                    <input type="hidden"
                           name="action"
                           value="hpi_save_stock_in">

                    <div class="hpi-form-grid">

                        <div class="hpi-field">

                            <label for="hpi-ingredient">
                                Chọn nguyên liệu
                            </label>

                            <select name="ingredient_id"
                                    id="hpi-ingredient"
                                    required>

                                <option value="">
                                    Chọn nguyên liệu
                                </option>

                                <?php foreach ($ingredients as $item) : ?>

                                    <option
                                        value="<?php echo esc_attr($item->id); ?>"
                                        data-batch="<?php echo esc_attr(hpi_code($item->sku)); ?>"
                                    data-rate="<?php echo esc_attr($item->conversion_rate); ?>"
                                        data-unit="<?php echo esc_attr($item->unit); ?>"
                                        data-package="<?php echo esc_attr($item->package_unit); ?>">

                                        <?php echo esc_html(
                                            $item->sku . ' - ' . $item->name
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="hpi-field">

                            <label for="hpi-batch">
                                Mã lô hàng
                            </label>

                            <input type="text"
                                   id="hpi-batch"
                                   name="batch_code"
                                   maxlength="100"
                                   readonly placeholder="Tự điền khi chọn nguyên liệu"
                                   required>

                        </div>

                        <div class="hpi-field">
                            <label for="hpi-pack">Bao bì của lô này</label>
                            <select id="hpi-pack" name="hpi_pack" required>
                                <option value="">Chọn bao bì</option>
                                <?php foreach (hpi_package_units() as $pack) : ?>
                                <option value="<?php echo esc_attr($pack); ?>"><?php echo esc_html($pack); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="hpi-field">
                            <label for="hpi-rate">Lượng mỗi bao bì <span id="hpi-rate-unit"></span></label>
                            <input type="number" id="hpi-rate" name="hpi_rate" min="0.001" max="999999999.999" step="0.001" required placeholder="Chọn nguyên liệu trước">
                        </div>
                        <div class="hpi-field">

                            <label for="hpi-quantity">
                                Số lượng bao bì nhập
                            </label>

                            <input type="number"
                                   name="package_quantity"
                                   id="hpi-quantity"
                                   min="0.001"
                                   step="0.001"
                                   placeholder="Nhập số lượng"
                                   required>

                        </div>

                        <div class="hpi-field">

                            <label for="hpi-received">
                                Ngày nhập kho
                            </label>

                            <input type="date"
                                   id="hpi-received"
                                   name="received_date"
                                   value="<?php echo esc_attr(
                                       current_time('Y-m-d')
                                   ); ?>"
                                   max="<?php echo esc_attr(
                                       current_time('Y-m-d')
                                   ); ?>"
                                   required>

                        </div>

                        <div class="hpi-field">

                            <label for="hpi-expiry">
                                Hạn sử dụng
                            </label>

                            <input type="date"
                                   id="hpi-expiry"
                                   name="expiry_date"
                                   min="<?php echo esc_attr(
                                       current_time('Y-m-d')
                                   ); ?>"
                                   required>

                        </div>

                        <div class="hpi-field">

                            <label for="hpi-note">
                                Ghi chú
                            </label>

                            <input type="text"
                                   id="hpi-note"
                                   name="note"
                                   placeholder="Nhà cung cấp, thông tin lô hàng...">

                        </div>

                    </div>

                    <div class="hpi-conversion-box">

                        <h3>Kết quả quy đổi</h3>

                        <p id="hpi-conversion">
                            Vui lòng chọn nguyên liệu và số lượng nhập.
                        </p>

                    </div>

                    <div class="hpi-form-actions">

                        <button type="submit"
                                class="hpi-save-btn">
                            + Xác nhận nhập kho
                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

        <?php endif; ?>
        <div class="hpi-panel">

            <h2>30 lô hàng nhập gần nhất</h2>

            <table class="widefat striped">

                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã lô</th>
                        <th>Nguyên liệu</th>
                        <th>Tồn hiện tại</th>
                        <th>Ngày nhập</th>
                        <th>Hạn sử dụng</th>
                        <th>Trạng thái</th><th>Chỉnh sửa</th><th>Xóa</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($batches)) : ?>

                        <tr>
                            <td colspan="9">
                                Chưa có lô hàng nào.
                            </td>
                        </tr>

                    <?php else : ?>

                        <?php foreach ($batches as $index => $batch) : ?>

                            <tr>
                                <td>
                                    <?php echo esc_html($index + 1); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($batch->batch_code); ?><br><small>Lần nhập #<?php echo (int) $batch->id; ?></small>
                                </td>

                                <td>
                                    <?php echo esc_html($batch->name); ?>
                                </td>

                                <td>
                                    <?php echo esc_html(
                                        (float) $batch->quantity .
                                        ' ' . $batch->unit
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($batch->received_date); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($batch->expiry_date); ?>
                                </td>

                                <td>
                                    <?php

                                    $today = current_time('Y-m-d');

                                    $warning_date = current_datetime()
                                        ->modify('+7 days')
                                        ->format('Y-m-d');

                                    if ($batch->quantity <= 0) {

                                        echo '<span class="hpi-red">
                                            Hết hàng
                                        </span>';

                                    } elseif (!$batch->expiry_date) {

                                        echo '<span class="hpi-yellow">
                                            Chưa có hạn sử dụng
                                        </span>';

                                    } elseif ($batch->expiry_date < $today) {

                                        echo '<span class="hpi-red">
                                            Hết hạn
                                        </span>';

                                    } elseif ($batch->expiry_date <= $warning_date) {

                                        echo '<span class="hpi-yellow">
                                            Sắp hết hạn
                                        </span>';

                                    } else {

                                        echo '<span class="hpi-green">
                                            Còn hạn
                                        </span>';
                                    }

                                    ?>
                                </td>

                            <td><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=hpi-stock-in&edit_batch=' . (int)$batch->id)); ?>">Chỉnh sửa</a></td>
                        <td><?php hpi_delete_button('batch', $batch->id, $batch->batch_code . ' • Lần nhập #' . $batch->id . ' • ' . $batch->quantity . ' ' . $batch->unit); ?></td>
                    </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <?php
}