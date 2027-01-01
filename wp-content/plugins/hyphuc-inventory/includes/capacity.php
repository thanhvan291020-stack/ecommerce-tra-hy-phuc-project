<?php
defined('ABSPATH') || exit;

// Kho tính theo đơn vị sử dụng, trừ giữ chỗ trên từng lô trước khi cộng.
function hpi_recipe_stock($public = false) {
    global $wpdb;
    $p = $wpdb->prefix . 'hpi_';
    $day = current_time('Y-m-d');
    $sql = "SELECT i.*, COALESCE(t.available,0) AS available
        FROM {$p}ingredients i LEFT JOIN (
            SELECT b.ingredient_id, SUM(GREATEST(0,b.quantity-COALESCE(r.held,0))) AS available
            FROM {$p}stock_batches b LEFT JOIN (
                SELECT batch_id,SUM(quantity) AS held FROM {$p}stock_reservations
                WHERE status='reserved' AND (expires_at IS NULL OR expires_at > %s)
                GROUP BY batch_id
            ) r ON b.id=r.batch_id
            WHERE b.voided=0 AND b.received_date <= %s AND b.expiry_date >= %s
            GROUP BY b.ingredient_id
        ) t ON i.id=t.ingredient_id ORDER BY i.name,i.id";
    $stock = $wpdb->get_results($wpdb->prepare($sql,current_time('mysql'),$day,$day), OBJECT_K);
    if ($wpdb->last_error && $public) return [];
    if ($wpdb->last_error) wp_die('Không đọc được kho. Hãy kiểm tra cập nhật bảng lô hàng.');
    return $stock;
}

// Số nguyên phần nghìn tránh sai số khi chia định lượng thập phân.
/**
 * @param string|float|int $n
 */
function hpi_thousandths($n) {
    $parts = explode('.', (string)$n);
    return ((int)$parts[0])*1000 + (int)substr(($parts[1] ?? '').'000',0,3);
}

/**
 * @param array $lines
 * @param array $stock
 */
function hpi_capacity($lines, $stock) {
    $min = null;
    $limits = [];
    foreach ($lines as $key=>$amount) {
        $i = $stock[$key] ?? null;
        $need = hpi_thousandths($amount);
        $count = $i && $i->is_active && $need > 0 ? intdiv(hpi_thousandths($i->available), $need) : 0;
        if ($min === null || $count < $min) {
            $limits = [];
            $min = $count;
        }
        if ($count === $min) $limits[] = $i->name ?? 'Thiếu nguyên liệu';
    }
    return [$min ?? 0, implode(', ', $limits)];
}

