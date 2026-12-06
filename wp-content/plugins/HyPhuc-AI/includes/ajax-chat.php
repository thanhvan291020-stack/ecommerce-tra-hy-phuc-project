<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================
 * HYPHUC AI - CUSTOMER LABEL
 * ==========================================================
 *
 * Chưa đăng nhập:
 * → Anh/Chị
 *
 * Đã đăng nhập:
 * → gọi theo username WordPress.
 *
 * Ví dụ:
 *
 * longnp2409
 * PhiLong
 * ...
 */
function hyphuc_ai_get_customer_label()
{
    if (is_user_logged_in()) {

        $user =
            wp_get_current_user();


        if (
            $user &&
            !empty($user->user_login)
        ) {

            return sanitize_text_field(
                $user->user_login
            );
        }
    }


    return 'Anh/Chị';
}


/**
 * ==========================================================
 * HYPHUC AI - CHUẨN HÓA XƯNG HÔ
 * ==========================================================
 *
 * Quy ước:
 *
 * AI:
 * → luôn xưng "em".
 *
 * Khách chưa đăng nhập:
 * → Anh/Chị.
 *
 * Khách đã đăng nhập:
 * → username.
 *
 * Đồng thời sửa các cách xưng hô Gemini
 * có thể sinh ra:
 *
 * bạn
 * chúng mình
 * chúng tôi
 *
 * để toàn chatbot có cùng một giọng.
 */
function hyphuc_ai_personalize_message(
    $message
) {

    $message =
        (string) $message;


    $customer =
        hyphuc_ai_get_customer_label();


    /*
     * ======================================================
     * XƯNG HÔ PHÍA TIỆM / AI
     * ======================================================
     *
     * Phải xử lý "chúng mình"
     * trước khi xử lý riêng chữ "mình".
     */
    $message =
        str_ireplace(
            array(
                'chúng mình',
                'chúng tôi',
            ),
            array(
                'bên em',
                'bên em',
            ),
            $message
        );
    /*
    * ======================================================
    * SỬA CÁC CỤM "MÌNH" DÙNG ĐỂ AI TỰ XƯNG
    * ======================================================
    *
    * Không replace toàn bộ chữ "mình",
    * chỉ sửa những cụm chắc chắn AI đang tự xưng.
    */
    $message =
        str_ireplace(
            array(
                'nhắn mình',
                'hỏi mình',
                'liên hệ mình',
                'để mình hỗ trợ',
                'để mình tư vấn',
                'mình sẽ hỗ trợ',
                'mình sẽ tư vấn',
                'mình có thể hỗ trợ',
            ),
            array(
                'nhắn em',
                'hỏi em',
                'liên hệ em',
                'để em hỗ trợ',
                'để em tư vấn',
                'em sẽ hỗ trợ',
                'em sẽ tư vấn',
                'em có thể hỗ trợ',
            ),
            $message
        );

    /*
     * ======================================================
     * XƯNG HÔ KHÁCH HÀNG
     * ======================================================
     */
    $message =
        str_ireplace(
            array(
                'anh/chị',
                'anh / chị',
                'bạn',
            ),
            $customer,
            $message
        );


    return $message;
}

/**
 * ==========================================================
 * HYPHUC AI - AJAX CHAT
 * ==========================================================
 *
 * Luồng:
 *
 * Tin nhắn khách hàng
 *        ↓
 * Order Detector
 *        ↓
 * ┌─────────────────────────────┐
 * │ ORDER RELATED               │
 * │                             │
 * │ ORDER                       │
 * │ ADD_TOPPING                 │
 * │ REMOVE_TOPPING              │
 * │ UPDATE_OPTION               │
 * │ CONFIRM_ORDER               │
 * │ CANCEL_ORDER                │
 * │ RESET_ORDER                 │
 * └──────────────┬──────────────┘
 *                ↓
 *         Hyphuc Order Flow
 *
 * Nếu không phải order:
 *
 *        ↓
 *     RAG → Gemini
 *
 * ==========================================================
 */


/**
 * Xử lý câu hỏi chatbot
 * từ giao diện website.
 */
function hyphuc_ai_ajax_chat()
{
    /*
     * ======================================================
     * 1. KIỂM TRA NONCE
     * ======================================================
     */

    check_ajax_referer(
        'hyphuc_ai_chat_nonce',
        'nonce'
    );


    /*
     * ======================================================
     * 2. NHẬN CÂU HỎI
     * ======================================================
     */

    $question = '';

    if (
        isset(
            $_POST['question']
        )
    ) {

        $question =
            sanitize_textarea_field(
                wp_unslash(
                    $_POST['question']
                )
            );

    }


    /*
     * Không nhận câu hỏi trống.
     */
    if (
        empty($question)
    ) {

        wp_send_json_error(
            array(
                'message' =>
                'Vui lòng nhập câu hỏi.'
            )
        );

    }


    /*
     * ======================================================
     * 3. KIỂM TRA ORDER DETECTOR
     * ======================================================
     */

    if (
        class_exists(
            'Hyphuc_Order_Detector'
        )
    ) {

        $detected =
            Hyphuc_Order_Detector::detect(
                $question
            );


        /*
         * Lấy intent.
         */
        $intent = '';

        if (
            is_array($detected) &&
            isset($detected['intent'])
        ) {

            $intent =
                $detected['intent'];

        }


        /*
         * ==================================================
         * 4. CÁC INTENT THUỘC ORDER FLOW
         * ==================================================
         */

        $order_intents = array(
            'ORDER',
            'ADD_TOPPING',
            'REMOVE_TOPPING',
            'UPDATE_OPTION',
        );


        /*
         * ==================================================
         * CÂU TRẢ LỜI NGẮN THEO NGỮ CẢNH ORDER
         * ==================================================
         *
         * Ví dụ:
         *
         * Bot:
         * "Anh/chị có muốn thêm topping không ạ?"
         *
         * Khách:
         * "có"
         * "không"
         * "ko"
         * "khỏi"
         *
         * Những câu này đứng riêng lẻ có thể Detector
         * không xác định được intent.
         *
         * Nhưng nếu đang có một order trong Session
         * thì phải chuyển cho Order Flow xử lý,
         * KHÔNG được rơi xuống RAG + Gemini.
         */

        $has_active_order = false;

        if (
            class_exists(
                'Hyphuc_Order_Session'
            )
        ) {

            $has_active_order =
                Hyphuc_Order_Session::has_order();
        }

        /*
        * ==================================================
        * QUYẾT ĐỊNH CÓ CHUYỂN VÀO ORDER FLOW HAY KHÔNG
        * ==================================================
        *
        * CONFIRM / CANCEL / RESET
        * chỉ có ý nghĩa khi đang có order active.
        *
        * Tránh các câu như:
        *
        * "ok cảm ơn shop"
        * "thôi"
        * "làm lại"
        *
        * khi không có order
        * bị kéo nhầm vào Order Flow.
        */
        $should_use_order_flow =
            false;


        /*
        * Intent order rõ ràng.
        */
        if (
            in_array(
                $intent,
                $order_intents,
                true
            )
        ) {

            $should_use_order_flow =
                true;
        }


        /*
        * Có order active:
        * mọi câu tiếp theo phải giao cho Flow
        * để Flow hiểu ngữ cảnh hiện tại.
        */
        if ($has_active_order) {

            $should_use_order_flow =
                true;
        }


        /*
        * CONFIRM / CANCEL / RESET
        * khi KHÔNG có active order
        * thì không được vào Flow.
        */
        if (
            !$has_active_order &&
            in_array(
                $intent,
                array(
                    'CONFIRM_ORDER',
                    'CANCEL_ORDER',
                    'RESET_ORDER',
                ),
                true
            )
        ) {

            $should_use_order_flow =
                false;
        }

        /*
         * ==================================================
         * 5. NẾU LÀ ORDER → CHẠY ORDER FLOW
         * ==================================================
         */

        if ($should_use_order_flow) {

            /*
             * Kiểm tra Flow class.
             */
            if (
                !class_exists(
                    'Hyphuc_Order_Flow'
                )
            ) {

                wp_send_json_error(
                    array(
                        'message' =>
                        'Hệ thống đặt món chưa sẵn sàng.'
                    )
                );

            }


            /*
             * Chạy Order Flow.
             */
            $flow_result =
                Hyphuc_Order_Flow::process(
                    $question
                );


            /*
             * Flow trả về thành công.
             */
            if (
                is_array($flow_result) &&
                !empty(
                    $flow_result['success']
                )
            ) {

                wp_send_json_success(
                    array(
                        'message' =>
                            wp_strip_all_tags(
                                hyphuc_ai_personalize_message(
                                    $flow_result['message']
                                )
                            ),

                        'status' =>
                        isset(
                            $flow_result['status']
                        )
                            ? $flow_result['status']
                            : null,

                        'intent' =>
                        $intent
                    )
                );

            }


            /*
             * Flow có lỗi.
             */
            $flow_error =
                'Hệ thống chưa thể xử lý yêu cầu đặt món.';


            if (
                is_array($flow_result) &&
                !empty(
                    $flow_result['message']
                )
            ) {

                $flow_error =
                    $flow_result['message'];

            }


            wp_send_json_error(
                array(
                    'message' =>
                    $flow_error
                )
            );

        }

    }


    /*
     * ======================================================
     * 6. KHÔNG PHẢI ORDER
     *    → TIẾP TỤC RAG + GEMINI
     * ======================================================
     */

    /*
     * Kiểm tra Gemini class.
     */
    if (
        !class_exists(
            'HyPhuc_AI_Gemini'
        )
    ) {

        wp_send_json_error(
            array(
                'message' =>
                'Hệ thống chưa tải được Gemini AI.'
            )
        );

    }


    /*
     * Kiểm tra RAG.
     */
    if (
        !function_exists(
            'hyphuc_ai_build_rag_prompt'
        )
    ) {

        wp_send_json_error(
            array(
                'message' =>
                'Hệ thống chưa tải được dữ liệu sản phẩm.'
            )
        );

    }


    /*
     * ======================================================
     * 7. TẠO RAG PROMPT
     * ======================================================
     */

    $prompt =
        hyphuc_ai_build_rag_prompt(
            $question
        );


    /*
     * ======================================================
     * 8. GỌI GEMINI
     * ======================================================
     */

    $gemini =
        new HyPhuc_AI_Gemini();


    $result =
        $gemini->ask(
            $prompt
        );


    /*
     * ======================================================
     * 9. GEMINI TRẢ LỜI THÀNH CÔNG
     * ======================================================
     */

    if (
        is_array($result) &&
        !empty(
            $result['success']
        ) &&
        !empty(
            $result['message']
        )
    ) {

        wp_send_json_success(
            array(
                'message' =>
                    wp_strip_all_tags(
                        hyphuc_ai_personalize_message(
                            $result['message']
                        )
                    ),

                'status' =>
                'CONSULTING',

                'intent' =>
                'CONSULTATION'
            )
        );

    }


    /*
     * ======================================================
     * 10. LẤY LỖI THẬT TỪ GEMINI
     * ======================================================
     */

    $error_message =
        'HyPhuc AI chưa thể trả lời.';


    if (
        is_array($result) &&
        !empty(
            $result['message']
        )
    ) {

        $error_message =
            $result['message'];

    }


    /*
     * ======================================================
     * 11. TRẢ LỖI VỀ JAVASCRIPT
     * ======================================================
     */

    wp_send_json_error(
        array(
            'message' =>
            $error_message
        )
    );
}


/**
 * ==========================================================
 * AJAX CHO KHÁCH CHƯA ĐĂNG NHẬP
 * ==========================================================
 */

add_action(
    'wp_ajax_nopriv_hyphuc_ai_chat',
    'hyphuc_ai_ajax_chat'
);


/**
 * ==========================================================
 * AJAX CHO QUẢN TRỊ VIÊN
 * ==========================================================
 */

add_action(
    'wp_ajax_hyphuc_ai_chat',
    'hyphuc_ai_ajax_chat'
);