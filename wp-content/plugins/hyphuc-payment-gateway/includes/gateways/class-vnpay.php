<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc VNPay Gateway
 *
 * Gateway thanh toán VNPay cho hệ thống HyPhuc Payment Gateway.
 */
class Hyphuc_VNPay implements Hyphuc_Payment_Gateway_Interface
{
    /**
     * Gateway ID.
     *
     * @var string
     */
    private $id = 'vnpay';

    /**
     * Tên hiển thị gateway.
     *
     * @var string
     */
    private $title = 'VNPay';

    /**
     * Mô tả gateway.
     *
     * @var string
     */
    private $description = 'Thanh toán trực tuyến qua VNPay.';

    /**
     * Lấy mã định danh gateway.
     *
     * @return string
     */
    public function get_id()
    {
        return $this->id;
    }

    /**
     * Lấy tên hiển thị gateway.
     *
     * @return string
     */
    public function get_title()
    {
        return $this->title;
    }

    /**
     * Lấy mô tả gateway.
     *
     * @return string
     */
    public function get_description()
    {
        return $this->description;
    }

    /**
     * Kiểm tra gateway có khả dụng hay không.
     *
     * @return bool
     */
    public function is_available()
    {
        if (!class_exists('WooCommerce')) {
            return false;
        }

        if (!class_exists('Hyphuc_VNPay_Config')) {
            return false;
        }

        return Hyphuc_VNPay_Config::is_configured();
    }

    /**
     * Khởi tạo thanh toán VNPay.
     *
     * Tạo URL thanh toán từ thông tin đơn hàng
     * và chuyển khách hàng sang VNPay Sandbox.
     *
     * @param WC_Order $order
     * @return array
     */
    public function create_payment($order)
    {
        /**
         * Kiểm tra Order.
         */
        if (!is_object($order)) {
            Hyphuc_Payment_Logger::warning(
                'VNPay: Order không hợp lệ khi tạo thanh toán.'
            );

            return array(
                'success' => false,
                'message' => 'Đơn hàng không hợp lệ.',
            );
        }

        /**
         * Kiểm tra cấu hình VNPay.
         */
        if (!$this->is_available()) {
            Hyphuc_Payment_Logger::error(
                'VNPay: Cấu hình VNPay không khả dụng.'
            );

            return array(
                'success' => false,
                'message' => 'VNPay chưa được cấu hình.',
            );
        }

        /**
         * Kiểm tra Signature Helper.
         */
        if (!class_exists('Hyphuc_VNPay_Signature')) {
            Hyphuc_Payment_Logger::error(
                'VNPay: Không tìm thấy class Hyphuc_VNPay_Signature.'
            );

            return array(
                'success' => false,
                'message' => 'Không tìm thấy thành phần tạo chữ ký VNPay.',
            );
        }

        /**
         * Lấy thông tin Order.
         */
        $order_id = $order->get_id();
        $amount   = (float) $order->get_total();

        /**
         * Kiểm tra số tiền.
         */
        if ($amount <= 0) {
            Hyphuc_Payment_Logger::warning(
                'VNPay: Số tiền thanh toán không hợp lệ.',
                array(
                    'order_id' => $order_id,
                    'amount'   => $amount,
                )
            );

            return array(
                'success' => false,
                'message' => 'Số tiền thanh toán không hợp lệ.',
            );
        }

        /**
         * Tạo mã giao dịch.
         *
         * VNPay yêu cầu mã giao dịch không được trùng.
         */
        $txn_ref = 'HP' . $order_id . '_' . time();

        /**
         * Lấy IP khách hàng.
         */
        $ip_address = isset($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : '127.0.0.1';

        /**
         * URL quay về website.
         *
         * Sử dụng route:
         * ?hyphuc_vnpay_return=1
         */
        $return_url = add_query_arg(
            'hyphuc_vnpay_return',
            '1',
            home_url('/')
        );

        /**
         * Thời gian giao dịch.
         */
        $create_date = current_time('YmdHis');

        /**
         * Thông tin request VNPay.
         */
        $input_data = array(
            'vnp_Version'    => Hyphuc_VNPay_Config::get_version(),
            'vnp_TmnCode'    => Hyphuc_VNPay_Config::get_tmn_code(),
            'vnp_Amount'     => (int) round($amount * 100),
            'vnp_Command'    => Hyphuc_VNPay_Config::get_command(),
            'vnp_CreateDate' => $create_date,
            'vnp_CurrCode'   => Hyphuc_VNPay_Config::get_currency(),
            'vnp_IpAddr'     => $ip_address,
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $order_id,
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $return_url,
            'vnp_TxnRef'     => $txn_ref,
        );

        /**
         * Sắp xếp tham số để tạo Query String.
         *
         * Signature Helper cũng tự sắp xếp dữ liệu
         * trước khi tạo chữ ký.
         */
        ksort($input_data);

        /**
         * Tạo Query String gửi sang VNPay.
         */
        $query_data = array();

        foreach ($input_data as $key => $value) {
            $query_data[] = urlencode($key) . '=' . urlencode($value);
        }

        /**
         * Tạo Secure Hash thông qua Signature Helper.
         *
         * Không tạo hash trực tiếp tại Gateway nữa.
         */
        $secure_hash = Hyphuc_VNPay_Signature::generate($input_data);

        /**
         * Kiểm tra Secure Hash.
         */
        if (empty($secure_hash)) {
            Hyphuc_Payment_Logger::error(
                'VNPay: Không thể tạo Secure Hash.',
                array(
                    'order_id' => $order_id,
                    'txn_ref'  => $txn_ref,
                )
            );

            return array(
                'success' => false,
                'message' => 'Không thể tạo chữ ký thanh toán VNPay.',
            );
        }

        /**
         * Hoàn thiện URL thanh toán.
         */
        $payment_url = Hyphuc_VNPay_Config::get_payment_url()
            . '?'
            . implode('&', $query_data)
            . '&vnp_SecureHash='
            . $secure_hash;

        /**
         * Ghi log.
         */
        Hyphuc_Payment_Logger::info(
            'VNPay tạo URL thanh toán thành công.',
            array(
                'order_id' => $order_id,
                'txn_ref'  => $txn_ref,
                'amount'   => $amount,
            )
        );

        /**
         * Trả kết quả.
         */
        return array(
            'success'        => true,
            'payment_url'    => $payment_url,
            'transaction_id' => $txn_ref,
            'message'        => 'Tạo URL thanh toán VNPay thành công.',
        );
    }

    /**
     * Xử lý callback từ VNPay.
     *
     * Sẽ triển khai ở bước tiếp theo.
     *
     * @return array
     */
    public function handle_callback()
    {
        Hyphuc_Payment_Logger::info(
            'VNPay Gateway nhận yêu cầu callback.'
        );

        return array(
            'success' => false,
            'message' => 'Chức năng callback VNPay chưa được triển khai.',
        );
    }

    /**
     * Kiểm tra trạng thái giao dịch.
     *
     * Sẽ triển khai ở bước tiếp theo.
     *
     * @param string $transaction_id
     * @return array
     */
    public function check_payment_status($transaction_id)
    {
        if (empty($transaction_id)) {
            return array(
                'success' => false,
                'message' => 'Transaction ID không hợp lệ.',
            );
        }

        Hyphuc_Payment_Logger::info(
            'VNPay kiểm tra trạng thái giao dịch.',
            array(
                'transaction_id' => sanitize_text_field($transaction_id),
            )
        );

        return array(
            'success' => false,
            'message' => 'Chức năng kiểm tra trạng thái VNPay chưa được triển khai.',
        );
    }

    /**
     * Hoàn tiền giao dịch.
     *
     * Sẽ triển khai ở bước sau.
     *
     * @param WC_Order $order
     * @param float $amount
     * @return array
     */
    public function refund_payment($order, $amount = null)
    {
        if (!is_object($order)) {
            return array(
                'success' => false,
                'message' => 'Đơn hàng không hợp lệ.',
            );
        }

        Hyphuc_Payment_Logger::info(
            'VNPay nhận yêu cầu hoàn tiền.',
            array(
                'order_id' => $order->get_id(),
                'amount'   => $amount,
            )
        );

        return array(
            'success' => false,
            'message' => 'Chức năng hoàn tiền VNPay chưa được triển khai.',
        );
    }
}
