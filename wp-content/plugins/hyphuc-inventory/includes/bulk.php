<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    add_submenu_page('hyphuc-inventory','Nhập lô hàng loạt','Nhập lô hàng loạt','manage_woocommerce','hpi-bulk','hpi_bulk_page');
},42);
add_action('admin_enqueue_scripts',function(){
    if (($_GET['page'] ?? '')==='hpi-bulk')
        wp_enqueue_script('hpi-bulk',HPI_URL.'assets/bulk.js',[],HPI_VERSION,true);
});
function hpi_bulk_list(){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    $items=$wpdb->get_results("SELECT i.*, EXISTS(SELECT 1 FROM {$p}stock_batches b WHERE b.ingredient_id=i.id AND b.voided=0) AS has_batch
        FROM {$p}ingredients i WHERE i.is_active=1 ORDER BY i.category,i.name,i.id",OBJECT_K);
    if ($wpdb->last_error) throw new Exception('Không đọc được danh mục nguyên liệu.');
    return $items;
}
function hpi_bulk_row($i,$packs,$received,$expiry){
    $today=current_time('Y-m-d');
    if (!$i || !$i->is_active || !empty($i->has_batch)) throw new Exception('Mã đã có lô hoặc không còn hoạt động. Tải lại danh sách.');
    if (!is_string($packs) || !hpi_xpositive($packs) || (float)$i->conversion_rate<=0) throw new Exception('Kiểm tra số lượng và quy cách của '.$i->sku);
    if (!is_string($received) || !hpi_valid_stock_date($received) || $received<'1000-01-01' || $received>$today)
        throw new Exception('Ngày nhập phải hợp lệ và không sau hôm nay.');
    if (!is_string($expiry) || !hpi_valid_stock_date($expiry) || $expiry<$today || $expiry<$received)
        throw new Exception('Kiểm tra hạn sử dụng của '.$i->sku);
    $code=hpi_code($i->sku);
    $qty=round((float)$packs*(float)$i->conversion_rate,3);
    if ($qty<=0 || $qty>=1000000000000 || strlen($code)>100) throw new Exception('Mã lô hoặc số lượng vượt giới hạn tại '.$i->sku);
    return ['id'=>(int)$i->id,'sku'=>$i->sku,'name'=>$i->name,'code'=>$code,'packs'=>$packs,'qty'=>$qty,
        'unit'=>$i->unit,'pack'=>$i->package_unit,'rate'=>(string)$i->conversion_rate,'received'=>$received,'expiry'=>$expiry];
}
function hpi_bulk_save($rows,$token){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    if (!$rows || get_option('hpi_db_version')!=='1.2.0') throw new Exception('Không có lô hợp lệ hoặc phiên bản kho chưa phù hợp.');
    ksort($rows,SORT_NUMERIC);
    if (false===$wpdb->query('START TRANSACTION')) throw new Exception('Không mở được giao dịch.');
    try{
        foreach ($rows as $id=>$r){
            $i=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$p}ingredients WHERE id=%d FOR UPDATE",$id));
            if (!$i || hpi_bulk_row($i,$r['packs'],$r['received'],$r['expiry'])!==$r)
                throw new Exception('Quy cách đã thay đổi tại '.$r['sku'].'. Xem trước lại.');
            $prior=$wpdb->get_results($wpdb->prepare("SELECT id,quantity,voided FROM {$p}stock_batches WHERE ingredient_id=%d FOR UPDATE",$id));
            if ($wpdb->last_error) throw new Exception('Không kiểm tra được lô cũ.');
            foreach ($prior as $old) if (!$old->voided || (float)$old->quantity!=0)
                throw new Exception($r['sku'].' đã được nhập. Hủy toàn bộ lượt này để tránh trùng.');
            $note='Nhập lô đầu · '.$r['packs'].' '.$r['pack'].' × '.(float)$r['rate'].' '.$r['unit'];
            if (!$wpdb->insert($p.'stock_batches',['ingredient_id'=>$id,'batch_code'=>$r['code'],'quantity'=>$r['qty'],
                'received_date'=>$r['received'],'expiry_date'=>$r['expiry'],'note'=>$note])) throw new Exception('Không lưu được lô '.$r['code']);
            $batch=$wpdb->insert_id;
            if (!$wpdb->insert($p.'stock_logs',['ingredient_id'=>$id,'batch_id'=>$batch,'user_id'=>get_current_user_id(),
                'action_type'=>'stock_in','quantity_change'=>$r['qty'],'quantity_before'=>0,'quantity_after'=>$r['qty'],
                'event_key'=>'stock_in_bulk_'.$token.'_'.$id,'note'=>$note])) throw new Exception('Không lưu được lịch sử lô '.$r['code']);
        }
        if (false===$wpdb->query('COMMIT')) throw new Exception('Không xác nhận được giao dịch.');
    }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    return count($rows);
}
function hpi_bulk_page(){
    if (!current_user_can('manage_woocommerce')) wp_die('Bạn không có quyền nhập kho.');
    echo '<div class="wrap hpi-dashboard" id="hp-bulk"><h1>Nhập lô hàng loạt</h1>';
    $today=current_time('Y-m-d');
    $received=$today; $packs=$dates=[];
    try {
        $prefix='hpi_first_'.get_current_user_id().'_';
        $step=$_POST['bulk_step'] ?? '';
        if ($step){
            check_admin_referer('hpi_bulk');
            if ($step==='preview'){
                $received=sanitize_text_field(wp_unslash($_POST['received'] ?? ''));
                $packs=wp_unslash((array)($_POST['packs'] ?? []));
                $dates=wp_unslash((array)($_POST['expiry'] ?? []));
                $items=hpi_bulk_list(); $rows=[];
                foreach ($packs as $id=>$amount){
                    if ($amount==='' || $amount==='0') continue;
                    $rows[$id]=hpi_bulk_row($items[$id] ?? null,$amount,$received,$dates[$id] ?? '');
                }
                if (!$rows) throw new Exception('Điền số bao bì cho ít nhất một nguyên liệu.');
                $token=wp_generate_uuid4();
                if (!set_transient($prefix.$token,$rows,15*MINUTE_IN_SECONDS)) throw new Exception('Không lưu được bản xem trước.');
                hpi_bulk_preview($rows,$token);
                echo '</div>';return;
            }
            $token=sanitize_key($_POST['ticket'] ?? '');
            $rows=wp_is_uuid($token,4)?get_transient($prefix.$token):false;
            if (!$rows) throw new Exception('Phiếu đã lưu hoặc hết 15 phút. Kiểm tra danh sách trước khi nhập lại.');
            if ($step==='save'){
                $count=hpi_bulk_save($rows,$token);
                delete_transient($prefix.$token);
                echo '<div class="notice notice-success"><p>Đã nhập '.(int)$count.' lô và ghi lịch sử. Xem 30 lô gần nhất trong mục Nhập kho.</p></div>';
            }elseif ($step==='edit'){
                foreach($rows as $id=>$r){$packs[$id]=$r['packs'];$dates[$id]=$r['expiry'];$received=$r['received'];}
                delete_transient($prefix.$token);
            }
        }
    }catch(Throwable $e){echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div>';}
    try{$all=hpi_bulk_list();}catch(Throwable $e){echo esc_html($e->getMessage()).'</div>';return;}
    $items=array_filter($all,function($i){return !$i->has_batch && $i->conversion_rate>0;});
    $skip=count(array_filter($all,function($i){return $i->has_batch;}));
    ?>
    <div class="hpi-panel">
    <h2><?php echo count($items); ?> mã có thể nhập lô đầu · <?php echo $skip; ?> mã đã có lô</h2>
    <p>Các mã từng có lô chưa hủy, kể cả lô đã hết hạn hoặc hết hàng, được bỏ qua. Dùng mục Nhập kho khi cần bổ sung cho mã cũ.</p>
    <?php if ($items): ?>
    <form method="post" id="hp-first"><?php wp_nonce_field('hpi_bulk'); ?>
    <div class="hp-tools">
    <label>Ngày nhập chung <input type="date" required id="hp-date" name="received" value="<?php echo esc_attr($received); ?>" max="<?php echo esc_attr($today); ?>"></label>
    <button class="button" type="button" id="hp-one">Điền 1 bao bì vào các dòng trống</button>
    <label>Hạn mẫu <select id="hp-term"><option value="">Chọn thời hạn</option><option value="3">3 tháng</option><option value="6">6 tháng</option><option value="12">1 năm</option></select></label>
    <button class="button" type="button" id="hp-fill">Điền ngày còn trống</button>
    </div>
    <p>Để trống số lượng nếu chưa nhập. Hạn mẫu chỉ để thử trên localhost. Khi nhập thật, chọn đúng ngày trên từng lô, đặc biệt với sữa, trái cây tươi và topping.</p>
    <div style="overflow:auto"><table class="widefat striped"><thead><tr><th>Nguyên liệu</th><th>Mã lô</th><th>Quy cách</th><th>Số bao bì</th><th>Quy đổi</th><th>Hạn sử dụng</th></tr></thead><tbody>
    <?php foreach ($items as $id=>$i): ?>
    <tr data-rate="<?php echo esc_attr($i->conversion_rate); ?>" data-unit="<?php echo esc_attr($i->unit); ?>">
    <td><b><?php echo esc_html($i->name); ?></b><br><?php echo esc_html($i->sku); ?></td>
    <td><?php echo esc_html(hpi_code($i->sku)); ?></td>
    <td><?php echo esc_html((float)$i->conversion_rate.' '.$i->unit.' / '.$i->package_unit); ?></td>
    <td><input class="hp-packs" type="number" min="0" step="0.001" max="999999999.999" placeholder="0" name="packs[<?php echo (int)$id; ?>]" value="<?php echo esc_attr($packs[$id] ?? ''); ?>" aria-label="<?php echo esc_attr('Số bao bì '.$i->name); ?>"></td>
    <td><output>—</output></td>
    <td><input type="date" min="<?php echo esc_attr($today); ?>" name="expiry[<?php echo (int)$id; ?>]" value="<?php echo esc_attr($dates[$id] ?? ''); ?>" aria-label="<?php echo esc_attr('Hạn dùng '.$i->name); ?>"></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <div class="hp-tools"><strong id="hp-n" aria-live="polite"></strong><button class="button button-primary" name="bulk_step" value="preview">Xem trước lô hàng</button></div>
    </form>
    <?php endif; ?></div></div>
    <?php
}
function hpi_bulk_preview($rows,$token){
    echo '<div class="hpi-panel"><h2>Xem trước '.count($rows).' lô · Chưa cộng tồn</h2><form method="post">';
    wp_nonce_field('hpi_bulk');
    echo '<input type="hidden" name="ticket" value="'.esc_attr($token).'"><table class="widefat striped"><thead><tr><th>Nguyên liệu</th><th>Mã lô</th><th>Nhập</th><th>Cộng tồn</th><th>Ngày nhập</th><th>Hạn dùng</th></tr></thead><tbody>';
    foreach($rows as $r){
        echo '<tr>';
        foreach([$r['name'],$r['code'],$r['packs'].' '.$r['pack'],$r['qty'].' '.$r['unit'],implode('/',array_reverse(explode('-',$r['received']))),implode('/',array_reverse(explode('-',$r['expiry'])))] as $v)
            echo '<td>'.esc_html($v).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table><div class="hp-tools"><button class="button" name="bulk_step" value="edit">Sửa phiếu</button><button class="button button-primary" name="bulk_step" value="save">Xác nhận nhập '.count($rows).' lô</button></div></form></div>';
}
