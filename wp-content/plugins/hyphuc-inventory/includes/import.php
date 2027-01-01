<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    add_submenu_page('hyphuc-inventory','Nhập Excel','Nhập Excel','manage_woocommerce','hpi-import','hpi_import_page');
},41);

// Chỉ đọc các cột đầu vào. Không chạy công thức hay giải nén ra thư mục web.
function hpi_xdoc($zip,$path){
    $info=$zip->statName($path);
    if (!$info || $info['size']>3000000) throw new Exception('Thiếu thành phần Excel hoặc trang tính quá lớn.');
    $xml=$zip->getFromName($path,3000001);
    if (!$xml || strpos($xml,"\0")!==false || stripos($xml,'<!DOCTYPE')!==false) throw new Exception('Tệp XML không hợp lệ.');
    $doc=new DOMDocument();
    if (!@$doc->loadXML($xml,LIBXML_NONET) || $doc->doctype) throw new Exception('Không đọc được cấu trúc Excel.');
    return $doc;
}
function hpi_xread($file){
    if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) throw new Exception('XAMPP chưa bật ZIP hoặc DOM. Có thể dùng mẫu có sẵn bên dưới.');
    $zip=new ZipArchive();
    if ($zip->open($file)!==true) throw new Exception('Hãy chọn tệp .xlsx hợp lệ, không đặt mật khẩu.');
    try{
        $paths=$strings=$rows=[];
        foreach(hpi_xdoc($zip,'xl/_rels/workbook.xml.rels')->getElementsByTagName('Relationship') as $rel){
            $path=$rel->getAttribute('Target');
            $paths[$rel->getAttribute('Id')]=$path[0]==='/'?substr($path,1):'xl/'.$path;
        }
        if ($zip->locateName('xl/sharedStrings.xml')!==false)
            foreach(hpi_xdoc($zip,'xl/sharedStrings.xml')->getElementsByTagName('si') as $v) $strings[]=$v->textContent;
        $cols=['Menu'=>'ABC','DinhLuong'=>'ABCDE','NhapKho'=>'ABCDEFGH'];
        foreach(hpi_xdoc($zip,'xl/workbook.xml')->getElementsByTagName('sheet') as $sheet){
            $tab=$sheet->getAttribute('name');
            if (!isset($cols[$tab])) continue;
            $rid=$sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id');
            $path=$paths[$rid] ?? '';
            if (!preg_match('~^xl/worksheets/[a-zA-Z0-9_-]+\.xml$~D',$path)) throw new Exception('Không tìm thấy trang '.$tab);
            foreach(hpi_xdoc($zip,$path)->getElementsByTagName('c') as $cell){
                if (!preg_match('/^([A-H])([0-9]+)$/D',$cell->getAttribute('r'),$a) || strpos($cols[$tab],$a[1])===false || $a[2]<4) continue;
                $v=$cell->getElementsByTagName('v')->item(0);
                $value=$v?$v->textContent:'';
                $type=$cell->getAttribute('t');
                if ($type==='inlineStr') $value=$cell->textContent;
                if ($type==='s') $value=$strings[(int)$value] ?? '';
                if ($cell->getElementsByTagName('f')->length || $type==='e') throw new Exception("Ô $tab ".$a[0].' cần giá trị trực tiếp.');
                $value=trim($value);
                if ($value==='') continue;
                if (strlen($value)>500 || $a[2]>2000) throw new Exception('Dữ liệu vượt giới hạn của mẫu.');
                $rows[$tab][$a[2]][$a[1]]=$value;
            }
        }
        return $rows;
    } finally { $zip->close(); }
}
function hpi_xpositive($v){
    return preg_match('/^[0-9]{1,9}(\.[0-9]{1,3})?$/D',$v) && (float)$v>0;
}
function hpi_xplan($rows){
    foreach(['Menu'=>'SKU','DinhLuong'=>'Món','NhapKho'=>'Mã nguyên liệu'] as $tab=>$first){
        if (($rows[$tab][4]['A'] ?? '')!==$first) throw new Exception('Kiểm tra trang '.$tab.' và hàng tiêu đề thứ 4.');
        unset($rows[$tab][4]);
    }
    $ingredients=$recipes=$menu=$rates=[];
    foreach ($rows['NhapKho'] as $n=>$r){
        $sku=strtoupper($r['A'] ?? '');
        $name=$r['B'] ?? ''; $category=$r['C'] ?? ''; $package_unit=$r['D'] ?? '';
        $conversion_rate=$r['E'] ?? ''; $unit=$r['F'] ?? '';
        if (!preg_match('/^[A-Z0-9_-]{1,100}$/D',$sku) || isset($ingredients[$sku]) || !$name ||
            sanitize_text_field($name)!==$name || !in_array($category,hpi_ingredient_categories(),true) ||
            !in_array($package_unit,hpi_package_units(),true) || !in_array($unit,hpi_ingredient_units(),true) ||
            !hpi_xpositive($conversion_rate)) throw new Exception("NhapKho dòng $n có mã trùng hoặc dữ liệu không hợp lệ.");
        $ingredients[$sku]=compact('sku','name','category','package_unit','conversion_rate','unit');
        $rates[$sku]=[$r['G'] ?? '',$r['H'] ?? ''];
    }
    foreach ($rows['Menu'] as $n=>$r){
        $name=$r['B'] ?? ''; $sku=$r['A'] ?? '';
        if (!$name || !$sku || isset($menu[$name])) throw new Exception("Menu dòng $n thiếu mã, thiếu tên hoặc trùng tên.");
        $menu[$name]=$sku;
        if (($r['C'] ?? '')==='ly') $recipes[$name]=['sku'=>$sku,'lines'=>[]];
    }
    foreach ($rows['DinhLuong'] as $n=>$r){
        $name=$r['A'] ?? ''; $sku=strtoupper($r['B'] ?? '');
        if (!isset($menu[$name])) throw new Exception("DinhLuong dòng $n không khớp tên trong Menu.");
        if (!isset($recipes[$name])) continue;
        $i=$ingredients[$sku] ?? null;
        $q=$r['E'] ?? ''; $u=$r['D'] ?? '';
        if (!$i || $i['name']!==($r['C'] ?? '') || !hpi_xpositive($q) || isset($recipes[$name]['lines'][$sku]))
            throw new Exception("DinhLuong dòng $n sai nguyên liệu, lặp mã hoặc thiếu lượng S.");
        $amount=$q; $sample=null;
        if ($u!==$i['unit']){
            [$type,$rate]=$rates[$sku];
            $mode=array_search($u,hpi_count_units((object)$i),true);
            if (!$mode || $type!==$u || !hpi_xpositive($rate)) throw new Exception("DinhLuong dòng $n không khớp đơn vị đếm hoặc thiếu g/đơn vị.");
            [$amount,$sample]=hpi_portion($i['unit'],$q,$mode,'1',$rate);
        }
        $recipes[$name]['lines'][$sku]=['quantity'=>$amount,'portion_sample'=>$sample];
    }
    foreach($recipes as $name=>$recipe) if (!$recipe['lines']) throw new Exception('Thiếu định lượng cho '.$name);
    if (!$ingredients || !$recipes || count($ingredients)>300 || count($recipes)>150) throw new Exception('Kiểm tra dữ liệu mẫu. Tối đa 300 mã và 150 món nước.');
    return compact('ingredients','recipes');
}

function hpi_xstate($item,$existing){
    if (!$existing) return 'Thêm mới';
    if ($existing->unit!==$item['unit'] || !$existing->is_active || $existing->name!==$item['name']) return 'Khác tên, đơn vị hoặc đã ngừng dùng';
    return 'Giữ nguyên';
}
function hpi_xsave($plan,$targets){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    $new=$count=0; $ids=$invalid=$used=[];
    if (false===$wpdb->query('START TRANSACTION')) throw new Exception('Không thể bắt đầu nhập.');
    try{
        foreach ($plan['ingredients'] as $sku=>$item){
            $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$p}ingredients WHERE sku=%s FOR UPDATE",$sku));
            if ($wpdb->last_error) throw new Exception('Không kiểm tra được kho.');
            if ($old){
                $ids[$sku]=$old->id;
                if (hpi_xstate($item,$old)!=='Giữ nguyên') $invalid[$sku]=true;
                continue;
            }
            if (!$wpdb->insert($p.'ingredients',$item+['min_stock'=>0,'is_active'=>1])) throw new Exception('Không thêm được mã '.$sku);
            $ids[$sku]=$wpdb->insert_id; $new++;
        }
        foreach (array_values($plan['recipes']) as $idx=>$recipe){
            $id=absint($targets[$idx] ?? 0);
            if (!$id) continue;
            $prod=wc_get_product($id);
            if (!$prod || !$prod->is_type('simple') || $prod->get_status()==='trash' || isset($used[$id])) throw new Exception('Sản phẩm không hợp lệ hoặc được chọn hai lần. Kiểm tra mã '.$recipe['sku']);
            $used[$id]=true;
            if (array_intersect_key($recipe['lines'],$invalid)) throw new Exception('Mã nguyên liệu chưa khớp cho '.$recipe['sku'].'. Hãy bỏ chọn món này.');
            if ($wpdb->get_var($wpdb->prepare("SELECT id FROM {$p}recipes WHERE product_id=%d AND variation_id=0 AND size_code='' FOR UPDATE",$id))) continue;
            if ($wpdb->last_error || !$wpdb->insert($p.'recipes',['product_id'=>$id,'variation_id'=>0,'product_type'=>'drink','warning_threshold'=>HPI_DRINK_THRESHOLD]))
                throw new Exception('Không lưu được công thức '.$recipe['sku']);
            $rid=$wpdb->insert_id;
            foreach ($recipe['lines'] as $sku=>$line){
                if (!isset($ids[$sku])) throw new Exception("Thiếu nguyên liệu ".$sku);
                if (!$wpdb->insert($p.'recipe_items',['recipe_id'=>$rid,'ingredient_id'=>$ids[$sku]]+$line))
                    throw new Exception('Không lưu được định lượng '.$sku);
            }
            $count++;
        }
        if (false===$wpdb->query('COMMIT')) throw new Exception('Không xác nhận được thay đổi.');
    }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    return [$new,$count];
}
function hpi_import_page(){
    if (!current_user_can('manage_woocommerce')) wp_die('Không có quyền quản lý kho.');
    echo '<div class="wrap hpi-dashboard"><h1>Nhập Excel</h1><p>Thêm mã mới và công thức đồ uống. Giữ nguyên mã, công thức và số lượng tồn đã có.</p>';
    try{
        if (!empty($_POST['hpi_step'])){
            check_admin_referer('hpi_import');
            $key='hpi_excel_'.get_current_user_id().'_';
            if ($_POST['hpi_step']==='save'){
                $token=sanitize_key($_POST['hpi_ticket'] ?? '');
                $plan=get_transient($key.$token);
                if (!$plan || !get_option('hpi_portion_ready')) throw new Exception('Phiên xem trước đã hết hạn hoặc bảng công thức chưa sẵn sàng. Mở lại bằng tài khoản quản trị.');
                [$a,$b]=hpi_xsave($plan,(array)($_POST['map'] ?? []));
                delete_transient($key.$token);
                echo '<div class="notice notice-success"><p>Đã thêm '.(int)$a.' mã và '.(int)$b.' công thức. Tồn kho không thay đổi.</p></div>';
            }else{
                if ($_POST['hpi_step']==='sample') $plan=require HPI_PATH.'data/sample.php';
                else{
                    $f=$_FILES['hpi_file'] ?? [];
                    if (($f['error'] ?? 1)!==0 || !is_uploaded_file($f['tmp_name']) || $f['size']>2097152 || !preg_match('/\.xlsx$/iD',$f['name']))
                        throw new Exception('Chọn file .xlsx tối đa 2 MB.');
                    $plan=hpi_xplan(hpi_xread($f['tmp_name']));
                }
                $ticket=wp_generate_password(24,false,false);
                $ticket=strtolower($ticket);
                if (!set_transient($key.$ticket,$plan,15*MINUTE_IN_SECONDS)) throw new Exception('Không tạo được bản xem trước.');
                hpi_xpreview($plan,$ticket);
                echo '</div>'; return;
            }
        }
    }catch(Throwable $e){echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div>';}
    ?>
    <div class="hpi-panel"><h2>Chọn nguồn dữ liệu</h2>
    <form method="post"><?php wp_nonce_field('hpi_import'); ?>
        <p>51 mã nguyên liệu, topping và hàng đóng gói cùng 15 công thức đồ uống mẫu. Dùng khi chưa sửa Excel.</p>
        <button class="button button-primary" name="hpi_step" value="sample">Xem trước mẫu Hỷ Phúc</button>
    </form><hr>
    <form method="post" enctype="multipart/form-data"><?php wp_nonce_field('hpi_import'); ?>
        <p>Nếu đã chỉnh sửa Cong-thuc-Hy-Phuc.xlsx, giữ nguyên ba trang Menu, DinhLuong và NhapKho. Chỉ dùng lượng S ở cột E. Các cỡ M và L được tính theo hệ số 1,25 và 1,5.</p>
        <input type="file" name="hpi_file" accept=".xlsx" required>
        <button class="button" name="hpi_step" value="upload">Xem trước Excel</button>
    </form></div></div>
    <?php
}
function hpi_xpreview($plan,$ticket){
    global $wpdb;
    $p=$wpdb->prefix.'hpi_';
    $existing=$flags=$catalog=$skuMap=$blocked=[];
    foreach($wpdb->get_results("SELECT * FROM {$p}ingredients") as $i) $existing[strtoupper($i->sku)]=$i;
    if ($wpdb->last_error) throw new Exception('Không đọc được danh mục.');
    foreach($plan['ingredients'] as $sku=>$i){
        $flags[$sku]=hpi_xstate($i,$existing[$sku] ?? null);
        if ($flags[$sku]!=='Thêm mới' && $flags[$sku]!=='Giữ nguyên') $blocked[$sku]=true;
    }
    $saved=$wpdb->get_col("SELECT product_id FROM {$p}recipes WHERE variation_id=0 AND size_code=''");
    if ($wpdb->last_error) throw new Exception('Không đọc được công thức.');
    foreach(wc_get_products(['limit'=>-1,'type'=>'simple','status'=>['publish','private','draft'],'orderby'=>'title','order'=>'ASC']) as $product){
        $id=$product->get_id();
        if ($product->get_sku()) $skuMap[strtoupper($product->get_sku())]=$id;
        if (!in_array($id,$saved)) $catalog[$id]=$product->get_name().' (#'.$id.')';
    }
    $added=count(array_keys($flags,'Thêm mới',true));
    ?>
    <form method="post"><?php wp_nonce_field('hpi_import'); ?>
    <input type="hidden" name="hpi_ticket" value="<?php echo esc_attr($ticket); ?>">
    <div class="hpi-panel"><h2>Xem trước · <?php echo (int)$added; ?> mã mới trên <?php echo count($flags); ?> mã</h2>
    <p>Mở danh sách để kiểm tra mã hàng. Mã đã có giữ quy cách hiện tại. Không tạo lô hàng hoặc thay đổi giá.</p>
    <details><summary style="cursor:pointer;font-weight:600">Xem danh sách nguyên liệu và quy cách trong mẫu</summary>
    <table class="widefat striped"><thead><tr><th>Mã</th><th>Nguyên liệu</th><th>Quy cách</th><th>Xử lý</th></tr></thead><tbody>
    <?php foreach($plan['ingredients'] as $sku=>$i){
        echo '<tr><td>'.esc_html($sku).'</td><td>'.esc_html($i['name']).'</td><td>'.esc_html($i['conversion_rate'].' '.$i['unit'].' / '.$i['package_unit']).'</td><td>'.esc_html($flags[$sku]).'</td></tr>';
    } ?>
    </tbody></table></details></div>
    <div class="hpi-panel"><h2>Ghép công thức với sản phẩm WooCommerce</h2>
    <p>Để trống toàn bộ nếu chỉ muốn thêm nguyên liệu. Danh sách chỉ hiện sản phẩm đơn giản chưa có công thức. Mở tên món để kiểm tra lượng S.</p>
    <p><strong>Chỉ ghép món đã có đủ lô nguyên liệu còn hạn.</strong> Món thiếu nguyên liệu sẽ báo hết hàng sau khi lưu. Không cộng tồn dự kiến từ Excel.</p>
    <table class="widefat striped"><thead><tr><th>Công thức mẫu</th><th>Sản phẩm nhận công thức</th></tr></thead><tbody>
    <?php $idx=-1; foreach($plan['recipes'] as $name=>$r){
        $idx++; $match=$skuMap[strtoupper($r['sku'])] ?? 0;
        $conflict=array_intersect_key($r['lines'],$blocked);
        echo '<tr><td><details><summary style="cursor:pointer">'.esc_html($name.' · '.$r['sku']).'</summary>';
        foreach($r['lines'] as $sku=>$l){
            $i=$plan['ingredients'][$sku];
            echo '<div>'.esc_html($i['name'].' · '.(float)$l['quantity'].' '.$i['unit']).'</div>';
        }
        echo '</details></td><td>';
        if ($match && in_array($match,$saved)) echo 'Đã có công thức, giữ nguyên';
        elseif ($conflict) echo 'Kiểm tra mã '.esc_html(implode(', ',array_keys($conflict)));
        else{
            echo '<select name="map['.(int)$idx.']" style="max-width:100%" aria-label="'.esc_attr($name).'"><option value="0">Bỏ qua</option>';
            foreach($catalog as $pid=>$title) echo '<option value="'.(int)$pid.'">'.esc_html(($pid===$match?'Trùng SKU · ':'').$title).'</option>';
            echo '</select>';
        }
        echo '</td></tr>';
    } ?>
    </tbody></table>
    <p><button class="button button-primary" name="hpi_step" value="save">Xác nhận thêm mã mới và công thức đã chọn</button>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=hpi-import')); ?>">Hủy</a></p>
    </div></form>
    <?php
}
