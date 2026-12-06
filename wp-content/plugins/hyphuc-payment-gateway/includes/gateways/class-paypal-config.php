<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc PayPal Config
 *
 * Quản lý cấu hình chung cho PayPal Gateway.
 *
 * Hỗ trợ:
 * - Sandbox
 * - Live
 * - Client ID
 * - Client Secret
 * - PayPal REST API Base URL
 *
 * Lưu ý:
 * Không hard-code Client ID / Client Secret
 * trực tiếp trong source code.
 */
class Hyphuc_PayPal_Config
{
    /**
     * Gateway ID trong WooCommerce.
     */
    const GATEWAY_ID = 'hyphuc_paypal';

    /**
     * WooCommerce option key.
     */
    const OPTION_KEY =
        'woocommerce_hyphuc_paypal_settings';

    /**
     * PayPal Sandbox API.
     */
    const SANDBOX_API_URL =
        'https://api-m.sandbox.paypal.com';

    /**
     * PayPal Live API.
     */
    const LIVE_API_URL =
        'https://api-m.paypal.com';

    /**
     * Lấy toàn bộ cấu hình PayPal
     * từ WooCommerce.
     *
     * @return array
     */
    public static function get_settings()
    {
        $settings = get_option(
            self::OPTION_KEY,
            array()
        );

        return is_array($settings)
            ? $settings
            : array();
    }

    /**
     * Lấy một giá trị cấu hình.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(
        $key,
        $default = ''
    ) {
        $settings = self::get_settings();

        if (!array_key_exists($key, $settings)) {
            return $default;
        }

        return $settings[$key];
    }

    /**
     * PayPal đang chạy Sandbox hay không.
     *
     * @return bool
     */
    public static function is_sandbox()
    {
        return 'yes' === self::get(
            'sandbox',
            'yes'
        );
    }

    /**
     * Lấy Client ID tương ứng môi trường.
     *
     * @return string
     */
    public static function get_client_id()
    {
        $key = self::is_sandbox()
            ? 'sandbox_client_id'
            : 'live_client_id';

        return trim(
            (string) self::get($key)
        );
    }

    /**
     * Lấy Client Secret tương ứng môi trường.
     *
     * @return string
     */
    public static function get_client_secret()
    {
        $key = self::is_sandbox()
            ? 'sandbox_client_secret'
            : 'live_client_secret';

        return trim(
            (string) self::get($key)
        );
    }

    /**
     * Lấy PayPal REST API Base URL.
     *
     * @return string
     */
    public static function get_api_url()
    {
        return self::is_sandbox()
            ? self::SANDBOX_API_URL
            : self::LIVE_API_URL;
    }

    /**
     * URL lấy OAuth Access Token.
     *
     * @return string
     */
    public static function get_oauth_url()
    {
        return self::get_api_url()
            . '/v1/oauth2/token';
    }

    /**
     * URL Orders API.
     *
     * @return string
     */
    public static function get_orders_url()
    {
        return self::get_api_url()
            . '/v2/checkout/orders';
    }

    /**
     * Tiền tệ sử dụng khi tạo PayPal Order.
     *
     * Website có thể sử dụng VND nhưng PayPal
     * sẽ nhận số tiền đã được quy đổi sang
     * currency được cấu hình tại đây.
     *
     * @return string
     */
    public static function get_paypal_currency()
    {
        $currency = strtoupper(
            trim(
                (string) self::get(
                    'paypal_currency',
                    'USD'
                )
            )
        );

        if ('USD' !== $currency) {
            return 'USD';
        }

        return $currency;
    }


    /**
     * Lấy tỷ giá VND / USD.
     *
     * Ví dụ:
     * 26000 = 1 USD tương ứng 26.000 VND.
     *
     * @return float
     */
    public static function get_exchange_rate()
    {
        $rate = (float) self::get(
            'exchange_rate',
            26000
        );

        if ($rate <= 0) {
            return 26000;
        }

        return $rate;
    }

    /**
     * Kiểm tra PayPal đã được cấu hình
     * đủ credential hay chưa.
     *
     * @return bool
     */
    public static function is_configured()
    {
        return (
            '' !== self::get_client_id() &&
            '' !== self::get_client_secret()
        );
    }

    /**
     * Tên môi trường hiện tại.
     *
     * Chỉ dùng cho hiển thị / log.
     *
     * @return string
     */
    public static function get_environment()
    {
        return self::is_sandbox()
            ? 'sandbox'
            : 'live';
    }
}