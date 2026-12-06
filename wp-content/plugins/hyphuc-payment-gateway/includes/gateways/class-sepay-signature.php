<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc SePay Signature
 *
 * Xác minh chữ ký HMAC-SHA256 của webhook SePay.
 *
 * SePay ký chuỗi:
 *
 * {timestamp}.{raw_body}
 *
 * Header:
 * X-SePay-Signature: sha256=<hex>
 * X-SePay-Timestamp: <unix_seconds>
 */
class Hyphuc_SePay_Signature
{
    /**
     * Tiền tố chữ ký do SePay sử dụng.
     *
     * @var string
     */
    const SIGNATURE_PREFIX = 'sha256=';


    /**
     * Tạo chữ ký HMAC-SHA256.
     *
     * Hàm này chủ yếu dùng để kiểm thử
     * và xác minh webhook.
     *
     * @param string $payload
     * @param string $timestamp
     * @param string $secret
     * @return string
     */
    public static function generate($payload, $timestamp, $secret)
    {
        $payload   = (string) $payload;
        $timestamp = trim((string) $timestamp);
        $secret    = (string) $secret;

        if (
            $payload === '' ||
            $timestamp === '' ||
            $secret === ''
        ) {
            return '';
        }

        /**
         * Chuỗi ký theo tài liệu SePay:
         *
         * timestamp.raw_body
         */
        $signed_payload = $timestamp . '.' . $payload;

        $hash = hash_hmac(
            'sha256',
            $signed_payload,
            $secret
        );

        if (empty($hash)) {
            return '';
        }

        return self::SIGNATURE_PREFIX . $hash;
    }


    /**
     * Xác minh chữ ký webhook SePay.
     *
     * @param string $payload
     * @param string $timestamp
     * @param string $signature
     * @param string $secret
     * @return bool
     */
    public static function verify(
        $payload,
        $timestamp,
        $signature,
        $secret
    ) {
        $signature = trim((string) $signature);

        if ($signature === '') {
            return false;
        }

        $expected = self::generate(
            $payload,
            $timestamp,
            $secret
        );

        if ($expected === '') {
            return false;
        }

        /**
         * hash_equals() giúp so sánh chữ ký
         * theo cách an toàn hơn so với ===.
         */
        return hash_equals(
            $expected,
            $signature
        );
    }
}