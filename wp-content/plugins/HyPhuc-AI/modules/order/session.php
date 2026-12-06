<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================
 * HYPHUC AI - ORDER SESSION
 * ==========================================================
 *
 * Quản lý trạng thái đơn hàng của khách trong phiên hiện tại.
 *
 * Session KHÔNG:
 * - Tính giá
 * - Kiểm tra giá
 * - Thêm sản phẩm vào cart
 * - Tự tạo WooCommerce ID
 *
 * Session CHỈ:
 * - Lưu trạng thái
 * - Đọc trạng thái
 * - Cập nhật trạng thái
 * - Reset trạng thái
 *
 * Flow:
 *
 * NEW
 * ↓
 * ORDERING
 * ↓
 * CONFIRMING
 * ↓
 * ADDED_TO_CART
 *
 * ==========================================================
 */

class Hyphuc_Order_Session
{

    /**
     * Tên key dùng để lưu Order State trong PHP session.
     */
    private const SESSION_KEY = 'hyphuc_order_state';


    /**
     * ======================================================
     * KHỞI TẠO SESSION
     * ======================================================
     *
     * WooCommerce đã có session riêng nên ưu tiên sử dụng
     * WC()->session thay vì $_SESSION của PHP.
     */
    private static function ensure_session()
    {

    /*
     * WooCommerce phải tồn tại.
     */
    if (
        !function_exists('WC') ||
        !WC()
    ) {
        return false;
    }


    /*
     * WooCommerce session phải được khởi tạo.
     */
    if (!WC()->session) {
        return false;
    }


    /*
     * ======================================================
     * QUAN TRỌNG CHO CHATBOT AJAX
     * ======================================================
     *
     * Khách chưa đăng nhập và chưa thêm sản phẩm vào cart
     * có thể chưa có WooCommerce session cookie.
     *
     * Nếu không tạo cookie:
     *
     * Request 1:
     * "em đặt trà sữa truyền thống"
     * → lưu được product trong request hiện tại.
     *
     * Request 2:
     * "đá riêng"
     * → WooCommerce có thể tạo session mới
     * → mất product.
     *
     * Vì vậy phải bảo đảm guest có session cookie.
     */
    if (
        method_exists(
            WC()->session,
            'has_session'
        ) &&
        method_exists(
            WC()->session,
            'set_customer_session_cookie'
        )
    ) {

        if (
            !WC()->session->has_session()
        ) {

            WC()->session
                ->set_customer_session_cookie(
                    true
                );
        }
    }


    return true;
    }


    /**
     * ======================================================
     * ORDER STATE MẶC ĐỊNH
     * ======================================================
     */
    private static function get_default_state()
    {

        return array(
            'status' => 'NEW',

            'intent' => null,

            'product' => array(
                'id'   => null,
                'name' => null,
            ),

            'options' => array(
                'type'     => null,
                'size'     => null,
                'sugar'    => null,
                'ice'      => null,
                'toppings' => array(),
                'topping_asked' => false,
            ),

            'browse_category' => null,
            'quantity' => null,
        );
    }


    /**
     * ======================================================
     * LẤY TOÀN BỘ ORDER STATE
     * ======================================================
     */
    public static function get()
    {

        if (!self::ensure_session()) {
            return self::get_default_state();
        }

        $state = WC()->session->get(
            self::SESSION_KEY
        );

        if (!is_array($state)) {

            $state = self::get_default_state();

            WC()->session->set(
                self::SESSION_KEY,
                $state
            );
        }

        return $state;
    }


    /**
     * ======================================================
     * GHI ĐÈ TOÀN BỘ ORDER STATE
     * ======================================================
     */
    public static function set($state)
    {

        if (!self::ensure_session()) {
            return false;
        }

        if (!is_array($state)) {
            return false;
        }

        WC()->session->set(
            self::SESSION_KEY,
            $state
        );

        return true;
    }


    /**
     * ======================================================
     * CẬP NHẬT MỘT PHẦN ORDER STATE
     * ======================================================
     *
     * Ví dụ:
     *
     * update(array(
     *     'status' => 'ORDERING'
     * ));
     *
     * hoặc:
     *
     * update(array(
     *     'quantity' => 2
     * ));
     */
    public static function update($data)
    {

        if (!is_array($data)) {
            return false;
        }

        $state = self::get();

        $state = self::merge_recursive(
            $state,
            $data
        );

        return self::set($state);
    }


    /**
     * ======================================================
     * MERGE STATE AN TOÀN
     * ======================================================
     */
    private static function merge_recursive(
        $current,
        $new
    ) {

        foreach ($new as $key => $value) {

            if (
                isset($current[$key]) &&
                is_array($current[$key]) &&
                is_array($value)
            ) {

                $current[$key] =
                    self::merge_recursive(
                        $current[$key],
                        $value
                    );

            } else {

                $current[$key] = $value;

            }
        }

        return $current;
    }


    /**
     * ======================================================
     * RESET ORDER STATE
     * ======================================================
     */
    public static function reset()
    {

        if (!self::ensure_session()) {
            return false;
        }

        WC()->session->set(
            self::SESSION_KEY,
            self::get_default_state()
        );

        return true;
    }


    /**
     * ======================================================
     * KIỂM TRA SESSION ĐÃ CÓ ORDER STATE CHƯA
     * ======================================================
     */
    public static function has_order()
    {

        if (!self::ensure_session()) {
            return false;
        }

        $state = WC()->session->get(
            self::SESSION_KEY
        );

        if (!is_array($state)) {
            return false;
        }


        /*
        * ======================================================
        * ĐÃ CHỌN SẢN PHẨM
        * ======================================================
        */
        if (
            !empty(
                $state['product']['id']
            )
        ) {
            return true;
        }


        /*
        * ======================================================
        * ĐANG XEM MENU CATEGORY
        * ======================================================
        *
        * Ví dụ:
        *
        * "cho em xem chè"
        * → browse_category = che
        *
        * Request tiếp theo:
        * "chè táo đỏ"
        *
        * vẫn phải tiếp tục vào Order Flow,
        * dù product chưa được chọn.
        */
        if (
            !empty(
                $state['browse_category']
            )
        ) {
            return true;
        }


        return false;
    }


    /**
     * ======================================================
     * LẤY MỘT GIÁ TRỊ TRONG STATE
     * ======================================================
     *
     * Ví dụ:
     *
     * Hyphuc_Order_Session::get_value('status');
     *
     * Hyphuc_Order_Session::get_value('product.id');
     */
    public static function get_value($path)
    {

        if (!is_string($path) || $path === '') {
            return null;
        }

        $state = self::get();

        $parts = explode(
            '.',
            $path
        );

        $value = $state;

        foreach ($parts as $part) {

            if (
                !is_array($value) ||
                !array_key_exists(
                    $part,
                    $value
                )
            ) {
                return null;
            }

            $value = $value[$part];
        }

        return $value;
    }
}