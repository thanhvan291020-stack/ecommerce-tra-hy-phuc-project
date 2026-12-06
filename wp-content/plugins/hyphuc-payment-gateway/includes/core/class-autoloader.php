<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Autoloader
 *
 * Tự động load class và interface của plugin.
 */
class Hyphuc_Payment_Autoloader
{
    /**
     * Đăng ký autoloader
     */
    public static function register()
    {
        spl_autoload_register(
            array(__CLASS__, 'autoload')
        );
    }


    /**
     * Load class / interface
     */
    public static function autoload($class)
    {
        /**
         * Chỉ xử lý class của HyPhuc Payment.
         */
        if (strpos($class, 'Hyphuc_') !== 0) {
            return;
        }


        /**
         * Bỏ prefix "Hyphuc_".
         */
        $short_class = substr($class, 7);


        /**
         * Chuyển:
         *
         * Payment_Gateway_Interface
         *
         * =>
         *
         * payment-gateway-interface
         */
        $file_name = strtolower(
            str_replace(
                '_',
                '-',
                $short_class
            )
        );


        /**
         * Tên file class.
         */
        $class_file_name =
            'class-' .
            $file_name .
            '.php';


        /**
         * Tên file interface.
         */
        $interface_file_name =
            'interface-' .
            $file_name .
            '.php';


        /**
         * Các thư mục cần tìm.
         */
        $directories = array(
            'includes/core/',
            'includes/gateways/',
            'includes/callbacks/',
            'includes/security/',
            'includes/admin/',
            'includes/helpers/',
        );


        /**
         * Tìm file.
         */
        foreach ($directories as $directory) {

            /**
             * Tìm class.
             */
            $class_file =
                HYPHUC_PAYMENT_PATH .
                $directory .
                $class_file_name;

            if (file_exists($class_file)) {
                require_once $class_file;
                return;
            }


            /**
             * Tìm interface.
             */
            $interface_file =
                HYPHUC_PAYMENT_PATH .
                $directory .
                $interface_file_name;

            if (file_exists($interface_file)) {
                require_once $interface_file;
                return;
            }
        }
    }
}