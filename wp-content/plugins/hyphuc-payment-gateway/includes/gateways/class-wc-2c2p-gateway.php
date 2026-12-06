<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc WooCommerce 2C2P Gateway
 */
class Hyphuc_WC_2C2P_Gateway extends WC_Payment_Gateway
{
    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id = Hyphuc_2C2P_Config::GATEWAY_ID;

        /**
         * Logo 2C2P hiển thị trên trang Checkout.
         */
        $this->icon = HYPHUC_PAYMENT_URL . 'assets/images/2c2p.png';

        $this->method_title = 'HyPhuc 2C2P';

        $this->method_description =
            'Thanh toán thẻ quốc tế qua 2C2P. '
            . 'Hỗ trợ Sandbox để kiểm thử giao dịch.';

        $this->has_fields = false;

        $this->supports = array(
            'products',
        );

        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option(
            'title',
            'Thanh toán qua 2C2P'
        );

        $this->description = $this->get_option(
            'description',
            'Thanh toán an toàn bằng thẻ quốc tế qua 2C2P.'
        );

        $this->enabled = $this->get_option(
            'enabled',
            'no'
        );

        add_action(
            'woocommerce_update_options_payment_gateways_' . $this->id,
            array($this, 'process_admin_options')
        );
    }

    /**
     * Các trường cấu hình trong WooCommerce.
     *
     * @return void
     */
    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => 'Bật / Tắt',
                'type'    => 'checkbox',
                'label'   => 'Bật thanh toán qua 2C2P',
                'default' => 'no',
            ),

            'title' => array(
                'title'       => 'Tiêu đề',
                'type'        => 'text',
                'description' =>
                    'Tên phương thức hiển thị tại trang thanh toán.',
                'default'     => 'Thanh toán qua 2C2P',
                'desc_tip'    => true,
            ),

            'description' => array(
                'title'       => 'Mô tả',
                'type'        => 'textarea',
                'description' =>
                    'Mô tả hiển thị cho khách hàng tại Checkout.',
                'default'     =>
                    'Thanh toán an toàn bằng thẻ quốc tế qua 2C2P.',
            ),

            'sandbox' => array(
                'title'   => 'Sandbox Mode',
                'type'    => 'checkbox',
                'label'   => 'Sử dụng môi trường Sandbox của 2C2P',
                'default' => 'yes',
            ),

            'sandbox_merchant_id' => array(
                'title'       => 'Sandbox Merchant ID',
                'type'        => 'text',
                'description' =>
                    'Merchant ID dùng cho môi trường 2C2P Sandbox.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'sandbox_secret_key' => array(
                'title'       => 'Sandbox Secret Key',
                'type'        => 'password',
                'description' =>
                    'Secret Key dùng để ký và xác minh JWT trong Sandbox.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'live_merchant_id' => array(
                'title'       => 'Live Merchant ID',
                'type'        => 'text',
                'description' =>
                    'Merchant ID Production. Để trống khi đang Sandbox.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'live_secret_key' => array(
                'title'       => 'Live Secret Key',
                'type'        => 'password',
                'description' =>
                    'Secret Key Production. Để trống khi đang Sandbox.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'currency' => array(
                'title'       => '2C2P Currency',
                'type'        => 'select',
                'description' =>
                    'Merchant Vietnam của dự án hiện sử dụng VND.',
                'default'     => 'VND',
                'options'     => array(
                    'VND' => 'VND - Vietnamese Dong',
                ),
                'desc_tip'    => true,
            ),

            'locale' => array(
                'title'       => 'Hosted Payment Page Language',
                'type'        => 'select',
                'description' =>
                    'Ngôn ngữ ưu tiên cho trang thanh toán 2C2P.',
                'default'     => 'en',
                'options'     => array(
                    'en' => 'English',
                    'vi' => 'Tiếng Việt',
                ),
                'desc_tip'    => true,
            ),
        );
    }

    /**
     * Kiểm tra gateway có thể sử dụng tại Checkout hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if ($this->enabled !== 'yes') {
            return false;
        }

        if (!parent::is_available()) {
            return false;
        }

        if (!Hyphuc_2C2P_Config::is_configured()) {
            return false;
        }

        $store_currency = strtoupper(
            (string) get_woocommerce_currency()
        );

        $gateway_currency = Hyphuc_2C2P_Config::get_currency();

        if ($store_currency !== $gateway_currency) {
            return false;
        }

        return true;
    }

    /**
     * WooCommerce gọi method này khi khách chọn 2C2P
     * và bấm đặt hàng.
     *
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);

        if (!($order instanceof WC_Order)) {
            wc_add_notice(
                'Không tìm thấy đơn hàng để thanh toán.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        $engine = new Hyphuc_2C2P();

        $result = $engine->create_payment($order);

        if (
            !is_array($result)
            || ($result['result'] ?? '') !== 'success'
            || empty($result['redirect'])
        ) {
            wc_add_notice(
                'Không thể khởi tạo thanh toán 2C2P. '
                . 'Vui lòng thử lại.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        return array(
            'result'   => 'success',
            'redirect' => esc_url_raw($result['redirect']),
        );
    }
}