<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * HyPhuc Payment Status
 *
 * Chuẩn hóa trạng thái giao dịch thanh toán
 * dùng chung cho tất cả payment gateway.
 */
class Hyphuc_Payment_Status
{
    const PENDING           = 'pending';
    const PROCESSING        = 'processing';
    const SUCCESS           = 'success';
    const FAILED            = 'failed';
    const CANCELLED         = 'cancelled';
    const EXPIRED           = 'expired';
    const REFUNDED         = 'refunded';
    const PARTIAL_REFUNDED = 'partial_refunded';
    const INVALID           = 'invalid';

    /**
     * Kiểm tra trạng thái hợp lệ
     */
    public static function is_valid($status)
    {
        return in_array(
            $status,
            array(
                self::PENDING,
                self::PROCESSING,
                self::SUCCESS,
                self::FAILED,
                self::CANCELLED,
                self::EXPIRED,
                self::REFUNDED,
                self::PARTIAL_REFUNDED,
                self::INVALID,
            ),
            true
        );
    }

    /**
     * Danh sách tất cả trạng thái
     */
    public static function all()
    {
        return array(
            self::PENDING,
            self::PROCESSING,
            self::SUCCESS,
            self::FAILED,
            self::CANCELLED,
            self::EXPIRED,
            self::REFUNDED,
            self::PARTIAL_REFUNDED,
            self::INVALID,
        );
    }

    /**
     * Tên hiển thị tiếng Việt
     */
    public static function label($status)
    {
        $labels = array(
            self::PENDING           => 'Đang chờ thanh toán',
            self::PROCESSING        => 'Đang xử lý',
            self::SUCCESS           => 'Thanh toán thành công',
            self::FAILED            => 'Thanh toán thất bại',
            self::CANCELLED         => 'Đã hủy',
            self::EXPIRED           => 'Hết hạn',
            self::REFUNDED          => 'Đã hoàn tiền',
            self::PARTIAL_REFUNDED => 'Hoàn tiền một phần',
            self::INVALID           => 'Giao dịch không hợp lệ',
        );

        return isset($labels[$status])
            ? $labels[$status]
            : 'Không xác định';
    }
}