<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    foreach (['expiry'=>'Hạn sử dụng','history'=>'Lịch sử kho'] as $key=>$label)
        add_submenu_page('hyphuc-inventory',$label,$label,'manage_woocommerce','hpi-'.$key,'hpi_report_'.$key);
},40);

function hpi_report_arg($key) {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}
function hpi_report_link($page,$args=[]) {
    return esc_url(add_query_arg(['page'=>'hpi-'.$page]+$args,admin_url('admin.php')));
}
function hpi_report_qty($n,$unit) {
    $v=rtrim(rtrim(number_format((float)$n,3,',','.'),'0'),',');
    return esc_html($v.' '.$unit);
}
function hpi_report_day($s){
    return !$s || $s==='0000-00-00'?'—':esc_html(implode('/',array_reverse(explode('-',substr($s,0,10)))));
}
function hpi_expiry_data(){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    $rows=$wpdb->get_results("SELECT b.id,b.batch_code,b.quantity,b.received_date,b.expiry_date,i.name,i.unit,i.sku
      FROM {$p}stock_batches b JOIN {$p}ingredients i ON i.id=b.ingredient_id
      WHERE b.voided=0 AND b.quantity>0 ORDER BY b.expiry_date,b.id");
    if ($wpdb->last_error) return null;
    $today=new DateTimeImmutable(current_time('Y-m-d'));
    $counts=array_fill_keys(['expired','today','soon','later','missing'],0);
    foreach ($rows as $r) {
        $date=$r->expiry_date;
        $days=null;
        if ($date && $date!=='0000-00-00') $days=(int)$today->diff(new DateTimeImmutable($date))->format('%r%a');
        $r->status=$days===null?'missing':($days<0?'expired':($days===0?'today':($days<=7?'soon':'later')));
        $r->remaining=$days===null?'Thiếu hạn dùng':($days<0?'Quá hạn '.abs($days).' ngày':($days===0?'Hết hạn hôm nay':"Còn $days ngày"));
        ++$counts[$r->status];
    }
    return [$rows,$counts];
}
function hpi_expiry_summary(){
    $data=hpi_expiry_data();
    if (!$data) {echo '<p>Chưa đọc được hạn sử dụng.</p>';return;}
    $c=$data[1];
    $n=array_sum($c)-$c['later'];
    echo '<div class="hpr-summary"><strong>'.($n?"$n lô cần kiểm tra":'Không có lô cần cảnh báo trong 7 ngày tới').'</strong><span>'.
        $c['expired'].' quá hạn · '.$c['today'].' hết hạn hôm nay · '.$c['soon'].' sắp hết hạn · '.$c['missing'].' thiếu hạn dùng</span>
        <a href="'.hpi_report_link('expiry').'">Xem hạn sử dụng</a><a href="'.hpi_report_link('history').'">Lịch sử kho</a></div>';
}
function hpi_report_expiry(){
    if (!current_user_can('manage_woocommerce')) wp_die('Bạn không có quyền xem kho.');
    $data=hpi_expiry_data();
    if (!$data) wp_die('Không đọc được danh sách lô.');
    [$rows,$counts]=$data;
    $labels=['expired'=>'Đã quá hạn','today'=>'Hết hạn hôm nay','soon'=>'Còn 1–7 ngày','later'=>'Trên 7 ngày','missing'=>'Thiếu hạn dùng'];
    $filter=hpi_report_arg('state');
    if (!isset($labels[$filter])) $filter='';
    ?>
    <div class="wrap hpi-dashboard hpr"><h1>Hạn sử dụng</h1>
    <p class="hpi-description">Chỉ hiển thị lô còn hàng, chưa bị hủy. Lô quá hạn hoặc thiếu hạn dùng được loại khỏi số ly có thể pha.</p>
    <nav class="hpr-tabs">
    <?php foreach ([''=>'Tất cả']+$labels as $key=>$label) {
        echo '<a class="'.($key===$filter?'active':'').'" href="'.hpi_report_link('expiry',['state'=>$key]).'">'.esc_html($label).' <b>'.($counts[$key]??count($rows)).'</b></a>';
    } ?>
    </nav><div class="hpr-box"><table><thead><tr><th>Nguyên liệu</th><th>Mã lô</th><th>Tồn lô</th><th>Ngày nhập</th><th>Hạn dùng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($rows as $r):
        if ($filter && $filter!==$r->status) continue; ?>
        <tr><td><strong><?=esc_html($r->name)?></strong><small><?=esc_html($r->sku)?></small></td>
        <td><a href="<?=hpi_report_link('history',['lot'=>(int)$r->id])?>"><?=esc_html($r->batch_code)?></a></td>
        <td><?=hpi_report_qty($r->quantity,$r->unit)?></td><td><?=hpi_report_day($r->received_date)?></td><td><?=hpi_report_day($r->expiry_date)?></td>
        <td><span class="hpr-tag <?=esc_attr($r->status)?>"><?=esc_html($r->remaining)?></span></td>
        <td><a href="<?=hpi_report_link('stock-in',['edit_batch'=>(int)$r->id])?>">Chỉnh sửa</a></td></tr>
    <?php endforeach;
    if (!($counts[$filter]??count($rows))) echo '<tr><td colspan="7">Không có lô thuộc nhóm này.</td></tr>'; ?>
    </tbody></table></div></div>
    <?php
}
function hpi_report_history(){
    global $wpdb;
    if (!current_user_can('manage_woocommerce')) wp_die('Bạn không có quyền xem lịch sử kho.');
    $p=$wpdb->prefix.'hpi_';
    $labels=['stock_in'=>'Nhập kho','hpi_out'=>'Xuất kho','hpi_used'=>'Xuất đã dùng','hpi_back'=>'Hoàn kho','batch_edit'=>'Chỉnh sửa','batch_void'=>'Hủy lô'];
    $kind=hpi_report_arg('kind');
    $q=hpi_report_arg('term');
    $order=absint(hpi_report_arg('oid'));
    $lot=absint(hpi_report_arg('lot'));
    $pg=max(1,min(1000000,absint(hpi_report_arg('pg'))));
    $args=[]; $where=['1=1']; $params=[];
    if ($lot) {$args['lot']=$lot;$where[]='l.batch_id=%d';$params[]=$lot;}
    if ($order) {$args['oid']=$order;$where[]='l.order_id=%d';$params[]=$order;}
    if (isset($labels[$kind])) {$args['kind']=$kind;$where[]='l.action_type=%s';$params[]=$kind;}
    if ($q!=='') {
        $args['term']=rawurlencode($q);
        $where[]='(i.name LIKE %s OR i.sku LIKE %s OR b.batch_code LIKE %s)';
        $params=array_merge($params,array_fill(0,3,'%'.$wpdb->esc_like($q).'%'));
    }
    foreach (['start'=>'>=','end'=>'<='] as $k=>$op) {
        $date=hpi_report_arg($k);
        if (!$date) continue;
        if (!hpi_valid_stock_date($date)) wp_die('Ngày lọc không hợp lệ.');
        $args[$k]=$date;$where[]="l.created_at $op %s";$params[]=$date.($k==='start'?' 00:00:00':' 23:59:59');
    }
    if (isset($args['start'],$args['end']) && $args['start']>$args['end']) wp_die('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.','',['back_link'=>true]);
    $from=" FROM {$p}stock_logs l LEFT JOIN {$p}ingredients i ON i.id=l.ingredient_id LEFT JOIN {$p}stock_batches b ON b.id=l.batch_id WHERE ".implode(' AND ',$where);
    if ($params) $from=$wpdb->prepare($from,$params);
    $total=(int)$wpdb->get_var('SELECT COUNT(*)'.$from);
    if ($wpdb->last_error) wp_die('Không đếm được giao dịch.');
    $pages=max(1,(int)ceil($total/25));$pg=min($pg,$pages);
    $rows=$wpdb->get_results('SELECT l.*,i.name,i.unit,i.sku,b.batch_code'.$from.' ORDER BY l.id DESC LIMIT 25 OFFSET '.(($pg-1)*25));
    if ($wpdb->last_error) wp_die('Không đọc được giao dịch.');
    ?>
    <div class="wrap hpi-dashboard hpr"><h1>Lịch sử kho</h1>
    <p class="hpi-description">Mỗi dòng là một giao dịch theo lô. Tồn trước và sau là tổng lượng nguyên liệu ở tất cả các lô chưa hủy, kể cả lô quá hạn.</p>
    <form class="hpr-filters" method="get" action="<?=esc_url(admin_url('admin.php'))?>">
    <input type="hidden" name="page" value="hpi-history">
    <?php if ($lot) echo '<input type="hidden" name="lot" value="'.$lot.'"><strong>Đang lọc lô #'.$lot.'</strong>'; ?>
    <label>Nguyên liệu hoặc mã lô<input name="term" value="<?=esc_attr($q)?>" placeholder="Ví dụ LO-HS-001"></label>
    <label>Mã đơn<input type="number" min="1" name="oid" value="<?=$order?:''?>"></label>
    <label>Giao dịch<select name="kind"><option value="">Tất cả</option>
    <?php foreach ($labels as $k=>$title) echo '<option value="'.$k.'" '.selected($kind,$k,false).'>'.$title.'</option>'; ?>
    </select></label>
    <label>Từ ngày<input type="date" name="start" value="<?=esc_attr($args['start']??'')?>"></label>
    <label>Đến ngày<input type="date" name="end" value="<?=esc_attr($args['end']??'')?>"></label>
    <button type="submit">Lọc</button><a href="<?=hpi_report_link('history')?>">Xóa bộ lọc</a></form>
    <div class="hpr-box"><table><thead><tr><th>Thời gian</th><th>Nguyên liệu</th><th>Mã lô</th><th>Giao dịch</th><th>Tồn trước</th><th>Thay đổi</th><th>Tồn sau</th><th>Đơn hàng</th></tr></thead><tbody>
    <?php foreach ($rows as $r):
        $delta=(float)$r->quantity_change;$unit=$r->unit??''; ?>
        <tr><td><?=hpi_report_day($r->created_at)?><small><?=esc_html(substr($r->created_at,11,8))?></small></td>
        <td><strong><?=esc_html($r->name??'—')?></strong><small><?=esc_html($r->sku??'')?></small></td>
        <td><?=esc_html($r->batch_code??'—')?><?php if($r->batch_id) echo '<small>Lần nhập #'.(int)$r->batch_id.'</small>'; ?></td><td><?=esc_html($labels[$r->action_type]??$r->action_type)?></td>
        <td><?=hpi_report_qty($r->quantity_before,$unit)?></td>
        <td><span class="hpr-tag <?=$delta<0?'expired':($delta>0?'later':'missing')?>"><?=($delta>0?'+':'').hpi_report_qty($delta,$unit)?></span></td>
        <td><?=hpi_report_qty($r->quantity_after,$unit)?></td><td>
        <?php if ($r->order_id) echo '<a href="'.hpi_report_link('history',['oid'=>(int)$r->order_id]).'">#'.(int)$r->order_id.'</a>';else echo '—'; ?>
        </td></tr>
    <?php endforeach;
    if (!$rows) echo '<tr><td colspan="8">Không tìm thấy giao dịch phù hợp.</td></tr>'; ?>
    </tbody></table></div><div class="hpr-tabs">
    <?php if ($pg>1) echo '<a href="'.hpi_report_link('history',$args+['pg'=>$pg-1]).'">← Trang trước</a>';
    echo "<strong>$total giao dịch · Trang $pg/$pages</strong>";
    if ($pg<$pages) echo '<a href="'.hpi_report_link('history',$args+['pg'=>$pg+1]).'">Trang sau →</a>'; ?>
    </div></div>
    <?php
}
