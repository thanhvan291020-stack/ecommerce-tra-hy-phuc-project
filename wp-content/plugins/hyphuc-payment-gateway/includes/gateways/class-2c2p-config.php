<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc 2C2P Configuration
 *
 * Quản lý cấu hình cho cổng thanh toán 2C2P.
 *
 * Lưu ý:
 * - Sandbox và Production dùng endpoint riêng.
 * - Merchant ID / Secret Key được lấy từ WooCommerce Settings.
 * - Không hard-code credential thật trong source code.
 */
class Hyphuc_2C2P_Config
{
    /**
     * Gateway ID dùng trong WooCommerce.
     */
    const GATEWAY_ID = 'hyphuc_2c2p';

    /**
     * Option key của WooCommerce gateway settings.
     */
    const OPTION_KEY = 'woocommerce_hyphuc_2c2p_settings';

    /**
     * 2C2P API version.
     */
    const API_VERSION = '4.5';

    /**
     * Sandbox API base URL.
     */
    const SANDBOX_API_URL = 'https://sandbox-pgw.2c2p.com/payment/4.5';

    /**
     * Production API base URL.
     */
    const PRODUCTION_API_URL = 'https://pgw.2c2p.com/payment/4.5';

    /**
     * Lấy toàn bộ settings.
     *
     * @return array
     */
    public static function get_settings()
    {
        $settings = get_option(self::OPTION_KEY, array());

        return is_array($settings) ? $settings : array();
    }

    /**
     * Lấy một giá trị setting.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get($key, $default = '')
    {
        $settings = self::get_settings();

        return isset($settings[$key]) ? $settings[$key] : $default;
    }

    /**
     * Kiểm tra Sandbox Mode.
     *
     * @return bool
     */
    public static function is_sandbox()
    {
        return self::get('sandbox', 'yes') === 'yes';
    }

    /**
     * Lấy Merchant ID.
     *
     * @return string
     */
    public static function get_merchant_id()
    {
        $key = self::is_sandbox()
            ? 'sandbox_merchant_id'
            : 'live_merchant_id';

        return trim((string) self::get($key, ''));
    }

    /**
     * Lấy Secret Key.
     *
     * Không log giá trị này.
     *
     * @return string
     */
    public static function get_secret_key()
    {
        $key = self::is_sandbox()
            ? 'sandbox_secret_key'
            : 'live_secret_key';

        return trim((string) self::get($key, ''));
    }

    /**
     * Lấy API base URL theo môi trường.
     *
     * @return string
     */
    public static function get_api_url()
    {
        return self::is_sandbox()
            ? self::SANDBOX_API_URL
            : self::PRODUCTION_API_URL;
    }

    /**
     * Endpoint tạo Payment Token.
     *
     * @return string
     */
    public static function get_payment_token_url()
    {
        return self::get_api_url() . '/paymentToken';
    }

    /**
     * Endpoint Payment Inquiry.
     *
     * Dùng backend để xác minh trạng thái thanh toán.
     *
     * @return string
     */
    public static function get_payment_inquiry_url()
    {
        return self::get_api_url() . '/paymentInquiry';
    }

    /**
     * Currency sử dụng cho 2C2P.
     *
     * Plugin hiện tích hợp merchant Vietnam nên mặc định VND.
     *
     * @return string
     */
    public static function get_currency()
    {
        $currency = strtoupper(
            trim((string) self::get('currency', 'VND'))
        );

        return $currency !== '' ? $currency : 'VND';
    }

    /**
     * Locale của Hosted Payment Page.
     *
     * @return string
     */
    public static function get_locale()
    {
        $locale = strtolower(
            trim((string) self::get('locale', 'en'))
        );

        return $locale !== '' ? $locale : 'en';
    }

    /**
     * Kiểm tra credential đã đủ chưa.
     *
     * @return bool
     */
    public static function is_configured()
    {
        return self::get_merchant_id() !== ''
            && self::get_secret_key() !== '';
    }

    /**
     * Tên môi trường hiện tại.
     *
     * @return string
     */
    public static function get_environment()
    {
        return self::is_sandbox() ? 'sandbox' : 'production';
    }
}