<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc SePay Gateway
 *
 * Engine xử lý thanh toán SePay.
 *
 * Luồng chính:
 * WooCommerce Order
 *      -> tạo mã thanh toán HPxxxxxx
 *      -> tạo VietQR URL
 *      -> khách chuyển khoản
 *      -> SePay gửi webhook
 *      -> webhook xác minh và hoàn tất đơn hàng
 */
class Hyphuc_SePay implements Hyphuc_Payment_Gateway_Interface
{
    /**
     * Mã ngân hàng.
     *
     * @var string
     */
    private $bank_code = '';

    /**
     * Số tài khoản nhận tiền.
     *
     * @var string
     */
    private $account_number = '';

    /**
     * Tên chủ tài khoản.
     *
     * @var string
     */
    private $account_name = '';

    /**
     * Kiểu hiển thị VietQR.
     *
     * @var string
     */
    private $qr_template = 'compact';


    /**
     * Constructor.
     *
     * Các giá trị này sau này sẽ được truyền từ
     * WooCommerce Gateway Settings.
     *
     * @param array $settings
     */
    public function __construct($settings = array())
    {
        if (!is_array($settings)) {
            $settings = array();
        }

        if (!empty($settings['bank_code'])) {
            $this->bank_code = sanitize_text_field(
                $settings['bank_code']
            );
        }

        if (!empty($settings['account_number'])) {
            $this->account_number = preg_replace(
                '/[^0-9]/',
                '',
                (string) $settings['account_number']
            );
        }

        if (!empty($settings['account_name'])) {
            $this->account_name = sanitize_text_field(
                $settings['account_name']
            );
        }

        if (!empty($settings['qr_template'])) {
            $template = sanitize_key(
                $settings['qr_template']
            );

            if (
                in_array(
                    $template,
                    array('compact', 'qronly'),
                    true
                )
            ) {
                $this->qr_template = $template;
            }
        }
    }


    /**
     * ID nội bộ của gateway.
     *
     * @return string
     */
    public function get_id()
    {
        return Hyphuc_SePay_Config::get_gateway_id();
    }


    /**
     * Tên hiển thị.
     *
     * @return string
     */
    public function get_title()
    {
        return 'SePay';
    }


    /**
     * Mô tả gateway.
     *
     * @return string
     */
    public function get_description()
    {
        return 'Thanh toán chuyển khoản ngân hàng bằng VietQR và xác nhận tự động qua SePay.';
    }


    /**
     * Kiểm tra gateway có đủ cấu hình để sử dụng hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if (!class_exists('WooCommerce')) {
            return false;
        }

        if ($this->bank_code === '') {
            return false;
        }

        if ($this->account_number === '') {
            return false;
        }

        return true;
    }


    /**
     * Khởi tạo thanh toán SePay.
     *
     * @param WC_Order $order
     * @return array
     */
    public function create_payment($order)
    {
        if (
            !is_object($order) ||
            !is_a($order, 'WC_Order')
        ) {
            return array(
                'result'  => 'failure',
                'message' => 'Đơn hàng không hợp lệ.',
            );
        }

        /**
         * Không tạo thanh toán mới nếu đơn đã thanh toán.
         */
        if ($order->is_paid()) {
            return array(
                'result'   => 'success',
                'redirect' => $order->get_checkout_order_received_url(),
            );
        }

        if (!$this->is_available()) {
            return array(
                'result'  => 'failure',
                'message' => 'SePay chưa được cấu hình đầy đủ.',
            );
        }

        $order_id = $order->get_id();

        $payment_code = Hyphuc_SePay_Config::generate_payment_code(
            $order_id
        );

        if ($payment_code === '') {
            return array(
                'result'  => 'failure',
                'message' => 'Không thể tạo mã thanh toán SePay.',
            );
        }

        /**
         * Website đang sử dụng VND.
         *
         * VietQR nhận amount theo đơn vị đồng,
         * không nhân 100 như VNPay.
         */
        $amount = (int) round(
            (float) $order->get_total()
        );

        if ($amount <= 0) {
            return array(
                'result'  => 'failure',
                'message' => 'Số tiền thanh toán không hợp lệ.',
            );
        }

        /**
         * Nội dung chuyển khoản.
         *
         * Mã HPxxxxxx được giữ nguyên để SePay
         * nhận diện mã thanh toán từ giao dịch.
         */
        $description = 'Thanh toan don hang '
            . $payment_code;

        $qr_url = $this->build_qr_url(
            $amount,
            $description
        );

        if ($qr_url === '') {
            return array(
                'result'  => 'failure',
                'message' => 'Không thể tạo mã VietQR.',
            );
        }

        /**
         * Lưu mã thanh toán vào order để phục vụ
         * đối soát và kiểm tra webhook sau này.
         */
        $order->update_meta_data(
            '_hyphuc_sepay_payment_code',
            $payment_code
        );

        $order->save();

        return array(
            'result'         => 'success',
            'payment_code'   => $payment_code,
            'amount'         => $amount,
            'bank_code'      => $this->bank_code,
            'account_number' => $this->account_number,
            'account_name'   => $this->account_name,
            'description'    => $description,
            'qr_url'         => $qr_url,
        );
    }


    /**
     * Tạo VietQR URL.
     *
     * Theo công thức tích hợp QR nhanh của SePay:
     *
     * https://vietqr.app/img
     *
     * @param int    $amount
     * @param string $description
     * @return string
     */
    private function build_qr_url($amount, $description)
    {
        $amount = absint($amount);

        if (
            $amount <= 0 ||
            $this->bank_code === '' ||
            $this->account_number === ''
        ) {
            return '';
        }

        $query = http_build_query(
            array(
                'bank'     => $this->bank_code,
                'acc'      => $this->account_number,
                'amount'   => $amount,
                'des'      => $description,
                'template' => $this->qr_template,
            ),
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        return 'https://vietqr.app/img?' . $query;
    }


    /**
     * Callback được xử lý riêng bởi
     * class-sepay-webhook.php.
     *
     * @return bool
     */
    public function handle_callback()
    {
        return false;
    }


    /**
     * Chưa sử dụng API truy vấn trạng thái.
     *
     * Trạng thái thanh toán được cập nhật
     * thông qua webhook.
     *
     * @param string $transaction_id
     * @return bool
     */
    public function check_payment_status($transaction_id)
    {
        return false;
    }


    /**
     * SePay gateway hiện không tự động refund.
     *
     * Hoàn tiền sẽ được xử lý ngoài hệ thống
     * và cập nhật WooCommerce riêng.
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