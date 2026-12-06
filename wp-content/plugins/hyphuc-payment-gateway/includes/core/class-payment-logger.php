<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Logger
 *
 * Ghi log hoạt động của hệ thống thanh toán.
 */
class Hyphuc_Payment_Logger
{
    /**
     * Logger của WooCommerce
     */
    private static function logger()
    {
        if (function_exists('wc_get_logger')) {
            return wc_get_logger();
        }

        return null;
    }


    /**
     * Ghi log thông tin
     */
    public static function info($message, $context = array())
    {
        self::write('info', $message, $context);
    }


    /**
     * Ghi log cảnh báo
     */
    public static function warning($message, $context = array())
    {
        self::write('warning', $message, $context);
    }


    /**
     * Ghi log lỗi
     */
    public static function error($message, $context = array())
    {
        self::write('error', $message, $context);
    }


    /**
     * Ghi log debug
     */
    public static function debug($message, $context = array())
    {
        self::write('debug', $message, $context);
    }


    /**
     * Hàm ghi log trung tâm
     */
    private static function write($level, $message, $context = array())
    {
        $logger = self::logger();

        if (!$logger) {
            return;
        }

        /**
         * Không ghi dữ liệu nhạy cảm vào log.
         */
        $context = self::sanitize_context($context);

        $log_message = $message;

        if (!empty($context)) {
            $log_message .= ' | ' . wp_json_encode($context);
        }

        $logger->log(
            $level,
            $log_message,
            array(
                'source' => 'hyphuc-payment-gateway',
            )
        );
    }


    /**
     * Làm sạch dữ liệu log
     */
    private static function sanitize_context($context)
    {
        if (!is_array($context)) {
            return array();
        }

        $sensitive_keys = array(
            'secret',
            'secret_key',
            'access_token',
            'api_key',
            'password',
            'pass',
            'signature',
            'hash',
            'token',
        );

        foreach ($sensitive_keys as $key) {
            if (isset($context[$key])) {
                $context[$key] = '[REDACTED]';
            }
        }

        return $context;
    }
}