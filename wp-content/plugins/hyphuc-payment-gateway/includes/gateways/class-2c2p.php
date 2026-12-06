<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc 2C2P Payment Gateway Engine
 *
 * Xử lý giao tiếp giữa HyPhuc Payment Gateway và 2C2P.
 */
class Hyphuc_2C2P implements Hyphuc_Payment_Gateway_Interface
{
    /**
     * Gateway ID.
     *
     * @return string
     */
    public function get_id()
    {
        return Hyphuc_2C2P_Config::GATEWAY_ID;
    }

    /**
     * Tên gateway.
     *
     * @return string
     */
    public function get_title()
    {
        return '2C2P';
    }

    /**
     * Mô tả gateway.
     *
     * @return string
     */
    public function get_description()
    {
        return 'Thanh toán trực tuyến qua 2C2P.';
    }

    /**
     * Gateway đã được cấu hình hay chưa.
     *
     * @return bool
     */
    public function is_available()
    {
        return Hyphuc_2C2P_Config::is_configured();
    }

    /**
     * Khởi tạo thanh toán.
     *
     * Phần Payment Token API sẽ được bổ sung ở bước kế tiếp.
     *
     * @param WC_Order $order
     * @return array|false
     */
    public function create_payment($order)
    {
        if (
            !function_exists('wc_get_order')
            || !class_exists('WC_Order')
            || !($order instanceof WC_Order)
        ) {
            $this->log_error(
                '2C2P Create Payment: WooCommerce order không hợp lệ.'
            );

            return false;
        }

        if ($order->is_paid()) {
            $this->log_error(
                '2C2P Create Payment: Order đã được thanh toán.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        if (!Hyphuc_2C2P_Config::is_configured()) {
            $this->log_error(
                '2C2P Create Payment: Gateway chưa được cấu hình.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        $merchant_id = Hyphuc_2C2P_Config::get_merchant_id();
        $currency = Hyphuc_2C2P_Config::get_currency();

        $order_currency = strtoupper(
            (string) $order->get_currency()
        );

        if ($order_currency !== $currency) {
            $this->log_error(
                '2C2P Create Payment: Currency không khớp.',
                array(
                    'order_id'       => $order->get_id(),
                    'order_currency' => $order_currency,
                    '2c2p_currency'  => $currency,
                )
            );

            return false;
        }

        $amount = (float) $order->get_total();

        if ($amount <= 0) {
            $this->log_error(
                '2C2P Create Payment: Amount không hợp lệ.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        /*
        * invoiceNo phải ổn định cho cùng một WooCommerce order.
        * Không dùng timestamp để tránh tạo invoice khác nhau khi retry.
        */
        $invoice_no = 'HP2C2P' . $order->get_id();

        $return_url = add_query_arg(
            array(
                'hyphuc_2c2p_return' => '1',
                'order_id'           => $order->get_id(),
                'key'                => $order->get_order_key(),
            ),
            home_url('/')
        );

        $payload = array(
            'merchantID'   => $merchant_id,
            'invoiceNo'    => $invoice_no,
            'description'  => 'Tra Hy Phuc - Order #' . $order->get_order_number(),
            'amount'       => number_format($amount, 2, '.', ''),
            'currencyCode' => $currency,
            'frontendReturnUrl' => $return_url,
        );

        $jwt = $this->create_jwt($payload);

        if ($jwt === false) {
            $this->log_error(
                '2C2P Create Payment: Không tạo được JWT.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        $request_body = wp_json_encode(
            array(
                'payload' => $jwt,
            )
        );

        if ($request_body === false) {
            $this->log_error(
                '2C2P Create Payment: Không encode được request body.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        $response = wp_remote_post(
            Hyphuc_2C2P_Config::get_payment_token_url(),
            array(
                'timeout' => 30,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ),
                'body' => $request_body,
            )
        );

        if (is_wp_error($response)) {
            $this->log_error(
                '2C2P Create Payment: HTTP request thất bại.',
                array(
                    'order_id' => $order->get_id(),
                    'error'    => $response->get_error_message(),
                )
            );

            return false;
        }

        $http_code = (int) wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($http_code !== 200) {
            $this->log_error(
                '2C2P Create Payment: HTTP status không thành công.',
                array(
                    'order_id' => $order->get_id(),
                    'http_code' => $http_code,
                )
            );

            return false;
        }

        $response_json = json_decode($body, true);

        if (
            !is_array($response_json)
            || empty($response_json['payload'])
            || !is_string($response_json['payload'])
        ) {
            $this->log_error(
                '2C2P Create Payment: Response không có JWT payload.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        /*
        * Quan trọng:
        * Không đọc respCode/paymentToken/webPaymentUrl trước khi
        * chữ ký JWT response được xác minh.
        */
        $response_payload = $this->verify_and_decode_jwt(
            $response_json['payload']
        );

        if ($response_payload === false) {
            $this->log_error(
                '2C2P Create Payment: JWT response không hợp lệ.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        $resp_code = isset($response_payload['respCode'])
            ? (string) $response_payload['respCode']
            : '';

        if ($resp_code !== '0000') {
            $this->log_error(
                '2C2P Create Payment: 2C2P từ chối Payment Token.',
                array(
                    'order_id'  => $order->get_id(),
                    'resp_code' => $resp_code,
                    'resp_desc' => isset($response_payload['respDesc'])
                        ? sanitize_text_field(
                            (string) $response_payload['respDesc']
                        )
                        : '',
                )
            );

            return false;
        }

        $payment_token = isset($response_payload['paymentToken'])
            ? trim((string) $response_payload['paymentToken'])
            : '';

        $web_payment_url = isset($response_payload['webPaymentUrl'])
            ? esc_url_raw((string) $response_payload['webPaymentUrl'])
            : '';

        if ($payment_token === '' || $web_payment_url === '') {
            $this->log_error(
                '2C2P Create Payment: Thiếu paymentToken hoặc webPaymentUrl.',
                array(
                    'order_id' => $order->get_id(),
                )
            );

            return false;
        }

        /*
        * Snapshot dữ liệu thanh toán trước khi redirect.
        * Return/Payment Inquiry sau này sẽ đối chiếu lại các giá trị này.
        */
        $order->update_meta_data(
            '_hyphuc_2c2p_invoice_no',
            $invoice_no
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_payment_token',
            $payment_token
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_amount',
            number_format($amount, 2, '.', '')
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_currency',
            $currency
        );

        $order->update_meta_data(
            '_hyphuc_2c2p_environment',
            Hyphuc_2C2P_Config::get_environment()
        );

        $order->save();

        $this->log_info(
            '2C2P Create Payment: Payment Token tạo thành công.',
            array(
                'order_id'    => $order->get_id(),
                'invoice_no'  => $invoice_no,
                'currency'    => $currency,
                'amount'      => number_format($amount, 2, '.', ''),
                'environment' => Hyphuc_2C2P_Config::get_environment(),
            )
        );

        return array(
            'result'         => 'success',
            'payment_token'  => $payment_token,
            'invoice_no'     => $invoice_no,
            'web_payment_url'=> $web_payment_url,
            'redirect'       => $web_payment_url,
        );
    }

    /**
     * Callback sẽ được xử lý bởi class riêng.
     *
     * @return bool
     */
    public function handle_callback()
    {
        return false;
    }

    /**
     * Kiểm tra trạng thái giao dịch trực tiếp
     * với 2C2P bằng Payment Inquiry API.
     *
     * Không sử dụng dữ liệu frontend Return
     * để quyết định đơn hàng đã thanh toán.
     *
     * @param string $transaction_id Invoice No của 2C2P.
     * @return array|false
     */
    public function check_payment_status($transaction_id)
    {
        $invoice_no = sanitize_text_field(
            (string) $transaction_id
        );

        if ('' === $invoice_no) {
            $this->log_error(
                '2C2P Payment Inquiry: Invoice No rỗng.'
            );

            return false;
        }

        if (!Hyphuc_2C2P_Config::is_configured()) {
            $this->log_error(
                '2C2P Payment Inquiry: Gateway chưa được cấu hình.'
            );

            return false;
        }

        $merchant_id =
            Hyphuc_2C2P_Config::get_merchant_id();

        $request_payload = array(
            'merchantID' => $merchant_id,
            'invoiceNo'  => $invoice_no,
            'locale'     => Hyphuc_2C2P_Config::get_locale(),
        );

        /**
         * Ký request bằng JWT HS256.
         */
        $jwt = $this->create_jwt(
            $request_payload
        );

        if (false === $jwt || '' === $jwt) {
            $this->log_error(
                '2C2P Payment Inquiry: Không tạo được JWT.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        $request_body = wp_json_encode(
            array(
                'payload' => $jwt,
            )
        );

        if (false === $request_body) {
            $this->log_error(
                '2C2P Payment Inquiry: Không encode được request body.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        /**
         * Gọi Payment Inquiry API từ backend.
         */
        $response = wp_remote_post(
            Hyphuc_2C2P_Config::get_payment_inquiry_url(),
            array(
                'timeout' => 30,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ),
                'body' => $request_body,
            )
        );

        if (is_wp_error($response)) {
            $this->log_error(
                '2C2P Payment Inquiry: HTTP request thất bại.',
                array(
                    'invoice_no' => $invoice_no,
                    'error'      => $response->get_error_message(),
                )
            );

            return false;
        }

        $http_code = (int) wp_remote_retrieve_response_code(
            $response
        );

        $response_body = wp_remote_retrieve_body(
            $response
        );

        if (200 !== $http_code) {
            $this->log_error(
                '2C2P Payment Inquiry: HTTP status không hợp lệ.',
                array(
                    'invoice_no' => $invoice_no,
                    'http_code'  => $http_code,
                )
            );

            return false;
        }

        $response_json = json_decode(
            $response_body,
            true
        );

        if (
            !is_array($response_json) ||
            empty($response_json['payload']) ||
            !is_string($response_json['payload'])
        ) {
            $this->log_error(
                '2C2P Payment Inquiry: Response không có JWT payload hợp lệ.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        /**
         * BẮT BUỘC xác minh chữ ký JWT response
         * trước khi tin bất kỳ dữ liệu nào.
         */
        $inquiry = $this->verify_and_decode_jwt(
            $response_json['payload']
        );

        if (false === $inquiry) {
            $this->log_error(
                '2C2P Payment Inquiry: JWT response không hợp lệ.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        /**
         * Đối chiếu Merchant ID.
         */
        $response_merchant_id = isset(
            $inquiry['merchantID']
        )
            ? (string) $inquiry['merchantID']
            : '';

        if (
            !hash_equals(
                (string) $merchant_id,
                $response_merchant_id
            )
        ) {
            $this->log_error(
                '2C2P Payment Inquiry: Merchant ID không khớp.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        /**
         * Đối chiếu Invoice No.
         */
        $response_invoice_no = isset(
            $inquiry['invoiceNo']
        )
            ? (string) $inquiry['invoiceNo']
            : '';

        if (
            !hash_equals(
                $invoice_no,
                $response_invoice_no
            )
        ) {
            $this->log_error(
                '2C2P Payment Inquiry: Invoice No không khớp.',
                array(
                    'invoice_no' => $invoice_no,
                )
            );

            return false;
        }

        $resp_code = isset($inquiry['respCode'])
            ? sanitize_text_field(
                (string) $inquiry['respCode']
            )
            : '';

        $resp_desc = isset($inquiry['respDesc'])
            ? sanitize_text_field(
                (string) $inquiry['respDesc']
            )
            : '';

        $amount = isset($inquiry['amount'])
            ? (string) $inquiry['amount']
            : '';

        $currency = isset($inquiry['currencyCode'])
            ? strtoupper(
                sanitize_text_field(
                    (string) $inquiry['currencyCode']
                )
            )
            : '';

        /**
         * Chỉ trả dữ liệu đã:
         * - nhận từ backend 2C2P
         * - xác minh JWT
         * - đối chiếu Merchant ID
         * - đối chiếu Invoice No
         *
         * Việc quyết định payment_complete()
         * sẽ do Return Handler thực hiện sau khi
         * đối chiếu thêm amount + currency với WC_Order.
         */
        $result = array(
            'success'     => ('0000' === $resp_code),
            'resp_code'   => $resp_code,
            'resp_desc'   => $resp_desc,
            'merchant_id' => $response_merchant_id,
            'invoice_no'  => $response_invoice_no,
            'amount'      => $amount,
            'currency'    => $currency,
            'tran_ref'    => isset($inquiry['tranRef'])
                ? sanitize_text_field(
                    (string) $inquiry['tranRef']
                )
                : '',
            'payment_id'  => isset($inquiry['paymentID'])
                ? sanitize_text_field(
                    (string) $inquiry['paymentID']
                )
                : '',
        );

        $this->log_info(
            '2C2P Payment Inquiry: Đã nhận và xác minh response.',
            array(
                'invoice_no' => $response_invoice_no,
                'resp_code'  => $resp_code,
                'currency'   => $currency,
                'success'    => $result['success'],
            )
        );

        return $result;
    }

    /**
     * Refund chưa triển khai trong phạm vi hiện tại.
     *
     * @param WC_Order   $order
     * @param float|null $amount
     * @return bool
     */
    public function refund_payment($order, $amount = null)
    {
        return false;
    }

    /**
     * Base64 URL-safe encode.
     *
     * @param string $data
     * @return string
     */
    private function base64url_encode($data)
    {
        return rtrim(
            strtr(base64_encode($data), '+/', '-_'),
            '='
        );
    }

    /**
     * Base64 URL-safe decode.
     *
     * @param string $data
     * @return string|false
     */
    private function base64url_decode($data)
    {
        $data = strtr($data, '-_', '+/');

        $padding = strlen($data) % 4;

        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }

        return base64_decode($data, true);
    }

    /**
     * Tạo JWT HS256 cho request gửi tới 2C2P.
     *
     * @param array $payload
     * @return string|false
     */
    private function create_jwt($payload)
    {
        if (!is_array($payload) || empty($payload)) {
            return false;
        }

        $secret_key = Hyphuc_2C2P_Config::get_secret_key();

        if ($secret_key === '') {
            return false;
        }

        $header = array(
            'alg' => 'HS256',
            'typ' => 'JWT',
        );

        $header_json = wp_json_encode($header);
        $payload_json = wp_json_encode($payload);

        if ($header_json === false || $payload_json === false) {
            return false;
        }

        $encoded_header = $this->base64url_encode($header_json);
        $encoded_payload = $this->base64url_encode($payload_json);

        $unsigned_token = $encoded_header . '.' . $encoded_payload;

        $signature = hash_hmac(
            'sha256',
            $unsigned_token,
            $secret_key,
            true
        );

        return $unsigned_token
            . '.'
            . $this->base64url_encode($signature);
    }

    /**
     * Xác minh chữ ký và decode JWT response từ 2C2P.
     *
     * Không tin payload trước khi signature PASS.
     *
     * @param string $jwt
     * @return array|false
     */
    private function verify_and_decode_jwt($jwt)
    {
        if (!is_string($jwt) || trim($jwt) === '') {
            return false;
        }

        $parts = explode('.', trim($jwt));

        if (count($parts) !== 3) {
            return false;
        }

        list(
            $encoded_header,
            $encoded_payload,
            $encoded_signature
        ) = $parts;

        $header_json = $this->base64url_decode($encoded_header);
        $payload_json = $this->base64url_decode($encoded_payload);
        $received_signature = $this->base64url_decode($encoded_signature);

        if (
            $header_json === false
            || $payload_json === false
            || $received_signature === false
        ) {
            return false;
        }

        $header = json_decode($header_json, true);

        if (
            !is_array($header)
            || !isset($header['alg'])
            || $header['alg'] !== 'HS256'
        ) {
            return false;
        }

        $secret_key = Hyphuc_2C2P_Config::get_secret_key();

        if ($secret_key === '') {
            return false;
        }

        $unsigned_token = $encoded_header . '.' . $encoded_payload;

        $expected_signature = hash_hmac(
            'sha256',
            $unsigned_token,
            $secret_key,
            true
        );

        if (!hash_equals($expected_signature, $received_signature)) {
            return false;
        }

        $payload = json_decode($payload_json, true);

        return is_array($payload) ? $payload : false;
    }


/**
 * Ghi log thông tin an toàn.
 *
 * Không truyền Secret Key hoặc JWT vào context.
 *
 * @param string $message
 * @param array  $context
 * @return void
 */
private function log_info($message, $context = array())
{
    if (function_exists('wc_get_logger')) {
        wc_get_logger()->info(
            $message,
            array_merge(
                array(
                    'source' => 'hyphuc-payment-gateway',
                ),
                is_array($context) ? $context : array()
            )
        );
    }
}

/**
 * Ghi log lỗi an toàn.
 *
 * @param string $message
 * @param array  $context
 * @return void
 */
private function log_error($message, $context = array())
{
    if (function_exists('wc_get_logger')) {
        wc_get_logger()->error(
            $message,
            array_merge(
                array(
                    'source' => 'hyphuc-payment-gateway',
                ),
                is_array($context) ? $context : array()
            )
        );
    }
}
}