<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * ==========================================================
 * NẠP CÁC TRANG QUẢN TRỊ
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'admin/menu.php';
require_once HYPHUC_AI_PATH . 'admin/dashboard.php';
require_once HYPHUC_AI_PATH . 'admin/settings.php';
require_once HYPHUC_AI_PATH . 'admin/ai-test.php';


/*
 * ==========================================================
 * KNOWLEDGE BASE
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'includes/knowledge-builder.php';


/*
 * ==========================================================
 * GEMINI AI
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'classes/class-gemini.php';


/*
 * ==========================================================
 * RAG ENGINE
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'includes/rag.php';


/*
 * ==========================================================
 * AJAX CHAT
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'includes/ajax-chat.php';


/*
 * ==========================================================
 * CHAT WIDGET
 * ==========================================================
 */

require_once HYPHUC_AI_PATH . 'public/chat-widget.php';


/*
 * ==========================================================
 * AI ORDER
 * ==========================================================
 */

/*
 * Đọc Menu Builder
 */

require_once HYPHUC_AI_PATH . 'modules/order/menu-loader.php';

/*
 * Hiển thị menu trên trang sản phẩm
 */

require_once HYPHUC_AI_PATH . 'modules/order/renderer.php';

/*
 * Flow xử lý hội thoại
 */

require_once HYPHUC_AI_PATH . 'modules/order/flow.php';

/*
 * Session khách hàng
 */

require_once HYPHUC_AI_PATH . 'modules/order/session.php';

/*
 * Detector
 */

require_once HYPHUC_AI_PATH . 'modules/order/detector.php';

/*
 * Cart
 */

require_once HYPHUC_AI_PATH . 'modules/order/cart.php';

/*
 * Checkout
 */

require_once HYPHUC_AI_PATH . 'modules/order/checkout.php';


/*
 * ==========================================================
 * HIỂN THỊ MENU ORDER
 * ==========================================================
 */

add_action(
    'woocommerce_before_add_to_cart_button',
    'hyphuc_render_product_menu'
);


/*
 * ==========================================================
 * CSS + JS
 * ==========================================================
 */

add_action(
    'wp_enqueue_scripts',
    'hyphuc_ai_enqueue_chat_assets'
);


function hyphuc_ai_enqueue_chat_assets()
{

    /*
     * CSS Chat Widget
     */

    wp_enqueue_style(
        'hyphuc-ai-chat-widget',
        HYPHUC_AI_URL .
        'assets/css/chat-widget.css',
        array(),
        HYPHUC_AI_VERSION
    );


    /*
     * JavaScript Chat Widget
     */

    wp_enqueue_script(
        'hyphuc-ai-chat-widget',
        HYPHUC_AI_URL .
        'assets/js/chat-widget.js',
        array(),
        HYPHUC_AI_VERSION,
        true
    );


    /*
     * AJAX
     */

    wp_localize_script(
        'hyphuc-ai-chat-widget',
        'hyphucAI',
        array(

            'ajaxUrl' => admin_url(
                'admin-ajax.php'
            ),

            'nonce' => wp_create_nonce(
                'hyphuc_ai_chat_nonce'
            )

        )
    );

    wp_enqueue_style(
    'hyphuc-order',
    HYPHUC_AI_URL .
    'assets/css/order.css',
    array(),
    HYPHUC_AI_VERSION
    );

    wp_enqueue_script(
        'hyphuc-order',
        HYPHUC_AI_URL .
        'assets/js/order.js',
        array(),
        HYPHUC_AI_VERSION,
        true
    );
}