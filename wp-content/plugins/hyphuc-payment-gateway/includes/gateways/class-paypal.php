<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc PayPal Gateway
 *
 * Engine xử lý thanh toán PayPal.
 *
 * Giai đoạn hiện tại:
 * - đọc cấu hình PayPal
 * - xác thực OAuth 2.0
 * - lấy Access Token
 *
 * Các bước tiếp theo:
 * - Create Order
 * - Capture Order
 * - Webhook
 * - Refund
 */
class Hyphuc_PayPal implements Hyphuc_Payment_Gateway_Interface
{
    /**
     * Access Token tạm thời trong request hiện tại.
     *
     * Không lưu Client Secret hoặc Access Token
     * vào source code.
     *
     * @var string
     */
    private $access_token = '';

    /**
     * Thời điểm Access Token hết hạn.
     *
     * @var int
     */
    private $access_token_expires_at = 0;


    /**
     * ID nội bộ của gateway.
     *
     * @return string
     */
    public function get_id()
    {
        return Hyphuc_PayPal_Config::GATEWAY_ID;
    }


    /**
     * Tên hiển thị.
     *
     * @return string
     */
    public function get_title()
    {
        return 'PayPal';
    }


    /**
     * Mô tả gateway.
     *
     * @return string
     */
    public function get_description()
    {
        return 'Thanh toán trực tuyến an toàn qua PayPal.';
    }


    /**
     * Kiểm tra PayPal có đủ điều kiện sử dụng.
     *
     * @return bool
     */
    public function is_available()
    {
        if (!class_exists('WooCommerce')) {
            return false;
        }

        if (!class_exists('Hyphuc_PayPal_Config')) {
            return false;
        }

        return Hyphuc_PayPal_Config::is_configured();
    }


    /**
     * Lấy OAuth 2.0 Access Token từ PayPal.
     *
     * PayPal sử dụng HTTP Basic Authentication:
     *
     * username = Client ID
     * password = Client Secret
     *
     * POST /v1/oauth2/token
     * grant_type=client_credentials
     *
     * @return array
     */
    public function get_access_token()
    {
        /**
         * Nếu token hiện tại vẫn còn hiệu lực
         * thì sử dụng lại trong request.
         */
        if (
            $this->access_token !== '' &&
            $this->access_token_expires_at > time()
        ) {
            return array(
                'success'      => true,
                'access_token' => $this->access_token,
                'cached'       => true,
            );
        }

        if (!$this->is_available()) {
            return array(
                'success' => false,
                'message' =>
                    'PayPal chưa được cấu hình đầy đủ.',
            );
        }

        $client_id =
            Hyphuc_PayPal_Config::get_client_id();

        $client_secret =
            Hyphuc_PayPal_Config::get_client_secret();

        $oauth_url =
            Hyphuc_PayPal_Config::get_oauth_url();

        /**
         * Không ghi Client ID, Client Secret
         * hoặc Access Token vào log.
         */
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal OAuth: Bắt đầu yêu cầu Access Token.',
                array(
                    'environment' =>
                        Hyphuc_PayPal_Config::get_environment(),
                )
            );
        }

        $response = wp_remote_post(
            $oauth_url,
            array(
                'timeout' => 30,

                'headers' => array(
                'Authorization' =>
                    'Basic ' . base64_encode(
                        $client_id . ':' . $client_secret
                    ),

                'Accept' =>
                    'application/json',

                'Accept-Language' =>
                    'en_US',

                'Content-Type' =>
                    'application/x-www-form-urlencoded',
            ),

                'body' => array(
                    'grant_type' =>
                        'client_credentials',
                ),
            )
        );

        /**
         * WordPress HTTP API lỗi.
         */
        if (is_wp_error($response)) {

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal OAuth: HTTP request thất bại.',
                    array(
                        'error' =>
                            $response->get_error_message(),
                    )
                );
            }

            return array(
                'success' => false,
                'message' =>
                    'Không thể kết nối tới PayPal.',
            );
        }

        $status_code =
            wp_remote_retrieve_response_code($response);

        $body =
            wp_remote_retrieve_body($response);

        $data = json_decode(
            $body,
            true
        );

        if (!is_array($data)) {
            $data = array();
        }

        /**
         * PayPal OAuth thành công phải trả HTTP 200
         * và có access_token.
         */
        if (
            200 !== (int) $status_code ||
            empty($data['access_token'])
        ) {

            $error_name = isset($data['error'])
                ? sanitize_text_field($data['error'])
                : '';

            $error_description =
                isset($data['error_description'])
                    ? sanitize_text_field(
                        $data['error_description']
                    )
                    : '';

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal OAuth: Không lấy được Access Token.',
                    array(
                        'http_status' =>
                            (int) $status_code,

                        'error' =>
                            $error_name,

                        'description' =>
                            $error_description,
                    )
                );
            }

            return array(
                'success' => false,
                'message' =>
                    'PayPal từ chối xác thực OAuth.',
                'http_status' =>
                    (int) $status_code,
            );
        }

        $this->access_token =
            (string) $data['access_token'];

        $expires_in = isset($data['expires_in'])
            ? absint($data['expires_in'])
            : 0;

        /**
         * Trừ 60 giây để tránh sử dụng token
         * ngay sát thời điểm hết hạn.
         */
        if ($expires_in > 60) {
            $this->access_token_expires_at =
                time() + $expires_in - 60;
        } else {
            $this->access_token_expires_at =
                time() + $expires_in;
        }

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal OAuth: Xác thực thành công.',
                array(
                    'environment' =>
                        Hyphuc_PayPal_Config::get_environment(),

                    'http_status' =>
                        (int) $status_code,

                    'expires_in' =>
                        $expires_in,
                )
            );
        }

        return array(
            'success'      => true,
            'access_token' => $this->access_token,
            'expires_in'   => $expires_in,
            'cached'       => false,
        );
    }


    /**
     * Khởi tạo thanh toán PayPal.
     *
     * Chưa triển khai ở bước OAuth.
     *
     * @param WC_Order $order
     * @return array
     */
    public function create_payment($order)
    {
        /**
         * Kiểm tra WooCommerce Order.
         */
        if (
            !is_a($order, 'WC_Order')
        ) {
            return array(
                'result'  => 'failure',
                'message' =>
                    'WooCommerce Order không hợp lệ.',
            );
        }

        /**
         * Không tạo PayPal Order mới nếu đơn
         * WooCommerce đã được thanh toán.
         */
        if ($order->is_paid()) {
            return array(
                'result'  => 'failure',
                'message' =>
                    'Đơn hàng đã được thanh toán.',
            );
        }

        /**
         * Lấy OAuth Access Token.
         */
        $token_result =
            $this->get_access_token();

        if (
            empty($token_result['success']) ||
            empty($token_result['access_token'])
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Create Order: Không lấy được Access Token.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            return array(
                'result'  => 'failure',
                'message' =>
                    'Không thể xác thực với PayPal.',
            );
        }

        $access_token =
            (string) $token_result['access_token'];

        /**
         * PayPal Orders API v2.
         *
         * Ví dụ:
         * Sandbox:
         * https://api-m.sandbox.paypal.com/v2/checkout/orders
         *
         * Live:
         * https://api-m.paypal.com/v2/checkout/orders
         */
        $create_order_url =
        Hyphuc_PayPal_Config::get_orders_url();

        /**
         * Website Trà Hỷ Phúc lưu đơn hàng bằng VND.
         *
         * PayPal Order được tạo bằng currency cấu hình
         * trong WooCommerce, hiện tại là USD.
         *
         * Ví dụ:
         * WooCommerce Order = 260.000 VND
         * Tỷ giá            = 26.000 VND / USD
         * PayPal Amount     = 10.00 USD
         */
        $order_currency =
            strtoupper(
                $order->get_currency()
            );

        $currency =
            Hyphuc_PayPal_Config::get_paypal_currency();

        $exchange_rate =
            Hyphuc_PayPal_Config::get_exchange_rate();

        $order_total =
            (float) $order->get_total();

        /**
         * Hiện tại hệ thống Trà Hỷ Phúc sử dụng VND.
         * Chỉ thực hiện quy đổi khi đơn hàng là VND
         * và PayPal được cấu hình nhận USD.
         */
        if (
            'VND' === $order_currency &&
            'USD' === $currency
        ) {
            if ($exchange_rate <= 0) {
                return array(
                    'result'  => 'failure',
                    'message' =>
                        'Tỷ giá PayPal không hợp lệ.',
                );
            }

            $paypal_amount =
                $order_total / $exchange_rate;
        } else {
            $paypal_amount =
                $order_total;
        }

        /**
         * USD sử dụng 2 chữ số thập phân.
         */
        $amount =
            number_format(
                $paypal_amount,
                2,
                '.',
                ''
            );

        /**
         * URL PayPal đưa khách quay lại website.
         *
         * Tạm thời dùng query parameter riêng.
         * Bước Capture tiếp theo sẽ xử lý route này.
         */
        $return_url = add_query_arg(
            array(
                'hyphuc_paypal_return' => '1',
                'order_id' =>
                    $order->get_id(),
                'key' =>
                    $order->get_order_key(),
            ),
            home_url('/')
        );

        /**
         * Khi khách hủy PayPal.
         */
        $cancel_url =
            $order->get_cancel_order_url_raw();

        /**
         * Payload gửi PayPal.
         */
        $payload = array(
            'intent' =>
                'CAPTURE',

            'purchase_units' => array(
                array(
                    'reference_id' =>
                        (string) $order->get_id(),

                    'custom_id' =>
                        (string) $order->get_id(),

                    'invoice_id' =>
                        'HYPHUC-' .
                        $order->get_order_number(),

                    'description' =>
                        sprintf(
                            'Tra Hy Phuc - Order #%s',
                            $order->get_order_number()
                        ),

                    'amount' => array(
                        'currency_code' =>
                            $currency,

                        'value' =>
                            $amount,
                    ),
                ),
            ),

            'payment_source' => array(
                'paypal' => array(
                    'experience_context' => array(
                        'brand_name' =>
                            'Tra Hy Phuc',

                        'shipping_preference' =>
                            'GET_FROM_FILE',

                        'user_action' =>
                            'PAY_NOW',

                        'return_url' =>
                            $return_url,

                        'cancel_url' =>
                            $cancel_url,
                    ),
                ),
            ),
        );

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Create Order: Bắt đầu tạo PayPal Order.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'environment' =>
                        Hyphuc_PayPal_Config::get_environment(),

                    'currency' =>
                        $currency,

                    'amount' =>
                        $amount,
                )
            );
        }

        /**
         * Gọi PayPal Orders API.
         */
        $response = wp_remote_post(
            $create_order_url,
            array(
                'timeout' => 30,

                'headers' => array(
                    'Authorization' =>
                        'Bearer ' . $access_token,

                    'Content-Type' =>
                        'application/json',

                    'Accept' =>
                        'application/json',

                    'Prefer' =>
                        'return=representation',

                    /**
                     * Giúp hạn chế việc tạo giao dịch
                     * trùng nếu request được gửi lại.
                     */
                    'PayPal-Request-Id' =>
                        'hyphuc-' .
                        $order->get_id() .
                        '-' .
                        wp_generate_uuid4(),
                ),

                'body' =>
                    wp_json_encode($payload),
            )
        );

        /**
         * Lỗi tầng WordPress HTTP API.
         */
        if (is_wp_error($response)) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Create Order: HTTP request thất bại.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'error' =>
                            $response->get_error_message(),
                    )
                );
            }

            return array(
                'result'  => 'failure',
                'message' =>
                    'Không thể kết nối tới PayPal.',
            );
        }

        $status_code =
            wp_remote_retrieve_response_code(
                $response
            );

        $response_body =
            wp_remote_retrieve_body(
                $response
            );

        $data = json_decode(
            $response_body,
            true
        );

        if (!is_array($data)) {
            $data = array();
        }

        /**
         * DEBUG tạm thời:
         * Kiểm tra cấu trúc response Create Order.
         *
         * Không log Access Token hoặc credentials.
         */
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Create Order DEBUG: Response.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'http_status' =>
                        (int) $status_code,

                    'has_id' =>
                        !empty($data['id']),

                    'paypal_order_id' =>
                        !empty($data['id'])
                            ? sanitize_text_field($data['id'])
                            : '',

                    'status' =>
                        isset($data['status'])
                            ? sanitize_text_field($data['status'])
                            : '',

                    'links_count' =>
                        isset($data['links']) &&
                        is_array($data['links'])
                            ? count($data['links'])
                            : 0,

                    'response_keys' =>
                        array_keys($data),
                )
            );
        }

        /**
         * Create Order thành công khi PayPal trả
         * HTTP 200 hoặc 201 và có PayPal Order ID.
         *
         * Với flow payment_source.paypal hiện tại,
         * PayPal Sandbox có thể trả HTTP 200 cùng
         * trạng thái PAYER_ACTION_REQUIRED.
         */
        if (
            !in_array(
                (int) $status_code,
                array(200, 201),
                true
            ) ||
            empty($data['id'])
        ) {
            $paypal_error = isset($data['name'])
                ? sanitize_text_field(
                    $data['name']
                )
                : '';

            $paypal_message = isset($data['message'])
                ? sanitize_text_field(
                    $data['message']
                )
                : '';

            $debug_id = isset($data['debug_id'])
                ? sanitize_text_field(
                    $data['debug_id']
                )
                : '';

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Create Order: PayPal từ chối tạo Order.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'http_status' =>
                            (int) $status_code,

                        'error' =>
                            $paypal_error,

                        'message' =>
                            $paypal_message,

                        'debug_id' =>
                            $debug_id,
                    )
                );
            }

            return array(
                'result'      => 'failure',
                'message'     =>
                    'PayPal không thể tạo giao dịch.',
                'http_status' =>
                    (int) $status_code,
            );
        }

        $paypal_order_id =
            sanitize_text_field(
                $data['id']
            );

        /**
         * Tìm approval URL PayPal trả về.
         */
        $approve_url = '';

        if (
            isset($data['links']) &&
            is_array($data['links'])
        ) {
            foreach ($data['links'] as $link) {
                if (
                    isset(
                        $link['rel'],
                        $link['href']
                    ) &&
                    'payer-action' ===
                        $link['rel']
                ) {
                    $approve_url =
                        esc_url_raw(
                            $link['href']
                        );

                    break;
                }

                /**
                 * Tương thích response sử dụng rel=approve.
                 */
                if (
                    '' === $approve_url &&
                    isset(
                        $link['rel'],
                        $link['href']
                    ) &&
                    'approve' ===
                        $link['rel']
                ) {
                    $approve_url =
                        esc_url_raw(
                            $link['href']
                        );
                }
            }
        }

        if ('' === $approve_url) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Create Order: Không tìm thấy Approval URL.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'paypal_order_id' =>
                            $paypal_order_id,
                    )
                );
            }

            return array(
                'result'  => 'failure',
                'message' =>
                    'PayPal đã tạo giao dịch nhưng không trả URL thanh toán.',
            );
        }

        /**
         * Lưu snapshot giao dịch PayPal vào WooCommerce Order.
         *
         * Các giá trị này là dữ liệu tại đúng thời điểm
         * PayPal Order được tạo.
         *
         * Capture sẽ đối chiếu response của PayPal với
         * snapshot này thay vì tính lại theo cấu hình mới.
         */
        $order->update_meta_data(
            '_hyphuc_paypal_order_id',
            $paypal_order_id
        );

        $order->update_meta_data(
            '_hyphuc_paypal_environment',
            Hyphuc_PayPal_Config::get_environment()
        );

        $order->update_meta_data(
            '_hyphuc_paypal_source_currency',
            $order_currency
        );

        $order->update_meta_data(
            '_hyphuc_paypal_source_amount',
            (string) $order->get_total()
        );

        $order->update_meta_data(
            '_hyphuc_paypal_currency',
            $currency
        );

        $order->update_meta_data(
            '_hyphuc_paypal_amount',
            $amount
        );

        $order->update_meta_data(
            '_hyphuc_paypal_exchange_rate',
            (string) $exchange_rate
        );

        $order->save();

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Create Order: Tạo Order thành công.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'paypal_order_id' =>
                        $paypal_order_id,

                    'http_status' =>
                        (int) $status_code,

                    'approval_url_found' =>
                        true,
                )
            );
        }

        return array(
            'result' =>
                'success',

            'paypal_order_id' =>
                $paypal_order_id,

            'redirect' =>
                $approve_url,
        );
    }

    /**
     * Capture PayPal Order sau khi khách đã approve.
     *
     * Chỉ đánh dấu WooCommerce Order đã thanh toán khi:
     * - WooCommerce Order hợp lệ
     * - đúng payment method HyPhuc PayPal
     * - PayPal Order ID khớp dữ liệu đã lưu
     * - PayPal trả Order status COMPLETED
     * - tìm được Capture status COMPLETED
     * - currency khớp snapshot
     * - amount khớp snapshot
     *
     * @param WC_Order $order
     * @param string   $paypal_order_id
     * @return array
     */
    public function capture_payment($order, $paypal_order_id)
    {
        if (!is_a($order, 'WC_Order')) {
            return array(
                'success' => false,
                'paid'    => false,
                'message' => 'WooCommerce Order không hợp lệ.',
            );
        }

        /**
         * Idempotency phía WooCommerce.
         *
         * Nếu đơn đã paid thì không gọi Capture lần hai.
         */
        if ($order->is_paid()) {
            return array(
                'success'    => true,
                'paid'       => true,
                'order_id'   => $order->get_id(),
                'idempotent' => true,
                'message'    => 'Đơn hàng đã được thanh toán.',
            );
        }

        /**
         * Capture chỉ dành cho HyPhuc PayPal.
         */
        if (
            'hyphuc_paypal' !==
            $order->get_payment_method()
        ) {
            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' => 'Phương thức thanh toán không hợp lệ.',
            );
        }

        $paypal_order_id = sanitize_text_field(
            (string) $paypal_order_id
        );

        if ('' === $paypal_order_id) {
            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' => 'Thiếu PayPal Order ID.',
            );
        }

        /**
         * PayPal Order ID đã lưu khi Create Order.
         */
        $stored_paypal_order_id = sanitize_text_field(
            (string) $order->get_meta(
                '_hyphuc_paypal_order_id',
                true
            )
        );

        if (
            '' === $stored_paypal_order_id ||
            !hash_equals(
                $stored_paypal_order_id,
                $paypal_order_id
            )
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: PayPal Order ID không khớp.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' => 'PayPal Order ID không hợp lệ.',
            );
        }

        /**
         * Snapshot đã lưu tại thời điểm Create Order.
         */
        $expected_currency = strtoupper(
            sanitize_text_field(
                (string) $order->get_meta(
                    '_hyphuc_paypal_currency',
                    true
                )
            )
        );

        $expected_amount = (string) $order->get_meta(
            '_hyphuc_paypal_amount',
            true
        );

        /**
         * Snapshot là bắt buộc.
         *
         * Không tính lại bằng tỷ giá hiện tại vì cấu hình
         * có thể đã thay đổi sau lúc Create Order.
         */
        if (
            '' === $expected_currency ||
            '' === $expected_amount ||
            !is_numeric($expected_amount)
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Thiếu snapshot giao dịch.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Thiếu dữ liệu đối chiếu giao dịch PayPal.',
            );
        }

        /**
         * Chuẩn hóa amount về đơn vị nhỏ nhất.
         *
         * USD:
         * 10.00 -> 1000 cents
         *
         * Tránh so sánh trực tiếp bằng float.
         */
        $expected_minor = (int) round(
            ((float) $expected_amount) * 100
        );

        /**
         * Lấy OAuth Access Token.
         */
        $token_result = $this->get_access_token();

        if (
            empty($token_result['success']) ||
            empty($token_result['access_token'])
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Không lấy được Access Token.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Không thể xác thực với PayPal.',
            );
        }

        $access_token =
            (string) $token_result['access_token'];

        /**
         * POST
         * /v2/checkout/orders/{PAYPAL_ORDER_ID}/capture
         */
        $capture_url =
            trailingslashit(
                Hyphuc_PayPal_Config::get_orders_url()
            ) .
            rawurlencode($paypal_order_id) .
            '/capture';

        /**
         * Request ID cố định theo PayPal Order.
         *
         * Nếu cùng request phải retry thì PayPal có thể
         * nhận diện request thay vì tạo capture mới.
         */
        $request_id =
            'hyphuc-capture-' . $paypal_order_id;

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Capture: Bắt đầu Capture Order.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'paypal_order_id' =>
                        $paypal_order_id,

                    'expected_currency' =>
                        $expected_currency,

                    'expected_amount' =>
                        number_format(
                            $expected_minor / 100,
                            2,
                            '.',
                            ''
                        ),

                    'environment' =>
                        Hyphuc_PayPal_Config::get_environment(),
                )
            );
        }

        $response = wp_remote_post(
            $capture_url,
            array(
                'timeout' => 30,

                'headers' => array(
                    'Authorization' =>
                        'Bearer ' . $access_token,

                    'Content-Type' =>
                        'application/json',

                    'Accept' =>
                        'application/json',

                    'Prefer' =>
                        'return=representation',

                    'PayPal-Request-Id' =>
                        $request_id,
                ),

                /**
                 * Capture không cần payload nghiệp vụ
                 * trong flow hiện tại.
                 */
                'body' => '{}',
            )
        );

        if (is_wp_error($response)) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: HTTP request thất bại.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'error' =>
                            $response->get_error_message(),
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Không thể kết nối tới PayPal để xác nhận thanh toán.',
            );
        }

        $status_code =
            wp_remote_retrieve_response_code(
                $response
            );

        $response_body =
            wp_remote_retrieve_body(
                $response
            );

        $data = json_decode(
            $response_body,
            true
        );

        if (!is_array($data)) {
            $data = array();
        }

        /**
         * HTTP phải thành công và PayPal Order
         * phải ở trạng thái COMPLETED.
         */
        $paypal_status = isset($data['status'])
            ? strtoupper(
                sanitize_text_field(
                    $data['status']
                )
            )
            : '';

        if (
            !in_array(
                (int) $status_code,
                array(200, 201),
                true
            ) ||
            'COMPLETED' !== $paypal_status
        ) {
            $error_name = isset($data['name'])
                ? sanitize_text_field($data['name'])
                : '';

            $error_message = isset($data['message'])
                ? sanitize_text_field($data['message'])
                : '';

            $debug_id = isset($data['debug_id'])
                ? sanitize_text_field($data['debug_id'])
                : '';

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: PayPal chưa xác nhận COMPLETED.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'http_status' =>
                            (int) $status_code,

                        'paypal_status' =>
                            $paypal_status,

                        'error' =>
                            $error_name,

                        'message' =>
                            $error_message,

                        'debug_id' =>
                            $debug_id,
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'PayPal chưa xác nhận giao dịch hoàn tất.',
            );
        }

        /**
         * Tìm Capture COMPLETED trong:
         *
         * purchase_units[]
         * -> payments
         * -> captures[]
         */
        $completed_capture = null;

        if (
            isset($data['purchase_units']) &&
            is_array($data['purchase_units'])
        ) {
            foreach ($data['purchase_units'] as $purchase_unit) {

                if (
                    !isset(
                        $purchase_unit['payments']['captures']
                    ) ||
                    !is_array(
                        $purchase_unit['payments']['captures']
                    )
                ) {
                    continue;
                }

                foreach (
                    $purchase_unit['payments']['captures']
                    as $capture
                ) {
                    $capture_status =
                        isset($capture['status'])
                            ? strtoupper(
                                sanitize_text_field(
                                    $capture['status']
                                )
                            )
                            : '';

                    if ('COMPLETED' === $capture_status) {
                        $completed_capture = $capture;
                        break 2;
                    }
                }
            }
        }

        if (!is_array($completed_capture)) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Không tìm thấy Capture COMPLETED.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'paypal_order_id' =>
                            $paypal_order_id,
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Không tìm thấy giao dịch PayPal đã hoàn tất.',
            );
        }

        $capture_id =
            isset($completed_capture['id'])
                ? sanitize_text_field(
                    $completed_capture['id']
                )
                : '';

        $captured_currency =
            isset(
                $completed_capture['amount']['currency_code']
            )
                ? strtoupper(
                    sanitize_text_field(
                        $completed_capture['amount']['currency_code']
                    )
                )
                : '';

        $captured_amount =
            isset(
                $completed_capture['amount']['value']
            )
                ? sanitize_text_field(
                    $completed_capture['amount']['value']
                )
                : '';

        if (
            '' === $capture_id ||
            '' === $captured_currency ||
            '' === $captured_amount ||
            !is_numeric($captured_amount)
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Response thiếu dữ liệu Capture.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Dữ liệu Capture PayPal không đầy đủ.',
            );
        }

        $captured_minor = (int) round(
            ((float) $captured_amount) * 100
        );

        /**
         * Đối chiếu currency.
         */
        if (
            !hash_equals(
                $expected_currency,
                $captured_currency
            )
        ) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Currency không khớp.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'expected_currency' =>
                            $expected_currency,

                        'captured_currency' =>
                            $captured_currency,
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Loại tiền PayPal không khớp đơn hàng.',
            );
        }

        /**
         * Đối chiếu amount bằng minor unit.
         */
        if ($expected_minor !== $captured_minor) {
            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Capture: Amount không khớp.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'expected_amount' =>
                            number_format(
                                $expected_minor / 100,
                                2,
                                '.',
                                ''
                            ),

                        'captured_amount' =>
                            number_format(
                                $captured_minor / 100,
                                2,
                                '.',
                                ''
                            ),

                        'currency' =>
                            $expected_currency,
                    )
                );
            }

            return array(
                'success' => false,
                'paid'    => false,
                'order_id' => $order->get_id(),
                'message' =>
                    'Số tiền PayPal không khớp đơn hàng.',
            );
        }

        /**
         * Mọi kiểm tra đã PASS.
         *
         * Lưu dữ liệu Capture trước khi gọi
         * payment_complete().
         */
        $order->update_meta_data(
            '_hyphuc_paypal_capture_id',
            $capture_id
        );

        $order->update_meta_data(
            '_hyphuc_paypal_status',
            $paypal_status
        );

        $order->update_meta_data(
            '_hyphuc_paypal_captured_currency',
            $captured_currency
        );

        $order->update_meta_data(
            '_hyphuc_paypal_captured_amount',
            number_format(
                $captured_minor / 100,
                2,
                '.',
                ''
            )
        );

        $order->save();

        /**
         * Đây là thời điểm duy nhất trong flow này
         * WooCommerce được đánh dấu đã thanh toán.
         */
        $order->payment_complete($capture_id);

        $order->add_order_note(
            sprintf(
                'PayPal thanh toán thành công. Capture ID: %s. Số tiền: %s %s.',
                $capture_id,
                number_format(
                    $captured_minor / 100,
                    2,
                    '.',
                    ''
                ),
                $captured_currency
            )
        );

        $order->save();

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Capture: Thanh toán hoàn tất.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'paypal_order_id' =>
                        $paypal_order_id,

                    'capture_id' =>
                        $capture_id,

                    'currency' =>
                        $captured_currency,

                    'amount' =>
                        number_format(
                            $captured_minor / 100,
                            2,
                            '.',
                            ''
                        ),
                )
            );
        }

        return array(
            'success'         => true,
            'paid'            => true,
            'order_id'        => $order->get_id(),
            'paypal_order_id' => $paypal_order_id,
            'capture_id'      => $capture_id,
            'currency'        => $captured_currency,
            'amount'          => number_format(
                $captured_minor / 100,
                2,
                '.',
                ''
            ),
            'message' =>
                'PayPal thanh toán thành công.',
        );
    }


    /**
     * Callback PayPal.
     *
     * Sẽ triển khai sau khi Create/Capture
     * hoạt động ổn định.
     *
     * @return bool
     */
    public function handle_callback()
    {
        return false;
    }


    /**
     * Kiểm tra trạng thái giao dịch.
     *
     * @param string $transaction_id
     * @return bool
     */
    public function check_payment_status($transaction_id)
    {
        return false;
    }


    /**
     * Hoàn tiền PayPal.
     *
     * Sẽ triển khai ở giai đoạn sau.
     *
     * @param WC_Order $order
     * @param float|null $amount
     * @return bool
     */
    public function refund_payment($order, $amount = null)
    {
        return false;
    }
}