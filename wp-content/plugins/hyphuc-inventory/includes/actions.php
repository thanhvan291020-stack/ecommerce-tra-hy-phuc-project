<?php
defined('ABSPATH') || exit;

function hpi_code($sku) {
    return preg_match('/^NL-/i', $sku) ? 'LO-' . substr($sku, 3) : 'LO-' . $sku;
}

function hpi_group($item) {
    if (!$item) return '';
    if (in_array($item->category, hpi_ingredient_categories(), true)) return $item->category;
    $names = [
        'hat-sen'=>'Hạt và ngũ cốc', 'ky-tu'=>'Trái cây khô',
        'long-nhan'=>'Trái cây khô', 'tao-do'=>'Trái cây khô',
        'duong-phen'=>'Đường, siro và chất tạo ngọt'
    ];
    $groups = [
        'Siro'=>'Đường, siro và chất tạo ngọt',
        'Đường và chất tạo ngọt'=>'Đường, siro và chất tạo ngọt',
        'Thảo mộc'=>'Hoa, lá và gia vị', 'Topping'=>'Topping chế biến sẵn',
        'Trái cây'=>'Trái cây tươi'
    ];
    return $names[sanitize_title($item->name)] ?? $groups[$item->category] ?? $item->category;
}

function hpi_delete_button($type, $id, $label) {
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          onsubmit="return confirm(this.dataset.confirm)"
          data-confirm="<?php echo esc_attr('Xác nhận xóa ' . $label . '?'); ?>">
        <?php wp_nonce_field("hpi_delete_{$type}_$id", '_wpnonce', false); ?>
        <input type="hidden" name="action" value="hpi_delete_row">
        <input type="hidden" name="kind" value="<?php echo esc_attr($type); ?>">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <button type="submit" class="button hpi-remove">Xóa</button>
    </form>
    <?php
}

function hpi_count_links($table, $column, $id, $condition='1=1') {
    global $wpdb;
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}hpi_$table WHERE $column=%d AND ($condition) FOR UPDATE", $id
    ));
    if ($count === null || $wpdb->last_error) throw new Exception('Không kiểm tra được dữ liệu liên quan.');
    return (int) $count;
}

function hpi_edit_panel($id) {
    global $wpdb;
    $p = $wpdb->prefix . 'hpi_';
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT b.*, i.name, i.unit FROM {$p}stock_batches b JOIN {$p}ingredients i
         ON i.id=b.ingredient_id WHERE b.id=%d AND b.voided=0", $id));
    if (!$row) wp_die('Không tìm thấy lô này.');
    $note = $row->note;
    if ($note === null) {
        $original = $wpdb->get_var($wpdb->prepare(
            "SELECT note FROM {$p}stock_logs WHERE batch_id=%d AND action_type='stock_in' ORDER BY id LIMIT 1", $id));
        $note = preg_replace('~^Nhập .*?quy đổi .*?/[^.]+\.\s*~u', '', (string) $original);
    }
    ?>
    <div class="hpi-panel">
      <h2>Chỉnh sửa <?php echo esc_html($row->batch_code . ' • ' . $row->name . ' • Lần nhập #' . $id); ?></h2>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('hpi_edit_' . $id); ?>
        <input type="hidden" name="action" value="hpi_edit_batch">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <input type="hidden" name="version" value="<?php echo esc_attr(hpi_batch_version($row)); ?>">
        <div class="hpi-form-grid">
          <label class="hpi-field">Tồn hiện tại (<?php echo esc_html($row->unit); ?>)
            <input name="quantity" type="number" min="0" step="0.001" required value="<?php echo esc_attr($row->quantity); ?>">
            <small>Nhập số đã quy đổi, không nhập số gói. Lô đã dùng chỉ được sửa ngày và ghi chú.</small>
          </label>
          <label class="hpi-field">Ngày nhập kho
            <input type="date" name="received_date" required max="<?php echo esc_attr(current_time('Y-m-d')); ?>" value="<?php echo esc_attr($row->received_date); ?>">
          </label>
          <div class="hpi-field"><label for="hpi-edit-expiry">Hạn sử dụng</label>
            <input type="date" id="hpi-edit-expiry" name="expiry_date" required value="<?php echo esc_attr($row->expiry_date); ?>">
          </div>
          <label class="hpi-field">Ghi chú<input type="text" name="note" value="<?php echo esc_attr($note); ?>"></label>
        </div>
        <div class="hpi-form-actions"><button class="hpi-save-btn">Lưu thay đổi</button>
          <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=hpi-stock-in')); ?>">Hủy chỉnh sửa</a>
        </div>
      </form>
    </div>
    <?php
}

function hpi_batch_version($row) {
    return wp_hash(serialize([$row->id,$row->quantity,$row->received_date,$row->expiry_date,$row->note]));
}

add_action('admin_post_hpi_delete_row', 'hpi_change_row');
add_action('admin_post_hpi_edit_batch', 'hpi_change_row');
function hpi_change_row() {
    global $wpdb;
    if (!current_user_can('manage_woocommerce') || get_option('hpi_db_version') !== '1.2.0') wp_die('Không thể thao tác kho.');
    $id = absint($_POST['id'] ?? 0);
    $delete = current_action() === 'admin_post_hpi_delete_row';
    $type = $delete ? sanitize_key($_POST['kind'] ?? '') : 'batch';
    if (!$id || !in_array($type, ['ingredient','batch'], true)) wp_die('Dữ liệu không hợp lệ.');
    check_admin_referer($delete ? "hpi_delete_{$type}_$id" : "hpi_edit_$id");
    $p = $wpdb->prefix . 'hpi_';
    $b = $p . 'stock_batches';
    $is_item = $type === 'ingredient';
    $item_id = $is_item ? $id : (int) $wpdb->get_var($wpdb->prepare("SELECT ingredient_id FROM $b WHERE id=%d", $id));
    if (!$item_id || false === $wpdb->query('START TRANSACTION')) wp_die('Không bắt đầu được thao tác kho.');
    try {
        $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$p}ingredients WHERE id=%d FOR UPDATE", $item_id));
        if (!$item) throw new Exception('Không tìm thấy nguyên liệu.');
        if ($is_item) {
            foreach (['stock_batches','recipe_items','stock_reservations','stock_logs'] as $table) {
                if (hpi_count_links($table, 'ingredient_id', $id)) {
                    throw new Exception('Nguyên liệu có lịch sử kho, giữ chỗ hoặc công thức. Hãy bỏ chọn “Đang sử dụng” để ngừng nhập mới.');
                }
            }
            if (1 !== $wpdb->delete($p.'ingredients', ['id'=>$id])) throw new Exception('Không thể xóa nguyên liệu.');
        } else {
            $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $b WHERE id=%d AND ingredient_id=%d AND voided=0 FOR UPDATE", $id, $item_id));
            if (!$row) throw new Exception('Lô không còn tồn tại.');
            if (hpi_count_links('stock_reservations','batch_id',$id,"status='reserved'")) throw new Exception('Lô đang được giữ cho đơn hàng.');
            $before = $wpdb->get_var($wpdb->prepare("SELECT SUM(quantity) FROM $b WHERE ingredient_id=%d AND voided=0", $item_id));
            if ($before === null) throw new Exception('Không thể tính tồn kho.');
            if ($delete) {
                $data = ['quantity'=>0,'voided'=>1];
            } else {
                if (hpi_batch_version($row) !== ($_POST['version'] ?? '')) throw new Exception('Lô đã thay đổi. Vui lòng tải lại trang.');
                $q = sanitize_text_field(wp_unslash($_POST['quantity'] ?? ''));
                $s = sanitize_text_field(wp_unslash($_POST['received_date'] ?? ''));
                $e = sanitize_text_field(wp_unslash($_POST['expiry_date'] ?? ''));
                if (!preg_match('/^\d{1,12}(\.\d{1,3})?$/D',$q) || ((float)$q <= 0 && $row->quantity > 0)) throw new Exception('Số lượng không hợp lệ.');
                if (!hpi_valid_stock_date($s) || !hpi_valid_stock_date($e) || $s > current_time('Y-m-d') || $e < $s || $s < '1000-01-01') throw new Exception('Kiểm tra ngày nhập và hạn sử dụng.');
                $data = ['quantity'=>$q,'received_date'=>$s,'expiry_date'=>$e,'note'=>sanitize_text_field(wp_unslash($_POST['note'] ?? ''))];
            }
            $delta = round((float)$data['quantity'] - (float)$row->quantity, 3);
            if (($delete || $delta != 0) && (
                hpi_count_links('stock_reservations','batch_id',$id)
                || hpi_count_links('stock_logs','batch_id',$id,"action_type NOT IN ('stock_in','batch_edit') OR order_id IS NOT NULL")
                || (float)$row->quantity <= 0
            )) throw new Exception('Lô đã có giao dịch. Chỉ có thể sửa ngày và ghi chú.');
            $after = round((float)$before + $delta,3);
            if ($after < 0 || $after >= 1e12 || false === $wpdb->update($b,$data,['id'=>$id])) throw new Exception('Không thể cập nhật lô.');
            $log = ['ingredient_id'=>$item_id,'batch_id'=>$id,'user_id'=>get_current_user_id(),
                'action_type'=>$delete?'batch_void':'batch_edit','quantity_change'=>$delta,
                'quantity_before'=>$before,'quantity_after'=>$after,
                'note'=>wp_json_encode(['before'=>$row,'changes'=>$data],JSON_UNESCAPED_UNICODE)];
            if (!$wpdb->insert($p.'stock_logs',$log)) throw new Exception('Không thể ghi lịch sử.');
        }
        if (false === $wpdb->query('COMMIT')) throw new Exception('Không thể lưu thay đổi.');
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        wp_die(esc_html($error->getMessage()), '', ['back_link'=>true]);
    }
    $page = $is_item ? 'hpi-ingredients' : 'hpi-stock-in';
    if ($delete && !empty($_POST['hpi_panel'])) {
        wp_safe_redirect(admin_url('admin.php?page=hpi-view-1&panel_tab='.min(3,absint($_POST['panel_tab']??0)).'&removed=1'));
        exit;
    }
    wp_safe_redirect(admin_url("admin.php?page=$page&changed=1"));
    exit;
}
