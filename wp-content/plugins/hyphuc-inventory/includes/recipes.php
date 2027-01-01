<?php
defined('ABSPATH') || exit;

// Giữ lượng quy đổi trong quantity để công thức cũ vẫn tính theo gam.
add_action('admin_init', function () {
    global $wpdb;
    if (!current_user_can('manage_options') || get_option('hpi_portion_ready')) return;
    $table = $wpdb->prefix . 'hpi_recipe_items';
    $cols = $wpdb->get_col("SHOW COLUMNS FROM `$table`");
    if (!$cols || $wpdb->last_error) return;
    if (!in_array('portion_sample', $cols, true) &&
        false === $wpdb->query("ALTER TABLE `$table` ADD COLUMN portion_sample varchar(200) DEFAULT NULL")) return;
    update_option('hpi_portion_ready', '1', false);
}, 20);

/**
 * @param string $unit
 * @param string $amount
 * @param string $mode
 * @param string $pieces
 * @param string $grams
 */
function hpi_portion($unit, $amount, $mode, $pieces, $grams) {
    if ($mode === 'base') return [$amount, null];
    if ($unit !== 'g' || !in_array($mode, ['hat','cai','mieng','qua','lat','mui','cuc'], true) ||
        !is_string($pieces) || !is_string($grams) ||
        !preg_match('/^[1-9][0-9]{0,3}$/D', $amount) ||
        !preg_match('/^[1-9][0-9]{0,3}$/D', $pieces) ||
        !preg_match('/^[0-9]{1,9}(\.[0-9]{1,3})?$/D', $grams) || (float)$grams <= 0) {
        throw new Exception('Nhập số lượng nguyên từ 1 đến 9999 và số gam tương đương lớn hơn 0.');
    }
    // Làm tròn một lần ở mức 0,001 g cho toàn bộ khẩu phần.
    $total = hpi_thousandths($grams) * (int)$amount;
    if ($total >= 1000000000000 * (int)$pieces) throw new Exception('Định lượng quá lớn.');
    $mg = intdiv($total + intdiv((int)$pieces,2), (int)$pieces);
    if ($mg < 1) throw new Exception('Định lượng sau quy đổi dưới độ chính xác của kho.');
    return [number_format($mg / 1000, 3, '.', ''), wp_json_encode(compact('amount','mode','pieces','grams'))];
}

/**
 * @param object $i
 */
function hpi_count_units($i) {
    if ($i->unit !== 'g') return [];
    $units = [
        'Hạt và ngũ cốc'=>['hat'=>'hạt','cai'=>'cái'],
        'Trái cây khô'=>['hat'=>'hạt','cai'=>'cái','mieng'=>'miếng','qua'=>'quả'],
        'Trái cây tươi'=>['hat'=>'hạt','mieng'=>'miếng','cuc'=>'cục','lat'=>'lát','mui'=>'múi','qua'=>'quả']
    ];
    return $units[hpi_group($i)] ?? [];
}

/**
 * @param object $i
 * @param string|float|int $value
 * @param array $sample
 * @param array $rates
 */
function hpi_portion_fields($i, $value, $sample, $rates=[]) {
    $key = (int)$i->id;
    $mode = $sample['mode'] ?? 'base';
    $units = hpi_count_units($i);
    // Giữ đơn vị của công thức cũ nếu nguyên liệu đã được đổi nhóm.
    if ($sample && $i->unit === 'g') {
        $labels = ['hat'=>'hạt','cai'=>'cái','mieng'=>'miếng','qua'=>'quả','cuc'=>'cục','lat'=>'lát','mui'=>'múi'];
        if (isset($labels[$mode])) {
            $units[$mode] = $labels[$mode];
            $rates[$mode] = [$sample['pieces'],$sample['grams']];
        }
    }
    ?>
    <div class="hpi-portion">
        <input type="number" step="0.001" min="0.001" max="999999999.999" placeholder="—"
            aria-label="<?php echo esc_attr($i->name); ?>" data-stock="<?php echo esc_attr($i->is_active?$i->available:0); ?>"
            name="amount[<?php echo $key; ?>]" value="<?php echo esc_attr($sample['amount'] ?? $value); ?>">
        <?php if ($units) : ?>
        <select aria-label="<?php echo esc_attr('Đơn vị '.$i->name); ?>" name="mode[<?php echo $key; ?>]" class="hpi-mode"
            data-rates="<?php echo esc_attr(wp_json_encode($rates)); ?>">
            <?php foreach (['base'=>'g'] + $units as $option=>$label) : ?>
            <option value="<?php echo esc_attr($option); ?>" <?php selected($mode,$option); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
        <?php else : echo esc_html($i->unit); endif; ?>
    </div>
    </td><td>
    <?php if ($i->unit === 'g') : ?>
        <div class="hpi-portion">
        <input class="hpi-grams" aria-label="<?php echo esc_attr('Gam tương đương của '.$i->name); ?>"
            type="number" min="0.001" max="999999999.999" step="0.001" name="equivalent[<?php echo $key; ?>]"
            placeholder="—" value="<?php echo esc_attr($value); ?>" <?php if ($mode==='base') echo 'readonly'; ?>> g
        </div>
        <?php if ($units) : ?>
        <input type="hidden" class="hpi-ratio" name="ratio[<?php echo $key; ?>]" disabled>
        <?php endif; ?>
    <?php else : echo '—'; endif;
}

add_action('admin_menu', function () {
    add_submenu_page('hyphuc-inventory', 'Công thức pha chế', 'Công thức pha chế',
        'manage_woocommerce', 'hpi-recipes', 'hpi_recipe_page');
}, 22);

function hpi_recipe_access() {
    if (!current_user_can('manage_woocommerce')) wp_die('Bạn không có quyền quản lý công thức.');
    if (!get_option('hpi_portion_ready')) wp_die('Chưa cập nhật được bảng công thức. Đăng nhập quản trị viên và kiểm tra quyền ALTER của MySQL.');
    if (get_option('hpi_db_version') !== '1.2.0') wp_die('Hãy cập nhật bảng kho trước.');
}

/**
 * @param WC_Product|false|null $product
 */
function hpi_recipe_label($product) {
    if (!$product) return 'Sản phẩm không còn tồn tại';
    $title = $product->get_name();
    if ($product->is_type('variation')) {
        $title = $product->get_title().' — '.wc_get_formatted_variation($product,true,true,false);
    }
    return wp_strip_all_tags($title).' (#'.$product->get_id().')';
}

add_action('admin_post_hpi_recipe', 'hpi_save_recipe');
function hpi_save_recipe() {
    global $wpdb;
    hpi_recipe_access();
    $id = absint($_POST['recipe_id'] ?? 0);
    check_admin_referer('hpi_recipe_'.$id, isset($_POST['remove']) ? 'hpi_delete_token' : '_wpnonce');
    $p = $wpdb->prefix.'hpi_';
    $delete = isset($_POST['remove']) && $id;
    $pid = 0;
    $variation = 0;
    $lines = [];
    if (!$delete) {
        $product = wc_get_product(absint($_POST['target'] ?? 0));
        if (!$product || !$product->is_type(['simple','variation']) || $product->get_status()==='trash') wp_die('Chọn món hoặc biến thể hợp lệ.');
        $variation = $product->is_type('variation') ? $product->get_id() : 0;
        $pid = $variation ? $product->get_parent_id() : $product->get_id();
        if (!$pid || !isset($_POST['complete']) || !is_array($_POST['amount'] ?? null)) wp_die('Biểu mẫu chưa đầy đủ.');
        foreach (wp_unslash($_POST['amount']) as $key=>$raw) {
            if ($raw === '') continue;
            if (!ctype_digit((string)$key) || !is_string($raw) || !preg_match('/^[0-9]{1,9}(\.[0-9]{1,3})?$/D',$raw) || (float)$raw <= 0)
                wp_die('Định lượng phải lớn hơn 0 và có tối đa 3 chữ số thập phân. Để trống nguyên liệu không dùng.');
            $lines[(int)$key] = $raw;
        }
        if (!$lines) wp_die('Cần ít nhất một nguyên liệu.');
        ksort($lines);
    }
    if (false === $wpdb->query('START TRANSACTION')) wp_die('Không thể bắt đầu lưu.');
    try {
        $legacy = [];
        if ($id) {
            $old = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$p}recipes WHERE id=%d AND product_type='drink' AND size_code='' FOR UPDATE",$id));
            if (!$old || (!$delete && ((int)$old->product_id !== $pid || (int)$old->variation_id !== $variation)))
                throw new Exception('Công thức đã thay đổi. Hãy tải lại trang.');
            foreach ($wpdb->get_results($wpdb->prepare("SELECT ingredient_id,portion_sample FROM {$p}recipe_items WHERE recipe_id=%d", $id)) as $prior) {
                $legacy[$prior->ingredient_id] = json_decode((string)$prior->portion_sample,true)['mode'] ?? 'base';
            }
            if (false === $wpdb->delete($p.'recipe_items',['recipe_id'=>$id])) throw new Exception('Không cập nhật được định lượng.');
        }
        if ($delete) {
            if (1 !== $wpdb->delete($p.'recipes',['id'=>$id])) throw new Exception('Không xóa được công thức.');
        } else {
            $keys = implode(',', array_keys($lines));
            $found = $wpdb->get_results("SELECT id,unit,category,name FROM {$p}ingredients WHERE is_active=1 AND id IN ($keys) ORDER BY id FOR UPDATE",OBJECT_K);
            if (count($found)!==count($lines)) throw new Exception('Có nguyên liệu đã bị xóa hoặc ngừng sử dụng.');
            if (!$id) {
                if (!$wpdb->insert($p.'recipes',['product_id'=>$pid,'variation_id'=>$variation,'product_type'=>'drink','warning_threshold'=>HPI_DRINK_THRESHOLD]))
                    throw new Exception('Không thể thêm. Nếu món đã có công thức, hãy chọn Chỉnh sửa.');
                $id = $wpdb->insert_id;
            }
            foreach ($lines as $key=>$qty) {
                $mode = $_POST['mode'][$key] ?? 'base';
                $weight = $_POST['equivalent'][$key] ?? '';
                $pieces = $qty;
                if ($mode !== 'base') {
                    if (!is_string($mode) || (!isset(hpi_count_units($found[$key])[$mode]) && ($legacy[$key] ?? '') !== $mode))
                        throw new Exception('Đơn vị đếm không phù hợp với nhóm nguyên liệu.');
                    if (!is_string($weight) || !preg_match('/^[0-9]{1,9}(\.[0-9]{1,3})?$/D',$weight) || (float)$weight<=0)
                        throw new Exception('Hãy nhập số gam tương đương cho mỗi định lượng đếm.');
                    $ratio = json_decode(wp_unslash($_POST['ratio'][$key] ?? ''), true);
                    if (is_array($ratio) && isset($ratio[0],$ratio[1])) {
                        [$converted] = hpi_portion($found[$key]->unit,$qty,$mode,$ratio[0],$ratio[1]);
                        if (hpi_thousandths($converted) === hpi_thousandths($weight)) {
                            [$pieces,$weight] = $ratio;
                        }
                    }
                }
                [$grams,$sample] = hpi_portion($found[$key]->unit,$qty,$mode,$pieces,$weight);
                if (!$wpdb->insert($p.'recipe_items',['recipe_id'=>$id,'ingredient_id'=>$key,'quantity'=>$grams,'portion_sample'=>$sample]))
                    throw new Exception('Không lưu được định lượng.');
            }
        }
        if (false === $wpdb->query('COMMIT')) throw new Exception('Không xác nhận được thay đổi.');
    } catch (Throwable $e) {
        $wpdb->query('ROLLBACK');
        wp_die(esc_html($e->getMessage()),'', ['back_link'=>true]);
    }
    if ($delete && !empty($_POST['hpi_panel'])) {
        wp_safe_redirect(admin_url('admin.php?page=hpi-view-2&removed=1'));
        exit;
    }
    wp_safe_redirect(admin_url('admin.php?page=hpi-recipes&done=1'));
    exit;
}

function hpi_recipe_page() {
    global $wpdb;
    hpi_recipe_access();
    $p = $wpdb->prefix.'hpi_';
    $stock = hpi_recipe_stock();
    $recipes = $wpdb->get_results("SELECT * FROM {$p}recipes WHERE product_type='drink' AND size_code='' ORDER BY id DESC", OBJECT_K);
    if ($wpdb->last_error) wp_die('Không đọc được công thức.');
    $lines = [];
    $samples = $rates = [];
    foreach ($wpdb->get_results("SELECT * FROM {$p}recipe_items ORDER BY id ASC") as $r) {
        $lines[$r->recipe_id][$r->ingredient_id]=$r->quantity;
        if ($r->portion_sample) {
            $saved = json_decode($r->portion_sample,true);
            if (isset($saved['mode'],$saved['pieces'],$saved['grams'],$saved['amount'])) {
                $samples[$r->recipe_id][$r->ingredient_id]=$saved;
                $rates[$r->ingredient_id][$saved['mode']] = [$saved['pieces'],$saved['grams']];
            }
        }
    }
    if ($wpdb->last_error) wp_die('Không đọc được định lượng.');
    $edit = absint($_GET['edit'] ?? 0);
    if ($edit && !isset($recipes[$edit])) wp_die('Công thức không còn tồn tại.');
    $url = admin_url('admin.php?page=hpi-recipes');
    $used = [];
    foreach ($recipes as $r) $used[$r->variation_id ?: $r->product_id] = $r->id;
    ?>
    <div class="wrap hpi-dashboard">
    <h1>Công thức pha chế</h1>
    <?php if (isset($_GET['done'])) echo '<div class="notice notice-success"><p>Đã cập nhật danh sách công thức.</p></div>'; ?>
    <div class="hpi-panel">
    <h2><?php echo $edit ? 'Chỉnh sửa công thức' : 'Tạo công thức đồ uống'; ?></h2>
    <form id="hpi-recipe" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-threshold="<?php echo HPI_DRINK_THRESHOLD; ?>">
    <?php wp_nonce_field('hpi_recipe_'.$edit); ?>
    <input type="hidden" name="action" value="hpi_recipe">
    <input type="hidden" name="recipe_id" value="<?php echo $edit; ?>">
    <label class="hpi-field">
    <select aria-label="Chọn món hoặc kích cỡ" name="target" required>
    <?php if (!$edit) echo '<option value="">Chọn món hoặc kích cỡ</option>';
    $products = $edit ? [wc_get_product($recipes[$edit]->variation_id ?: $recipes[$edit]->product_id)] :
        wc_get_products(['limit'=>-1,'status'=>['publish','private','draft'],'type'=>['simple','variable'],'orderby'=>'title','order'=>'ASC']);
    foreach ($products as $product) {
        if (!$product) continue;
        $ids = $product->is_type('variable') ? $product->get_children() : [$product->get_id()];
        foreach ($ids as $id) {
            if (!$edit && isset($used[$id])) continue;
            $target = wc_get_product($id);
            if ($target) printf('<option value="%d">%s</option>', $id, esc_html(hpi_recipe_label($target)));
        }
    } ?>
    </select></label>
    <p>Với nút chọn size riêng, nhập công thức S. M nhân 1,25 và L nhân 1,5. Với biến thể WooCommerce, nhập riêng cho từng cỡ.</p>
    <table class="widefat striped hpi-formula"><thead><tr><th>Nguyên liệu</th><th>Có thể dùng</th><th>Lượng dùng</th><th>Gam tương đương</th><th>Số ly tối đa</th></tr></thead><tbody>
    <?php foreach ($stock as $i) :
        $value = $lines[$edit][$i->id] ?? '';
        if (!$i->is_active && $value==='') continue; ?>
        <tr><td><?php echo esc_html($i->name.' · '.$i->sku); if (!$i->is_active) echo ' (ngừng sử dụng)'; ?></td>
        <td><?php echo esc_html((float)($i->is_active?$i->available:0).' '.$i->unit); ?></td>
        <td><?php hpi_portion_fields($i, $value, $samples[$edit][$i->id] ?? [], $rates[$i->id] ?? []); ?></td>
        <td class="hpi-max">—</td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <input type="hidden" name="complete" value="1">
    <div class="hpi-conversion-box" aria-live="polite"><strong id="hpi-cups"></strong> <span id="hpi-status"></span></div>
    <div class="hpi-form-actions"><button class="hpi-save-btn">Lưu công thức</button>
    <?php if ($edit) echo '<a class="button" href="'.esc_url($url).'">Hủy chỉnh sửa</a>'; ?></div>
    </form></div>
    <div class="hpi-panel"><h2>Công thức đã lưu</h2>
    <p>Mỗi món được tính riêng. Các món dùng chung nguyên liệu không thể cộng dồn số ly.</p>
    <table class="widefat striped"><thead><tr><th>Món</th><th>Có thể pha</th><th>Nguyên liệu giới hạn</th><th>Trạng thái</th><th>Chỉnh sửa</th><th>Xóa</th></tr></thead><tbody>
    <?php if (!$recipes) echo '<tr><td colspan="6">Chưa có công thức.</td></tr>';
    foreach ($recipes as $r) :
        [$count,$limit] = hpi_capacity($lines[$r->id] ?? [], $stock);
        $warning = $count < HPI_DRINK_THRESHOLD;
        $target = wc_get_product($r->variation_id ?: $r->product_id); ?>
    <tr><td><?php echo esc_html(hpi_recipe_label($target)); ?></td>
    <td class="<?php echo $count?'hpi-green':'hpi-red'; ?>"><?php echo (int)$count; ?> ly</td>
    <td><?php echo esc_html($limit); ?></td>
    <td class="<?php echo !$count?'hpi-red':($warning?'hpi-yellow':'hpi-green'); ?>"><?php echo !$count?'Hết nguyên liệu':($warning?'Cần nhập thêm nguyên liệu':'Đủ nguyên liệu'); ?></td>
    <td><a class="button" href="<?php echo esc_url(add_query_arg('edit',$r->id,$url)); ?>">Chỉnh sửa</a></td>
    <td><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('Xóa công thức này? Số lượng trong kho vẫn giữ nguyên.')">
    <?php wp_nonce_field('hpi_recipe_'.$r->id,'hpi_delete_token',false); ?>
    <input type="hidden" name="action" value="hpi_recipe">
    <input type="hidden" name="recipe_id" value="<?php echo (int)$r->id; ?>">
    <button class="button hpi-remove" name="remove" value="1">Xóa</button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
    <?php
}