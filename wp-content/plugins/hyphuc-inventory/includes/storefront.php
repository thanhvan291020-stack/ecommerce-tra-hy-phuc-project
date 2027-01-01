<?php
defined('ABSPATH') || exit;

// Chỉ đọc công thức một lần trong mỗi yêu cầu, không lưu qua ngày hoặc qua phiên.
function hpi_shop_data() {
    global $wpdb;
    static $data = null;
    if ($data !== null) return $data;
    $data = ['lines'=>[], 'parents'=>[], 'stock'=>[], 'cups'=>[], 'samples'=>[], 'sizes'=>[], 'tops'=>[]];
    if (get_option('hpi_db_version') !== '1.2.0') return $data;
    $p = $wpdb->prefix . 'hpi_';
    $sample = get_option("hpi_portion_ready") ? ",x.portion_sample" : "";
    $rows = $wpdb->get_results("SELECT r.product_id,r.variation_id,x.ingredient_id,x.quantity{$sample}
        FROM {$p}recipes r LEFT JOIN {$p}recipe_items x ON r.id=x.recipe_id
        WHERE r.product_type='drink' AND r.is_active=1 AND r.size_code=''");
    if (!is_array($rows)) return $data;
    foreach ($rows as $row) {
        $id = (int)($row->variation_id ?: $row->product_id);
        if (!$row->variation_id && !empty($row->portion_sample))
            $data['samples'][$id][$row->ingredient_id] = json_decode($row->portion_sample,true);
        if ($row->variation_id) $data['parents'][(int)$row->product_id][$id] = $id;
        if (!isset($data['lines'][$id])) $data['lines'][$id] = [];
        if ($row->ingredient_id) $data['lines'][$id][(int)$row->ingredient_id] = $row->quantity;
    }
    $data['stock'] = hpi_recipe_stock(true);
    $tops = require __DIR__.'/toppings.php';
    foreach ($data['stock'] as $key=>$item) {
        $sku = $item->sku ?? '';
        if (!isset($tops[$sku])) continue;
        [$name,$amount] = $tops[$sku];
        $ok = $item->is_active && $item->unit==='g' && (float)$item->available >= $amount;
        $data['tops'][$sku] = compact('key','name','amount','ok');
    }
    foreach ($data['lines'] as $id=>$lines) {
        $data['cups'][$id] = hpi_capacity($lines, $data['stock'])[0];
        if (!isset($data['parents'][$id])) {
            foreach (['S','M','L'] as $code)
                $data['sizes'][$id][$code] = hpi_capacity(hpi_scaled($lines,$code,$data['samples'][$id] ?? []),$data['stock'])[0];
        }
    }
    return $data;
}

function hpi_scaled($lines,$code,$samples) {
    $factor = ['M'=>1.25,'L'=>1.5][$code] ?? 1;
    if ($factor==1) return $lines;
    foreach ($lines as $key=>$value) {
        $a = $samples[$key] ?? null;
        if (!empty($a['pieces']) && isset($a['amount'],$a['grams'])) {
            $value = ceil($a['amount']*$factor)*$a['grams']/$a['pieces'];
        } else $value *= $factor;
        $lines[$key] = number_format($value,3,'.','');
    }
    return $lines;
}

function hpi_choices() {
    $code = $_POST['hyphuc_size'] ?? $_POST['hpi_size'] ?? '';
    $tops = array_filter((array)($_POST['hpi_top'] ?? []),'is_string');
    return ['hpi_size'=>in_array($code,['S','M','L'],true)?$code:'S',
        'hpi_top'=>array_keys(array_intersect_key(hpi_shop_data()['tops'],array_flip($tops)))];
}
add_filter('woocommerce_add_cart_item_data',function($item,$id,$variation){
    if (!isset($_POST['hyphuc_size']) && !isset($_POST['hpi_size']) && !isset($_POST['hpi_top'])) return $item;
    return array_merge($item,hpi_choices());
},95,3);

function hpi_store_context() {
    return !is_admin() || wp_doing_ajax();
}

function hpi_managed($product) {
    if (!$product || !hpi_store_context()) return false;
    $data = hpi_shop_data();
    $id = $product->get_id();
    return isset($data['cups'][$id]) || isset($data['parents'][$id]);
}

// Với sản phẩm nhiều kích cỡ, không cộng số ly giữa các công thức dùng chung kho.
function hpi_empty_drink($product) {
    if (!hpi_managed($product)) return false;
    $id = $product->get_id();
    $data = hpi_shop_data();
    if (isset($data['cups'][$id])) return $data['cups'][$id] === 0;
    if (!$product->is_type('variable')) return false;
    foreach ($product->get_children() as $child) {
        if (isset($data['cups'][$child]) && !$data['cups'][$child]) continue;
        $size = wc_get_product($child);
        if ($size && $size->get_status()==='publish' && $size->get_price()!=='' &&
            $size->get_stock_status() !== 'outofstock') return false;
    }
    return true;
}

function hpi_drink_allowed($allowed, $product) {
    return $allowed && !hpi_empty_drink($product);
}
add_filter('woocommerce_product_is_in_stock','hpi_drink_allowed',90,2);
add_filter('woocommerce_variation_is_active','hpi_drink_allowed',90,2);
add_filter('woocommerce_is_purchasable','hpi_drink_allowed',90,2);
add_filter('woocommerce_variation_is_purchasable','hpi_drink_allowed',90,2);

function hpi_sold_button() {
    return '<button type="button" class="button hpi-sold" disabled aria-disabled="true">Hết hàng</button>';
}
function hpi_staff_slot($product) {
    return '<span class="hpi-count" data-hpi-id="'.(int)$product->get_id().'"></span>';
}
function hpi_sold($product) {
    return hpi_managed($product) && !$product->is_in_stock();
}

add_action('woocommerce_after_shop_loop_item_title',function () {
    global $product;
    if (!hpi_managed($product)) return;
    echo hpi_staff_slot($product);
    if (hpi_sold($product)) echo hpi_sold_button();
}, 15);
add_filter('woocommerce_loop_add_to_cart_link',function ($html,$product) {
    return hpi_sold($product) ? hpi_sold_button() : $html;
},99,2);
add_action('woocommerce_single_product_summary',function () {
    global $product;
    if (!hpi_managed($product)) return;
    echo hpi_staff_slot($product);
    if (hpi_sold($product)) echo hpi_sold_button();
}, 25);

add_filter('woocommerce_get_stock_html',function ($html,$product) {
    if (!hpi_managed($product)) return $html;
    return hpi_sold($product) ? '<p class="stock out-of-stock hpi-unavailable">Hết hàng</p>' : '';
},99,2);
add_filter('woocommerce_get_availability_text',function ($text,$product) {
    if (!hpi_managed($product)) return $text;
    return hpi_sold($product) ? 'Hết hàng' : '';
},99,2);
add_filter('woocommerce_available_variation',function ($info,$parent,$size) {
    if (!is_array($info) || !hpi_managed($size)) return $info;
    if (hpi_sold($size)) {
        $info['is_in_stock'] = $info['is_purchasable'] = $info['variation_is_active'] = false;
        $info['availability_html'] = '<p class="stock out-of-stock">Hết hàng</p>';
    } else {
        $info['availability_html'] = '';
    }
    return $info;
},99,3);
add_filter('woocommerce_post_class',function ($classes,$product) {
    if (hpi_sold($product)) $classes[] = 'hpi-sold-product';
    return $classes;
},90,2);

// Kiểm tra tổng nhu cầu nguyên liệu của tất cả món trong giỏ.
function hpi_cart_fits($cart, $extra_id=0, $extra_qty=0, $skip='', $choices=null) {
    $data = hpi_shop_data();
    if (!$data['lines'] && !$data['tops']) return true;
    $needs = [];
    if ($extra_id) $cart[] = ['product_id'=>$extra_id,'quantity'=>$extra_qty] + ($choices ?? hpi_choices());
    foreach ($cart as $key=>$line) {
        if ($skip !== '' && $key === $skip) continue;
        $id = (int)(!empty($line['variation_id']) ? $line['variation_id'] : $line['product_id']);
        $lines = $data['lines'][$id] ?? [];
        if (empty($line['variation_id'])) $lines = hpi_scaled($lines,$line['hyphuc_size'] ?? $line['hpi_size'] ?? 'S',$data['samples'][$id] ?? []);
        foreach (($line['hpi_top'] ?? []) as $sku) {
            $top = $data['tops'][$sku] ?? null;
            if (!$top || !$top['ok']) return false;
            $key2 = $top['key'];
            $lines[$key2] = ($lines[$key2] ?? 0) + $top['amount'];
        }
        $qty = (float)$line['quantity'];
        if ($qty <= 0) continue;
        if (isset($data['cups'][$id]) && $qty > $data['cups'][$id]) return false;
        foreach ($lines as $ingredient=>$amount) {
            $needs[$ingredient] = ($needs[$ingredient] ?? 0) + hpi_thousandths($amount)*$qty;
            if ($needs[$ingredient] > hpi_thousandths($data['stock'][$ingredient]->available)) return false;
        }
    }
    return true;
}
function hpi_cart_warning() {
    $message = 'Không đủ nguyên liệu cho các món đã chọn. Vui lòng giảm số lượng hoặc đổi món.';
    if (!wc_has_notice($message,'error')) wc_add_notice($message,'error');
    return false;
}
add_filter('woocommerce_add_to_cart_validation',function ($ok,$id,$qty,$variation=0) {
    if (!$ok || !WC()->cart) return $ok;
    return hpi_cart_fits(WC()->cart->get_cart(), $variation ?: $id, $qty, '', ['variation_id'=>$variation]+hpi_choices()) ?: hpi_cart_warning();
},95,4);
add_filter('woocommerce_update_cart_validation',function ($ok,$key,$line,$qty) {
    if (!$ok || !$qty || $qty <= $line['quantity']) return $ok;
    $id = !empty($line['variation_id']) ? $line['variation_id'] : $line['product_id'];
    return hpi_cart_fits(WC()->cart->get_cart(), $id, $qty, $key, $line) ?: hpi_cart_warning();
},95,4);
add_action('woocommerce_check_cart_items',function () {
    if (WC()->cart && !hpi_cart_fits(WC()->cart->get_cart())) hpi_cart_warning();
},95);
add_action('woocommerce_store_api_cart_errors',function ($errors,$cart) {
    if (!hpi_cart_fits($cart->get_cart())) $errors->add('hpi_shortage','Không đủ nguyên liệu. Vui lòng giảm số lượng hoặc đổi món.');
},95,2);

// Quản trị viên có thể cho nhân viên xem số ly mà không cấp quyền sửa kho.
function hpi_staff_access() {
    return current_user_can('manage_woocommerce') || current_user_can('hpi_view_stock');
}
add_action('edit_user_profile',function ($user) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user',$user->ID) || user_can($user,'manage_woocommerce')) return;
    wp_nonce_field('hpi_view_'.$user->ID,'hpi_view_token',false);
    ?>
    <h2>Kho Hỷ Phúc</h2>
    <label><input type="checkbox" value="1" name="hpi_view_stock" <?php checked(user_can($user,'hpi_view_stock')); ?>>
    Cho phép xem số ly và cảnh báo nguyên liệu trên trang bán hàng</label>
    <?php
});
add_action('edit_user_profile_update',function ($id) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user',$id) ||
        empty($_POST['hpi_view_token']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hpi_view_token'])),'hpi_view_'.$id)) return;
    $user = get_userdata($id);
    if (!$user || user_can($user,'manage_woocommerce')) return;
    if (isset($_POST['hpi_view_stock'])) $user->add_cap('hpi_view_stock');
    else $user->remove_cap('hpi_view_stock');
});

// Trừ tạm theo phiên giỏ. Không thay đổi tồn lô hoặc trạng thái mua của dòng đã có.
function hpi_remaining($data,$cart) {
    $stock=[];
    foreach ($data['stock'] as $key=>$item) $stock[$key]=clone $item;
    foreach ($cart as $line) {
        $id=!empty($line['variation_id']) ? $line['variation_id'] : $line['product_id'];
        $lines=$data['lines'][$id] ?? [];
        if (empty($line['variation_id'])) $lines=hpi_scaled($lines,$line['hyphuc_size'] ?? $line['hpi_size'] ?? 'S',$data['samples'][$id] ?? []);
        foreach ($line['hpi_top'] ?? [] as $sku) {
            $top=$data['tops'][$sku] ?? null;
            if (!$top) continue;
            $k=$top['key'];
            $lines[$k]=($lines[$k] ?? 0)+$top['amount'];
        }
        foreach ($lines as $k=>$amt) {
            if (!isset($stock[$k])) continue;
            $left=hpi_thousandths($stock[$k]->available)-hpi_thousandths($amt)*$line['quantity'];
            $stock[$k]->available=number_format(max(0,$left)/1000,3,'.','');
        }
    }
    return $stock;
}

function hpi_menu_tops(){

    $menu=[];
    foreach (require __DIR__.'/toppings.php' as $sku=>$row)
        $menu[$sku]=['name'=>$row[0]];
    return $menu;
}
function hpi_snapshot($ids,$cart,$staff,$qty=1,$chosen=[]){
    $d=hpi_shop_data();
    $stock=hpi_remaining($d,$cart);
    $result=['items'=>[], 'tops'=>[]];
    foreach ($d['tops'] as $sku=>$top)
        $result['tops'][$sku]=$top['ok'] && $stock[$top['key']]->available >= $qty*$top['amount'];
    foreach ($ids as $parent){
        foreach ($d['parents'][$parent] ?? [$parent] as $id) {
            if (!isset($d['lines'][$id])) continue;
            $row=['id'=>$id,'label'=>'','sizes'=>[]];
            if ($parent!=$id && $staff) {
                $product=wc_get_product($id);
                if (!$product || $product->get_status()!=='publish') continue;
                $row['label']=wp_strip_all_tags(wc_get_formatted_variation($product,true,false,false));
            }
            foreach ($parent==$id ? ['S','M','L'] : ['S'] as $size) {
                $lines=hpi_scaled($d['lines'][$id],$size,$d['samples'][$id] ?? []);
                $n=hpi_capacity($lines,$stock)[0];
                foreach ($chosen as $sku) {
                    if (!isset($d['tops'][$sku])) continue;
                    $t=$d['tops'][$sku]; $k=$t['key'];
                    $lines[$k]=($lines[$k] ?? 0)+$t['amount'];
                }
                $state=['ok'=>$n>0,'fits'=>$n>=$qty && hpi_capacity($lines,$stock)[0]>=$qty];
                if ($staff) $state['count']=$n;
                $row['sizes'][$size]=$state;
            }
            $result['items'][$parent][]=$row;
        }
    }
    return $result;
}
function hpi_live_cart(){
    nocache_headers();
    $ids=array_slice(array_unique(array_map('absint',(array)($_POST['ids'] ?? []))),0,100);
    $qty=max(1,absint($_POST['qty'] ?? 1));
    $staff=hpi_staff_access() && check_ajax_referer('hpi_view_cups','token',false);
    if (!WC()->cart) wp_send_json_error(null,503);
    wp_send_json_success(hpi_snapshot($ids,WC()->cart->get_cart(),$staff,$qty,hpi_choices()['hpi_top']));
}
add_action('wp_ajax_hpi_live_cart','hpi_live_cart');
add_action('wp_ajax_nopriv_hpi_live_cart','hpi_live_cart');
add_action('wp_enqueue_scripts',function(){
    wp_enqueue_style('hpi-shop',HPI_URL.'assets/storefront.css',[],HPI_VERSION);
    wp_enqueue_script('hpi-shop',HPI_URL.'assets/storefront.js',['jquery'],HPI_VERSION,true);
    wp_localize_script('hpi-shop','hpiShop',[
        'url'=>admin_url('admin-ajax.php'),'token'=>hpi_staff_access()?wp_create_nonce('hpi_view_cups'):'',
        'threshold'=>HPI_DRINK_THRESHOLD,'menu'=>hpi_menu_tops()
    ]);
});
