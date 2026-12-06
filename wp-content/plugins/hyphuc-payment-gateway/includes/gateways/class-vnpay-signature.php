<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc VNPay Signature
 *
 * Chịu trách nhiệm:
 * - Tạo chữ ký VNPay bằng HMAC SHA512.
 * - Kiểm tra chữ ký VNPay trả về.
 * - Chuẩn hóa dữ liệu trước khi ký.
 *
 * Không xử lý:
 * - Tạo đơn hàng.
 * - Cập nhật trạng thái đơn hàng.
 * - Callback.
 * - IPN.
 */
class Hyphuc_VNPay_Signature
{
    /**
     * Tạo chuỗi dữ liệu dùng để ký.
     *
     * Chỉ lấy các tham số bắt đầu bằng vnp_
     * và loại bỏ:
     * - vnp_SecureHash
     * - vnp_SecureHashType
     *
     * Điều này rất quan trọng vì Return URL của HyPhuc
     * có thêm tham số:
     *
     * ?hyphuc_vnpay_return=1
     *
     * Tham số này không được đưa vào chuỗi ký của VNPay.
     *
     * @param array $data
     * @return string
     */
    public static function build_hash_data($data)
    {
        if (!is_array($data) || empty($data)) {
            return '';
        }

        $hash_data = array();

        foreach ($data as $key => $value) {

            $key = (string) $key;

            /**
             * Chỉ xử lý tham số VNPay.
             */
            if (strpos($key, 'vnp_') !== 0) {
                continue;
            }

            /**
             * Không đưa chữ ký cũ vào chuỗi ký.
             */
            if ($key === 'vnp_SecureHash') {
                continue;
            }

            /**
             * Không đưa loại chữ ký vào chuỗi ký.
             */
            if ($key === 'vnp_SecureHashType') {
                continue;
            }

            /**
             * Chuẩn hóa value.
             */
            if (is_array($value)) {
                continue;
            }

            $value = (string) $value;

            $hash_data[$key] = $value;
        }

        /**
         * VNPay yêu cầu sắp xếp key theo thứ tự alphabet.
         */
        ksort($hash_data);

        $data_string = array();

        foreach ($hash_data as $key => $value) {
            $data_string[] = $key . '=' . urlencode($value);
        }

        return implode('&', $data_string);
    }

    /**
     * Tạo chữ ký VNPay.
     *
     * @param array $data
     * @return string
     */
    public static function generate($data)
    {
        if (!is_array($data) || empty($data)) {
            return '';
        }

        if (!class_exists('Hyphuc_VNPay_Config')) {
            return '';
        }

        $secret_key = Hyphuc_VNPay_Config::get_hash_secret();

        if (empty($secret_key)) {
            return '';
        }

        $hash_data = self::build_hash_data($data);

        if ($hash_data === '') {
            return '';
        }

        return hash_hmac(
            'sha512',
            $hash_data,
            $secret_key
        );
    }

    /**
     * Kiểm tra chữ ký VNPay trả về.
     *
     * @param array  $data
     * @param string $received_hash
     * @return bool
     */
    public static function verify($data, $received_hash)
    {
        if (!is_array($data) || empty($data)) {
            return false;
        }

        if (empty($received_hash)) {
            return false;
        }

        $generated_hash = self::generate($data);

        if (empty($generated_hash)) {
            return false;
        }

        /**
         * hash_equals giúp tránh so sánh chuỗi chữ ký
         * theo cách không an toàn.
         *
         * Chuyển về chữ thường để tương thích trong trường hợp
         * chữ ký nhận được khác kiểu chữ.
         */
        return hash_equals(
            strtolower($generated_hash),
            strtolower((string) $received_hash)
        );
    }
}