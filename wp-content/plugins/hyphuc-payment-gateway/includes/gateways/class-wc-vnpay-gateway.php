<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc WooCommerce VNPay Gateway
 *
 * Lớp cầu nối giữa WooCommerce Checkout
 * và VNPay Engine của HyPhuc Payment Gateway.
 */
class Hyphuc_WC_VNPay_Gateway extends WC_Payment_Gateway
{
    /**
     * Khởi tạo WooCommerce VNPay Gateway.
     */
    public function __construct()
    {
        $this->id = 'hyphuc_vnpay';

        /**
         * Logo VNPay hiển thị trên trang Checkout.
         */
        $this->icon = HYPHUC_PAYMENT_URL . 'assets/images/vnpay.png';

        $this->method_title = 'HyPhuc VNPay';

        $this->method_description =
            'Thanh toán trực tuyến qua VNPay.';

        $this->has_fields = false;

        /**
         * Cấu hình gateway trong WooCommerce.
         */
        $this->init_form_fields();
        $this->init_settings();

        /**
         * Đọc cấu hình đã lưu.
         */
        $this->enabled = $this->get_option(
            'enabled',
            'yes'
        );

        $this->title = $this->get_option(
            'title',
            'Thanh toán qua VNPay'
        );

        $this->description = $this->get_option(
            'description',
            'Thanh toán trực tuyến an toàn qua VNPay.'
        );

        /**
         * Lưu cấu hình khi Admin bấm Save changes.
         */
        add_action(
            'woocommerce_update_options_payment_gateways_' . $this->id,
            array(
                $this,
                'process_admin_options',
            )
        );
    }

    /**
     * Các trường cấu hình hiển thị trong WooCommerce.
     */
    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => 'Bật/Tắt',
                'type'    => 'checkbox',
                'label'   => 'Bật thanh toán VNPay',
                'default' => 'yes',
            ),

            'title' => array(
                'title'       => 'Tên phương thức',
                'type'        => 'text',
                'description' =>
                    'Tên khách hàng nhìn thấy tại trang thanh toán.',
                'default'     => 'Thanh toán qua VNPay',
                'desc_tip'    => true,
            ),

            'description' => array(
                'title'       => 'Mô tả',
                'type'        => 'textarea',
                'description' =>
                    'Mô tả hiển thị bên dưới phương thức VNPay.',
                'default'     =>
                    'Thanh toán trực tuyến an toàn qua VNPay.',
            ),
        );
    }

    /**
     * Kiểm tra gateway có khả dụng hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if ('yes' !== $this->enabled) {
            return false;
        }

        if (!class_exists('Hyphuc_Payment_Manager')) {
            return false;
        }

        $gateway =
            Hyphuc_Payment_Manager::get_gateway('vnpay');

        if (!$gateway) {
            return false;
        }

        return $gateway->is_available();
    }

    /**
     * WooCommerce gọi hàm này khi khách
     * đặt hàng bằng VNPay.
     *
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);

        if (!$order) {
            wc_add_notice(
                'Không tìm thấy đơn hàng.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Lấy VNPay Engine từ Payment Manager.
         */
        $gateway =
            Hyphuc_Payment_Manager::get_gateway('vnpay');

        if (!$gateway) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce VNPay: Không tìm thấy VNPay Gateway.',
                array(
                    'order_id' => $order_id,
                )
            );

            wc_add_notice(
                'VNPay hiện chưa sẵn sàng.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Gọi VNPay Engine tạo Payment URL.
         */
        $payment = $gateway->create_payment($order);

        if (
            empty($payment['success']) ||
            empty($payment['payment_url'])
        ) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce VNPay: Không tạo được Payment URL.',
                array(
                    'order_id' => $order_id,
                )
            );

            wc_add_notice(
                isset($payment['message'])
                    ? $payment['message']
                    : 'Không thể khởi tạo thanh toán VNPay.',
                'error'
            );

            return array(
                'result' => 'failure',
            );
        }

        /**
         * Lưu mã giao dịch HyPhuc vào Order Meta.
         */
        if (!empty($payment['transaction_id'])) {
            $order->update_meta_data(
                '_hyphuc_vnpay_txn_ref',
                sanitize_text_field(
                    $payment['transaction_id']
                )
            );

            $order->save();
        }

        Hyphuc_Payment_Logger::info(
            'WooCommerce VNPay: Chuyển khách hàng sang VNPay.',
            array(
                'order_id' => $order_id,
                'txn_ref'  => isset($payment['transaction_id'])
                    ? $payment['transaction_id']
                    : '',
            )
        );

        /**
         * WooCommerce sẽ redirect khách hàng
         * sang VNPay Sandbox.
         */
        return array(
            'result'   => 'success',
            'redirect' => esc_url_raw(
                $payment['payment_url']
            ),
        );
    }
}