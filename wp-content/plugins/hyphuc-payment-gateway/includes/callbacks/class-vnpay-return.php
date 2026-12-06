<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc VNPay Return
 *
 * Xử lý Return URL từ VNPay Sandbox.
 *
 * Nhiệm vụ:
 * - Nhận dữ liệu VNPay trả về.
 * - Kiểm tra Secure Hash.
 * - Xác định WooCommerce Order.
 * - Đối chiếu mã giao dịch và số tiền.
 * - Cập nhật trạng thái thanh toán WooCommerce.
 *
 * Lưu ý:
 * - Return URL phục vụ luồng khách hàng quay về website.
 * - IPN server-to-server sẽ được triển khai riêng.
 */
class Hyphuc_VNPay_Return
{
    /**
     * Xử lý Return URL từ VNPay.
     *
     * @return array
     */
    public static function handle()
    {
        Hyphuc_Payment_Logger::info(
            'VNPay Return bắt đầu xử lý.'
        );

        /**
         * Kiểm tra dữ liệu Return.
         */
        if (empty($_GET)) {
            return self::failure(
                'VNPay Return không nhận được dữ liệu.',
                'Không nhận được dữ liệu từ VNPay.'
            );
        }

        /**
         * Kiểm tra các thành phần cần thiết.
         */
        if (!class_exists('Hyphuc_VNPay_Signature')) {
            return self::failure(
                'VNPay Return không tìm thấy Signature Helper.',
                'Không tìm thấy thành phần kiểm tra chữ ký VNPay.'
            );
        }

        if (!function_exists('wc_get_order')) {
            return self::failure(
                'VNPay Return không tìm thấy WooCommerce.',
                'WooCommerce hiện chưa sẵn sàng.'
            );
        }

        /**
         * Chỉ lấy tham số vnp_*.
         *
         * Không đưa hyphuc_vnpay_return vào dữ liệu chữ ký.
         */
        $input_data = array();

        foreach ($_GET as $key => $value) {
            $key = (string) $key;

            if (strpos($key, 'vnp_') !== 0) {
                continue;
            }

            if (is_array($value)) {
                continue;
            }

            $input_data[$key] = wp_unslash($value);
        }

        /**
         * Kiểm tra Secure Hash.
         */
        if (
            !isset($input_data['vnp_SecureHash']) ||
            empty($input_data['vnp_SecureHash'])
        ) {
            return self::failure(
                'VNPay Return thiếu vnp_SecureHash.',
                'Dữ liệu VNPay không có chữ ký.'
            );
        }

        $received_hash = (string) $input_data['vnp_SecureHash'];

        $signature_valid = Hyphuc_VNPay_Signature::verify(
            $input_data,
            $received_hash
        );

        if (!$signature_valid) {
            return self::failure(
                'VNPay Return: Secure Hash không hợp lệ.',
                'Chữ ký VNPay không hợp lệ.'
            );
        }

        Hyphuc_Payment_Logger::info(
            'VNPay Return: Secure Hash hợp lệ.'
        );

        /**
         * Đọc dữ liệu giao dịch.
         */
        $txn_ref = isset($input_data['vnp_TxnRef'])
            ? sanitize_text_field($input_data['vnp_TxnRef'])
            : '';

        $response_code = isset($input_data['vnp_ResponseCode'])
            ? sanitize_text_field($input_data['vnp_ResponseCode'])
            : '';

        $transaction_status = isset($input_data['vnp_TransactionStatus'])
            ? sanitize_text_field($input_data['vnp_TransactionStatus'])
            : '';

        $amount = isset($input_data['vnp_Amount'])
            ? (int) $input_data['vnp_Amount']
            : 0;

        $transaction_no = isset($input_data['vnp_TransactionNo'])
            ? sanitize_text_field($input_data['vnp_TransactionNo'])
            : '';

        Hyphuc_Payment_Logger::info(
            'VNPay Return nhận kết quả giao dịch.',
            array(
                'txn_ref'            => $txn_ref,
                'response_code'      => $response_code,
                'transaction_status' => $transaction_status,
                'amount'             => $amount,
                'transaction_no'     => $transaction_no,
            )
        );

        /**
         * Kiểm tra TxnRef.
         *
         * Format hiện tại do Hyphuc_VNPay tạo:
         * HP{ORDER_ID}_{TIMESTAMP}
         *
         * Ví dụ:
         * HP542_1789880871
         */
        if (empty($txn_ref)) {
            return self::failure(
                'VNPay Return thiếu vnp_TxnRef.',
                'Không xác định được mã giao dịch.'
            );
        }

        if (!preg_match('/^HP([0-9]+)_[0-9]+$/', $txn_ref, $matches)) {
            return self::failure(
                'VNPay Return: TxnRef không đúng định dạng.',
                'Mã giao dịch VNPay không hợp lệ.',
                array(
                    'txn_ref' => $txn_ref,
                )
            );
        }

        $order_id = isset($matches[1])
            ? absint($matches[1])
            : 0;

        if ($order_id <= 0) {
            return self::failure(
                'VNPay Return: Không lấy được Order ID từ TxnRef.',
                'Không xác định được đơn hàng.'
            );
        }

        /**
         * Tìm WooCommerce Order.
         */
        $order = wc_get_order($order_id);

        if (!$order) {
            return self::failure(
                'VNPay Return: Không tìm thấy WooCommerce Order.',
                'Không tìm thấy đơn hàng.',
                array(
                    'order_id' => $order_id,
                    'txn_ref'  => $txn_ref,
                )
            );
        }

        /**
         * Đối chiếu TxnRef với TxnRef đã lưu
         * khi process_payment() tạo giao dịch.
         */
        $saved_txn_ref = (string) $order->get_meta(
            '_hyphuc_vnpay_txn_ref',
            true
        );

        if (
            empty($saved_txn_ref) ||
            !hash_equals($saved_txn_ref, $txn_ref)
        ) {
            return self::failure(
                'VNPay Return: TxnRef không khớp với đơn hàng.',
                'Mã giao dịch không khớp với đơn hàng.',
                array(
                    'order_id' => $order_id,
                    'txn_ref'  => $txn_ref,
                )
            );
        }

        /**
         * Đối chiếu số tiền.
         *
         * WooCommerce lưu VND theo đơn vị đồng.
         * VNPay truyền vnp_Amount = số tiền x 100.
         *
         * Ví dụ:
         * Order total = 550000
         * vnp_Amount  = 55000000
         */
        $expected_amount = (int) round(
            (float) $order->get_total() * 100
        );

        if ($amount !== $expected_amount) {
            return self::failure(
                'VNPay Return: Số tiền không khớp với đơn hàng.',
                'Số tiền thanh toán không khớp với đơn hàng.',
                array(
                    'order_id'        => $order_id,
                    'received_amount' => $amount,
                    'expected_amount' => $expected_amount,
                )
            );
        }

        /**
         * Nếu VNPay báo giao dịch không thành công,
         * không đánh dấu đơn hàng đã thanh toán.
         */
        if (
            $response_code !== '00' ||
            $transaction_status !== '00'
        ) {
            Hyphuc_Payment_Logger::warning(
                'VNPay Return: Thanh toán không thành công.',
                array(
                    'order_id'           => $order_id,
                    'txn_ref'            => $txn_ref,
                    'response_code'      => $response_code,
                    'transaction_status' => $transaction_status,
                )
            );

            return array(
                'success'            => true,
                'paid'               => false,
                'order_id'           => $order_id,
                'transaction_id'     => $txn_ref,
                'transaction_no'     => $transaction_no,
                'response_code'      => $response_code,
                'transaction_status' => $transaction_status,
                'amount'             => $amount,
                'message'            => 'Thanh toán VNPay không thành công.',
            );
        }

        /**
         * Idempotency cơ bản.
         *
         * Nếu đơn hàng đã được thanh toán,
         * không gọi payment_complete() lần nữa.
         */
        if ($order->is_paid()) {
            Hyphuc_Payment_Logger::info(
                'VNPay Return: Đơn hàng đã được thanh toán trước đó.',
                array(
                    'order_id' => $order_id,
                    'txn_ref'  => $txn_ref,
                )
            );

            return array(
                'success'        => true,
                'paid'           => true,
                'already_paid'   => true,
                'order_id'       => $order_id,
                'transaction_id' => $txn_ref,
                'transaction_no' => $transaction_no,
                'amount'         => $amount,
                'message'        => 'Đơn hàng đã được thanh toán.',
            );
        }

        /**
         * Xác nhận thanh toán với WooCommerce.
         *
         * Ưu tiên Transaction No của VNPay làm
         * transaction ID trong WooCommerce.
         */
        $woocommerce_transaction_id = !empty($transaction_no)
            ? $transaction_no
            : $txn_ref;

        $order->payment_complete(
            $woocommerce_transaction_id
        );

        /**
         * Lưu thêm thông tin VNPay phục vụ tra cứu.
         */
        $order->update_meta_data(
            '_hyphuc_vnpay_transaction_no',
            $transaction_no
        );

        $order->update_meta_data(
            '_hyphuc_vnpay_response_code',
            $response_code
        );

        $order->save();

        /**
         * Ghi chú vào đơn hàng.
         */
        $order->add_order_note(
            sprintf(
                'Thanh toán VNPay thành công. Mã giao dịch VNPay: %s. TxnRef: %s.',
                $woocommerce_transaction_id,
                $txn_ref
            )
        );

        Hyphuc_Payment_Logger::info(
            'VNPay Return: WooCommerce Order đã được cập nhật thanh toán.',
            array(
                'order_id'       => $order_id,
                'txn_ref'        => $txn_ref,
                'transaction_no' => $transaction_no,
                'order_status'   => $order->get_status(),
            )
        );

        return array(
            'success'            => true,
            'paid'               => true,
            'already_paid'       => false,
            'order_id'           => $order_id,
            'transaction_id'     => $txn_ref,
            'transaction_no'     => $transaction_no,
            'response_code'      => $response_code,
            'transaction_status' => $transaction_status,
            'amount'             => $amount,
            'message'            => 'Thanh toán VNPay thành công.',
        );
    }


    /**
     * Chuẩn hóa kết quả lỗi và ghi log.
     *
     * @param string $log_message
     * @param string $user_message
     * @param array  $context
     * @return array
     */
    private static function failure(
        $log_message,
        $user_message,
        $context = array()
    ) {
        Hyphuc_Payment_Logger::error(
            $log_message,
            $context
        );

        return array(
            'success' => false,
            'paid'    => false,
            'message' => $user_message,
        );
    }
}