<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc VNPay Config
 *
 * Quản lý cấu hình VNPay Sandbox.
 *
 * Lưu ý:
 * - Đây là môi trường TEST / SANDBOX.
 * - Không sử dụng cấu hình này cho Production.
 */
class Hyphuc_VNPay_Config
{
    /**
     * VNPay Terminal ID.
     *
     * @return string
     */
    public static function get_tmn_code()
    {
        return 'P8273UFP';
    }


    /**
     * VNPay Secret Key.
     *
     * @return string
     */
    public static function get_hash_secret()
    {
        return 'NDENAEIWJCTYBXEZZJULKJZUZQQQXNCJ';
    }


    /**
     * VNPay Sandbox Payment URL.
     *
     * @return string
     */
    public static function get_payment_url()
    {
        return 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
    }


    /**
     * VNPay API version.
     *
     * @return string
     */
    public static function get_version()
    {
        return '2.1.0';
    }


    /**
     * VNPay command.
     *
     * @return string
     */
    public static function get_command()
    {
        return 'pay';
    }


    /**
     * Loại tiền tệ.
     *
     * VNPay sử dụng VND cho cấu hình hiện tại.
     *
     * @return string
     */
    public static function get_currency()
    {
        return 'VND';
    }


    /**
     * Kiểm tra cấu hình VNPay có đầy đủ hay không.
     *
     * @return bool
     */
    public static function is_configured()
    {
        return (
            !empty(self::get_tmn_code()) &&
            !empty(self::get_hash_secret()) &&
            !empty(self::get_payment_url())
        );
    }
}