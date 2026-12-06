<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc PayPal Return Handler
 *
 * Xử lý khi khách hàng được PayPal đưa trở lại website
 * sau khi đã approve giao dịch.
 *
 * Luồng:
 *
 * PayPal
 * -> Return URL
 * -> kiểm tra WooCommerce Order
 * -> kiểm tra Order Key
 * -> kiểm tra Payment Method
 * -> kiểm tra PayPal token
 * -> Capture PayPal Order
 * -> payment_complete()
 *
 * Lưu ý:
 * - Không tin tưởng trực tiếp dữ liệu trên URL.
 * - Không đánh dấu đơn paid tại class này.
 * - Việc xác nhận tiền và payment_complete()
 *   được thực hiện trong Hyphuc_PayPal::capture_payment().
 */
class Hyphuc_PayPal_Return
{
    /**
     * Xử lý PayPal Return.
     *
     * @return array
     */
    public static function handle()
    {
        /**
         * =====================================================
         * 1. KIỂM TRA WOOCOMMERCE
         * =====================================================
         */
        if (
            !function_exists('wc_get_order') ||
            !class_exists('WC_Order')
        ) {
            self::log_error(
                'PayPal Return: WooCommerce chưa sẵn sàng.'
            );

            return self::failure(
                'WooCommerce chưa sẵn sàng.'
            );
        }

        /**
         * =====================================================
         * 2. LẤY ORDER ID
         * =====================================================
         */
        $order_id = isset($_GET['order_id'])
            ? absint(
                wp_unslash(
                    $_GET['order_id']
                )
            )
            : 0;

        if ($order_id <= 0) {
            self::log_error(
                'PayPal Return: Thiếu Order ID.'
            );

            return self::failure(
                'Không tìm thấy mã đơn hàng.'
            );
        }

        /**
         * =====================================================
         * 3. TÌM WOOCOMMERCE ORDER
         * =====================================================
         */
        $order = wc_get_order($order_id);

        if (!$order) {
            self::log_error(
                'PayPal Return: Không tìm thấy WooCommerce Order.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Không tìm thấy đơn hàng.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 4. KIỂM TRA ORDER KEY
         * =====================================================
         *
         * Order ID không đủ để xác thực request.
         * Phải đối chiếu thêm Order Key.
         */
        $received_order_key = isset($_GET['key'])
            ? wc_clean(
                wp_unslash(
                    $_GET['key']
                )
            )
            : '';

        $stored_order_key =
            (string) $order->get_order_key();

        if (
            '' === $received_order_key ||
            '' === $stored_order_key ||
            !hash_equals(
                $stored_order_key,
                (string) $received_order_key
            )
        ) {
            self::log_error(
                'PayPal Return: Order Key không hợp lệ.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Thông tin xác thực đơn hàng không hợp lệ.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 5. KIỂM TRA PAYMENT METHOD
         * =====================================================
         */
        if (
            'hyphuc_paypal' !==
            $order->get_payment_method()
        ) {
            self::log_error(
                'PayPal Return: Payment Method không hợp lệ.',
                array(
                    'order_id' =>
                        $order_id,

                    'payment_method' =>
                        $order->get_payment_method(),
                )
            );

            return self::failure(
                'Phương thức thanh toán không hợp lệ.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 6. IDEMPOTENCY
         * =====================================================
         *
         * Nếu đơn đã paid:
         * - không Capture lần hai
         * - trả thành công để main redirect về Thank You.
         */
        if ($order->is_paid()) {
            self::log_info(
                'PayPal Return: Order đã được thanh toán trước đó.',
                array(
                    'order_id' => $order_id,
                )
            );

            return array(
                'success'    => true,
                'paid'       => true,
                'order_id'   => $order_id,
                'idempotent' => true,
                'message'    =>
                    'Đơn hàng đã được thanh toán.',
            );
        }

        /**
         * =====================================================
         * 7. LẤY PAYPAL TOKEN
         * =====================================================
         *
         * PayPal đưa Order ID trở lại trong:
         *
         * ?token=PAYPAL_ORDER_ID
         */
        $paypal_token = isset($_GET['token'])
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['token']
                )
            )
            : '';

        if ('' === $paypal_token) {
            self::log_error(
                'PayPal Return: Thiếu PayPal token.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Thiếu mã giao dịch PayPal.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 8. ĐỐI CHIẾU PAYPAL ORDER ID
         * =====================================================
         *
         * Không tin token trên URL.
         * Phải khớp với PayPal Order ID đã lưu
         * lúc Create Order.
         */
        $stored_paypal_order_id =
            sanitize_text_field(
                (string) $order->get_meta(
                    '_hyphuc_paypal_order_id',
                    true
                )
            );

        if (
            '' === $stored_paypal_order_id ||
            !hash_equals(
                $stored_paypal_order_id,
                $paypal_token
            )
        ) {
            self::log_error(
                'PayPal Return: PayPal Order ID không khớp.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Mã giao dịch PayPal không hợp lệ.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 9. KIỂM TRA PAYPAL ENGINE
         * =====================================================
         */
        if (!class_exists('Hyphuc_PayPal')) {
            self::log_error(
                'PayPal Return: Không load được Hyphuc_PayPal.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Không tìm thấy thành phần xử lý PayPal.',
                $order_id
            );
        }

        /**
         * =====================================================
         * 10. CAPTURE PAYPAL ORDER
         * =====================================================
         *
         * capture_payment() sẽ tiếp tục:
         *
         * - lấy OAuth Access Token
         * - POST /v2/checkout/orders/{id}/capture
         * - yêu cầu PayPal status COMPLETED
         * - tìm Capture COMPLETED
         * - kiểm tra currency
         * - kiểm tra amount
         * - lưu Capture ID
         * - gọi payment_complete()
         */
        $paypal = new Hyphuc_PayPal();

        self::log_info(
            'PayPal Return: Bắt đầu Capture.',
            array(
                'order_id' =>
                    $order_id,

                'paypal_order_id' =>
                    $stored_paypal_order_id,
            )
        );

        $capture_result =
            $paypal->capture_payment(
                $order,
                $stored_paypal_order_id
            );

        /**
         * =====================================================
         * 11. KIỂM TRA KẾT QUẢ CAPTURE
         * =====================================================
         */
        if (
            !is_array($capture_result) ||
            empty($capture_result['success']) ||
            empty($capture_result['paid'])
        ) {
            $message =
                is_array($capture_result) &&
                !empty($capture_result['message'])
                    ? sanitize_text_field(
                        $capture_result['message']
                    )
                    : 'PayPal không thể hoàn tất thanh toán.';

            self::log_error(
                'PayPal Return: Capture thất bại.',
                array(
                    'order_id' =>
                        $order_id,

                    'message' =>
                        $message,
                )
            );

            return self::failure(
                $message,
                $order_id
            );
        }

        /**
         * =====================================================
         * 12. XÁC NHẬN LẠI TRẠNG THÁI WOOCOMMERCE
         * =====================================================
         *
         * Reload order để đọc trạng thái mới nhất
         * sau payment_complete().
         */
        $order = wc_get_order($order_id);

        if (
            !$order ||
            !$order->is_paid()
        ) {
            self::log_error(
                'PayPal Return: Capture thành công nhưng WooCommerce chưa xác nhận paid.',
                array(
                    'order_id' => $order_id,
                )
            );

            return self::failure(
                'Giao dịch PayPal đã xử lý nhưng đơn hàng chưa được xác nhận.',
                $order_id
            );
        }

        self::log_info(
            'PayPal Return: Thanh toán hoàn tất.',
            array(
                'order_id' =>
                    $order_id,

                'capture_id' =>
                    isset($capture_result['capture_id'])
                        ? sanitize_text_field(
                            $capture_result['capture_id']
                        )
                        : '',
            )
        );

        return array(
            'success' =>
                true,

            'paid' =>
                true,

            'order_id' =>
                $order_id,

            'paypal_order_id' =>
                $stored_paypal_order_id,

            'capture_id' =>
                isset($capture_result['capture_id'])
                    ? sanitize_text_field(
                        $capture_result['capture_id']
                    )
                    : '',

            'message' =>
                'PayPal thanh toán thành công.',
        );
    }


    /**
     * Chuẩn hóa kết quả thất bại.
     *
     * @param string $message
     * @param int    $order_id
     * @return array
     */
    private static function failure(
        $message,
        $order_id = 0
    ) {
        return array(
            'success'  => false,
            'paid'     => false,
            'order_id' => absint($order_id),
            'message'  => sanitize_text_field(
                $message
            ),
        );
    }


    /**
     * Ghi INFO log nếu Logger tồn tại.
     *
     * @param string $message
     * @param array  $context
     * @return void
     */
    private static function log_info(
        $message,
        $context = array()
    ) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                $message,
                $context
            );
        }
    }

    /**
     * Ghi ERROR log nếu Logger tồn tại.
     *
     * @param string $message
     * @param array  $context
     * @return void
     */
    private static function log_error(
        $message,
        $context = array()
    ) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                $message,
                $context
            );
        }
    }
}