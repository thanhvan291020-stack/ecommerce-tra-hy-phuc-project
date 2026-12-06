<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc WooCommerce SePay Gateway
 *
 * Bridge giữa WooCommerce và Hyphuc_SePay engine.
 */
class Hyphuc_WC_SePay_Gateway extends WC_Payment_Gateway
{
    /**
     * Engine SePay.
     *
     * @var Hyphuc_SePay|null
     */
    private $engine = null;


    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->id = 'hyphuc_sepay';

        /**
         * Logo SePay hiển thị trên trang Checkout.
         */
        $this->icon = HYPHUC_PAYMENT_URL . 'assets/images/sepay.png';

        $this->method_title = 'HyPhuc SePay';

        $this->method_description =
            'Thanh toán chuyển khoản ngân hàng bằng VietQR '
            . 'và xác nhận tự động qua SePay.';

        $this->has_fields = false;

        $this->supports = array(
            'products',
        );

        /**
         * Khai báo các trường cấu hình.
         */
        $this->init_form_fields();

        /**
         * Đọc cấu hình đã lưu trong WooCommerce.
         */
        $this->init_settings();

        $this->title = $this->get_option(
            'title',
            'SePay - Chuyển khoản VietQR'
        );

        $this->description = $this->get_option(
            'description',
            'Quét mã VietQR để thanh toán đơn hàng.'
        );

        $this->enabled = $this->get_option(
            'enabled',
            'no'
        );

        /**
         * WooCommerce lưu settings của gateway
         * thông qua action này.
         */
        add_action(
            'woocommerce_update_options_payment_gateways_' . $this->id,
            array($this, 'process_admin_options')
        );

        /**
         * Khởi tạo SePay engine từ settings.
         */
        $this->engine = new Hyphuc_SePay(
            array(
                'bank_code'      => $this->get_option(
                    'bank_code',
                    ''
                ),
                'account_number' => $this->get_option(
                    'account_number',
                    ''
                ),
                'account_name'   => $this->get_option(
                    'account_name',
                    ''
                ),
                'qr_template'    => $this->get_option(
                    'qr_template',
                    'compact'
                ),
            )
        );
    }


    /**
     * Các trường cấu hình trong WooCommerce.
     */
    public function init_form_fields()
    {
        $this->form_fields = array(

            'enabled' => array(
                'title'   => 'Bật / Tắt',
                'type'    => 'checkbox',
                'label'   => 'Bật thanh toán SePay',
                'default' => 'no',
            ),

            'title' => array(
                'title'       => 'Tên phương thức',
                'type'        => 'text',
                'description' =>
                    'Tên phương thức thanh toán hiển thị cho khách hàng.',
                'default'     => 'SePay - Chuyển khoản VietQR',
                'desc_tip'    => true,
            ),

            'description' => array(
                'title'       => 'Mô tả',
                'type'        => 'textarea',
                'description' =>
                    'Nội dung hiển thị bên dưới phương thức thanh toán.',
                'default'     =>
                    'Quét mã VietQR để thanh toán đơn hàng.',
                'desc_tip'    => true,
            ),

            'bank_code' => array(
                'title'       => 'Mã ngân hàng',
                'type'        => 'text',
                'description' =>
                    'Mã ngân hàng dùng để tạo VietQR. '
                    . 'Ví dụ: ACB.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'account_number' => array(
                'title'       => 'Số tài khoản',
                'type'        => 'text',
                'description' =>
                    'Số tài khoản ngân hàng nhận thanh toán.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'account_name' => array(
                'title'       => 'Tên chủ tài khoản',
                'type'        => 'text',
                'description' =>
                    'Tên chủ tài khoản dùng để hiển thị cho khách hàng.',
                'default'     => '',
                'desc_tip'    => true,
            ),

            'qr_template' => array(
                'title'       => 'Kiểu hiển thị VietQR',
                'type'        => 'select',
                'description' =>
                    'Kiểu QR sử dụng trên trang thanh toán.',
                'default'     => 'compact',
                'desc_tip'    => true,
                'options'     => array(
                    'compact' => 'Thu gọn',
                    'qronly'  => 'Chỉ QR',
                ),
            ),

            'webhook_secret' => array(
                'title'       => 'Webhook Secret',
                'type'        => 'password',
                'description' =>
                    'Secret Key HMAC-SHA256 của webhook SePay. '
                    . 'Không chia sẻ khóa này.',
                'default'     => '',
                'desc_tip'    => true,
            ),
        );
    }


    /**
     * Kiểm tra gateway có thể xuất hiện
     * tại WooCommerce Checkout hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if ('yes' !== $this->enabled) {
            return false;
        }

        if (!$this->engine instanceof Hyphuc_SePay) {
            return false;
        }

        if (!$this->engine->is_available()) {
            return false;
        }

        return parent::is_available();
    }


    /**
     * Xử lý khi khách nhấn "Đặt hàng".
     *
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id)
{
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay process_payment: Bắt đầu.',
            array(
                'order_id' => absint($order_id),
            )
        );
    }

    $order = wc_get_order($order_id);

    if (!$order) {

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'SePay process_payment: Không tìm thấy order.',
                array(
                    'order_id' => absint($order_id),
                )
            );
        }

        wc_add_notice(
            'Không tìm thấy đơn hàng.',
            'error'
        );

        return array(
            'result' => 'failure',
        );
    }

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay process_payment: Đã load order.',
            array(
                'order_id'       => $order->get_id(),
                'status'         => $order->get_status(),
                'payment_method' => $order->get_payment_method(),
                'total'          => $order->get_total(),
            )
        );
    }

    /**
     * Nếu đơn đã thanh toán,
     * không tạo thanh toán SePay mới.
     */
    if ($order->is_paid()) {

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'SePay process_payment: Order đã thanh toán.',
                array(
                    'order_id' => $order->get_id(),
                )
            );
        }

        return array(
            'result'   => 'success',
            'redirect' =>
                $order->get_checkout_order_received_url(),
        );
    }

    if (!$this->engine instanceof Hyphuc_SePay) {

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'SePay process_payment: Engine không hợp lệ.',
                array(
                    'order_id' => $order->get_id(),
                )
            );
        }

        wc_add_notice(
            'Không thể khởi tạo SePay.',
            'error'
        );

        return array(
            'result' => 'failure',
        );
    }

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay process_payment: Chuẩn bị gọi create_payment().',
            array(
                'order_id'         => $order->get_id(),
                'engine_available' => $this->engine->is_available(),
            )
        );
    }

    $payment = $this->engine->create_payment(
        $order
    );

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay process_payment: create_payment() đã trả kết quả.',
            array(
                'order_id' => $order->get_id(),
                'result'   => isset($payment['result'])
                    ? $payment['result']
                    : '',
                'message'  => isset($payment['message'])
                    ? $payment['message']
                    : '',
                'has_qr'   => !empty($payment['qr_url']),
            )
        );
    }

    if (
        empty($payment['result']) ||
        'success' !== $payment['result']
    ) {
        $message = !empty($payment['message'])
            ? $payment['message']
            : 'Không thể khởi tạo thanh toán SePay.';

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'SePay process_payment: Khởi tạo thanh toán thất bại.',
                array(
                    'order_id' => $order->get_id(),
                    'message'  => $message,
                )
            );
        }

        wc_add_notice(
            $message,
            'error'
        );

        return array(
            'result' => 'failure',
        );
    }

    /**
     * Lưu dữ liệu phục vụ trang VietQR.
     */
    if (!empty($payment['qr_url'])) {
        $order->update_meta_data(
            '_hyphuc_sepay_qr_url',
            esc_url_raw($payment['qr_url'])
        );
    }

    if (!empty($payment['amount'])) {
        $order->update_meta_data(
            '_hyphuc_sepay_amount',
            absint($payment['amount'])
        );
    }

    if (!empty($payment['description'])) {
        $order->update_meta_data(
            '_hyphuc_sepay_description',
            sanitize_text_field(
                $payment['description']
            )
        );
    }

    $order->save();

    $redirect_url =
        $order->get_checkout_order_received_url();

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay process_payment: Thành công, chuẩn bị redirect.',
            array(
                'order_id'     => $order->get_id(),
                'payment_code' => isset($payment['payment_code'])
                    ? $payment['payment_code']
                    : '',
                'redirect'     => $redirect_url,
            )
        );
    }

    return array(
        'result'   => 'success',
        'redirect' => $redirect_url,
    );
}
}