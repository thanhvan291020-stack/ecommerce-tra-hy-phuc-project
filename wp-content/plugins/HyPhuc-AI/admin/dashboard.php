<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Xử lý khi nhấn nút Tạo Knowledge Base.
 */
function hyphuc_ai_handle_build_knowledge()
{
    // Kiểm tra quyền quản trị.
    if (!current_user_can('manage_options')) {
        return;
    }

    // Kiểm tra nonce bảo mật.
    if (
        !isset($_POST['hyphuc_ai_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['hyphuc_ai_nonce'])
            ),
            'hyphuc_ai_build_knowledge'
        )
    ) {
        return;
    }

    // Kiểm tra Knowledge Builder.
    if (
        !isset($GLOBALS['hyphuc_ai_kb']) ||
        !is_object($GLOBALS['hyphuc_ai_kb'])
    ) {
        return;
    }

    // Lấy dữ liệu Knowledge.
    $knowledge = $GLOBALS['hyphuc_ai_kb']->build_knowledge();

    // Lấy thư mục uploads của WordPress.
    $upload_dir = wp_upload_dir();

    // Tạo thư mục riêng cho HyPhuc AI.
    $hyphuc_dir = trailingslashit(
        $upload_dir['basedir']
    ) . 'hyphuc-ai';

    // Nếu chưa có thì tạo.
    if (!file_exists($hyphuc_dir)) {
        wp_mkdir_p($hyphuc_dir);
    }

    // Đường dẫn file Knowledge.
    $knowledge_file = trailingslashit(
        $hyphuc_dir
    ) . 'knowledge.json';

    // Chuyển dữ liệu sang JSON.
    $json = wp_json_encode(
        $knowledge,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    );

    // Ghi file.
    $result = file_put_contents(
        $knowledge_file,
        $json
    );

    // Chuyển về Dashboard.
    if ($result !== false) {

        wp_safe_redirect(
            admin_url(
                'admin.php?page=hyphuc-ai&knowledge=success'
            )
        );

        exit;

    }

    wp_safe_redirect(
        admin_url(
            'admin.php?page=hyphuc-ai&knowledge=error'
        )
    );

    exit;
}

/**
 * Đăng ký xử lý form.
 */
add_action(
    'admin_post_hyphuc_ai_build_knowledge',
    'hyphuc_ai_handle_build_knowledge'
);


/**
 * Hiển thị Dashboard.
 */
function hyphuc_ai_dashboard()
{
    // Lấy sản phẩm.
    $products = array();

    if (
        isset($GLOBALS['hyphuc_ai_kb']) &&
        is_object($GLOBALS['hyphuc_ai_kb'])
    ) {
        $products =
            $GLOBALS['hyphuc_ai_kb']->get_products();
    }

    // Kiểm tra file Knowledge.
    $upload_dir = wp_upload_dir();

    $knowledge_file = trailingslashit(
        $upload_dir['basedir']
    ) . 'hyphuc-ai/knowledge.json';

    $knowledge_exists =
        file_exists($knowledge_file);

    echo '<div class="wrap">';

    echo '<h1>🤖 HyPhuc AI Dashboard</h1>';

    echo '<p>Phiên bản: ' .
        esc_html(HYPHUC_AI_VERSION) .
        '</p>';

    echo '<hr>';

    /*
     * Thông báo kết quả.
     */
    if (
        isset($_GET['knowledge']) &&
        $_GET['knowledge'] === 'success'
    ) {

        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>✅ Tạo Knowledge Base thành công!</strong></p>';
        echo '<p>HyPhuc AI đã đọc dữ liệu WooCommerce và tạo Knowledge Base.</p>';
        echo '</div>';

    }

    if (
        isset($_GET['knowledge']) &&
        $_GET['knowledge'] === 'error'
    ) {

        echo '<div class="notice notice-error">';
        echo '<p><strong>❌ Không thể tạo Knowledge Base.</strong></p>';
        echo '<p>Kiểm tra quyền ghi thư mục uploads của hosting.</p>';
        echo '</div>';

    }

    /*
     * Tiến độ.
     */
    echo '<h2>Tiến độ phát triển</h2>';

    echo '<table class="widefat striped">';

    echo '<tr>';
    echo '<th>Module</th>';
    echo '<th>Trạng thái</th>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Dashboard</td>';
    echo '<td>✅ Hoàn thành</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Cấu trúc Plugin</td>';
    echo '<td>✅ Hoàn thành</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Knowledge Builder</td>';
    echo '<td>✅ Hoàn thành</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>WooCommerce Connector</td>';
    echo '<td>✅ Hoạt động</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>RAG Engine</td>';
    echo '<td>⏳ Chưa hoàn thành</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Gemini AI</td>';
    echo '<td>⏳ Chưa kết nối</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Chat Widget</td>';
    echo '<td>⏳ Chưa kích hoạt</td>';
    echo '</tr>';

    echo '</table>';

    /*
     * Nút tạo Knowledge Base.
     */
    echo '<hr>';

    echo '<h2>Knowledge Base</h2>';

    echo '<p>';
    echo 'Nhấn nút bên dưới để đọc dữ liệu ';
    echo 'WooCommerce và tạo Knowledge Base.';
    echo '</p>';

    echo '<form method="post" action="' .
        esc_url(
            admin_url('admin-post.php')
        ) .
        '">';

    echo '<input type="hidden" ';
    echo 'name="action" ';
    echo 'value="hyphuc_ai_build_knowledge">';

    wp_nonce_field(
        'hyphuc_ai_build_knowledge',
        'hyphuc_ai_nonce'
    );

    submit_button(
        '🔄 Tạo Knowledge Base',
        'primary',
        'submit',
        false
    );

    echo '</form>';

    /*
     * Hiển thị sản phẩm.
     */
    echo '<hr>';

    echo '<h2>Sản phẩm WooCommerce</h2>';

    if (empty($products)) {

        echo '<p>';
        echo 'Chưa có sản phẩm WooCommerce.';
        echo '</p>';

    } else {

        echo '<table class="widefat striped">';

        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Tên sản phẩm</th>';
        echo '<th>Giá</th>';
        echo '<th>Danh mục</th>';
        echo '</tr>';

        foreach ($products as $product) {

            $categories =
                wp_get_post_terms(
                    $product->get_id(),
                    'product_cat',
                    array(
                        'fields' => 'names'
                    )
                );

            echo '<tr>';

            echo '<td>' .
                esc_html(
                    $product->get_id()
                ) .
                '</td>';

            echo '<td>' .
                esc_html(
                    $product->get_name()
                ) .
                '</td>';

            echo '<td>' .
                wp_kses_post(
                    $product->get_price_html()
                ) .
                '</td>';

            echo '<td>' .
                esc_html(
                    implode(
                        ', ',
                        $categories
                    )
                ) .
                '</td>';

            echo '</tr>';
        }

        echo '</table>';
    }

    /*
     * Thống kê.
     */
    echo '<hr>';

    echo '<h2>Thống kê</h2>';

    echo '<p><strong>Tổng sản phẩm:</strong> ' .
        esc_html(
            count($products)
        ) .
        '</p>';

    echo '<p><strong>Knowledge Base:</strong> ';

    if ($knowledge_exists) {

        echo '✅ Đã tạo';

    } else {

        echo '⏳ Chưa tạo';

    }

    echo '</p>';

    echo '<p>';
    echo '<strong>Gemini API:</strong> ';
    echo '⏳ Chưa kết nối';
    echo '</p>';

    echo '<p>';
    echo '<strong>Chat Widget:</strong> ';
    echo '⏳ Chưa kích hoạt';
    echo '</p>';

    echo '</div>';
}