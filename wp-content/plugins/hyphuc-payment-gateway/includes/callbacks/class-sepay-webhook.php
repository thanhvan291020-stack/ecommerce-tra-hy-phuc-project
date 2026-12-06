<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc SePay Webhook
 *
 * Nhận, xác thực và xử lý giao dịch SePay.
 */
class Hyphuc_SePay_Webhook
{
    /**
     * Đăng ký REST API route.
     */
    public static function register()
    {
        register_rest_route(
            Hyphuc_SePay_Config::get_rest_namespace(),
            Hyphuc_SePay_Config::get_webhook_route(),
            array(
                'methods'             => 'POST',
                'callback'            => array(
                    __CLASS__,
                    'handle',
                ),
                'permission_callback' => '__return_true',
            )
        );
    }


    /**
     * Xử lý webhook SePay.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle($request)
    {
        /*
         * =====================================================
         * 1. LẤY RAW BODY + HEADER
         * =====================================================
         */

        $raw_body = (string) $request->get_body();

        $signature = trim(
            (string) $request->get_header(
                'x-sepay-signature'
            )
        );

        $timestamp = trim(
            (string) $request->get_header(
                'x-sepay-timestamp'
            )
        );

        self::log_info(
            'SePay Webhook: Đã nhận request.',
            array(
                'body_length'   => strlen($raw_body),
                'has_signature' => $signature !== '',
                'has_timestamp' => $timestamp !== '',
            )
        );


        /*
         * =====================================================
         * 2. KIỂM TRA REQUEST TỐI THIỂU
         * =====================================================
         */

        if ('' === trim($raw_body)) {
            return self::error_response(
                'SePay Webhook: Request body rỗng.',
                'Empty request body.',
                400
            );
        }

        if ('' === $signature) {
            return self::error_response(
                'SePay Webhook: Thiếu X-SePay-Signature.',
                'Missing signature.',
                401
            );
        }

        if (
            '' === $timestamp ||
            !ctype_digit($timestamp)
        ) {
            return self::error_response(
                'SePay Webhook: Timestamp không hợp lệ.',
                'Invalid timestamp.',
                401
            );
        }


        /*
         * =====================================================
         * 3. LẤY WEBHOOK SECRET
         * =====================================================
         */

        $settings = get_option(
            'woocommerce_hyphuc_sepay_settings',
            array()
        );

        $secret = '';

        if (
            is_array($settings) &&
            !empty($settings['webhook_secret'])
        ) {
            $secret = (string)
                $settings['webhook_secret'];
        }

        if ('' === $secret) {
            return self::error_response(
                'SePay Webhook: Webhook Secret chưa được cấu hình.',
                'Webhook is not configured.',
                500
            );
        }


        /*
         * =====================================================
         * 4. XÁC THỰC HMAC
         * =====================================================
         */

        if (!class_exists('Hyphuc_SePay_Signature')) {
            return self::error_response(
                'SePay Webhook: Không load được Signature class.',
                'Signature verifier unavailable.',
                500
            );
        }

        $signature_valid =
            Hyphuc_SePay_Signature::verify(
                $raw_body,
                $timestamp,
                $signature,
                $secret
            );

        if (!$signature_valid) {
            return self::error_response(
                'SePay Webhook: Chữ ký HMAC không hợp lệ.',
                'Invalid signature.',
                401
            );
        }

        self::log_info(
            'SePay Webhook: Xác thực HMAC thành công.'
        );


        /*
         * =====================================================
         * 5. DECODE JSON
         * =====================================================
         */

        $payload = json_decode(
            $raw_body,
            true
        );

        if (
            JSON_ERROR_NONE !== json_last_error() ||
            !is_array($payload)
        ) {
            return self::error_response(
                'SePay Webhook: JSON không hợp lệ.',
                'Invalid JSON.',
                400
            );
        }


        /*
         * =====================================================
         * 6. KIỂM TRA CÁC FIELD BẮT BUỘC
         * =====================================================
         */

        $required_fields = array(
            'id',
            'code',
            'transferType',
            'transferAmount',
            'referenceCode',
        );

        foreach ($required_fields as $field) {
            if (
                !array_key_exists($field, $payload) ||
                '' === trim((string) $payload[$field])
            ) {
                return self::error_response(
                    'SePay Webhook: Thiếu field bắt buộc.',
                    'Missing required transaction data.',
                    400,
                    array(
                        'field' => $field,
                    )
                );
            }
        }


        /*
         * =====================================================
         * 7. CHỈ CHẤP NHẬN GIAO DỊCH TIỀN VÀO
         * =====================================================
         */

        $transfer_type = strtolower(
            trim((string) $payload['transferType'])
        );

        if ('in' !== $transfer_type) {
            return self::error_response(
                'SePay Webhook: Không phải giao dịch tiền vào.',
                'Invalid transfer type.',
                400
            );
        }


        /*
         * =====================================================
         * 8. LẤY MÃ THANH TOÁN VÀ ORDER ID
         * =====================================================
         */

        $payment_code = strtoupper(
            sanitize_text_field(
                (string) $payload['code']
            )
        );

        $order_id =
            Hyphuc_SePay_Config::extract_order_id(
                $payment_code
            );

        if ($order_id <= 0) {
            return self::error_response(
                'SePay Webhook: Mã thanh toán không hợp lệ.',
                'Invalid payment code.',
                400
            );
        }


        /*
         * =====================================================
         * 9. TÌM WOOCOMMERCE ORDER
         * =====================================================
         */

        $order = wc_get_order($order_id);

        if (!$order) {
            return self::error_response(
                'SePay Webhook: Không tìm thấy đơn hàng.',
                'Order not found.',
                404,
                array(
                    'order_id' => $order_id,
                )
            );
        }


        /*
         * =====================================================
         * 10. KIỂM TRA PAYMENT METHOD
         * =====================================================
         */

        if (
            'hyphuc_sepay' !==
            $order->get_payment_method()
        ) {
            return self::error_response(
                'SePay Webhook: Payment method không khớp.',
                'Payment method mismatch.',
                400,
                array(
                    'order_id' => $order_id,
                )
            );
        }


        /*
         * =====================================================
         * 11. KIỂM TRA SỐ TIỀN
         * =====================================================
         */

        $transfer_amount =
            wc_format_decimal(
                $payload['transferAmount']
            );

        $order_amount =
            wc_format_decimal(
                $order->get_total()
            );

        if (
            (float) $transfer_amount !==
            (float) $order_amount
        ) {
            return self::error_response(
                'SePay Webhook: Số tiền không khớp.',
                'Amount mismatch.',
                400,
                array(
                    'order_id' => $order_id,
                )
            );
        }


        /*
         * =====================================================
         * 12. TRANSACTION IDENTIFIERS
         * =====================================================
         */

        $sepay_transaction_id =
            absint($payload['id']);

        $reference_code =
            sanitize_text_field(
                (string) $payload['referenceCode']
            );

        if ($sepay_transaction_id <= 0) {
            return self::error_response(
                'SePay Webhook: Transaction ID không hợp lệ.',
                'Invalid transaction ID.',
                400
            );
        }


        /*
         * =====================================================
         * 13. IDEMPOTENCY
         * =====================================================
         *
         * Nếu order đã được thanh toán:
         * trả 200 để SePay không retry.
         */

        if ($order->is_paid()) {

            self::log_info(
                'SePay Webhook: Đơn hàng đã thanh toán trước đó.',
                array(
                    'order_id' => $order_id,
                )
            );

            return new WP_REST_Response(
                array(
                    'success' => true,
                    'message' =>
                        'Order already paid.',
                ),
                200
            );
        }


        /*
         * =====================================================
         * 14. LƯU THÔNG TIN GIAO DỊCH
         * =====================================================
         */

        $order->update_meta_data(
            '_hyphuc_sepay_transaction_id',
            $sepay_transaction_id
        );

        $order->update_meta_data(
            '_hyphuc_sepay_reference_code',
            $reference_code
        );

        $order->update_meta_data(
            '_hyphuc_sepay_payment_code',
            $payment_code
        );

        $order->update_meta_data(
            '_hyphuc_sepay_paid_amount',
            $transfer_amount
        );


        /*
         * =====================================================
         * 15. ĐÁNH DẤU THANH TOÁN THÀNH CÔNG
         * =====================================================
         */

        $gateway_transaction_id =
            'SEPAY-' . $sepay_transaction_id;

        $order->payment_complete(
            $gateway_transaction_id
        );

        $order->add_order_note(
            sprintf(
                'SePay xác nhận thanh toán thành công. Mã thanh toán: %s. Transaction ID: %d.',
                $payment_code,
                $sepay_transaction_id
            )
        );

        $order->save();


        /*
         * =====================================================
         * 16. LOG THÀNH CÔNG
         * =====================================================
         */

        self::log_info(
            'SePay Webhook: Thanh toán thành công.',
            array(
                'order_id'       => $order_id,
                'payment_code'   => $payment_code,
                'transaction_id' =>
                    $sepay_transaction_id,
            )
        );


        /*
         * =====================================================
         * 17. TRẢ 200 CHO SEPAY
         * =====================================================
         */

        return new WP_REST_Response(
            array(
                'success' => true,
                'message' =>
                    'Payment processed successfully.',
            ),
            200
        );
    }


    /**
     * Ghi information log.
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
     * Trả lỗi và ghi log.
     */
    private static function error_response(
        $log_message,
        $response_message,
        $status,
        $context = array()
    ) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                $log_message,
                $context
            );
        }

        return new WP_REST_Response(
            array(
                'success' => false,
                'message' => $response_message,
            ),
            $status
        );
    }
}