<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================
 * HYPHUC AI - ORDER FLOW
 * ==========================================================
 *
 * Bộ điều khiển hội thoại đặt món.
 *
 * Nhiệm vụ:
 * - Nhận câu nói của khách.
 * - Gọi Order Detector.
 * - Đọc Order Session hiện tại.
 * - Hiểu ngữ cảnh hiện tại.
 * - Cập nhật Order State.
 * - Xác định thông tin còn thiếu.
 * - Hỏi khách thông tin tiếp theo.
 * - Xử lý đổi lựa chọn.
 * - Xử lý topping.
 * - Xử lý hủy / reset.
 * - Xử lý xác nhận.
 *
 * Flow KHÔNG:
 * - Tin giá do AI cung cấp.
 * - Tự tính giá.
 * - Tự tạo WooCommerce ID.
 * - Tự thêm Cart.
 *
 * Giá cuối cùng sẽ do cart.php xác thực.
 *
 * ==========================================================
 */

class Hyphuc_Order_Flow
{

    /**
     * ======================================================
     * XỬ LÝ MỘT MESSAGE
     * ======================================================
     */
    public static function process($message)
    {
        $message = trim(
            wp_strip_all_tags(
                (string) $message
            )
        );

        if ($message === '') {
            return self::response(
                'Em muốn đặt món gì ạ?',
                'NEW'
            );
        }

        /**
         * ==================================================
         * LẤY STATE HIỆN TẠI
         * ==================================================
         */
        $state = Hyphuc_Order_Session::get();


        /**
         * ==================================================
         * ĐẢM BẢO CẤU TRÚC TOPPING STATE
         * ==================================================
         *
         * Hỗ trợ các session cũ được tạo trước khi
         * topping_asked được bổ sung vào Order State.
         */
        if (
            !isset($state['options']) ||
            !is_array($state['options'])
        ) {

            $state['options'] = array(
                'type'     => null,
                'size'     => null,
                'sugar'    => null,
                'ice'      => null,
                'toppings' => array(),
                'topping_asked' => false,
            );
        }


        if (
            !array_key_exists(
                'topping_asked',
                $state['options']
            )
        ) {

            $state['options']['topping_asked'] =
                false;
        }


        if (
            !isset($state['options']['toppings']) ||
            !is_array(
                $state['options']['toppings']
            )
        ) {

            $state['options']['toppings'] =
                array();
        }

        /**
         * ==================================================
         * ƯU TIÊN CANCEL / RESET TRƯỚC MỌI NGỮ CẢNH
         * ==================================================
         *
         * Cực kỳ quan trọng:
         *
         * Các câu:
         *
         * "thôi không mua nữa"
         * "không đặt nữa"
         * "hủy món"
         * "bỏ đơn"
         *
         * phải được xử lý trước:
         *
         * - type
         * - size
         * - sugar
         * - ice
         * - topping
         * - quantity
         *
         * Nếu không, ví dụ khi đang hỏi topping:
         *
         * "thôi không mua nữa"
         *
         * có thể bị topping context giữ lại
         * và không bao giờ xuống CANCEL bên dưới.
         */
        $priority_detected =
            Hyphuc_Order_Detector::detect(
                $message
            );


        $priority_intent =
            (
                is_array($priority_detected) &&
                isset(
                    $priority_detected['intent']
                )
            )
                ? $priority_detected['intent']
                : 'UNKNOWN';


        /*
        * ==================================================
        * CANCEL
        * ==================================================
        */
        if (
            $priority_intent ===
            'CANCEL_ORDER'
        ) {

            Hyphuc_Order_Session::reset();

            return self::response(
                'Dạ, em đã hủy món đang đặt. Khi nào cần đặt lại Anh/Chị cứ nói em nhé.',
                'NEW'
            );
        }


        /*
        * ==================================================
        * RESET
        * ==================================================
        */
        if (
            $priority_intent ===
            'RESET_ORDER'
        ) {

            Hyphuc_Order_Session::reset();

            return self::response(
                'Dạ, em bắt đầu lại từ đầu nhé. Anh/Chị muốn đặt món gì ạ?',
                'NEW'
            );
        }

        /**
         * ==================================================
         * XỬ LÝ CÂU "CÓ / KHÔNG" THEO NGỮ CẢNH TOPPING
         * ==================================================
         *
         * Chỉ xử lý nếu TOPPING chính là field
         * mà Flow đang chờ.
         *
         * Vì vậy:
         *
         * "có" khi đang hỏi topping
         *     → muốn topping
         *     → hỏi tên topping.
         *
         * "không"
         *     → không topping
         *     → đi tiếp quantity.
         *
         * Không ảnh hưởng câu "ok/chốt đơn"
         * ở bước xác nhận cuối.
         */

               $current_missing =
            self::get_missing_fields(
                $state
            );

            /**
             * ==================================================
             * KHÁCH MUỐN THÊM MÓN KHÁC VÀO CÙNG ĐƠN
             * ==================================================
             *
             * Ví dụ:
             *
             * "mình muốn đặt thêm chè chung với đơn này"
             * "lấy thêm chè nha shop"
             * "đặt thêm món khác"
             * "mua thêm trà nữa"
             *
             * QUAN TRỌNG:
             *
             * - Không đổi product hiện tại.
             * - Không reset option hiện tại.
             * - Không mất quantity.
             * - Không nhầm món mới thành topping.
             *
             * Món hiện tại phải được hoàn tất / xác nhận trước.
             * Sau khi add vào WooCommerce Cart,
             * Order Session reset nhưng Cart vẫn giữ món cũ.
             *
             * Khách có thể tiếp tục đặt món thứ hai,
             * và món thứ hai sẽ nằm chung trong giỏ hàng.
             */
            if (
                !empty(
                    $state['product']['id']
                ) &&
                self::is_add_another_item_request(
                    $message
                )
            ) {

                $current_product_name =
                    !empty(
                        $state['product']['name']
                    )
                        ? $state['product']['name']
                        : 'món hiện tại';


                /*
                * Kiểm tra món hiện tại đã đủ
                * thông tin chưa.
                */
                $missing =
                    self::get_missing_fields(
                        $state
                    );


                /*
                * ==================================================
                * MÓN HIỆN TẠI CHƯA HOÀN TẤT
                * ==================================================
                */
                if (!empty($missing)) {

                    $state['status'] =
                        'ORDERING';

                    Hyphuc_Order_Session::set(
                        $state
                    );


                    return self::ask_next(
                        $state,
                        'Dạ được ạ. Em vẫn giữ nguyên món ' .
                        $current_product_name .
                        ' đang đặt. Anh/Chị hoàn tất món này trước nhé, sau đó Anh/Chị có thể đặt thêm món khác và em sẽ thêm chung vào giỏ hàng.'
                    );
                }


                /*
                * ==================================================
                * MÓN HIỆN TẠI ĐÃ ĐỦ THÔNG TIN
                * ==================================================
                *
                * Giữ nguyên CONFIRMING.
                * Không tự add cart khi khách chưa xác nhận.
                */
                $state['status'] =
                    'CONFIRMING';

                Hyphuc_Order_Session::set(
                    $state
                );


                return self::response(
                    'Dạ được ạ. Em vẫn giữ nguyên món ' .
                    $current_product_name .
                    ' hiện tại. Anh/Chị xác nhận món này trước nhé. Sau khi em thêm món này vào giỏ hàng, Anh/Chị cho em món tiếp theo muốn đặt và em sẽ thêm chung vào cùng giỏ hàng.',
                    'CONFIRMING',
                    array(
                        'state' =>
                            $state,

                        'confirmed' =>
                            false,
                    )
                );
            }

            /**
             * ==================================================
             * ĐANG CÓ MÓN NHƯNG KHÁCH MUỐN XEM NHÓM KHÁC
             * ==================================================
             *
             * Ví dụ:
             *
             * Đang đặt Trà Sữa Truyền Thống
             *
             * Khách:
             * "cho em xem chè"
             * "xem trà sữa"
             * "cho xem trà giải nhiệt"
             *
             * → KHÔNG reset món hiện tại ngay.
             * → Chỉ mở menu category.
             *
             * Nếu sau đó khách chọn một món cụ thể
             * trong menu thì mới đổi product.
             *
             * Các câu:
             *
             * "lấy thêm chè"
             * "đặt thêm trà sữa"
             *
             * đã được block ADD ANOTHER phía trên xử lý,
             * nên không lọt vào đây.
             */
            if (
                !empty(
                    $state['product']['id']
                ) &&
                !self::message_mentions_specific_product(
                    $message
                )
            ) {

                $category_request =
                    self::detect_product_category_request(
                        $message
                    );


                /*
                * Khi đang có draft,
                * chỉ bung menu nếu câu thực sự mang ý xem menu.
                *
                * Không phải cứ nhắc "chè" hay "trà sữa"
                * là tự bung category.
                */
                if (
                    $category_request !== null &&
                    self::is_category_browse_request(
                        $message
                    )
                ) {

                    $state['browse_category'] =
                        $category_request;


                    Hyphuc_Order_Session::set(
                        $state
                    );


                    return self::response(
                        self::build_product_category_menu_message(
                            $category_request
                        ),
                        $state['status'],
                        array(
                            'state' =>
                                $state,

                            'category' =>
                                $category_request,
                        )
                    );
                }
            }

            /*
            * ==================================================
            * KHÁCH ĐANG CHỌN SẢN PHẨM TỪ MENU CATEGORY
            * ==================================================
            *
            * Ví dụ:
            *
            * Bot:
            * - Chè Long Nhãn Hạt Sen
            * - Chè Táo Đỏ
            *
            * Khách:
            * "chè táo đỏ"
            * "táo đỏ"
            * "long nhãn"
            *
            * → chọn sản phẩm thật từ WooCommerce.
            */
            if (
                !empty(
                    $state['browse_category']
                )
            ) {

                $category_product =
                    self::resolve_product_from_category(
                        $message,
                        $state['browse_category']
                    );


                if ($category_product) {

                    $state['product'] =
                        array(
                            'id' =>
                                $category_product->get_id(),

                            'name' =>
                                $category_product->get_name(),
                        );


                    /*
                    * Đã chọn xong product,
                    * không còn ở chế độ browse category.
                    */
                    $state['browse_category'] =
                        null;


                    /*
                    * Product mới:
                    * bắt đầu option sạch.
                    */
                    $state['options'] =
                        array(
                            'type' =>
                                null,

                            'size' =>
                                null,

                            'sugar' =>
                                null,

                            'ice' =>
                                null,

                            'toppings' =>
                                array(),

                            'topping_asked' =>
                                false,
                        );


                    $state['quantity'] =
                        null;


                    $state['status'] =
                        'ORDERING';


                    /*
                    * Áp rule riêng của product:
                    * ví dụ Dịu Nhẹ không topping.
                    */
                    self::apply_product_rules(
                        $state
                    );


                    Hyphuc_Order_Session::set(
                        $state
                    );


                    return self::ask_next(
                        $state
                    );
                }
            }


        /*
         * ==================================================
         * CÂU TRẢ LỜI NGẮN THEO NGỮ CẢNH
         * ==================================================
         *
         * Ví dụ:
         *
         * Đang hỏi loại:
         * l  → Lạnh
         * n  → Nóng
         * dr → Đá Riêng
         *
         * Đang hỏi size:
         * s / m / l
         *
         * Đang hỏi đường:
         * full / 100 / đủ / bt → 100%
         * ít                    → less
         * 0 / ko                → none
         *
         * Đang hỏi đá:
         * full / 100 / đủ / bt → normal
         * ít                    → less
         * 0 / ko                → none
         *
         * Chỉ hiểu theo field hiện tại.
         * ==================================================
         */

        $waiting_field =
            !empty($current_missing)
                ? $current_missing[0]
                : null;


        if (
            in_array(
                $waiting_field,
                array(
                    'type',
                    'size',
                    'sugar',
                    'ice',
                ),
                true
            )
        ) {

            $contextual_value =
                self::detect_contextual_option(
                    $waiting_field,
                    $message
                );


            if ($contextual_value !== null) {

                self::apply_detected_option(
                    $state,
                    array(
                        'option' =>
                            $waiting_field,

                        'value' =>
                            $contextual_value,
                    )
                );


                /*
                 * Áp dụng lại rule sản phẩm.
                 * Ví dụ:
                 * Nóng → không hỏi đá.
                 */
                self::apply_product_rules(
                    $state
                );


                $state['status'] =
                    'ORDERING';


                Hyphuc_Order_Session::set(
                    $state
                );


                return self::ask_next(
                    $state
                );
            }
        }


        $waiting_for_quantity =
            !empty(
                $current_missing
            ) &&
            $current_missing[0] ===
                'quantity';


        if ($waiting_for_quantity) {

            /*
            * Khi Flow đang hỏi:
            * "Anh/chị muốn đặt mấy ly ạ?"
            *
            * Khách có thể chỉ trả lời:
            * 1
            * 2
            * 5
            */
            if (
                preg_match(
                    '/^\d+$/u',
                    trim($message)
                )
            ) {

                $quantity =
                    absint(
                        trim($message)
                    );


                if ($quantity > 0) {

                    $state['quantity'] =
                        $quantity;

                    $state['status'] =
                        'ORDERING';

                    Hyphuc_Order_Session::set(
                        $state
                    );

                    return self::ask_next(
                        $state
                    );
                }
            }
        }


        $waiting_for_topping =
            !empty(
                $current_missing
            ) &&
            $current_missing[0] ===
                'topping';


                if ($waiting_for_topping) {

            /**
             * ==============================================
             * KHÁCH ĐỒNG Ý THÊM TOPPING
             * ==============================================
             */
            if (
                self::is_affirmative_reply(
                    $message
                )
            ) {

                $state['status'] =
                    'ORDERING';

                $state['options']['topping_asked'] =
                    false;

                Hyphuc_Order_Session::set(
                    $state
                );

                return self::response(
                    self::build_topping_menu_message(),
                    'ORDERING',
                    array(
                        'missing' => 'topping',
                        'state'   => $state,
                    )
                );
            }


            /**
             * ==============================================
             * KHÁCH KHÔNG MUỐN TOPPING
             * ==============================================
             */
            if (
                self::is_negative_reply(
                    $message
                )
            ) {

                $state['options']['toppings'] =
                    array();

                $state['options']['topping_asked'] =
                    true;

                $state['status'] =
                    'ORDERING';

                Hyphuc_Order_Session::set(
                    $state
                );

                return self::ask_next(
                    $state,
                    'Dạ, em không thêm topping ạ.'
                );
            }


            /**
             * ==============================================
             * KHÁCH HỎI DANH SÁCH / GỢI Ý TOPPING
             * ==============================================
             */
            if (
                self::is_topping_list_request(
                    $message
                )
            ) {

                return self::response(
                    self::build_topping_menu_message(),
                    'ORDERING',
                    array(
                        'missing' => 'topping',
                        'state'   => $state,
                    )
                );
            }

            /**
             * ==============================================
             * KHÁCH GÕ TÊN TOPPING TRỰC TIẾP
             * ==============================================
             */
            $contextual_toppings =
                self::extract_contextual_toppings(
                    $message
                );


            if (
                !empty(
                    $contextual_toppings
                )
            ) {

                return self::handle_add_topping(
                    $state,
                    array(
                        'topping_names' =>
                            $contextual_toppings,
                    )
                );
            }

            /**
             * ==============================================
             * ĐANG CHỜ TOPPING NHƯNG KHÔNG HIỂU CÂU TRẢ LỜI
             * ==============================================
             *
             * Quan trọng:
             * Không cho câu này rơi xuống resolve_product().
             *
             * Tránh:
             * "hạt sen ..."
             * → nhảy sang Chè Long Nhãn Hạt Sen.
             */
            return self::response(
                'Dạ, em chưa xác định được topping Anh/Chị muốn chọn. Anh/Chị có thể nhập tên topping hoặc hỏi "có topping nào" nhé.',
                'ORDERING',
                array(
                    'missing' => 'topping',
                    'state'   => $state,
                )
            );
        }

        /**
         * ==================================================
         * DETECT INTENT
         * ==================================================
         */
        $detected = Hyphuc_Order_Detector::detect(
            $message
        );

        $intent = isset($detected['intent'])
            ? $detected['intent']
            : 'UNKNOWN';

        $data = isset($detected['data'])
            ? $detected['data']
            : array();

        /**
         * ==================================================
         * CANCEL
         * ==================================================
         */
        if ($intent === 'CANCEL_ORDER') {

            Hyphuc_Order_Session::reset();

            return self::response(
                'Dạ, em đã hủy món đang đặt. Khi nào cần đặt lại anh/chị cứ nói em nhé.',
                'NEW'
            );
        }

        /**
         * ==================================================
         * RESET
         * ==================================================
         */
        if ($intent === 'RESET_ORDER') {

            Hyphuc_Order_Session::reset();

            return self::response(
                'Dạ, mình bắt đầu lại từ đầu nhé. Anh/chị muốn đặt món gì ạ?',
                'NEW'
            );
        }

        /**
         * ==================================================
         * REMOVE TOPPING
         * ==================================================
         */
        if ($intent === 'REMOVE_TOPPING') {

            return self::handle_remove_topping(
                $state,
                $data
            );
        }

        /**
         * ==================================================
         * ADD TOPPING
         * ==================================================
         */
        if ($intent === 'ADD_TOPPING') {

            return self::handle_add_topping(
                $state,
                $data
            );
        }

        /**
         * ==================================================
         * XỬ LÝ HỘI THOẠI KHI ĐANG CONFIRMING
         * ==================================================
         *
         * CONFIRMING không phải trạng thái khóa.
         *
         * Khách vẫn có thể:
         * - xác nhận bằng từ đời thường;
         * - nhắc topping bị thiếu;
         * - sửa option;
         * - phàn nàn / hỏi lại.
         */
        if (
            isset($state['status']) &&
            $state['status'] === 'CONFIRMING'
        ) {

            /*
            * ==============================================
            * XÁC NHẬN ĐỜI THƯỜNG
            * ==============================================
            *
            * ừ
            * uh
            * uhm
            * ờ
            * vậy đi
            * lấy vậy
            * được rồi
            * ...
            */
            if (
                self::is_confirming_reply(
                    $message
                )
            ) {

                $intent =
                    'CONFIRM_ORDER';
            }

            /*
            * ==============================================
            * KHÁCH HỎI DANH SÁCH TOPPING KHI XÁC NHẬN
            * ==============================================
            *
            * Ví dụ:
            *
            * "có topping nào ko"
            * "cho xem topping"
            * "topping có gì"
            */
            if (
                $intent !== 'CONFIRM_ORDER' &&
                self::is_topping_list_request(
                    $message
                )
            ) {

                $current_product =
                    !empty(
                        $state['product']['id']
                    )
                        ? wc_get_product(
                            $state['product']['id']
                        )
                        : null;


                /*
                * Dịu Nhẹ không hỗ trợ topping.
                */
                if (
                    $current_product &&
                    $current_product->get_name() ===
                        'Trà Sữa Dịu Nhẹ'
                ) {

                    return self::response(
                        'Dạ, Trà Sữa Dịu Nhẹ hiện không hỗ trợ topping ạ.',
                        'CONFIRMING',
                        array(
                            'state' =>
                                $state,

                            'confirmed' =>
                                false,
                        )
                    );
                }


                return self::response(
                    self::build_topping_menu_message(),
                    'CONFIRMING',
                    array(
                        'state' =>
                            $state,

                        'confirmed' =>
                            false,
                    )
                );
            }


            /*
            * ==============================================
            * KHÁCH NHẮC TOPPING BỊ THIẾU
            * ==============================================
            *
            * Ví dụ:
            *
            * "ủa sao ô long không có"
            * "mình có đặt topping ô long mà"
            * "thiếu trân châu trắng rồi"
            *
            * Nếu topping có thật trong WooCommerce
            * và chưa có trong state
            * → bổ sung lại.
            */
            if (
                $intent !== 'CONFIRM_ORDER'
            ) {

                $mentioned_toppings =
                    self::extract_mentioned_toppings(
                        $message
                    );


                if (
                    !empty(
                        $mentioned_toppings
                    )
                ) {

                    return self::handle_add_topping(
                        $state,
                        array(
                            'topping_names' =>
                                $mentioned_toppings,
                        )
                    );
                }
            }


            /*
            * ==============================================
            * KHÁCH ĐANG NÓI / HỎI LẠI
            * ==============================================
            *
            * Không lặp câu xác nhận một cách máy móc.
            *
            * UPDATE_OPTION vẫn cho đi tiếp
            * để khách đổi size / đường / đá.
            *
            * ORDER vẫn cho đi tiếp
            * vì khách có thể đổi sang món khác.
            */
            if (
                $intent !== 'CONFIRM_ORDER' &&
                $intent !== 'UPDATE_OPTION' &&
                $intent !== 'ORDER'
            ) {

                return self::response(
                    'Dạ, em đang nghe đây ạ. Nếu món đang có chỗ nào chưa đúng, mình cứ nói phần cần thêm, bớt hoặc đổi để em chỉnh lại nhé.',
                    'CONFIRMING',
                    array(
                        'state' =>
                            $state,

                        'confirmed' =>
                            false,
                    )
                );
            }
        }

        /**
         * ==================================================
         * XÁC ĐỊNH SẢN PHẨM
         * ==================================================
         *
         * Nếu khách nói rõ tên sản phẩm mới:
         *
         * → reset toàn bộ option của order cũ.
         *
         * Không giữ:
         * - type
         * - size
         * - sugar
         * - ice
         * - toppings
         * - topping_asked
         * - quantity
         */


                if (
                    empty(
                        $state['product']['id']
                    )
                ) {

                    /*
                    * Trước tiên kiểm tra khách có đang
                    * gọi ĐÍCH DANH một sản phẩm cụ thể không.
                    *
                    * Ví dụ:
                    *
                    * "lấy trà sữa truyền thống"
                    * "đặt trà sữa dịu nhẹ"
                    *
                    * Nếu có → KHÔNG bung menu category,
                    * để resolve_product() phía dưới xử lý.
                    */
                    $has_specific_product =
                        self::message_mentions_specific_product(
                            $message
                        );


                    if (!$has_specific_product) {

                        $category_request =
                            self::detect_product_category_request(
                                $message
                            );


                        if ($category_request !== null) {

                            /*
                            * Ghi nhớ khách đang xem category nào.
                            *
                            * Ví dụ:
                            * "cho em xem chè"
                            * → browse_category = che
                            *
                            * Sau đó khách chỉ cần nói:
                            * "chè táo đỏ"
                            * hoặc
                            * "táo đỏ"
                            *
                            * Flow vẫn hiểu đây là chọn sản phẩm
                            * từ menu vừa hiển thị.
                            */
                            $state['browse_category'] =
                                $category_request;


                            /*
                            * Dùng ORDERING để AJAX biết
                            * cuộc hội thoại đang có ngữ cảnh order.
                            *
                            * Chưa có product nên phía dưới
                            * vẫn chưa bắt đầu option.
                            */
                            $state['status'] =
                                'ORDERING';


                            Hyphuc_Order_Session::set(
                                $state
                            );


                            return self::response(
                                self::build_product_category_menu_message(
                                    $category_request
                                ),
                                'ORDERING',
                                array(
                                    'state' =>
                                        $state,

                                    'category' =>
                                        $category_request,
                                )
                            );
                        }
                    }
                }

                /*
                * ==================================================
                * CHỈ DÒ SẢN PHẨM KHI THẬT SỰ CẦN
                * ==================================================
                *
                * Không được lấy các câu:
                *
                * "hạt sen"
                * "ít đường"
                * "không đá"
                * "ok"
                *
                * để tự suy diễn thành sản phẩm mới.
                */

                $should_resolve_product =
                    $intent === 'ORDER' ||
                    empty(
                        $state['product']['id']
                    );

                /**
                 * ==================================================
                 * TÌM SẢN PHẨM THEO STATE HIỆN TẠI
                 * ==================================================
                 */
                $product = null;


                if ($should_resolve_product) {

                    $product =
                        self::resolve_product(
                            $message,
                            $state
                        );
                }

                if ($product) {

                    $old_product_id = isset(
                        $state['product']['id']
                    )
                        ? absint(
                            $state['product']['id']
                        )
                        : 0;

                    $new_product_id = $product->get_id();

                    /**
                     * ==================================================
                     * ĐỔI SANG SẢN PHẨM KHÁC
                     * ==================================================
                     */
                    if (
                        $old_product_id > 0 &&
                        $old_product_id !== $new_product_id
                    ) {

                        $state['options'] = array(
                            'type'     => null,
                            'size'     => null,
                            'sugar'    => null,
                            'ice'      => null,
                            'toppings' => array(),
                            'topping_asked' => false,
                        );

                        $state['quantity'] = null;
                    }

                    /**
                     * ==================================================
                     * LƯU SẢN PHẨM
                     * ==================================================
                     */
                    $state['product']['id'] =
                        $new_product_id;

                    $state['product']['name'] =
                        $product->get_name();

                    /**
                     * ==================================================
                     * ÁP DỤNG RULE SẢN PHẨM
                     * ==================================================
                     */
                    self::apply_product_rules(
                        $state
                    );
                }

        /**
         * ==================================================
         * ORDER
         * ==================================================
         */
        if (
            $intent === 'ORDER' &&
            $state['status'] === 'NEW'
        ) {

            $state['status'] = 'ORDERING';
        }

        /**
         * ==================================================
         * NẾU ĐÃ CÓ SẢN PHẨM
         * ==================================================
         */
        if (
            !empty(
                $state['product']['id']
            ) &&
            $state['status'] === 'NEW'
        ) {

            $state['status'] = 'ORDERING';
        }

        /**
         * ==================================================
         * UPDATE OPTION
         * ==================================================
         */
        if ($intent === 'UPDATE_OPTION') {

            self::apply_detected_option(
                $state,
                $data
            );
        }

        /**
         * ==================================================
         * QUANTITY
         * ==================================================
         */
        if (
            isset($data['option']) &&
            $data['option'] === 'quantity'
        ) {

            $quantity = absint(
                $data['value']
            );

            if ($quantity > 0) {

                $state['quantity'] =
                    $quantity;
            }
        }

        /**
         * ==================================================
         * ÁP DỤNG RULE SẢN PHẨM
         * ==================================================
         */
        self::apply_product_rules(
            $state
        );

        /**
         * ==================================================
         * XỬ LÝ CONFIRM
         * ==================================================
         */
        if ($intent === 'CONFIRM_ORDER') {

            /**
             * Nếu chưa đủ thông tin
             * → không được xác nhận.
             */
            $missing = self::get_missing_fields(
                $state
            );

            if (!empty($missing)) {

                $state['status'] = 'ORDERING';

                Hyphuc_Order_Session::set(
                    $state
                );

                return self::ask_next(
                    $state
                );
            }

            /**
             * ==================================================
             * ĐỦ THÔNG TIN
             * → ĐƯA ĐƠN VÀO WOOCOMMERCE CART
             * ==================================================
             */
            if (
                !class_exists(
                    'Hyphuc_Order_Checkout'
                )
            ) {

                return self::response(
                    'Dạ, hệ thống giỏ hàng chưa sẵn sàng. Anh/chị thử lại giúp em nhé.',
                    'CONFIRMING'
                );
            }

            /**
             * ==================================================
             * GỌI CHECKOUT
             * ==================================================
             */
            $checkout_result =
                Hyphuc_Order_Checkout::add_to_cart(
                    $state
                );

            /**
             * ==================================================
             * ADD CART THÀNH CÔNG
             * ==================================================
             */
            if (
                is_array($checkout_result) &&
                !empty(
                    $checkout_result['success']
                )
            ) {

                $cart_item_key =
                    isset(
                        $checkout_result['cart_item_key']
                    )
                        ? $checkout_result['cart_item_key']
                        : null;

                $state['status'] =
                    'ADDED_TO_CART';

                /**
                 * Reset session để order tiếp theo
                 * không bị dính order cũ.
                 */
                Hyphuc_Order_Session::reset();

                return self::response(
                    'Dạ, em đã thêm món vào giỏ hàng rồi ạ. Anh/chị có thể kiểm tra giỏ hàng và tiến hành thanh toán nhé.',
                    'ADDED_TO_CART',
                    array(
                        'state' => $state,
                        'confirmed' => true,
                        'added_to_cart' => true,
                        'cart_item_key' => $cart_item_key,
                    )
                );
            }

            /**
             * ==================================================
             * ADD CART THẤT BẠI
             * ==================================================
             */
            $error_message =
                'Dạ, em chưa thể thêm món vào giỏ hàng. Anh/chị thử lại giúp em nhé.';

            if (
                is_array($checkout_result) &&
                !empty(
                    $checkout_result['message']
                )
            ) {

                $error_message =
                    $checkout_result['message'];
            }

            $state['status'] =
                'CONFIRMING';

            Hyphuc_Order_Session::set(
                $state
            );

            return self::response(
                $error_message,
                'CONFIRMING',
                array(
                    'state' => $state,
                    'confirmed' => false,
                    'added_to_cart' => false,
                )
            );
        }

        /**
         * ==================================================
         * UNKNOWN / CONSULTATION
         * ==================================================
         */
        if (
            $intent === 'CONSULTATION' &&
            empty(
                $state['product']['id']
            )
        ) {

            return self::response(
                'Dạ, anh/chị muốn em tư vấn món nào hoặc thông tin gì ạ?',
                $state['status']
            );
        }

        /**
         * ==================================================
         * KIỂM TRA THÔNG TIN CÒN THIẾU
         * ==================================================
         */
        if (
            !empty(
                $state['product']['id']
            )
        ) {

            $missing =
                self::get_missing_fields(
                    $state
                );

            /**
             * ĐỦ THÔNG TIN
             * → CHUYỂN SANG CONFIRMING
             */
            if (empty($missing)) {

                $state['status'] =
                    'CONFIRMING';

                Hyphuc_Order_Session::set(
                    $state
                );

                return self::response(
                    self::build_confirm_message(
                        $state
                    ),
                    'CONFIRMING',
                    array(
                        'state' => $state,
                        'confirmed' => false,
                    )
                );
            }

            /**
             * CÒN THIẾU
             * → TIẾP TỤC HỎI
             */
            $state['status'] =
                'ORDERING';

            Hyphuc_Order_Session::set(
                $state
            );

            return self::ask_next(
                $state
            );
        }

        /**
         * ==================================================
         * CHƯA CÓ SẢN PHẨM
         * ==================================================
         */
        Hyphuc_Order_Session::set(
            $state
        );

        return self::response(
            'Dạ, anh/chị muốn đặt món gì ạ?',
            $state['status']
        );
    }


    /**
     * ======================================================
     * TÌM SẢN PHẨM WOOCOMMERCE
     * ======================================================
     */
    private static function resolve_product(
        $message,
        $state
    ) {

        $current_product_id =
            isset(
                $state['product']['id']
            )
                ? absint(
                    $state['product']['id']
                )
                : 0;

        $products =
            wc_get_products(
                array(
                    'status' => 'publish',
                    'limit'  => -1,
                )
            );

        if (empty($products)) {
            return null;
        }

        $message_normalized =
            self::normalize_text(
                $message
            );

        $best_product = null;
        $best_score   = 0;

        foreach ($products as $product) {

            /**
             * Bỏ sản phẩm thuộc category topping.
             */
            if (
                has_term(
                    'topping',
                    'product_cat',
                    $product->get_id()
                )
            ) {
                continue;
            }

            $name =
                $product->get_name();

            $normalized_name =
                self::normalize_text(
                    $name
                );

            /**
             * Tên đầy đủ xuất hiện trong câu.
             */
            if (
                $normalized_name !== '' &&
                mb_strpos(
                    $message_normalized,
                    $normalized_name,
                    0,
                    'UTF-8'
                ) !== false
            ) {

                $score = 100;

            } else {

                /**
                 * Chấm điểm theo từng từ.
                 */
                $name_words =
                    preg_split(
                        '/\s+/u',
                        $normalized_name
                    );

                $score = 0;

                foreach ($name_words as $word) {

                    if (
                        mb_strlen(
                            $word,
                            'UTF-8'
                        ) < 3
                    ) {
                        continue;
                    }

                    if (
                        mb_strpos(
                            $message_normalized,
                            $word,
                            0,
                            'UTF-8'
                        ) !== false
                    ) {

                        $score += 10;
                    }
                }
            }

            if ($score > $best_score) {

                $best_score =
                    $score;

                $best_product =
                    $product;
            }
        }

        /**
         * ==================================================
         * CHỈ CHẤP NHẬN SẢN PHẨM KHI ĐỦ TIN CẬY
         * ==================================================
         *
         * Khi chưa có món:
         *
         * "đặt trà sữa truyền thống"
         * → có thể dùng fuzzy match.
         *
         * Khi ĐÃ có món:
         *
         * "đơn trà sữa nãy"
         * "món trà sữa"
         *
         * không được tự đổi từ Truyền Thống
         * sang Dịu Nhẹ chỉ vì cùng có
         * hai từ "trà sữa".
         */
        if ($best_product) {

            /*
            * Chưa có product:
            * threshold 20 để bắt đầu order.
            */
            if (
                !$current_product_id &&
                $best_score >= 20
            ) {

                return $best_product;
            }


            /*
            * Đang có product:
            * phải khớp rõ hơn mới được đổi.
            *
            * "trà sữa"
            * = khoảng 20
            * → giữ món hiện tại.
            *
            * "trà sữa truyền thống"
            * = exact 100
            * → cho phép đổi / nhận diện.
            */
            if (
                $current_product_id &&
                $best_score >= 30
            ) {

                return $best_product;
            }
        }

        /**
         * Nếu đang có sản phẩm
         * → giữ sản phẩm hiện tại.
         */
        if ($current_product_id) {

            return wc_get_product(
                $current_product_id
            );
        }

        return null;
    }


    /**
     * ======================================================
     * ÁP DỤNG OPTION ĐƯỢC DETECTOR NHẬN DIỆN
     * ======================================================
     */
    private static function apply_detected_option(
        &$state,
        $data
    ) {

        if (
            !isset($data['option']) ||
            !isset($data['value'])
        ) {
            return;
        }

        $option =
            $data['option'];

        $value =
            $data['value'];

        /**
         * ==================================================
         * TYPE
         * ==================================================
         */
        if ($option === 'type') {

            $allowed =
                array(
                    'cold',
                    'hot',
                    'separate_ice',
                );

            if (
                in_array(
                    $value,
                    $allowed,
                    true
                )
            ) {

                $state['options']['type'] =
                    $value;

                /**
                 * NÓNG → KHÔNG CÓ ĐÁ
                 */
                if ($value === 'hot') {

                    $state['options']['ice'] =
                        null;
                }
            }

            return;
        }

        /**
         * ==================================================
         * SIZE
         * ==================================================
         */
        if ($option === 'size') {

            $allowed =
                array(
                    'S',
                    'M',
                    'L',
                );

            if (
                in_array(
                    $value,
                    $allowed,
                    true
                )
            ) {

                $state['options']['size'] =
                    $value;
            }

            return;
        }

        /**
         * ==================================================
         * SUGAR
         * ==================================================
         */
        if ($option === 'sugar') {

            $allowed =
                array(
                    '100%',
                    'less',
                    'none',
                );

            if (
                in_array(
                    $value,
                    $allowed,
                    true
                )
            ) {

                $state['options']['sugar'] =
                    $value;
            }

            return;
        }

        /**
         * ==================================================
         * ICE
         * ==================================================
         */
        if ($option === 'ice') {

            /**
             * Nóng không được chọn đá.
             */
            if (
                isset(
                    $state['options']['type']
                ) &&
                $state['options']['type'] === 'hot'
            ) {

                $state['options']['ice'] =
                    null;

                return;
            }

            $allowed =
                array(
                    'normal',
                    'less',
                    'none',
                );

            if (
                in_array(
                    $value,
                    $allowed,
                    true
                )
            ) {

                $state['options']['ice'] =
                    $value;
            }

            return;
        }

        /**
         * ==================================================
         * QUANTITY
         * ==================================================
         */
        if ($option === 'quantity') {

            $quantity =
                absint($value);

            if ($quantity > 0) {

                $state['quantity'] =
                    $quantity;
            }
        }
    }


    /**
     * ======================================================
     * RULE THEO SẢN PHẨM
     * ======================================================
     */
    private static function apply_product_rules(
        &$state
    ) {

        if (
            empty(
                $state['product']['id']
            )
        ) {
            return;
        }

        $product =
            wc_get_product(
                $state['product']['id']
            );

        if (!$product) {
            return;
        }

        /**
         * ==================================================
         * TRÀ SỮA DỊU NHẸ
         * KHÔNG CHO TOPPING
         * ==================================================
         */
        if (
            $product->get_name() ===
            'Trà Sữa Dịu Nhẹ'
        ) {

            $state['options']['toppings'] =
                array();

            /**
             * Vì sản phẩm không hỗ trợ topping
             * nên coi như topping đã được xử lý.
             */
            $state['options']['topping_asked'] =
                true;
        }

        /**
         * ==================================================
         * NÓNG
         * KHÔNG CÓ ĐÁ
         * ==================================================
         */
        if (
            isset(
                $state['options']['type']
            ) &&
            $state['options']['type'] === 'hot'
        ) {

            $state['options']['ice'] =
                null;
        }
    }


    /**
     * ======================================================
     * THÊM TOPPING
     * ======================================================
     */
    private static function handle_add_topping(
    $state,
    $data
    ) {

    /*
     * ======================================================
     * PHẢI CÓ SẢN PHẨM TRƯỚC
     * ======================================================
     */

    if (
        empty(
            $state['product']['id']
        )
    ) {

        return self::response(
            'Anh/chị chọn món trước rồi em thêm topping cho mình nhé.',
            $state['status']
        );
    }


    $product =
        wc_get_product(
            $state['product']['id']
        );


    if (!$product) {

        return self::response(
            'Em chưa xác định được món mình đang đặt. Anh/chị chọn lại món giúp em nhé.',
            $state['status']
        );
    }


    /*
     * ======================================================
     * TRÀ SỮA DỊU NHẸ KHÔNG CÓ TOPPING
     * ======================================================
     */

    if (
        $product->get_name() ===
        'Trà Sữa Dịu Nhẹ'
    ) {

        return self::response(
            'Dạ, Trà Sữa Dịu Nhẹ hiện không hỗ trợ topping ạ.',
            $state['status']
        );
    }


    /*
     * ======================================================
     * LẤY DANH SÁCH TOPPING TỪ DETECTOR
     * ======================================================
     *
     * Hỗ trợ:
     *
     * topping_name
     * → tương thích detector cũ / một topping.
     *
     * topping_names
     * → detector mới / nhiều topping.
     */

    $requested_toppings =
        array();


    /*
     * Detector mới:
     * nhiều topping.
     */
    if (
        isset(
            $data['topping_names']
        ) &&
        is_array(
            $data['topping_names']
        )
    ) {

        foreach (
            $data['topping_names']
            as $topping_name
        ) {

            $topping_name =
                trim(
                    (string) $topping_name
                );


            if ($topping_name !== '') {

                $requested_toppings[] =
                    $topping_name;
            }
        }
    }


    /*
     * Detector cũ:
     * một topping.
     */
    if (
        empty(
            $requested_toppings
        ) &&
        !empty(
            $data['topping_name']
        )
    ) {

        $requested_toppings[] =
            trim(
                (string)
                $data['topping_name']
            );
    }


    /*
     * Khách mới nói:
     *
     * "thêm topping"
     *
     * nhưng chưa nói topping nào.
     */
    if (
        empty(
            $requested_toppings
        )
    ) {

        return self::response(
            'Anh/chị muốn thêm topping nào ạ?',
            $state['status']
        );
    }


    /*
     * ======================================================
     * KHỞI TẠO TOPPING STATE
     * ======================================================
     */

    if (
        !isset(
            $state['options']['toppings']
        ) ||
        !is_array(
            $state['options']['toppings']
        )
    ) {

        $state['options']['toppings'] =
            array();
    }


    /*
     * ======================================================
     * DUYỆT TỪNG TOPPING
     * ======================================================
     */

    $added_names =
        array();

    $existing_names =
        array();

    $not_found_names =
        array();


    foreach (
        $requested_toppings
        as $requested_name
    ) {

        /*
         * Tìm topping thật
         * trong WooCommerce.
         */
        $topping =
            self::find_topping(
                $requested_name
            );


        /*
         * Không tồn tại.
         */
        if (!$topping) {

            $not_found_names[] =
                $requested_name;

            continue;
        }


        $topping_id =
            $topping->get_id();


        /*
         * Đã có rồi
         * → không thêm trùng.
         */
        if (
            in_array(
                $topping_id,
                $state['options']['toppings'],
                true
            )
        ) {

            $existing_names[] =
                $topping->get_name();

            continue;
        }


        /*
         * Thêm topping ID thật.
         */
        $state['options']['toppings'][] =
            $topping_id;


        $added_names[] =
            $topping->get_name();
    }


    /*
     * ======================================================
     * NẾU KHÔNG TÌM THẤY BẤT KỲ TOPPING NÀO
     * ======================================================
     */

    if (
        empty(
            $added_names
        ) &&
        empty(
            $existing_names
        )
    ) {

        return self::response(
            'Em chưa tìm thấy topping này trong menu. Anh/chị chọn topping có trong danh sách giúp em nhé.',
            $state['status']
        );
    }


    /*
     * ======================================================
     * TOPPING ĐÃ ĐƯỢC XỬ LÝ
     * ======================================================
     */

    $state['options']['topping_asked'] =
        true;


    /*
     * Loại ID trùng nếu có.
     */
    $state['options']['toppings'] =
        array_values(
            array_unique(
                array_map(
                    'absint',
                    $state['options']['toppings']
                )
            )
        );


    Hyphuc_Order_Session::set(
        $state
    );


    /*
     * ======================================================
     * TẠO CÂU PHẢN HỒI
     * ======================================================
     */

    $messages =
        array();


    if (
        !empty(
            $added_names
        )
    ) {

        $messages[] =
            'Dạ, em đã thêm ' .
            self::join_names(
                $added_names
            ) .
            '.';
    }


    if (
        !empty(
            $existing_names
        )
    ) {

        $messages[] =
            self::join_names(
                $existing_names
            ) .
            ' đã có trong món rồi ạ.';
    }


    if (
        !empty(
            $not_found_names
        )
    ) {

        $messages[] =
            'Em chưa tìm thấy ' .
            self::join_names(
                $not_found_names
            ) .
            ' trong menu.';
    }


    return self::ask_next(
        $state,
        implode(
            ' ',
            $messages
        )
    );
}


    /**
     * ======================================================
     * XÓA TOPPING
     * ======================================================
     */
    private static function handle_remove_topping(
        $state,
        $data
    ) {

        /**
         * ==================================================
         * CHƯA CÓ TOPPING
         * ==================================================
         *
         * Trường hợp:
         *
         * Flow hỏi:
         * "Anh/chị có muốn thêm topping không ạ?"
         *
         * Khách trả lời:
         * "không"
         * "không thêm"
         * "không lấy"
         *
         * Detector có thể đưa vào REMOVE_TOPPING.
         *
         * Khi đó:
         * → topping_asked = true
         * → không có topping
         * → đi tiếp quantity.
         */
        if (
            empty(
                $state['options']['toppings']
            )
        ) {

            $state['options']['topping_asked'] =
                true;

            Hyphuc_Order_Session::set(
                $state
            );

            return self::ask_next(
                $state,
                'Dạ, em không thêm topping ạ.'
            );
        }

        /**
         * ==================================================
         * CÓ TOPPING
         * ==================================================
         */
        $name =
            isset(
                $data['topping_name']
            )
                ? $data['topping_name']
                : '';

        /**
         * Nếu không chỉ rõ tên
         * → bỏ toàn bộ topping.
         */
        if ($name === '') {

            $state['options']['toppings'] =
                array();

            $state['options']['topping_asked'] =
                true;

            Hyphuc_Order_Session::set(
                $state
            );

            return self::ask_next(
                $state,
                'Dạ, em đã bỏ topping.'
            );
        }

        $topping =
            self::find_topping(
                $name
            );

        if (!$topping) {

            return self::response(
                'Em chưa xác định được topping cần bỏ ạ.',
                $state['status']
            );
        }

        $topping_id =
            $topping->get_id();

        $state['options']['toppings'] =
            array_values(
                array_filter(
                    $state['options']['toppings'],
                    function ($id) use (
                        $topping_id
                    ) {

                        return (int) $id !==
                            (int) $topping_id;
                    }
                )
            );

        $state['options']['topping_asked'] =
            true;

        Hyphuc_Order_Session::set(
            $state
        );

        return self::ask_next(
            $state,
            'Dạ, em đã bỏ ' .
            $topping->get_name() .
            '.'
        );
    }

/**
 * ======================================================
 * TÌM TOPPING THẬT TRONG WOOCOMMERCE
 * ======================================================
 *
 * Hỗ trợ cách gọi đời thường:
 *
 * Trân Châu Olong
 * → trân châu olong
 * → trân châu ô long
 * → tran chau o long
 * → ô long
 * → o long
 * → olong
 *
 * Trân Châu Kim Cương Phô Mai
 * → kim cương phô mai
 *
 * Trân Châu Trắng 3Q
 * → trân châu trắng
 * → tran chau trang
 *
 * Không tin ID / giá từ người dùng.
 * Vẫn trả về WC_Product thật.
 */
private static function find_topping(
    $name
) {

    $name_key =
        self::normalize_topping_text(
            $name
        );


    /*
     * ==================================================
     * BỎ TỪ ĐỆM / TỪ HỘI THOẠI CUỐI CÂU
     * ==================================================
     *
     * "ô long đi"      → "olong"
     * "ô long lại"     → "olong"
     * "hạt sen nha"    → "hat sen"
     * "thạch quế hoa ạ"→ "thach que hoa"
     */
    $name_key =
        preg_replace(
            '/\s+(?:di|lai|nha|nhe|a|ha|hen|thoi|giup|dum|gium)(?:\s+minh)?$/u',
            '',
            $name_key
        );


    $name_key =
        trim(
            $name_key
        );


    if ($name_key === '') {
        return null;
    }


    $name_compact =
        str_replace(
            ' ',
            '',
            $name_key
        );


    /*
     * Không nhận các tên quá chung chung.
     */
    $generic_names =
        array(
            'topping',
            'thach',
            'tranchau',
            'khucbach',
        );


    if (
        in_array(
            $name_compact,
            $generic_names,
            true
        )
    ) {
        return null;
    }


    $products =
        wc_get_products(
            array(
                'status'   => 'publish',
                'limit'    => -1,
                'category' => array(
                    'topping'
                ),
            )
        );


    if (empty($products)) {
        return null;
    }


    $best_product =
        null;

    $best_score =
        0;


    foreach ($products as $product) {

        $product_key =
            self::normalize_topping_text(
                $product->get_name()
            );


        $product_compact =
            str_replace(
                ' ',
                '',
                $product_key
            );


        /*
         * ==============================================
         * EXACT MATCH
         * ==============================================
         *
         * "trân châu ô long"
         * và
         * "Trân Châu Olong"
         *
         * sau compact đều thành:
         *
         * tranchauolong
         */
        if (
            $product_compact ===
            $name_compact
        ) {

            return $product;
        }


        /*
         * ==============================================
         * BỎ TIỀN TỐ LOẠI TOPPING
         * ==============================================
         *
         * tran chau olong
         * → olong
         *
         * thach que hoa
         * → que hoa
         *
         * khuc bach matcha
         * → matcha
         */
        $short_product_key =
            preg_replace(
                '/^(?:tran chau|thach|khuc bach)\s+/u',
                '',
                $product_key
            );


        $short_product_compact =
            str_replace(
                ' ',
                '',
                $short_product_key
            );


        /*
         * Khách gọi đúng phần tên đặc trưng.
         */
        if (
            $short_product_compact !== '' &&
            $short_product_compact ===
                $name_compact
        ) {

            return $product;
        }


        /*
         * ==============================================
         * PARTIAL MATCH
         * ==============================================
         *
         * "kim cương phô mai"
         * → match
         * "trân châu kim cương phô mai"
         *
         * "trân châu trắng"
         * → match
         * "trân châu trắng 3Q"
         */
        $score =
            0;


        if (
            mb_strlen(
                $name_compact,
                'UTF-8'
            ) >= 5
        ) {

            if (
                mb_strpos(
                    $product_compact,
                    $name_compact,
                    0,
                    'UTF-8'
                ) !== false
            ) {

                $score =
                    80;
            }


            if (
                $short_product_compact !== '' &&
                mb_strpos(
                    $short_product_compact,
                    $name_compact,
                    0,
                    'UTF-8'
                ) !== false
            ) {

                $score =
                    max(
                        $score,
                        90
                    );
            }
        }


        if ($score > $best_score) {

            $best_score =
                $score;

            $best_product =
                $product;
        }
    }


    if (
        $best_product &&
        $best_score >= 80
    ) {

        return $best_product;
    }


    return null;
}

    /**
     * ======================================================
     * NORMALIZE TÊN TOPPING
     * ======================================================
     *
     * Mục đích:
     * - Không phân biệt hoa / thường.
     * - Có dấu / không dấu đều hiểu.
     * - Bỏ dấu câu.
     * - Chuẩn hóa khoảng trắng.
     * - Chuẩn hóa Ô Long / O Long / Olong / Oolong.
     *
     * Ví dụ:
     *
     * "Trân Châu Ô Long"
     * → "tran chau olong"
     *
     * "Trân Châu Olong"
     * → "tran chau olong"
     *
     * "O Long"
     * → "olong"
     */
    private static function normalize_topping_text(
        $text
    ) {

        $text =
            self::normalize_text(
                $text
            );


        /*
        * Bỏ dấu tiếng Việt.
        */
        if (
            function_exists(
                'remove_accents'
            )
        ) {

            $text =
                remove_accents(
                    $text
                );
        }


        $text =
            mb_strtolower(
                $text,
                'UTF-8'
            );


        /*
        * Dấu câu → khoảng trắng.
        */
        $text =
            preg_replace(
                '/[^a-z0-9\s]/u',
                ' ',
                $text
            );


        /*
        * Gom khoảng trắng trước
        * để chuẩn hóa O Long.
        */
        $text =
            preg_replace(
                '/\s+/u',
                ' ',
                $text
            );


        $text =
            trim(
                $text
            );


        /*
        * ==================================================
        * CHUẨN HÓA Ô LONG
        * ==================================================
        *
        * ô long
        * o long
        * olong
        * oolong
        *
        * → olong
        */
        $text =
            preg_replace(
                '/\bo\s+long\b/u',
                'olong',
                $text
            );


        $text =
            preg_replace(
                '/\boolong\b/u',
                'olong',
                $text
            );


        /*
        * Gom lại lần cuối.
        */
        $text =
            preg_replace(
                '/\s+/u',
                ' ',
                $text
            );


        return trim(
            $text
        );
    }

    /**
     * ======================================================
     * XÁC ĐỊNH THÔNG TIN CÒN THIẾU
     * ======================================================
     */
    private static function get_missing_fields(
        $state
    ) {

        $missing =
            array();

        /**
         * ==================================================
         * PRODUCT
         * ==================================================
         */
        if (
            empty(
                $state['product']['id']
            )
        ) {

            $missing[] =
                'product';
        }

        /**
         * ==================================================
         * TYPE
         * ==================================================
         */
        if (
            empty(
                $state['options']['type']
            )
        ) {

            $missing[] =
                'type';
        }

        /**
         * ==================================================
         * SIZE
         * ==================================================
         */
        if (
            empty(
                $state['options']['size']
            )
        ) {

            $missing[] =
                'size';
        }

        /**
         * ==================================================
         * SUGAR
         * ==================================================
         */
        if (
            empty(
                $state['options']['sugar']
            )
        ) {

            $missing[] =
                'sugar';
        }

        /**
         * ==================================================
         * ICE
         * ==================================================
         *
         * Nóng không cần Ice.
         */
        if (
            isset(
                $state['options']['type']
            ) &&
            $state['options']['type'] !== 'hot'
        ) {

            if (
                empty(
                    $state['options']['ice']
                )
            ) {

                $missing[] =
                    'ice';
            }
        }

        /**
         * ==================================================
         * TOPPING
         * ==================================================
         *
         * Chỉ hỏi topping nếu:
         *
         * - Có sản phẩm.
         * - Sản phẩm hỗ trợ topping.
         * - Khách chưa được hỏi topping.
         */
        if (
            !empty(
                $state['product']['id']
            )
        ) {

            $product =
                wc_get_product(
                    $state['product']['id']
                );

            if ($product) {

                $allow_topping = true;

                /**
                 * Trà Sữa Dịu Nhẹ không có topping.
                 */
                if (
                    $product->get_name() ===
                    'Trà Sữa Dịu Nhẹ'
                ) {

                    $allow_topping = false;
                }

                if (
                    $allow_topping &&
                    empty(
                        $state['options']['topping_asked']
                    )
                ) {

                    $missing[] =
                        'topping';
                }
            }
        }

        /**
         * ==================================================
         * QUANTITY
         * ==================================================
         */
        if (
            empty(
                $state['quantity']
            ) ||
            (int) $state['quantity'] < 1
        ) {

            $missing[] =
                'quantity';
        }

        return $missing;
    }

    /**
     * ======================================================
     * TẠO CÂU HỎI LOẠI THEO NHÓM SẢN PHẨM
     * ======================================================
     *
     * Đồ uống:
     * → "Anh/Chị muốn uống..."
     *
     * Chè:
     * → dùng cách nói trung tính, tự nhiên hơn.
     */
    private static function build_type_question(
        $state
    ) {

        $product_id =
            !empty(
                $state['product']['id']
            )
                ? absint(
                    $state['product']['id']
                )
                : 0;


        /*
        * ==================================================
        * CHÈ
        * ==================================================
        */
        if (
            $product_id > 0 &&
            has_term(
                'che',
                'product_cat',
                $product_id
            )
        ) {

            return
                'Anh/Chị muốn dùng món chè này theo kiểu Lạnh, Nóng hay Đá Riêng ạ?';
        }


        /*
        * ==================================================
        * MẶC ĐỊNH: ĐỒ UỐNG
        * ==================================================
        */
        return
            'Anh/Chị muốn uống Lạnh, Nóng hay Đá Riêng ạ?';
    }

    /**
     * ======================================================
     * TẠO CÂU HỎI SỐ LƯỢNG THEO NHÓM SẢN PHẨM
     * ======================================================
     */
    private static function build_quantity_question(
        $state
    ) {

        $product_id =
            !empty(
                $state['product']['id']
            )
                ? absint(
                    $state['product']['id']
                )
                : 0;


        /*
        * Chè.
        */
        if (
            $product_id > 0 &&
            has_term(
                'che',
                'product_cat',
                $product_id
            )
        ) {

            return
                'Anh/Chị muốn đặt mấy phần ạ?';
        }


        /*
        * Đồ uống.
        */
        return
            'Anh/Chị muốn đặt mấy ly ạ?';
    }


    /**
     * ======================================================
     * HỎI THÔNG TIN TIẾP THEO
     * ======================================================
     */
    private static function ask_next(
        $state,
        $prefix = ''
    ) {

        $missing =
            self::get_missing_fields(
                $state
            );

        /**
         * ==================================================
         * ĐỦ THÔNG TIN
         * ==================================================
         */
        if (empty($missing)) {

            $state['status'] =
                'CONFIRMING';

            Hyphuc_Order_Session::set(
                $state
            );

            return self::response(
                self::build_confirm_message(
                    $state
                ),
                'CONFIRMING'
            );
        }

        $field =
            $missing[0];

        $question = '';

        switch ($field) {

            case 'product':

                $question =
                    'Anh/chị muốn đặt món gì ạ?';

                break;

            case 'type':

                $question =
                    self::build_type_question(
                        $state
                    );

                break;

            case 'size':

                $question =
                    'Anh/chị chọn size S, M hay L ạ?';

                break;

            case 'sugar':

                $question =
                    'Anh/chị chọn mức đường 100% đường, Ít đường hay Không đường ạ?';

                break;

            case 'ice':

                $question =
                    'Anh/chị chọn mức đá 100% đá, Ít đá hay Không đá ạ?';

                break;

            case 'topping':

                $question =
                    'Anh/chị có muốn thêm topping không ạ?';

                break;

            case 'quantity':

                $question =
                    self::build_quantity_question(
                        $state
                    );

                break;
        }

        if ($prefix !== '') {

            $question =
                $prefix .
                ' ' .
                $question;
        }

        Hyphuc_Order_Session::set(
            $state
        );

        return self::response(
            $question,
            'ORDERING',
            array(
                'missing' => $field,
                'state'   => $state,
            )
        );
    }


    /**
     * ======================================================
     * TẠO CÂU XÁC NHẬN
     * ======================================================
     */
    private static function build_confirm_message(
        $state
    ) {

        $product_name =
            isset(
                $state['product']['name']
            )
                ? $state['product']['name']
                : '';

        $type_labels =
            array(
                'cold' =>
                    'Lạnh',
                'hot' =>
                    'Nóng',
                'separate_ice' =>
                    'Đá Riêng',
            );

        $sugar_labels =
            array(
                '100%' =>
                    '100% đường',
                'less' =>
                    'Ít đường',
                'none' =>
                    'Không đường',
            );

        $ice_labels =
            array(
                'normal' =>
                    '100% đá',
                'less' =>
                    'Ít đá',
                'none' =>
                    'Không đá',
            );

        $type =
            isset(
                $state['options']['type']
            )
                ? $state['options']['type']
                : '';

        $size =
            isset(
                $state['options']['size']
            )
                ? $state['options']['size']
                : '';

        $sugar =
            isset(
                $state['options']['sugar']
            )
                ? $state['options']['sugar']
                : '';

        $ice =
            isset(
                $state['options']['ice']
            )
                ? $state['options']['ice']
                : '';

        $quantity =
            isset(
                $state['quantity']
            )
                ? (int) $state['quantity']
                : 1;

        $message =
            'Dạ, em xác nhận món ' .
            $product_name;

        if (
            isset(
                $type_labels[$type]
            )
        ) {

            $message .=
                ', ' .
                $type_labels[$type];
        }

        if ($size !== '') {

            $message .=
                ', size ' .
                $size;
        }

        if (
            isset(
                $sugar_labels[$sugar]
            )
        ) {

            $message .=
                ', ' .
                $sugar_labels[$sugar];
        }

        /**
         * Nóng không hiển thị Ice.
         */
        if (
            $type !== 'hot' &&
            isset(
                $ice_labels[$ice]
            )
        ) {

            $message .=
                ', ' .
                $ice_labels[$ice];
        }

        /**
         * ==================================================
         * TOPPING
         * ==================================================
         */
        $topping_names =
            self::get_topping_names(
                isset(
                    $state['options']['toppings']
                )
                    ? $state['options']['toppings']
                    : array()
            );

        if (!empty($topping_names)) {

            $message .=
                ', thêm ' .
                implode(
                    ', ',
                    $topping_names
                );
        }

        $message .=
            ', số lượng ' .
            $quantity .
            '. Anh/chị xác nhận đặt món này nhé?';

        return $message;
    }


    /**
     * ======================================================
     * LẤY TÊN TOPPING
     * ======================================================
     */
    private static function get_topping_names(
        $topping_ids
    ) {

        $names =
            array();

        if (
            !is_array(
                $topping_ids
            )
        ) {

            return $names;
        }

        foreach ($topping_ids as $topping_id) {

            $product =
                wc_get_product(
                    $topping_id
                );

            if (!$product) {
                continue;
            }

            if (
                !has_term(
                    'topping',
                    'product_cat',
                    $product->get_id()
                )
            ) {

                continue;
            }

            $names[] =
                $product->get_name();
        }

        return $names;
    }

    /**
 * ======================================================
 * GHÉP DANH SÁCH TÊN TỰ NHIÊN
 * ======================================================
 *
 * A
 * A và B
 * A, B và C
 */
private static function join_names(
    $names
) {

    if (!is_array($names)) {
        return '';
    }


    $names =
        array_values(
            array_filter(
                array_map(
                    'trim',
                    $names
                )
            )
        );


    $count =
        count($names);


    if ($count === 0) {
        return '';
    }


    if ($count === 1) {
        return $names[0];
    }


    if ($count === 2) {

        return
            $names[0] .
            ' và ' .
            $names[1];
    }


    $last =
        array_pop(
            $names
        );


    return
        implode(
            ', ',
            $names
        ) .
        ' và ' .
        $last;
}


    /**
     * ======================================================
     * NORMALIZE TEXT
     * ======================================================
     */
    private static function normalize_text(
        $text
    ) {

        $text =
            wp_strip_all_tags(
                (string) $text
            );

        $text =
            mb_strtolower(
                trim($text),
                'UTF-8'
            );

        $text =
            preg_replace(
                '/\s+/u',
                ' ',
                $text
            );

        return $text;
    }

        /**
         * ======================================================
         * KHÁCH MUỐN ĐẶT THÊM MỘT MÓN KHÁC
         * ======================================================
         *
         * Chỉ dùng khi Order State hiện đã có product.
         *
         * Ví dụ hợp lệ:
         *
         * "mình muốn đặt thêm chè chung đơn"
         * "đặt thêm chè"
         * "mua thêm trà sữa"
         * "lấy thêm chè nha shop"
         * "gọi thêm món khác"
         * "thêm món khác vào đơn"
         *
         * KHÔNG nhận:
         *
         * "thêm topping ô long"
         * "lấy thêm trân châu"
         * "thêm thạch quế hoa"
         *
         * vì đây là chỉnh topping của món hiện tại.
         */
        private static function is_add_another_item_request(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );


            /*
            * Có dấu → không dấu.
            */
            if (
                function_exists(
                    'remove_accents'
                )
            ) {

                $plain =
                    remove_accents(
                        $message
                    );

            } else {

                $plain =
                    $message;
            }


            $plain =
                mb_strtolower(
                    $plain,
                    'UTF-8'
                );


            /*
            * Dấu câu → khoảng trắng.
            */
            $plain =
                preg_replace(
                    '/[.,!?;:]+/u',
                    ' ',
                    $plain
                );


            $plain =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $plain
                );


            $plain =
                trim(
                    $plain
                );


            if ($plain === '') {
                return false;
            }


            /*
            * ==================================================
            * LOẠI TRỪ TOPPING
            * ==================================================
            *
            * Những câu này phải để ADD_TOPPING xử lý.
            */
            if (
                preg_match(
                    '/\b(?:them|lay them|chon|cho them)\s+(?:topping|thach|tran chau|khuc bach)\b/u',
                    $plain
                )
            ) {

                return false;
            }


           /*
            * ==================================================
            * HỎI CÓ THỂ ĐẶT THÊM MÓN KHÔNG
            * ==================================================
            *
            * Hỗ trợ cách nói tự nhiên:
            *
            * "mình có thể đặt món khác thêm không"
            * "có thể đặt thêm món khác không"
            * "có đặt thêm món được không"
            * "đặt thêm món khác được không"
            * "thêm món nữa được không"
            */
            if (
                preg_match(
                    '/\bco\s+the\b.*\b(?:dat|mua|goi|lay|them)\b.*\b(?:mon|do uong|tra|tra sua|che)\b.*\b(?:them|khac|nua|khong)\b/u',
                    $plain
                ) ||
                preg_match(
                    '/\b(?:dat|mua|goi|lay|them)\b.*\b(?:mon|do uong|tra|tra sua|che)\b.*\b(?:them|khac|nua)\b.*\b(?:duoc\s+khong|khong|ko)\b/u',
                    $plain
                )
            ) {

                return true;
            }


            /*
            * ==================================================
            * ĐẶT / MUA / LẤY THÊM MÓN
            * ==================================================
            *
            * đặt thêm chè
            * muốn đặt thêm chè
            * mua thêm trà
            * lấy thêm chè
            */
            if (
                preg_match(
                    '/\b(?:muon\s+)?(?:dat|mua|goi|lay)\s+them\s+(?!topping\b|thach\b|tran chau\b|khuc bach\b)\S+/u',
                    $plain
                )
            ) {

                return true;
            }


            /*
            * ==================================================
            * NÓI RÕ "THÊM MÓN"
            * ==================================================
            */
            if (
                preg_match(
                    '/\bthem\s+(?:mon|do uong|tra sua|tra|che)\b/u',
                    $plain
                )
            ) {

                return true;
            }


            /*
            * ==================================================
            * NÓI RÕ THÊM VÀO CÙNG ĐƠN / GIỎ
            * ==================================================
            *
            * "thêm chè chung với đơn này"
            * "đặt thêm món cùng đơn"
            */
            if (
                preg_match(
                    '/\b(?:them|dat them|mua them|lay them)\b.*\b(?:chung|cung)\b.*\b(?:don|gio hang)\b/u',
                    $plain
                )
            ) {

                return true;
            }


            return false;
        }       
        
        
        /**
         * ======================================================
         * KIỂM TRA MESSAGE CÓ NHẮC ĐÍCH DANH SẢN PHẨM KHÔNG
         * ======================================================
         *
         * Ví dụ:
         *
         * "lấy trà sữa truyền thống"
         * → TRUE
         *
         * "cho xem trà sữa"
         * → FALSE
         *
         * "lấy thêm chè"
         * → FALSE
         *
         * Sản phẩm được đọc trực tiếp từ WooCommerce,
         * không hard-code tên món.
         */
        private static function message_mentions_specific_product(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );


            if (
                function_exists(
                    'remove_accents'
                )
            ) {

                $message =
                    remove_accents(
                        $message
                    );
            }


            $message =
                mb_strtolower(
                    $message,
                    'UTF-8'
                );


            $message =
                preg_replace(
                    '/[^a-z0-9\s]/u',
                    ' ',
                    $message
                );


            $message =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $message
                );


            $message =
                trim(
                    $message
                );


            /*
            * Đọc toàn bộ sản phẩm đang publish.
            */
            $products =
                wc_get_products(
                    array(
                        'status' =>
                            'publish',

                        'limit' =>
                            -1,
                    )
                );


            foreach ($products as $product) {

                /*
                * Bỏ category topping.
                */
                if (
                    has_term(
                        'topping',
                        'product_cat',
                        $product->get_id()
                    )
                ) {

                    continue;
                }


                $product_name =
                    $product->get_name();


                if (
                    function_exists(
                        'remove_accents'
                    )
                ) {

                    $product_name =
                        remove_accents(
                            $product_name
                        );
                }


                $product_name =
                    mb_strtolower(
                        $product_name,
                        'UTF-8'
                    );


                $product_name =
                    preg_replace(
                        '/[^a-z0-9\s]/u',
                        ' ',
                        $product_name
                    );


                $product_name =
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $product_name
                    );


                $product_name =
                    trim(
                        $product_name
                    );


                /*
                * Message chứa nguyên tên sản phẩm.
                */
                if (
                    $product_name !== '' &&
                    mb_strpos(
                        $message,
                        $product_name
                    ) !== false
                ) {

                    return true;
                }
            }


            return false;
        }

        /**
         * ======================================================
         * KHÁCH CÓ THỰC SỰ MUỐN XEM MENU CATEGORY KHÔNG
         * ======================================================
         *
         * Khi đang có draft, không thể chỉ thấy chữ:
         *
         * chè
         * trà sữa
         *
         * rồi tự bung menu.
         *
         * Chỉ nhận các cách nói mang nghĩa xem / hỏi menu.
         */
        private static function is_category_browse_request(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );


            if (
                function_exists(
                    'remove_accents'
                )
            ) {

                $plain =
                    remove_accents(
                        $message
                    );

            } else {

                $plain =
                    $message;
            }


            $plain =
                mb_strtolower(
                    $plain,
                    'UTF-8'
                );


            $plain =
                preg_replace(
                    '/[.,!?;:]+/u',
                    ' ',
                    $plain
                );


            $plain =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $plain
                );


            $plain =
                trim(
                    $plain
                );


            if ($plain === '') {
                return false;
            }


            /*
            * cho em xem chè
            * xem trà sữa
            * cho xem trà giải nhiệt
            */
            if (
                preg_match(
                    '/\b(?:xem|coi|cho\s+(?:em\s+)?xem|cho\s+(?:em\s+)?coi)\b/u',
                    $plain
                )
            ) {

                return true;
            }


            /*
            * menu chè
            * menu trà sữa
            * cho xem menu chè
            */
            if (
                preg_match(
                    '/\bmenu\b/u',
                    $plain
                )
            ) {

                return true;
            }


            /*
            * có chè gì
            * có món chè nào
            * trà sữa có gì
            * bên shop có chè nào
            */
            if (
                preg_match(
                    '/\b(?:co|ben\s+(?:shop|em)\s+co)\b.*\b(?:gi|mon|nao)\b/u',
                    $plain
                ) ||
                preg_match(
                    '/\b(?:tra sua|che|tra thao moc|tra giai nhiet)\b.*\b(?:co gi|mon nao|loai nao)\b/u',
                    $plain
                )
            ) {

                return true;
            }


            return false;
        }


        /**
         * ======================================================
         * NHẬN DIỆN NHÓM SẢN PHẨM KHÁCH ĐANG MUỐN XEM
         * ======================================================
         *
         * Trả về slug WooCommerce.
         */
        private static function detect_product_category_request(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );


            if (
                function_exists(
                    'remove_accents'
                )
            ) {

                $plain =
                    remove_accents(
                        $message
                    );

            } else {

                $plain =
                    $message;
            }


            $plain =
                mb_strtolower(
                    $plain,
                    'UTF-8'
                );


            $plain =
                preg_replace(
                    '/[.,!?;:]+/u',
                    ' ',
                    $plain
                );


            $plain =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $plain
                );


            $plain =
                trim(
                    $plain
                );


            /*
            * Phải kiểm tra "trà sữa"
            * trước "trà".
            */
            if (
                preg_match(
                    '/\btra sua\b/u',
                    $plain
                )
            ) {

                return 'tra-sua';
            }


            if (
                preg_match(
                    '/\bche\b/u',
                    $plain
                )
            ) {

                return 'che';
            }


            if (
                preg_match(
                    '/\btra thao moc\b/u',
                    $plain
                )
            ) {

                return 'tra-thao-moc-duong-sinh';
            }


            if (
                preg_match(
                    '/\btra giai nhiet\b/u',
                    $plain
                )
            ) {

                return 'tra-giai-nhiet';
            }


            return null;
        }

        /**
         * ======================================================
         * TẠO MENU SẢN PHẨM THEO CATEGORY WOOCOMMERCE
         * ======================================================
         *
         * Không hard-code sản phẩm.
         * Giá lấy trực tiếp từ WooCommerce.
         */
        private static function build_product_category_menu_message(
            $category_slug
        ) {

            $products =
                wc_get_products(
                    array(
                        'status'   => 'publish',
                        'limit'    => -1,
                        'category' => array(
                            $category_slug
                        ),
                        'orderby'  => 'menu_order',
                        'order'    => 'ASC',
                    )
                );


            if (empty($products)) {

                return
                    'Dạ, hiện em chưa tìm thấy món phù hợp trong nhóm này. Anh/Chị thử chọn nhóm khác giúp em nhé.';
            }


            /*
            * Tên hiển thị đẹp.
            */
            $category_labels =
                array(
                    'tra-sua' =>
                        'trà sữa',

                    'che' =>
                        'chè',

                    'tra-thao-moc-duong-sinh' =>
                        'trà thảo mộc dưỡng sinh',

                    'tra-giai-nhiet' =>
                        'trà giải nhiệt',
                );


            $category_label =
                isset(
                    $category_labels[
                        $category_slug
                    ]
                )
                    ? $category_labels[
                        $category_slug
                    ]
                    : 'món';


            $lines =
                array(
                    'Dạ, bên em hiện có các món ' .
                    $category_label .
                    ' sau:'
                );


            foreach ($products as $product) {

                $price =
                    (float)
                    $product->get_price();


                $lines[] =
                    '• ' .
                    $product->get_name() .
                    ' – ' .
                    number_format(
                        $price,
                        0,
                        ',',
                        '.'
                    ) .
                    ' ₫';
            }


            $lines[] = '';

            $lines[] =
                'Anh/Chị muốn chọn món nào ạ?';


            return implode(
                "\n",
                $lines
            );
        }

        /**
         * ======================================================
         * TÌM SẢN PHẨM TRONG CATEGORY ĐANG ĐƯỢC HIỂN THỊ
         * ======================================================
         *
         * Ví dụ category "che":
         *
         * WooCommerce:
         * - Chè Long Nhãn Hạt Sen
         * - Chè Táo Đỏ
         *
         * Khách có thể nói:
         * - "chè táo đỏ"
         * - "táo đỏ"
         * - "long nhãn"
         *
         * Không tìm ngoài category này,
         * tránh nhảy nhầm sản phẩm.
         */
        private static function resolve_product_from_category(
            $message,
            $category_slug
        ) {

            if (
                !$category_slug
            ) {

                return null;
            }


            $message_key =
                self::normalize_text(
                    $message
                );


            if (
                function_exists(
                    'remove_accents'
                )
            ) {

                $message_key =
                    remove_accents(
                        $message_key
                    );
            }


            $message_key =
                mb_strtolower(
                    $message_key,
                    'UTF-8'
                );


            $message_key =
                preg_replace(
                    '/[^a-z0-9\s]/u',
                    ' ',
                    $message_key
                );


            $message_key =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $message_key
                );


            $message_key =
                trim(
                    $message_key
                );


            $products =
                wc_get_products(
                    array(
                        'status' =>
                            'publish',

                        'limit' =>
                            -1,

                        'category' =>
                            array(
                                $category_slug
                            ),
                    )
                );


            if (
                empty(
                    $products
                )
            ) {

                return null;
            }


            $best_product =
                null;

            $best_score =
                0;


            foreach ($products as $product) {

                $name_key =
                    $product->get_name();


                if (
                    function_exists(
                        'remove_accents'
                    )
                ) {

                    $name_key =
                        remove_accents(
                            $name_key
                        );
                }


                $name_key =
                    mb_strtolower(
                        $name_key,
                        'UTF-8'
                    );


                $name_key =
                    preg_replace(
                        '/[^a-z0-9\s]/u',
                        ' ',
                        $name_key
                    );


                $name_key =
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $name_key
                    );


                $name_key =
                    trim(
                        $name_key
                    );


                /*
                * Khớp nguyên tên:
                *
                * "chè táo đỏ"
                * với
                * "Chè Táo Đỏ"
                */
                if (
                    $name_key !== '' &&
                    mb_strpos(
                        $message_key,
                        $name_key
                    ) !== false
                ) {

                    return $product;
                }


                /*
                * Chấm điểm theo từ đặc trưng.
                *
                * Không tính các từ quá chung:
                * chè, trà, sữa...
                */
                $words =
                    preg_split(
                        '/\s+/u',
                        $name_key
                    );


                $score =
                    0;


                foreach ($words as $word) {

                    if (
                        mb_strlen(
                            $word,
                            'UTF-8'
                        ) < 3
                    ) {

                        continue;
                    }


                    if (
                        in_array(
                            $word,
                            array(
                                'che',
                                'tra',
                                'sua',
                                'hy',
                                'phuc',
                            ),
                            true
                        )
                    ) {

                        continue;
                    }


                    if (
                        preg_match(
                            '/(?:^|\s)' .
                            preg_quote(
                                $word,
                                '/'
                            ) .
                            '(?:\s|$)/u',
                            $message_key
                        )
                    ) {

                        $score +=
                            10;
                    }
                }


                if (
                    $score >
                    $best_score
                ) {

                    $best_score =
                        $score;

                    $best_product =
                        $product;
                }
            }


            /*
            * Ít nhất 2 từ đặc trưng,
            * hoặc một tên đủ đặc trưng
            * theo scoring hiện tại.
            */
            if (
                $best_product &&
                $best_score >= 10
            ) {

                return $best_product;
            }


            return null;
        }

        /**
         * ======================================================
         * KHÁCH HỎI DANH SÁCH / GỢI Ý TOPPING
         * ======================================================
         */
        private static function is_topping_list_request(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );

            $patterns =
                array(
                    'có topping nào',
                    'có những topping nào',
                    'có topping gì',
                    'topping có gì',
                    'topping nào',
                    'danh sách topping',
                    'cho xem topping',
                    'xem topping',
                    'có loại topping nào',
                    'gợi ý topping',
                    'tư vấn topping',
                    'nên chọn topping nào',
                );

            foreach ($patterns as $pattern) {

                if (
                    mb_strpos(
                        $message,
                        $pattern,
                        0,
                        'UTF-8'
                    ) !== false
                ) {
                    return true;
                }
            }

            return false;
        }

        /**
         * ======================================================
         * TÁCH TOPPING THEO NGỮ CẢNH
         * ======================================================
         */
        private static function extract_contextual_toppings(
            $message
        ) {

            $message =
                self::normalize_text(
                    $message
                );

            $message =
                preg_replace(
                    '/^(?:dạ\s+)?(?:em\s+|mình\s+|tôi\s+)?(?:muốn\s+)?(?:cho thêm|lấy thêm|lấy|chọn|thêm)\s+(?:topping\s+)?/u',
                    '',
                    $message
                );

            $message =
                trim(
                    $message
                );

            if ($message === '') {
                return array();
            }

            $parts =
                preg_split(
                    '/\s*(?:,|;|\+|\bvà\b|\bvới\b)\s*/u',
                    $message
                );

            if (
                !is_array($parts) ||
                empty($parts)
            ) {
                return array();
            }

            $valid_toppings =
                array();

            foreach ($parts as $part) {

                $part =
                    trim(
                        preg_replace(
                            '/^topping\s+/u',
                            '',
                            $part
                        )
                    );

                if ($part === '') {
                    continue;
                }

                $topping =
                    self::find_topping(
                        $part
                    );

                if (!$topping) {
                    continue;
                }

                $valid_toppings[] =
                    $topping->get_name();
            }

            return array_values(
                array_unique(
                    $valid_toppings
                )
            );
        }

        /**
         * ======================================================
         * TẠO DANH SÁCH TOPPING TỪ WOOCOMMERCE
         * ======================================================
         */
        private static function build_topping_menu_message()
        {

            $products =
                wc_get_products(
                    array(
                        'status'   => 'publish',
                        'limit'    => -1,
                        'category' => array(
                            'topping'
                        ),
                        'orderby'  => 'menu_order',
                        'order'    => 'ASC',
                    )
                );

            if (empty($products)) {

                return
                    'Dạ, hiện em chưa lấy được danh sách topping. Mình thử lại giúp em nhé.';
            }

            $lines =
                array(
                    'Dạ, Anh/Chị chọn topping nhé:'
                );

            foreach ($products as $product) {

                $price =
                    (float)
                    $product->get_price();

                $lines[] =
                    '• ' .
                    $product->get_name() .
                    ' – ' .
                    number_format(
                        $price,
                        0,
                        ',',
                        '.'
                    ) .
                    ' ₫';
            }

            $lines[] = '';

            $lines[] =
                'Anh/Chị có thể chọn một hoặc nhiều topping ạ.';

            return implode(
                "\n",
                $lines
            );
        }

/**
 * ======================================================
 * NHẬN DIỆN OPTION THEO NGỮ CẢNH
 * ======================================================
 *
 * Mục tiêu:
 * - Hiểu câu ngắn.
 * - Hiểu câu đời thường.
 * - Có dấu / không dấu.
 * - Viết tắt.
 * - Cách nói Nam / Bắc.
 *
 * Ví dụ:
 *
 * "l"                     → Lạnh khi đang hỏi TYPE
 * "l"                     → Size L khi đang hỏi SIZE
 *
 * "cho ít đường nha"      → less khi đang hỏi SUGAR
 * "khỏi đường"            → none
 * "để bình thường đi"     → 100%
 *
 * "cho xíu đá thôi"       → less khi đang hỏi ICE
 * "ko lấy đá"             → none
 * "full đá nha"           → normal
 *
 * ======================================================
 */
private static function detect_contextual_option(
    $field,
    $message
) {

    /*
     * ==================================================
     * NORMALIZE
     * ==================================================
     */

    $message =
        self::normalize_text(
            $message
        );


    /*
     * Chuyển tiếng Việt có dấu → không dấu.
     *
     * Ví dụ:
     *
     * "ít đá nha"
     * → "it da nha"
     *
     * "không đường"
     * → "khong duong"
     *
     * Nhờ vậy không cần khai báo
     * cả hai phiên bản có dấu / không dấu.
     */
    if (
        function_exists(
            'remove_accents'
        )
    ) {

        $plain =
            remove_accents(
                $message
            );

    } else {

        $plain =
            $message;
    }


    $plain =
        mb_strtolower(
            $plain,
            'UTF-8'
        );


    /*
     * Đổi dấu câu thành khoảng trắng.
     */
    $plain =
        preg_replace(
            '/[.,!?;:]+/u',
            ' ',
            $plain
        );


    /*
     * Gom nhiều khoảng trắng.
     */
    $plain =
        preg_replace(
            '/\s+/u',
            ' ',
            $plain
        );


    $plain =
        trim(
            $plain
        );


    /*
     * ==================================================
     * TYPE
     * ==================================================
     */
    if ($field === 'type') {

        /*
         * Đá riêng phải kiểm tra trước.
         */
        if (
            preg_match(
                '/^(?:dr|d ?r|da rieng|rieng)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:da rieng)\b/u',
                $plain
            )
        ) {

            return 'separate_ice';
        }


        /*
         * Nóng.
         */
        if (
            preg_match(
                '/^(?:n|nong|hot)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:uong nong|lay nong|cho nong|nong)\b/u',
                $plain
            )
        ) {

            return 'hot';
        }


        /*
         * Lạnh.
         */
        if (
            preg_match(
                '/^(?:l|lanh|cold)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:uong lanh|lay lanh|cho lanh|lanh)\b/u',
                $plain
            )
        ) {

            return 'cold';
        }


        return null;
    }


    /*
     * ==================================================
     * SIZE
     * ==================================================
     */
    if ($field === 'size') {

        /*
         * s
         * m
         * l
         *
         * size s
         * size m
         * size l
         *
         * cho size l
         * lấy size m
         */
        if (
            preg_match(
                '/(?:^|\s)(?:size\s*)?([sml])(?:\s|$)/iu',
                $plain,
                $matches
            )
        ) {

            return mb_strtoupper(
                $matches[1],
                'UTF-8'
            );
        }


        return null;
    }


    /*
     * ==================================================
     * SUGAR
     * ==================================================
     */
    if ($field === 'sugar') {

        /*
         * ----------------------------------------------
         * ÍT ĐƯỜNG
         * ----------------------------------------------
         *
         * Kiểm tra trước NONE vì câu:
         *
         * "không ngọt quá"
         *
         * thực chất nghĩa là ít đường,
         * không phải hoàn toàn không đường.
         */
        if (
            preg_match(
                '/\b(?:it|bot|giam)\b(?:\s+(?:duong|ngot))?/u',
                $plain
            ) ||
            preg_match(
                '/\bkhong\s+ngot\s+qua\b/u',
                $plain
            ) ||
            preg_match(
                '/\bdung\s+ngot\s+qua\b/u',
                $plain
            ) ||
            preg_match(
                '/\bngot\s+it\b/u',
                $plain
            )
        ) {

            return 'less';
        }


        /*
         * ----------------------------------------------
         * KHÔNG ĐƯỜNG
         * ----------------------------------------------
         */
        if (
            preg_match(
                '/^(?:0|0%|khong|ko|k|none|no)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:0|0%)\s*duong\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+(?:can\s+|lay\s+|them\s+|cho\s+)?duong\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+can\s+duong\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+lay\s+duong\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khoi|bo|dung)\s+(?:cho\s+)?duong\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:no sugar|zero sugar)\b/u',
                $plain
            )
        ) {

            return 'none';
        }


        /*
         * ----------------------------------------------
         * 100% / BÌNH THƯỜNG
         * ----------------------------------------------
         */
        if (
            preg_match(
                '/(?:^|\s)100%?(?:\s|$)/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:tram phan tram|100 phan tram)\b/u',
                $plain
            ) ||
            preg_match(
                '/\bfull(?:\s+duong)?\b/u',
                $plain
            ) ||
            preg_match(
                '/^(?:f|bt|bth)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:binh thuong|du duong|du|nguyen|nguyen duong)\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:de|giu)\s+(?:nguyen|vay|binh thuong)\b/u',
                $plain
            )
        ) {

            return '100%';
        }


        return null;
    }


    /*
     * ==================================================
     * ICE
     * ==================================================
     */
    if ($field === 'ice') {

        /*
         * ----------------------------------------------
         * KHÔNG ĐÁ
         * ----------------------------------------------
         */
        if (
            preg_match(
                '/^(?:0|0%|khong|ko|k|none|no)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:0|0%)\s*da\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+(?:can\s+|lay\s+|them\s+|cho\s+)?da\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+can\s+da\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khong|ko|k)\s+lay\s+da\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:khoi|bo|dung)\s+(?:cho\s+)?da\b/u',
                $plain
            ) ||
            preg_match(
                '/\bno ice\b/u',
                $plain
            )
        ) {

            return 'none';
        }


        /*
         * ----------------------------------------------
         * ÍT ĐÁ
         * ----------------------------------------------
         *
         * Nam:
         * xíu đá
         *
         * Bắc:
         * tí đá
         * chút đá
         */
        if (
            preg_match(
                '/\b(?:it|bot|giam|chut|xiu|ti)\b(?:\s+da)?/u',
                $plain
            ) ||
            preg_match(
                '/\bmot\s+(?:it|chut|xiu|ti)(?:\s+da)?\b/u',
                $plain
            ) ||
            preg_match(
                '/\bda\s+(?:it|chut|xiu|ti)\b/u',
                $plain
            )
        ) {

            return 'less';
        }


        /*
         * ----------------------------------------------
         * ĐÁ BÌNH THƯỜNG / 100%
         * ----------------------------------------------
         */
        if (
            preg_match(
                '/(?:^|\s)100%?(?:\s|$)/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:tram phan tram|100 phan tram)\b/u',
                $plain
            ) ||
            preg_match(
                '/\bfull(?:\s+da)?\b/u',
                $plain
            ) ||
            preg_match(
                '/^(?:f|bt|bth)$/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:binh thuong|da thuong|da binh thuong|du da|nguyen|nguyen da)\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:de|giu)\s+(?:nguyen|vay|binh thuong)\b/u',
                $plain
            ) ||
            preg_match(
                '/\b(?:nhieu da|da nhieu)\b/u',
                $plain
            )
        ) {

            /*
             * Hiện hệ thống không có EXTRA ICE.
             * Vì vậy "nhiều đá" được quy về
             * mức đá đầy đủ hiện có.
             */
            return 'normal';
        }


        return null;
    }


    return null;
}    

    /**
     * ======================================================
     * KIỂM TRA CÂU TRẢ LỜI ĐỒNG Ý
     * ======================================================
     */        
        private static function is_affirmative_reply(
        $message
    ) {

        $message =
            self::normalize_text(
                $message
            );

        $answers =
            array(
                'có',
                'co',
                'dạ có',
                'da co',
                'có ạ',
                'co a',
                'có nha',
                'co nha',
                'có nhé',
                'co nhe'
            );

        return in_array(
            $message,
            $answers,
            true
        );
    }

    /**
     * ======================================================
     * XÁC NHẬN ĐƠN THEO NGỮ CẢNH CONFIRMING
     * ======================================================
     *
     * Chỉ gọi khi state = CONFIRMING.
     *
     * Vì vậy các câu rất ngắn như:
     *
     * ừ
     * uh
     * uhm
     * ờ
     * u
     *
     * mới an toàn để hiểu là xác nhận.
     */
    private static function is_confirming_reply(
        $message
    ) {

        $message =
            self::normalize_text(
                $message
            );


        if (
            function_exists(
                'remove_accents'
            )
        ) {

            $message =
                remove_accents(
                    $message
                );
        }


        $message =
            mb_strtolower(
                trim($message),
                'UTF-8'
            );


        $message =
            preg_replace(
                '/[.,!?;:]+/u',
                '',
                $message
            );


        $message =
            preg_replace(
                '/\s+/u',
                ' ',
                $message
            );


        $message =
            trim(
                $message
            );


        if (
            preg_match(
                '/\bchot\b.*\b(?:don|mon)\b/u',
                $message
            )
        ) {

            return true;
        }


        if (
            preg_match(
                '/^(?:vay\s+)?chot(?:\s+cai)?\s+(?:nay|do|vay)(?:\s+di|\s+nha|\s+nhe)?$/u',
                $message
            )
        ) {

            return true;
        }


        $answers =
            array(
                /*
                * OK
                */
                'ok',
                'okay',
                'oke',
                'ok nha',
                'ok nhe',
                'ok roi',
                'ok do',
                'ok em',

                /*
                * Nam / Bắc đời thường
                */
                'u',
                'uh',
                'uhm',
                'um',
                'u ha',

                'ừ',
                'ừm',
                'ờ',    
                'o',

                /*
                * remove_accents()
                * có thể biến "ừ" thành "u".
                */
                'vang',
                'da',

                /*
                * Xác nhận tự nhiên
                */
                'duoc',
                'duoc roi',
                'duoc nha',
                'duoc nhe',

                'dung',
                'dung roi',
                'dung do',

                'chuan',
                'chuan roi',

                'chot',
                'chot nha',
                'chot nhe',
                'chot di',

                'lay vay',
                'lay vay di',

                'vay di',
                'vay nha',
                'vay nhe',

                'yes',
                'y',
            );


        return in_array(
            $message,
            $answers,
            true
        );
    }

    /**
     * ======================================================
     * TÌM TOPPING ĐƯỢC NHẮC TRONG CÂU
     * ======================================================
     *
     * Ví dụ:
     *
     * "ủa ô long đâu shop"
     * → Trân Châu Olong
     *
     * "mình có đặt topping ô long mà"
     * → Trân Châu Olong
     *
     * "thiếu kim cương phô mai với trân châu trắng"
     * → 2 topping
     */
    private static function extract_mentioned_toppings(
        $message
    ) {

        $message_key =
            self::normalize_topping_text(
                $message
            );


        if ($message_key === '') {
            return array();
        }


        $products =
            wc_get_products(
                array(
                    'status'   => 'publish',
                    'limit'    => -1,
                    'category' => array(
                        'topping'
                    ),
                )
            );


        if (empty($products)) {
            return array();
        }


        $found =
            array();


        foreach ($products as $product) {

            $product_key =
                self::normalize_topping_text(
                    $product->get_name()
                );


            /*
            * Tên rút gọn:
            *
            * tran chau olong
            * → olong
            *
            * thach que hoa
            * → que hoa
            *
            * khuc bach matcha
            * → matcha
            */
            $short_key =
                preg_replace(
                    '/^(?:tran chau|thach|khuc bach)\s+/u',
                    '',
                    $product_key
                );


            /*
            * ==============================================
            * MATCH TÊN ĐẦY ĐỦ
            * ==============================================
            */
            if (
                $product_key !== '' &&
                preg_match(
                    '/(?:^|\s)' .
                    preg_quote(
                        $product_key,
                        '/'
                    ) .
                    '(?:\s|$)/u',
                    $message_key
                )
            ) {

                $found[] =
                    $product->get_name();

                continue;
            }


            /*
            * ==============================================
            * MATCH TÊN RÚT GỌN
            * ==============================================
            *
            * Chỉ dùng tên >= 4 ký tự để tránh
            * match từ quá chung chung.
            */
            if (
                $short_key !== '' &&
                mb_strlen(
                    str_replace(
                        ' ',
                        '',
                        $short_key
                    ),
                    'UTF-8'
                ) >= 4 &&
                preg_match(
                    '/(?:^|\s)' .
                    preg_quote(
                        $short_key,
                        '/'
                    ) .
                    '(?:\s|$)/u',
                    $message_key
                )
            ) {

                $found[] =
                    $product->get_name();
            }
        }


        return array_values(
            array_unique(
                $found
            )
        );
    }

    /**
     * ======================================================
     * KIỂM TRA CÂU TRẢ LỜI TỪ CHỐI
     * ======================================================
     */
    private static function is_negative_reply(
        $message
    ) {

        $message =
            self::normalize_text(
                $message
            );

        $answers =
            array(
                'không',
                'khong',
                'ko',
                'k',
                'dừng',
                'dung',
                '0',
                '0 them',
                '0 thêm',
                '0 topping',
                'khỏi',
                'khoi',
                'không cần',
                'khong can',
                'không thêm',
                'khong them',
                'không topping',
                'khong topping',
                'ko them',
                'ko thêm',
                'ko topping',
                'ngung',
                'ngừng',
                'thôi',
                'thoi'
            );

        return in_array(
            $message,
            $answers,
            true
        );
    }

    /**
     * ======================================================
     * RESPONSE
     * ======================================================
     */
    private static function response(
        $message,
        $status,
        $extra = array()
    ) {

        return array_merge(
            array(
                'success' => true,
                'message' => $message,
                'status'  => $status,
            ),
            $extra
        );
    }
}