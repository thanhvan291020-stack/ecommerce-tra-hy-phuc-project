<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc WooCommerce PayPal Gateway
 *
 * Cầu nối giữa:
 * - WooCommerce Checkout
 * - HyPhuc PayPal Engine
 * - PayPal REST API
 */
class Hyphuc_WC_PayPal_Gateway extends WC_Payment_Gateway
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id = 'hyphuc_paypal';

        /**
         * Logo PayPal hiển thị trên trang Checkout.
         */
        $this->icon = HYPHUC_PAYMENT_URL . 'assets/images/paypal.png';

        $this->method_title =
            'HyPhuc PayPal';

        $this->method_description =
            'Thanh toán trực tuyến qua PayPal bằng HyPhuc Payment Gateway.';

        $this->has_fields = false;

        /**
         * Chưa bật refund trong WooCommerce
         * vì engine refund chưa được triển khai.
         */
        $this->supports = array(
            'products',
        );

        /**
         * Khai báo các trường cấu hình.
         */
        $this->init_form_fields();

        /**
         * Đọc cấu hình đã lưu.
         */
        $this->init_settings();

        $this->title =
            $this->get_option(
                'title',
                'PayPal'
            );

        $this->description =
            $this->get_option(
                'description',
                'Thanh toán trực tuyến an toàn qua PayPal.'
            );

        $this->enabled =
            $this->get_option(
                'enabled',
                'no'
            );

        /**
         * WooCommerce lưu Settings khi Admin
         * nhấn "Lưu thay đổi".
         */
        add_action(
            'woocommerce_update_options_payment_gateways_' .
            $this->id,
            array(
                $this,
                'process_admin_options',
            )
        );
    }


    /**
     * Các trường cấu hình trong WooCommerce Admin.
     */
    public function init_form_fields()
    {
        $this->form_fields = array(

            'enabled' => array(
                'title' =>
                    'Bật / Tắt',

                'type' =>
                    'checkbox',

                'label' =>
                    'Bật thanh toán PayPal',

                'default' =>
                    'no',
            ),

            'title' => array(
                'title' =>
                    'Tên phương thức',

                'type' =>
                    'text',

                'description' =>
                    'Tên hiển thị cho khách hàng tại trang thanh toán.',

                'default' =>
                    'PayPal',

                'desc_tip' =>
                    true,
            ),

            'description' => array(
                'title' =>
                    'Mô tả',

                'type' =>
                    'textarea',

                'description' =>
                    'Mô tả phương thức thanh toán hiển thị cho khách hàng.',

                'default' =>
                    'Thanh toán trực tuyến an toàn qua PayPal.',

                'desc_tip' =>
                    true,
            ),

            'sandbox' => array(
                'title' =>
                    'Chế độ Sandbox',

                'type' =>
                    'checkbox',

                'label' =>
                    'Bật PayPal Sandbox để kiểm thử',

                'description' =>
                    'Sandbox sử dụng tài khoản và giao dịch thử nghiệm, không phát sinh tiền thật.',

                'default' =>
                    'yes',
            ),

            'sandbox_client_id' => array(
                'title' =>
                    'Sandbox Client ID',

                'type' =>
                    'text',

                'description' =>
                    'Client ID của ứng dụng PayPal Sandbox.',

                'default' =>
                    '',

                'desc_tip' =>
                    true,
            ),

            'sandbox_client_secret' => array(
                'title' =>
                    'Sandbox Client Secret',

                'type' =>
                    'password',

                'description' =>
                    'Client Secret của ứng dụng PayPal Sandbox. Không chia sẻ giá trị này.',

                'default' =>
                    '',

                'desc_tip' =>
                    true,
            ),

            'live_client_id' => array(
                'title' =>
                    'Live Client ID',

                'type' =>
                    'text',

                'description' =>
                    'Client ID của ứng dụng PayPal Live. Chỉ cần nhập khi triển khai thanh toán thật.',

                'default' =>
                    '',

                'desc_tip' =>
                    true,
            ),

            'live_client_secret' => array(
                'title' =>
                    'Live Client Secret',

                'type' =>
                    'password',

                'description' =>
                    'Client Secret của ứng dụng PayPal Live. Không chia sẻ giá trị này.',

                'default' =>
                    '',

                'desc_tip' =>
                    true,
            ),
            'paypal_currency' => array(
                'title' =>
                    'Tiền tệ PayPal',

                'type' =>
                    'select',

                'description' =>
                    'Tiền tệ dùng để tạo giao dịch trên PayPal. Website Trà Hỷ Phúc vẫn giữ đơn hàng bằng VND.',

                'default' =>
                    'USD',

                'desc_tip' =>
                    true,

                'options' => array(
                    'USD' => 'USD - Đô la Mỹ',
                ),
            ),

            'exchange_rate' => array(
                'title' =>
                    'Tỷ giá VND / USD',

                'type' =>
                    'number',

                'description' =>
                    'Số VND tương ứng với 1 USD. Ví dụ: 26000 nghĩa là 1 USD = 26.000 VND.',

                'default' =>
                    '26000',

                'desc_tip' =>
                    true,

                'custom_attributes' => array(
                    'min'  => '1',
                    'step' => '1',
                ),
            ),
        );
    }


    /**
     * Kiểm tra gateway có thể sử dụng hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if ('yes' !== $this->enabled) {
            return false;
        }

        if (!parent::is_available()) {
            return false;
        }

        if (!class_exists('Hyphuc_PayPal_Config')) {
            return false;
        }

        return Hyphuc_PayPal_Config::is_configured();
    }


    /**
     * WooCommerce gọi hàm này khi khách
     * chọn PayPal và đặt hàng.
     *
     * Create Order chưa được triển khai ở bước này,
     * vì vậy chưa cho phép phát sinh giao dịch.
     *
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);

        if (!$order) {
            wc_add_notice(
                'Không tìm thấy đơn hàng PayPal.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Không xử lý lại đơn đã thanh toán.
         */
        if ($order->is_paid()) {
            wc_add_notice(
                'Đơn hàng này đã được thanh toán.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Kiểm tra PayPal Engine.
         */
        if (!class_exists('Hyphuc_PayPal')) {
            wc_add_notice(
                'Hệ thống PayPal chưa sẵn sàng.',
                'error'
            );

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Checkout: Không tìm thấy PayPal Engine.',
                    array(
                        'order_id' => $order->get_id(),
                    )
                );
            }

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Khởi tạo PayPal Engine.
         */
        $paypal = new Hyphuc_PayPal();

        /**
         * Tạo PayPal Order.
         */
        $payment_result =
            $paypal->create_payment($order);

        /**
         * Create Order thất bại.
         */
        if (
            !is_array($payment_result) ||
            'success' !==
                ($payment_result['result'] ?? '') ||
            empty($payment_result['redirect'])
        ) {
            $message =
                isset($payment_result['message'])
                    ? sanitize_text_field(
                        $payment_result['message']
                    )
                    : 'Không thể khởi tạo thanh toán PayPal.';

            wc_add_notice(
                $message,
                'error'
            );

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::error(
                    'PayPal Checkout: Create Order thất bại.',
                    array(
                        'order_id' =>
                            $order->get_id(),

                        'message' =>
                            $message,
                    )
                );
            }

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Create Order thành công.
         *
         * WooCommerce sẽ redirect khách
         * tới Approval URL của PayPal.
         */
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'PayPal Checkout: Chuyển khách sang PayPal.',
                array(
                    'order_id' =>
                        $order->get_id(),

                    'paypal_order_id' =>
                        isset(
                            $payment_result['paypal_order_id']
                        )
                            ? sanitize_text_field(
                                $payment_result['paypal_order_id']
                            )
                            : '',
                )
            );
        }

        return array(
            'result' =>
                'success',

            'redirect' =>
                esc_url_raw(
                    $payment_result['redirect']
                ),
        );
    }
}