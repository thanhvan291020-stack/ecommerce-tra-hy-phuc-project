<?php

if (!defined('ABSPATH')) {
    exit;
}


/**
 * ==========================================================
 * HYPHUC ORDER CHECKOUT
 * ==========================================================
 *
 * Nhiệm vụ:
 *
 * Order Flow
 *     ↓
 * Order State
 *     ↓
 * WooCommerce Cart
 *
 * File này KHÔNG tự tính giá.
 *
 * Giá và option sẽ tiếp tục được
 * cart.php xác thực ở phía server.
 *
 * ==========================================================
 */

class Hyphuc_Order_Checkout
{

    /**
     * Thêm đơn hàng từ Order State vào WooCommerce Cart.
     *
     * @param array $state
     *
     * @return array
     */
    public static function add_to_cart($state)
    {

        /*
         * ==================================================
         * 1. KIỂM TRA CART
         * ==================================================
         */

        if (
            !function_exists('WC') ||
            !WC() ||
            !WC()->cart
        ) {

            return array(
                'success' => false,
                'message' => 'Giỏ hàng WooCommerce chưa sẵn sàng.'
            );

        }


        /*
         * ==================================================
         * 2. KIỂM TRA STATE
         * ==================================================
         */

        if (
            !is_array($state)
        ) {

            return array(
                'success' => false,
                'message' => 'Dữ liệu đơn hàng không hợp lệ.'
            );

        }


        /*
         * ==================================================
         * 3. LẤY PRODUCT ID
         * ==================================================
         */

        $product_id = 0;

        if (
            isset($state['product']['id'])
        ) {

            $product_id =
                absint(
                    $state['product']['id']
                );

        }


        if (
            $product_id <= 0
        ) {

            return array(
                'success' => false,
                'message' => 'Chưa xác định được sản phẩm.'
            );

        }


        /*
         * ==================================================
         * 4. KIỂM TRA PRODUCT
         * ==================================================
         */

        $product =
            wc_get_product(
                $product_id
            );


        if (
            !$product
        ) {

            return array(
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm.'
            );

        }


        if (
            !$product->is_purchasable()
        ) {

            return array(
                'success' => false,
                'message' => 'Sản phẩm hiện không thể đặt mua.'
            );

        }


        /*
         * ==================================================
         * 5. LẤY QUANTITY
         * ==================================================
         */

        $quantity = 1;

        if (
            isset($state['quantity'])
        ) {

            $quantity =
                absint(
                    $state['quantity']
                );

        }


        if (
            $quantity < 1
        ) {

            $quantity = 1;

        }


        /*
         * ==================================================
         * 6. CHUẨN BỊ CART ITEM DATA
         * ==================================================
         *
         * Không truyền giá vào đây.
         *
         * cart.php sẽ tiếp tục kiểm tra:
         *
         * - Size
         * - Sugar
         * - Ice
         * - Topping
         *
         * ==================================================
         */

        $cart_item_data = array();


        /*
         * ==================================================
         * 7. SIZE
         * ==================================================
         */

        if (
            isset(
                $state['options']['size']
            )
        ) {

            $cart_item_data['hyphuc_size'] =
                sanitize_text_field(
                    $state['options']['size']
                );

        }


        /*
         * ==================================================
         * 8. SUGAR
         * ==================================================
         */

        if (
            isset(
                $state['options']['sugar']
            )
        ) {

            $cart_item_data['hyphuc_sugar'] =
                sanitize_text_field(
                    $state['options']['sugar']
                );

        }


        /*
         * ==================================================
         * 9. ICE
         * ==================================================
         */

        if (
            isset(
                $state['options']['ice']
            )
        ) {

            $ice =
                $state['options']['ice'];

            /*
             * Nóng không có đá.
             */
            if (
                isset(
                    $state['options']['type']
                ) &&
                $state['options']['type'] === 'hot'
            ) {

                $ice = null;

            }

            if (
                $ice !== null &&
                $ice !== ''
            ) {

                $cart_item_data['hyphuc_ice'] =
                    sanitize_text_field(
                        $ice
                    );

            }

        }


        /*
         * ==================================================
         * 10. TYPE
         * ==================================================
         */

        if (
            isset(
                $state['options']['type']
            )
        ) {

            $cart_item_data['hyphuc_type'] =
                sanitize_text_field(
                    $state['options']['type']
                );

        }


        /*
         * ==================================================
         * 11. TOPPINGS
         * ==================================================
         */

        $toppings = array();

        if (
            isset(
                $state['options']['toppings']
            ) &&
            is_array(
                $state['options']['toppings']
            )
        ) {

            foreach (
                $state['options']['toppings']
                as $topping_id
            ) {

                $topping_id =
                    absint(
                        $topping_id
                    );

                if (
                    $topping_id > 0
                ) {

                    $toppings[] =
                        $topping_id;

                }

            }

        }


        if (
            !empty($toppings)
        ) {

            $cart_item_data['hyphuc_toppings'] =
                array_values(
                    array_unique(
                        $toppings
                    )
                );

        }


        /*
         * ==================================================
         * 12. THÊM VÀO WOOCOMMERCE CART
         * ==================================================
         */

        $cart_item_key =
            WC()->cart->add_to_cart(
                $product_id,
                $quantity,
                0,
                array(),
                $cart_item_data
            );


        /*
         * ==================================================
         * 13. KIỂM TRA KẾT QUẢ
         * ==================================================
         */

        if (
            !$cart_item_key
        ) {

            return array(
                'success' => false,
                'message' => 'Không thể thêm sản phẩm vào giỏ hàng.'
            );

        }


        /*
         * ==================================================
         * 14. TRẢ KẾT QUẢ
         * ==================================================
         */

        return array(
            'success' => true,
            'message' => 'Đã thêm món vào giỏ hàng.',
            'cart_item_key' => $cart_item_key
        );
    }
}