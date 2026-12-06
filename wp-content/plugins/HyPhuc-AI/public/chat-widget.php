<?php

if (!defined('ABSPATH')) {
    exit;
}


/**
 * ==========================================================
 * HYPHUC AI - CHAT WIDGET
 * ==========================================================
 *
 * Chức năng:
 * - Hiển thị nút mở chatbot.
 * - Hiển thị khung chat.
 * - Cá nhân hóa lời chào nếu khách đã đăng nhập.
 * - Mời đăng nhập / đăng ký nếu khách chưa đăng nhập.
 *
 * ==========================================================
 */


/**
 * ==========================================================
 * LẤY TÊN KHÁCH HÀNG
 * ==========================================================
 *
 * Ưu tiên:
 *
 * 1. WooCommerce billing_first_name
 * 2. WordPress first_name
 * 3. WordPress display_name
 *
 * ==========================================================
 */
function hyphuc_ai_get_customer_name()
{
    if (!is_user_logged_in()) {
        return '';
    }


    $current_user =
        wp_get_current_user();


    if (
        !$current_user ||
        empty($current_user->ID)
    ) {
        return '';
    }


    /*
     * ======================================================
     * 1. WOOCOMMERCE BILLING FIRST NAME
     * ======================================================
     */

    $billing_first_name =
        get_user_meta(
            $current_user->ID,
            'billing_first_name',
            true
        );


    if (
        is_string($billing_first_name) &&
        trim($billing_first_name) !== ''
    ) {

        return trim(
            $billing_first_name
        );
    }


    /*
     * ======================================================
     * 2. WORDPRESS FIRST NAME
     * ======================================================
     */

    if (
        !empty(
            $current_user->first_name
        )
    ) {

        return trim(
            $current_user->first_name
        );
    }


    /*
     * ======================================================
     * 3. DISPLAY NAME
     * ======================================================
     */

    if (
        !empty(
            $current_user->display_name
        )
    ) {

        return trim(
            $current_user->display_name
        );
    }


    return '';
}


/**
 * ==========================================================
 * HIỂN THỊ CHAT WIDGET
 * ==========================================================
 */
function hyphuc_ai_render_chat_widget()
{

    /*
     * ======================================================
     * TRẠNG THÁI ĐĂNG NHẬP
     * ======================================================
     */

    $is_logged_in =
        is_user_logged_in();


    $customer_name =
        hyphuc_ai_get_customer_name();


    /*
     * ======================================================
     * URL ĐĂNG KÝ
     * ======================================================
     *
     * Trang đăng ký chính thức:
     * https://trahyphuc.com/registration/
     *
     * Dùng home_url để vẫn hoạt động
     * nếu website đổi domain/môi trường.
     */

    $registration_url =
        home_url(
            '/registration/'
        );


    ?>

    <div id="hyphuc-ai-widget">


        <!-- =================================================
             NÚT MỞ CHATBOT
             ================================================= -->

        <button
            id="hyphuc-ai-toggle"
            type="button"
            aria-label="Mở Hỷ Phúc A.I"
        >

            <span class="hyphuc-ai-bot-icon">

                <img
                    src="<?php echo esc_url(
                        HYPHUC_AI_URL .
                        'assets/images/hyphuc-logo.png'
                    ); ?>"
                    alt="Mở Hỷ Phúc A.I"
                >

            </span>

        </button>


        <!-- =================================================
             KHUNG CHATBOT
             ================================================= -->

        <div
            id="hyphuc-ai-chatbox"
            class="hyphuc-ai-hidden"
        >


            <!-- =============================================
                 HEADER
                 ============================================= -->

            <div class="hyphuc-ai-header">

                <div class="hyphuc-ai-title">


                    <!-- Logo -->

                    <div class="hyphuc-ai-logo">

                        <img
                            src="<?php echo esc_url(
                                HYPHUC_AI_URL .
                                'assets/images/hyphuc-logo.png'
                            ); ?>"
                            alt="Tiệm Trà Hỷ Phúc"
                        >

                    </div>


                    <!-- Tên chatbot -->

                    <div class="hyphuc-ai-header-text">

                        <strong>
                            Hỷ Phúc A.I
                        </strong>

                        <span>
                            Trợ lý Tiệm Trà Hỷ Phúc
                        </span>

                    </div>

                </div>


                <!-- Nút đóng -->

                <button
                    id="hyphuc-ai-close"
                    type="button"
                    aria-label="Đóng chatbot"
                >
                    ×
                </button>

            </div>


            <!-- =============================================
                 NỘI DUNG CHAT
                 ============================================= -->

            <div
                id="hyphuc-ai-messages"
                class="hyphuc-ai-messages"
            >


                <!-- =========================================
                     KHÁCH ĐÃ ĐĂNG NHẬP
                     ========================================= -->

                <?php if (
                    $is_logged_in &&
                    $customer_name !== ''
                ) : ?>

                    <div class="hyphuc-ai-message ai">

                        <strong>
                            Xin chào
                            <?php echo esc_html(
                                $customer_name
                            ); ?>
                            👋
                        </strong>

                        <br>

                        Em là
                        <strong>Hỷ Phúc A.I</strong>,
                        trợ lý của Tiệm Trà Hỷ Phúc.

                        <br><br>

                        Hôm nay
                        <?php echo esc_html(
                            $customer_name
                        ); ?>
                        đang muốn dùng món gì
                        để em tư vấn và gợi ý ạ?

                    </div>


                <!-- =========================================
                     ĐÃ ĐĂNG NHẬP NHƯNG KHÔNG LẤY ĐƯỢC TÊN
                     ========================================= -->

                <?php elseif ($is_logged_in) : ?>

                    <div class="hyphuc-ai-message ai">

                        <strong>
                            Xin chào 👋
                        </strong>

                        <br>

                        Em là
                        <strong>Hỷ Phúc A.I</strong>,
                        trợ lý của Tiệm Trà Hỷ Phúc.

                        <br><br>

                        Hôm nay Anh/Chị đang muốn dùng món gì
                        để em tư vấn và gợi ý ạ?

                    </div>


                <!-- =========================================
                     KHÁCH CHƯA ĐĂNG NHẬP
                     ========================================= -->

                <?php else : ?>

                    <div class="hyphuc-ai-message ai">

                        <strong>
                            Xin chào Anh/Chị 👋
                        </strong>

                        <br>

                        Em là
                        <strong>Hỷ Phúc A.I</strong>,
                        trợ lý của Tiệm Trà Hỷ Phúc.

                        <br><br>

                        Anh/Chị đang muốn dùng món gì
                        để em tư vấn và gợi ý ạ?

                        <br><br>

                        <span
                            class="hyphuc-ai-login-hint"
                        >
                            💚 Đăng nhập để Hỷ Phúc nhận ra Anh/Chị
                            và hỗ trợ tốt hơn, hoặc tạo tài khoản
                            nếu chưa có nhé.
                        </span>

                        <br><br>


                        <!-- ===============================
                             NÚT ĐĂNG NHẬP / ĐĂNG KÝ
                             =============================== -->

                        <div
                            class="hyphuc-ai-account-actions"
                        >

                            <!--
                                Mở Flatsome Login Lightbox.

                                Selector gốc trên website:
                                data-open="#login-form-popup"
                            -->
                            <a
                                href="#login-form-popup"
                                class="hyphuc-ai-login-link"
                                data-open="#login-form-popup"
                            >
                                Đăng nhập
                            </a>


                            <!--
                                Trang đăng ký riêng
                                của Trà Hỷ Phúc.
                            -->
                            <a
                                href="<?php echo esc_url(
                                    $registration_url
                                ); ?>"
                                class="hyphuc-ai-register-link"
                            >
                                Tạo tài khoản
                            </a>

                        </div>

                    </div>

                <?php endif; ?>


            </div>


            <!-- =============================================
                 KHU VỰC NHẬP CHAT
                 ============================================= -->

            <div class="hyphuc-ai-input">

                <input
                    type="text"
                    id="hyphuc-ai-question"

                    placeholder="<?php
                    if (
                        $is_logged_in &&
                        $customer_name !== ''
                    ) {

                        echo esc_attr(
                            $customer_name .
                            ' muốn hỏi gì Hỷ Phúc A.I?'
                        );

                    } else {

                        echo esc_attr(
                            'Anh/Chị muốn hỏi gì Hỷ Phúc A.I?'
                        );
                    }
                    ?>"

                    autocomplete="off"
                >

                <button
                    id="hyphuc-ai-send"
                    type="button"
                >
                    Gửi
                </button>

            </div>

        </div>

    </div>

    <?php
}


/**
 * ==========================================================
 * HIỂN THỊ CHATBOT Ở CUỐI WEBSITE
 * ==========================================================
 */
add_action(
    'wp_footer',
    'hyphuc_ai_render_chat_widget'
);