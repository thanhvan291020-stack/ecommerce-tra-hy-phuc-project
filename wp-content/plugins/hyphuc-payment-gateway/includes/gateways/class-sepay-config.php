<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc SePay Config
 *
 * Quản lý các cấu hình chung của SePay Gateway.
 *
 * Lưu ý:
 * - Không hard-code Webhook Secret trong file này.
 * - Secret sẽ được lưu trong WooCommerce Gateway Settings.
 * - Giai đoạn hiện tại sử dụng SePay Test Mode.
 */
class Hyphuc_SePay_Config
{
    /**
     * Gateway ID nội bộ.
     *
     * @return string
     */
    public static function get_gateway_id()
    {
        return 'sepay';
    }


    /**
     * Tiền tố mã thanh toán.
     *
     * Phải khớp với cấu hình trên SePay Test Mode.
     *
     * Ví dụ:
     * HP000556
     *
     * @return string
     */
    public static function get_payment_prefix()
    {
        return 'HP';
    }


    /**
     * Độ dài tối thiểu của phần số
     * sau tiền tố mã thanh toán.
     *
     * @return int
     */
    public static function get_payment_number_min_length()
    {
        return 6;
    }


    /**
     * Độ dài tối đa của phần số
     * sau tiền tố mã thanh toán.
     *
     * @return int
     */
    public static function get_payment_number_max_length()
    {
        return 8;
    }


    /**
     * REST API namespace.
     *
     * Endpoint hoàn chỉnh dự kiến:
     *
     * /wp-json/hyphuc-payment/v1/sepay/webhook
     *
     * @return string
     */
    public static function get_rest_namespace()
    {
        return 'hyphuc-payment/v1';
    }


    /**
     * REST API route nhận webhook SePay.
     *
     * @return string
     */
    public static function get_webhook_route()
    {
        return '/sepay/webhook';
    }


    /**
     * Tạo mã thanh toán từ WooCommerce Order ID.
     *
     * Ví dụ:
     * Order #556
     * => HP000556
     *
     * @param int $order_id
     * @return string
     */
    public static function generate_payment_code($order_id)
    {
        $order_id = absint($order_id);

        if ($order_id <= 0) {
            return '';
        }

        $number = (string) $order_id;

        /**
         * SePay hiện được cấu hình nhận phần số
         * từ 6 đến 8 ký tự.
         */
        if (
            strlen($number) >
            self::get_payment_number_max_length()
        ) {
            return '';
        }

        $number = str_pad(
            $number,
            self::get_payment_number_min_length(),
            '0',
            STR_PAD_LEFT
        );

        return self::get_payment_prefix() . $number;
    }


    /**
     * Lấy WooCommerce Order ID từ mã thanh toán.
     *
     * Ví dụ:
     * HP000556
     * => 556
     *
     * @param string $payment_code
     * @return int
     */
    public static function extract_order_id($payment_code)
    {
        $payment_code = strtoupper(
            trim((string) $payment_code)
        );

        $prefix = self::get_payment_prefix();

        $pattern = '/^'
            . preg_quote($prefix, '/')
            . '([0-9]{'
            . self::get_payment_number_min_length()
            . ','
            . self::get_payment_number_max_length()
            . '})$/';

        if (!preg_match($pattern, $payment_code, $matches)) {
            return 0;
        }

        if (empty($matches[1])) {
            return 0;
        }

        return absint($matches[1]);
    }
}