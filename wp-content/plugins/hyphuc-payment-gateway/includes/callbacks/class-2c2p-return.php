<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc 2C2P Return Handler
 *
 * Xử lý khách hàng được 2C2P đưa trở lại website.
 *
 * QUAN TRỌNG:
 * Không tin trạng thái thanh toán từ browser.
 *
 * Luồng xác nhận:
 * Return URL
 * -> xác minh WooCommerce Order
 * -> kiểm tra Order Key
 * -> kiểm tra Payment Method
 * -> lấy Invoice No đã lưu
 * -> gọi Payment Inquiry backend
 * -> xác minh JWT tại Hyphuc_2C2P
 * -> đối chiếu Amount + Currency
 * -> payment_complete()
 */
class Hyphuc_2C2P_Return
{
    /**
     * Xử lý 2C2P Return.
     *
     * @return array
     */
    public static function handle()
    {
        /**
         * =================================================
         * 1. LẤY ORDER ID + ORDER KEY
         * =================================================
         */
        $order_id = isset($_GET['order_id'])
            ? absint($_GET['order_id'])
            : 0;

        $order_key = isset($_GET['key'])
            ? wc_clean(
                wp_unslash($_GET['key'])
            )
            : '';

        if ($order_id <= 0 || '' === $order_key) {
            return self::error(
                'Thông tin đơn hàng 2C2P không hợp lệ.'
            );
        }

        /**
         * =================================================
         * 2. TÌM WOOCOMMERCE ORDER
         * =================================================
         */
        $order = wc_get_order($order_id);

        if (!($order instanceof WC_Order)) {
            return self::error(
                'Không tìm thấy đơn hàng WooCommerce.',
                $order_id
            );
        }

        /**
         * =================================================
         * 3. XÁC MINH ORDER KEY
         * =================================================
         */
        if (
            !hash_equals(
                (string) $order->get_order_key(),
                (string) $order_key
            )
        ) {
            return self::error(
                'Order Key không hợp lệ.',
                $order_id
            );
        }

        /**
         * =================================================
         * 4. CHỈ XỬ LÝ ĐƠN HYPHUC 2C2P
         * =================================================
         */
        if (
            'hyphuc_2c2p' !==
            $order->get_payment_method()
        ) {
            return self::error(
                'Phương thức thanh toán của đơn hàng không phải 2C2P.',
                $order_id
            );
        }

        /**
         * =================================================
         * 5. IDEMPOTENCY
         * =================================================
         *
         * Nếu đơn đã được thanh toán trước đó
         * thì không gọi payment_complete() lần nữa.
         */
        if ($order->is_paid()) {
            self::log_info(
                '2C2P Return: Order đã thanh toán trước đó.',
                array(
                    'order_id' => $order_id,
                )
            );

            return array(
                'success'  => true,
                'paid'     => true,
                'order_id' => $order_id,
                'message'  =>
                    'Đơn hàng đã được thanh toán.',
            );
        }

        /**
         * =================================================
         * 6. LẤY SNAPSHOT ĐÃ LƯU KHI CREATE PAYMENT
         * =================================================
         */
        $invoice_no = sanitize_text_field(
            (string) $order->get_meta(
                '_hyphuc_2c2p_invoice_no',
                true
            )
        );

        $expected_amount = (string) $order->get_meta(
            '_hyphuc_2c2p_amount',
            true
        );

        $expected_currency = strtoupper(
            sanitize_text_field(
                (string) $order->get_meta(
                    '_hyphuc_2c2p_currency',
                    true
                )
            )
        );

        if ('' === $invoice_no) {
            return self::error(
                'Không tìm thấy 2C2P Invoice No của đơn hàng.',
                $order_id
            );
        }

        /**
         * Fallback an toàn nếu snapshot amount/currency
         * của phiên thanh toán cũ không tồn tại.
         */
        if (
            '' === $expected_amount ||
            !is_numeric($expected_amount)
        ) {
            $expected_amount = number_format(
                (float) $order->get_total(),
                2,
                '.',
                ''
            );
        }

        if ('' === $expected_currency) {
            $expected_currency = strtoupper(
                (string) $order->get_currency()
            );
        }

        /**
         * Snapshot phải tiếp tục khớp với
         * WooCommerce Order hiện tại.
         */
        $order_amount = number_format(
            (float) $order->get_total(),
            2,
            '.',
            ''
        );

        $order_currency = strtoupper(
            (string) $order->get_currency()
        );

        if (
            !self::amounts_equal(
                $expected_amount,
                $order_amount
            )
        ) {
            return self::error(
                'Số tiền snapshot 2C2P không khớp đơn hàng.',
                $order_id
            );
        }

        if (
            !hash_equals(
                $order_currency,
                $expected_currency
            )
        ) {
            return self::error(
                'Tiền tệ snapshot 2C2P không khớp đơn hàng.',
                $order_id
            );
        }

        /**
         * =================================================
         * 7. PAYMENT INQUIRY TỚI 2C2P
         * =================================================
         *
         * Đây mới là nguồn xác nhận thanh toán.
         * Không dùng dữ liệu status từ URL/browser.
         */
        $gateway = new Hyphuc_2C2P();

        $inquiry = $gateway->check_payment_status(
            $invoice_no
        );

        if (!is_array($inquiry)) {
            return self::error(
                'Không thể xác minh giao dịch với 2C2P.',
                $order_id
            );
        }

        /**
         * check_payment_status() đã:
         * - verify JWT HS256
         * - đối chiếu Merchant ID
         * - đối chiếu Invoice No
         */
        if (empty($inquiry['success'])) {
            $resp_code = isset(
                $inquiry['resp_code']
            )
                ? sanitize_text_field(
                    (string) $inquiry['resp_code']
                )
                : '';

            self::log_error(
                '2C2P Return: Payment Inquiry chưa xác nhận thanh toán thành công.',
                array(
                    'order_id'   => $order_id,
                    'invoice_no' => $invoice_no,
                    'resp_code'  => $resp_code,
                )
            );

            return array(
                'success'  => false,
                'paid'     => false,
                'order_id' => $order_id,
                'message'  =>
                    '2C2P chưa xác nhận giao dịch thanh toán thành công.',
            );
        }

        /**
         * =================================================
         * 8. ĐỐI CHIẾU AMOUNT
         * =================================================
         */
        $paid_amount = isset($inquiry['amount'])
            ? (string) $inquiry['amount']
            : '';

        if (
            '' === $paid_amount ||
            !is_numeric($paid_amount) ||
            !self::amounts_equal(
                $expected_amount,
                $paid_amount
            )
        ) {
            self::log_error(
                '2C2P Return: Amount không khớp.',
                array(
                    'order_id'   => $order_id,
                    'invoice_no' => $invoice_no,
                )
            );

            return self::error(
                'Số tiền giao dịch 2C2P không khớp đơn hàng.',
                $order_id
            );
        }

        /**
         * =================================================
         * 9. ĐỐI CHIẾU CURRENCY
         * =================================================
         */
        $paid_currency = isset(
            $inquiry['currency']
        )
            ? strtoupper(
                sanitize_text_field(
                    (string) $inquiry['currency']
                )
            )
            : '';

        if (
            '' === $paid_currency ||
            !hash_equals(
                $expected_currency,
                $paid_currency
            )
        ) {
            self::log_error(
                '2C2P Return: Currency không khớp.',
                array(
                    'order_id'   => $order_id,
                    'invoice_no' => $invoice_no,
                )
            );

            return self::error(
                'Tiền tệ giao dịch 2C2P không khớp đơn hàng.',
                $order_id
            );
        }

        /**
         * =================================================
         * 10. LẤY TRANSACTION REFERENCE
         * =================================================
         */
        $transaction_id = '';

        if (!empty($inquiry['tran_ref'])) {
            $transaction_id = sanitize_text_field(
                (string) $inquiry['tran_ref']
            );
        } elseif (!empty($inquiry['payment_id'])) {
            $transaction_id = sanitize_text_field(
                (string) $inquiry['payment_id']
            );
        }

        /**
         * =================================================
         * 11. LƯU KẾT QUẢ XÁC MINH
         * =================================================
         */
        $order->update_meta_data(
            '_hyphuc_2c2p_resp_code',
            isset($inquiry['resp_code'])
                ? sanitize_text_field(
                    (string) $inquiry['resp_code']
                )
                : ''
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_paid_amount',
            $paid_amount
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_paid_currency',
            $paid_currency
        );

        if ('' !== $transaction_id) {
            $order->update_meta_data(
                '_hyphuc_2c2p_transaction_id',
                $transaction_id
            );
        }

        $order->save();

        /**
         * =================================================
         * 12. PAYMENT COMPLETE
         * =================================================
         *
         * Chỉ tới đây mới cho WooCommerce
         * xác nhận đơn đã thanh toán.
         */
        if ('' !== $transaction_id) {
            $order->payment_complete(
                $transaction_id
            );
        } else {
            $order->payment_complete();
        }

        $order->add_order_note(
            sprintf(
                '2C2P xác nhận thanh toán thành công. Invoice: %s.',
                $invoice_no
            )
        );

        self::log_info(
            '2C2P Return: Thanh toán được xác minh thành công.',
            array(
                'order_id'   => $order_id,
                'invoice_no' => $invoice_no,
                'currency'   => $paid_currency,
            )
        );

        return array(
            'success'        => true,
            'paid'           => true,
            'order_id'       => $order_id,
            'invoice_no'     => $invoice_no,
            'transaction_id' => $transaction_id,
            'message'        =>
                'Thanh toán 2C2P thành công.',
        );
    }

    /**
     * So sánh amount ở độ chính xác 2 chữ số.
     *
     * @param mixed $expected
     * @param mixed $actual
     * @return bool
     */
    private static function amounts_equal(
        $expected,
        $actual
    ) {
        if (
            !is_numeric($expected) ||
            !is_numeric($actual)
        ) {
            return false;
        }

        $expected_normalized = number_format(
            (float) $expected,
            2,
            '.',
            ''
        );

        $actual_normalized = number_format(
            (float) $actual,
            2,
            '.',
            ''
        );

        return hash_equals(
            $expected_normalized,
            $actual_normalized
        );
    }

    /**
     * Chuẩn hóa response lỗi.
     *
     * @param string $message
     * @param int    $order_id
     * @return array
     */
    private static function error(
        $message,
        $order_id = 0
    ) {
        $message = sanitize_text_field(
            (string) $message
        );

        self::log_error(
            '2C2P Return: ' . $message,
            array(
                'order_id' => absint($order_id),
            )
        );

        return array(
            'success'  => false,
            'paid'     => false,
            'order_id' => absint($order_id),
            'message'  => $message,
        );
    }

    /**
     * Safe info log.
     *
     * Không log Secret Key/JWT/Payment Token.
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
                is_array($context)
                    ? $context
                    : array()
            );
        }
    }

    /**
     * Safe error log.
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
                is_array($context)
                    ? $context
                    : array()
            );
        }
    }
}