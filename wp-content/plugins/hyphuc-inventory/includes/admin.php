<?php
/**
 * Giao diện quản lý kho Trà Hỷ Phúc.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Đăng ký menu quản lý kho.
add_action('admin_menu', 'hpi_register_admin_menu');

function hpi_register_admin_menu() {

    add_menu_page(
        'Quản lý kho Hỷ Phúc',
        'Kho Hỷ Phúc',
        'manage_woocommerce',
        'hyphuc-inventory',
        'hpi_render_dashboard',
        'dashicons-archive',
        56
    );

    add_submenu_page(
        'hyphuc-inventory',
        'Bảng điều khiển',
        'Bảng điều khiển',
        'manage_woocommerce',
        'hyphuc-inventory',
        'hpi_render_dashboard'
    );
}

add_action('admin_menu',function(){

    foreach (['Kho và lô hàng','Công thức pha chế','Báo cáo & lịch sử'] as $i=>$label) {
        $slug='hpi-view-'.($i+1);
        add_submenu_page('hyphuc-inventory',$label,$label,'manage_woocommerce',$slug,'hpi_render_dashboard');
    }
    // Keep all editing endpoints registered for WordPress permissions.
},99);
add_action('admin_head',function(){
    echo '<style>#toplevel_page_hyphuc-inventory .wp-submenu li:has(a[href*="page=hpi-"]:not([href*="page=hpi-view-"])){display:none}</style>';
});
function hpi_panel_data(){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    $today=current_time('Y-m-d');
    $read=function($sql) use ($wpdb){
        $rows=$wpdb->get_results($sql);
        if($wpdb->last_error || !is_array($rows)) wp_die('Không thể đọc dữ liệu kho. Kiểm tra cấu trúc bảng và quyền truy cập.');
        return $rows;
    };
    $items=$lots=$recipes=$logs=$daily=$index=[];
    $stock=hpi_recipe_stock();
    foreach($stock as $v){
        $i=count($items);
        $index[$v->id]=$i;
        $items[]=['i'=>$i,'id'=>(int)$v->id,'name'=>$v->name,'category'=>hpi_group($v),'sku'=>$v->sku,
            'rate'=>(float)$v->conversion_rate,'unit'=>$v->unit,'package_unit'=>$v->package_unit,
            'min'=>(float)$v->min_stock,'deleted'=>!$v->is_active,'available'=>(float)$v->available,
            'token'=>wp_create_nonce('hpi_delete_ingredient_'.$v->id)];
    }
    foreach($read("SELECT id,ingredient_id,batch_code,quantity,received_date,expiry_date FROM {$p}stock_batches WHERE voided=0 ORDER BY id DESC") as $b){
        if(!isset($index[$b->ingredient_id])) continue;
        $lots[]=['i'=>$index[$b->ingredient_id],'id'=>(int)$b->id,'code'=>$b->batch_code,'q'=>(float)$b->quantity,
            'start'=>$b->received_date,'exp'=>$b->expiry_date?:'','token'=>wp_create_nonce('hpi_delete_batch_'.$b->id)];
    }
    $data=hpi_shop_data();
    foreach($read("SELECT id,product_id,variation_id FROM {$p}recipes WHERE product_type='drink' AND is_active=1 AND size_code='' ORDER BY created_at,id") as $r){
        $id=$r->variation_id?:$r->product_id;
        $product=wc_get_product($id);
        $img=$product?wp_get_attachment_image_url($product->get_image_id(),'woocommerce_thumbnail'):false;
        $parts=[];
        $lines=$data['lines'][$id]??[];
        $samples=$data['samples'][$id]??[];
        foreach($lines as $key=>$amount){
            if(!isset($index[$key])) continue;
            $parts[]=[$index[$key],(float)$amount,$samples[$key]??null];
        }
        $caps=[];
        foreach(['S','M','L'] as $size) $caps[]=hpi_capacity(hpi_scaled($lines,$size,$samples),$stock)[0];
        $recipes[]=['id'=>(int)$r->id,'name'=>hpi_recipe_label($product),'img'=>esc_url_raw($img?:wc_placeholder_img_src()),
            'parts'=>$parts,'caps'=>$caps,'token'=>wp_create_nonce('hpi_recipe_'.$r->id)];
    }
    $from=substr($today,0,4)-4;
    foreach($read($wpdb->prepare("SELECT DATE(created_at) d,SUM(action_type='stock_in') incoming,SUM(action_type IN ('hpi_out','hpi_used')) outgoing FROM {$p}stock_logs WHERE created_at >= %s GROUP BY DATE(created_at)",$from.'-01-01')) as $row)
        $daily[]=['d'=>$row->d,'incoming'=>(int)$row->incoming,'outgoing'=>(int)$row->outgoing];
    $start=gmdate('Y-m-d',strtotime($today.' UTC')-29*86400);
    foreach($read($wpdb->prepare("SELECT l.ingredient_id,l.quantity_change,l.action_type,l.order_id,DATE(l.created_at) d,b.batch_code FROM {$p}stock_logs l LEFT JOIN {$p}stock_batches b ON b.id=l.batch_id WHERE l.created_at >= %s ORDER BY l.created_at DESC,l.id DESC",$start)) as $l){
        if(!isset($index[$l->ingredient_id])) continue;
        $logs[]=['i'=>$index[$l->ingredient_id],'d'=>$l->d,'n'=>(float)$l->quantity_change,'type'=>$l->action_type,'code'=>$l->batch_code?:'—','no'=>$l->order_id?(int)$l->order_id:'—'];
    }
    $admin=admin_url('admin.php');
    $post=admin_url('admin-post.php');
    $user=wp_get_current_user()->display_name;
    $page=array_search(sanitize_key($_GET['page']??''),['hyphuc-inventory','hpi-view-1','hpi-view-2','hpi-view-3'],true)?:0;
    $receipt=absint($_GET['receipt']??0);
    $tab=in_array($page,[1,3],true)?min(3,absint($_GET['panel_tab']??0)):0;
    $brand=hpi_brand();
    return compact('brand','receipt','tab','today','items','lots','recipes','logs','daily','admin','post','user','page');
}
function hpi_render_dashboard(){
    hpi_recipe_access();
    $json=wp_json_encode(hpi_panel_data(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS);
    if(!$json) wp_die('Không thể mã hóa dữ liệu kho.');
    $html=file_get_contents(HPI_PATH.'assets/panel.html');
    if(!$html) wp_die('Thiếu giao diện kho. Kiểm tra thư mục assets.');
    $html=str_replace('HPI_ASSETS',esc_url(HPI_URL.'assets/'),$html);
    $html=str_replace('HPI_DATA',$json,$html);
    echo '<iframe title="Kho Hỷ Phúc" style="width:100%;height:calc(100vh - 55px);border:0" srcdoc="'.htmlspecialchars($html,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'"></iframe>';
}

// Read the active site's identity without changing theme settings.
function hpi_brand(){
    $logos=[];
    foreach(['site_logo','custom_logo','site_logo_small','site_logo_dark'] as $key){
        $value=get_theme_mod($key);
        if(is_array($value)) $value=$value['url']??$value['id']??'';
        if(is_numeric($value)) $value=wp_get_attachment_image_url((int)$value,'full');
        if(!is_string($value)||!$value) continue;
        $path=wp_parse_url($value,PHP_URL_PATH);
        if($path && strpos($path,'/uploads/')!==false){
            $uploads=wp_get_upload_dir();
            $logos[]=esc_url_raw($uploads['baseurl'].'/'.explode('/uploads/',$path,2)[1]);
        }
        $logos[]=esc_url_raw($value,['http','https']);
    }
    $primary=sanitize_hex_color((string)get_theme_mod('color_primary',''));
    $secondary=sanitize_hex_color((string)get_theme_mod('color_secondary',''));
    return ['logos'=>array_values(array_unique(array_filter($logos))),'primary'=>$primary?:'#824526',
        'accent'=>$secondary?:'#c58a4b','home'=>home_url('/')];
}
add_action('admin_enqueue_scripts',function(){
    if(!wp_style_is('hpi-admin-style','enqueued')) return;
    $brand=hpi_brand();
    wp_add_inline_style('hpi-admin-style','body{--hpi-base:'.$brand['primary'].';--hpi-ink:color-mix(in srgb,var(--hpi-base) 62%,#24130c)}');
},30);
