<?php
defined('ABSPATH') || exit;

// Lưu định lượng một phần ngay lúc đặt. Không tính lại theo công thức đã sửa.
function hpi_order_portion($line,$data) {
    $id = (int)($line['variation_id'] ?: $line['product_id']);
    $recipe = $data['lines'][$id] ?? [];
    if (!$line['variation_id']) {
        $size = $line['hyphuc_size'] ?? $line['hpi_size'] ?? 'S';
        $recipe = hpi_scaled($recipe,$size,$data['samples'][$id] ?? []);
    }
    $qty = array_map('hpi_thousandths',$recipe);
    foreach ($line['hpi_top'] ?? [] as $sku) {
        $top = $data['tops'][$sku] ?? null;
        if (!$top) throw new Exception('Vui lòng chọn lại topping.');
        $k = $top['key'];
        $qty[$k] = ($qty[$k] ?? 0) + hpi_thousandths($top['amount']);
    }
    return $qty;
}
add_action('woocommerce_checkout_create_order_line_item',function($item,$key,$line) {
    $parts = hpi_order_portion($line,hpi_shop_data());
    if ($parts) $item->update_meta_data('_hpi_portion_v1',$parts);
},100,3);

function hpi_order_needs($order) {
    $needs = [];
    foreach ($order->get_items() as $item) {
        $parts = $item->get_meta('_hpi_portion_v1',true);
        if (!$parts) continue;
        $n = (int)$item->get_quantity();
        if (!is_array($parts) || $n<=0 || $n!=$item->get_quantity()) throw new RuntimeException();
        foreach ($parts as $key=>$amount) {
            if ((int)$key<1 || (int)$amount<1) throw new RuntimeException();
            $needs[$key] = ($needs[$key] ?? 0) + $n*(int)$amount;
        }
    }
    ksort($needs,SORT_NUMERIC);
    return $needs;
}

class HPI_Order_Error extends RuntimeException {}
function hpi_order_rows($sql) {
    global $wpdb;
    $rows = $wpdb->get_results($sql);
    if ($wpdb->last_error || !is_array($rows)) throw new RuntimeException();
    return $rows;
}
function hpi_order_move($id,$event,$needs) {
    global $wpdb;
    $id = (int)$id;
    if (!$id) throw new RuntimeException();
    $p = $wpdb->prefix.'hpi_';
    $logs = $p.'stock_logs';
    $batches = $p.'stock_batches';
    $rows = hpi_order_rows("SELECT * FROM $logs WHERE order_id=$id AND action_type IN ('hpi_out','hpi_back','hpi_used') ORDER BY id FOR UPDATE");
    $open = [];
    foreach ($rows as $r) {
        if ($r->action_type==='hpi_used') return '';
        if ($r->action_type==='hpi_back') unset($open[$r->batch_id]);
        else $open[$r->batch_id]=$r;
    }
    $back = $event==='cancelled';
    $seal = in_array($event,['brew','completed'],true);
    if ($back && !$open) return '';
    if ($open && !$back) {
        if (!$seal) return '';
        $ids = implode(',',array_map('intval',array_column($open,'id')));
        if ($wpdb->query("UPDATE $logs SET action_type='hpi_used' WHERE order_id=$id AND id IN ($ids)")!==count($open)) throw new RuntimeException();
        return 'Đã ghi nhận sử dụng nguyên liệu. Hủy đơn sẽ không tự hoàn kho.';
    }
    if ($event==='brew') throw new HPI_Order_Error('Chưa có phiếu xuất. Kiểm tra tồn kho và chạy lại thao tác xuất trước khi pha.');
    if ($back) {
        $needs = [];
        foreach ($open as $r) $needs[$r->ingredient_id][$r->batch_id]=hpi_thousandths(ltrim($r->quantity_change,'-'));
        ksort($needs,SORT_NUMERIC);
    }
    if (!$needs) return '';
    $day = current_time('Y-m-d');
    $now = current_time('mysql');
    $detail = [];
    foreach ($needs as $key=>$required) {
        $key = (int)$key;
        $ing = hpi_order_rows("SELECT * FROM {$p}ingredients WHERE id=$key FOR UPDATE")[0] ?? null;
        if (!$ing || (!$back && !$ing->is_active)) throw new HPI_Order_Error('Nguyên liệu ngừng sử dụng hoặc không tồn tại.');
        $lots = hpi_order_rows("SELECT * FROM $batches WHERE ingredient_id=$key AND voided=0 ORDER BY expiry_date,received_date,id FOR UPDATE");
        $total = 0;
        foreach ($lots as $lot) $total+=hpi_thousandths($lot->quantity);
        foreach ($lots as $lot) {
            $bid = (int)$lot->id;
            if ($back) {
                if (!isset($required[$bid])) continue;
                $delta = $required[$bid];
                unset($required[$bid]);
            } else {
                if (!$lot->expiry_date || $lot->expiry_date<$day || $lot->received_date>$day) continue;
                $held = 0;
                foreach (hpi_order_rows($wpdb->prepare("SELECT quantity FROM {$p}stock_reservations WHERE batch_id=$bid AND status='reserved' AND (expires_at IS NULL OR expires_at>%s) FOR UPDATE",$now)) as $hold)
                    $held+=hpi_thousandths($hold->quantity);
                $free = hpi_thousandths($lot->quantity)-$held;
                if ($free<=0) continue;
                $delta = -min($free,$required);
                $required+=$delta;
            }
            $new = hpi_thousandths($lot->quantity)+$delta;
            if ($new<0 || $new>=1e15 || $wpdb->query($wpdb->prepare("UPDATE $batches SET quantity=%s WHERE id=$bid",number_format($new/1000,3,'.','')))!==1) throw new RuntimeException();
            $type = $back?'hpi_back':($seal?'hpi_used':'hpi_out');
            $label = $lot->batch_code.' '.($delta/1000).' '.$ing->unit;
            if (!$wpdb->insert($logs,[
                'ingredient_id'=>$key,'batch_id'=>$bid,'order_id'=>$id,'user_id'=>get_current_user_id(),
                'action_type'=>$type,'quantity_change'=>$delta/1000,'quantity_before'=>$total/1000,
                'quantity_after'=>($total+$delta)/1000,'event_key'=>"hpi:$id:".count($rows).":$bid",
                'note'=>$label
            ])) throw new RuntimeException();
            $detail[]=$label;
            $total+=$delta;
            if (!$required) break;
        }
        if ($required) throw new HPI_Order_Error(($back?'Không tìm thấy lô cần hoàn cho ':'Không đủ nguyên liệu còn hạn cho ').$ing->name.'.');
    }
    return ($back?'Hoàn kho':($seal?'Xuất kho và ghi nhận đã dùng':'Xuất kho')).' • '.implode(', ',$detail);
}

function hpi_order_sync($order,$event) {
    global $wpdb;
    $started = false;
    try {
        $needs = in_array($event,['cancelled','brew'],true)?[]:hpi_order_needs($order);
        if (!$needs && !in_array($event,['cancelled','brew'],true)) return;
        if (false===$wpdb->query('START TRANSACTION')) throw new RuntimeException();
        $started = true;
        $note = hpi_order_move($order->get_id(),$event,$needs);
        if (false===$wpdb->query('COMMIT')) throw new RuntimeException();
    } catch (Throwable $e) {
        if ($started) $wpdb->query('ROLLBACK');
        $note = 'Chưa cập nhật kho. '.($e instanceof HPI_Order_Error?$e->getMessage():'Kiểm tra dữ liệu lô và giao dịch.').' Kiểm tra trước khi pha hoặc giao hàng.';
    }
    if ($note!=='') $order->add_order_note('Kho Hỷ Phúc • '.$note);
}
add_action('woocommerce_order_status_changed',function($id,$old,$next,$order) {
    if (in_array($next,['processing','completed','cancelled'],true) && $order->get_status()===$next)
        hpi_order_sync($order,$next);
},20,4);

add_filter('woocommerce_order_actions',function($actions,$order=null) {
    if (!$order) $order = $GLOBALS["theorder"] ?? null;
    if (!$order || !current_user_can('manage_woocommerce')) return $actions;
    if ($order->has_status('processing')) $actions['hpi_brew']='Kho Hỷ Phúc – Bắt đầu pha chế';
    if ($order->has_status(['processing','completed','cancelled'])) $actions['hpi_retry']='Kho Hỷ Phúc – Thử lại giao dịch kho';
    return $actions;
},20,2);
add_action('woocommerce_order_action_hpi_brew',function($order){
    if (current_user_can('manage_woocommerce') && $order->has_status('processing')) hpi_order_sync($order,'brew');
});
add_action('woocommerce_order_action_hpi_retry',function($order){
    if (current_user_can('manage_woocommerce') && $order->has_status(['processing','completed','cancelled'])) hpi_order_sync($order,$order->get_status());
});
