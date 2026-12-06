<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Transaction
 *
 * Đại diện cho một giao dịch thanh toán
 * gắn với WooCommerce Order.
 */
class Hyphuc_Payment_Transaction
{
    /**
     * WooCommerce Order ID
     */
    private $order_id;

    /**
     * Gateway
     */
    private $gateway;

    /**
     * Transaction ID nội bộ của HyPhuc
     */
    private $transaction_id;

    /**
     * Transaction ID do cổng thanh toán cung cấp
     */
    private $gateway_transaction_id;

    /**
     * Số tiền giao dịch
     */
    private $amount;

    /**
     * Đơn vị tiền tệ
     */
    private $currency;

    /**
     * Trạng thái thanh toán
     */
    private $status;

    /**
     * Thời gian tạo
     */
    private $created_at;

    /**
     * Thời gian cập nhật
     */
    private $updated_at;


    /**
     * Khởi tạo transaction
     */
    public function __construct($order_id = 0)
    {
        $this->order_id = absint($order_id);

        $this->status = Hyphuc_Payment_Status::PENDING;

        $this->currency = 'VND';

        $this->created_at = current_time('mysql');

        $this->updated_at = current_time('mysql');
    }


    /**
     * Tạo Transaction ID nội bộ
     */
    public function generate_transaction_id()
    {
        $this->transaction_id =
            'HYPHUC-' .
            current_time('YmdHis') .
            '-' .
            wp_generate_password(8, false, false);

        return $this->transaction_id;
    }


    /**
     * Lấy Transaction ID nội bộ
     */
    public function get_transaction_id()
    {
        return $this->transaction_id;
    }


    /**
     * Gán Gateway
     */
    public function set_gateway($gateway)
    {
        $this->gateway = sanitize_key($gateway);
    }


    /**
     * Lấy Gateway
     */
    public function get_gateway()
    {
        return $this->gateway;
    }


    /**
     * Gán Gateway Transaction ID
     */
    public function set_gateway_transaction_id($transaction_id)
    {
        $this->gateway_transaction_id =
            sanitize_text_field($transaction_id);
    }


    /**
     * Lấy Gateway Transaction ID
     */
    public function get_gateway_transaction_id()
    {
        return $this->gateway_transaction_id;
    }


    /**
     * Lấy WooCommerce Order ID
     */
    public function get_order_id()
    {
        return $this->order_id;
    }


    /**
     * Gán số tiền
     */
    public function set_amount($amount)
    {
        $this->amount = wc_format_decimal($amount);
    }


    /**
     * Lấy số tiền
     */
    public function get_amount()
    {
        return $this->amount;
    }


    /**
     * Gán currency
     */
    public function set_currency($currency)
    {
        $this->currency =
            strtoupper(sanitize_text_field($currency));
    }


    /**
     * Lấy currency
     */
    public function get_currency()
    {
        return $this->currency;
    }


    /**
     * Gán trạng thái
     */
    public function set_status($status)
    {
        if (!Hyphuc_Payment_Status::is_valid($status)) {
            return false;
        }

        $this->status = $status;

        $this->updated_at = current_time('mysql');

        return true;
    }


    /**
     * Lấy trạng thái
     */
    public function get_status()
    {
        return $this->status;
    }


    /**
     * Lấy thời gian tạo
     */
    public function get_created_at()
    {
        return $this->created_at;
    }


    /**
     * Lấy thời gian cập nhật
     */
    public function get_updated_at()
    {
        return $this->updated_at;
    }


    /**
     * Chuyển transaction thành array
     */
    public function to_array()
    {
        return array(
            'transaction_id'        => $this->transaction_id,
            'order_id'              => $this->order_id,
            'gateway'               => $this->gateway,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'amount'                => $this->amount,
            'currency'              => $this->currency,
            'status'                => $this->status,
            'created_at'            => $this->created_at,
            'updated_at'            => $this->updated_at,
        );
    }
}