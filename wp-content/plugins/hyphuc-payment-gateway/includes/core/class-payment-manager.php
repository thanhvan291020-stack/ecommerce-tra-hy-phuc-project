<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Manager
 *
 * Quản lý và điều phối các Payment Gateway
 * của hệ thống HyPhuc Payment Gateway.
 */
class Hyphuc_Payment_Manager
{
    /**
     * Danh sách các gateway đã đăng ký.
     *
     * @var array
     */
    private static $gateways = array();


    /**
     * Đăng ký một payment gateway.
     *
     * @param object $gateway
     * @return bool
     */
    public static function register_gateway($gateway)
    {
        /**
         * Gateway phải là object.
         */
        if (!is_object($gateway)) {
            Hyphuc_Payment_Logger::warning(
                'Không thể đăng ký gateway: dữ liệu không hợp lệ.'
            );

            return false;
        }


        /**
         * Gateway phải có method get_id().
         */
        if (!method_exists($gateway, 'get_id')) {
            Hyphuc_Payment_Logger::warning(
                'Không thể đăng ký gateway: thiếu method get_id().'
            );

            return false;
        }


        /**
         * Lấy ID gateway.
         */
        $gateway_id = $gateway->get_id();


        /**
         * Kiểm tra ID.
         */
        if (empty($gateway_id)) {
            Hyphuc_Payment_Logger::warning(
                'Không thể đăng ký gateway: gateway ID rỗng.'
            );

            return false;
        }


        /**
         * Chuẩn hóa ID.
         */
        $gateway_id = sanitize_key($gateway_id);


        /**
         * Không cho đăng ký trùng gateway.
         */
        if (isset(self::$gateways[$gateway_id])) {
            Hyphuc_Payment_Logger::warning(
                'Gateway đã được đăng ký.',
                array(
                    'gateway' => $gateway_id,
                )
            );

            return false;
        }


        /**
         * Đăng ký gateway.
         */
        self::$gateways[$gateway_id] = $gateway;


        /**
         * Ghi log.
         */
        Hyphuc_Payment_Logger::info(
            'Đăng ký Payment Gateway thành công.',
            array(
                'gateway' => $gateway_id,
            )
        );


        return true;
    }


    /**
     * Lấy một gateway theo ID.
     *
     * @param string $gateway_id
     * @return object|null
     */
    public static function get_gateway($gateway_id)
    {
        $gateway_id = sanitize_key($gateway_id);

        if (
            empty($gateway_id) ||
            !isset(self::$gateways[$gateway_id])
        ) {
            return null;
        }

        return self::$gateways[$gateway_id];
    }


    /**
     * Lấy toàn bộ gateway.
     *
     * @return array
     */
    public static function get_gateways()
    {
        return self::$gateways;
    }


    /**
     * Kiểm tra gateway có tồn tại hay không.
     *
     * @param string $gateway_id
     * @return bool
     */
    public static function has_gateway($gateway_id)
    {
        $gateway_id = sanitize_key($gateway_id);

        return isset(self::$gateways[$gateway_id]);
    }


    /**
     * Xóa một gateway khỏi Manager.
     *
     * @param string $gateway_id
     * @return bool
     */
    public static function unregister_gateway($gateway_id)
    {
        $gateway_id = sanitize_key($gateway_id);

        if (!isset(self::$gateways[$gateway_id])) {
            return false;
        }

        unset(self::$gateways[$gateway_id]);

        Hyphuc_Payment_Logger::info(
            'Đã hủy đăng ký Payment Gateway.',
            array(
                'gateway' => $gateway_id,
            )
        );

        return true;
    }


    /**
     * Xóa toàn bộ gateway.
     *
     * Chủ yếu dùng khi reset hoặc test.
     */
    public static function clear_gateways()
    {
        self::$gateways = array();

        Hyphuc_Payment_Logger::info(
            'Đã xóa toàn bộ Payment Gateway khỏi Manager.'
        );
    }


    /**
     * Đếm số lượng gateway.
     *
     * @return int
     */
    public static function count_gateways()
    {
        return count(self::$gateways);
    }
}