<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Gateway Interface
 *
 * Chuẩn chung cho tất cả payment gateway.
 *
 * Các gateway:
 * - VNPay
 * - MoMo
 * - ZaloPay
 * - PayPal
 * - Bank Transfer
 *
 * đều phải tuân theo interface này.
 */
interface Hyphuc_Payment_Gateway_Interface
{
    /**
     * Lấy mã định danh gateway.
     *
     * Ví dụ:
     * vnpay
     * momo
     * zalopay
     * paypal
     * bank_transfer
     */
    public function get_id();


    /**
     * Lấy tên hiển thị gateway.
     */
    public function get_title();


    /**
     * Lấy mô tả gateway.
     */
    public function get_description();


    /**
     * Kiểm tra gateway đã được cấu hình chưa.
     */
    public function is_available();


    /**
     * Khởi tạo thanh toán.
     *
     * @param WC_Order $order
     * @return array
     */
    public function create_payment($order);


    /**
     * Xử lý callback từ gateway.
     *
     * @return array
     */
    public function handle_callback();


    /**
     * Kiểm tra trạng thái giao dịch.
     *
     * @param string $transaction_id
     * @return array
     */
    public function check_payment_status($transaction_id);


    /**
     * Hoàn tiền giao dịch.
     *
     * @param WC_Order $order
     * @param float $amount
     * @return array
     */
    public function refund_payment($order, $amount = null);
}