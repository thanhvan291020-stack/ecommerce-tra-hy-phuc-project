<?php

if (!defined('ABSPATH')) {
    exit;
}

class Hyphuc_Menu_Loader
{

    public static function load_product_menu($product_id)
    {

        /*
         * ==========================================================
         * TOPPING
         * ==========================================================
         */

        $toppings = array();

        /*
         * Lấy sản phẩm hiện tại
         */
        $current_product = wc_get_product($product_id);

        /*
         * Mặc định cho phép topping
         */
        $allow_topping = true;

        /*
         * ==========================================================
         * TRÀ SỮA DỊU NHẸ KHÔNG CÓ TOPPING
         * ==========================================================
         */

        if ($current_product) {

            $current_product_name = $current_product->get_name();

            if (
                $current_product_name === 'Trà Sữa Dịu Nhẹ'
            ) {

                $allow_topping = false;

            }

        }


        /*
         * ==========================================================
         * LẤY TOPPING TỪ WOOCOMMERCE
         * Chỉ lấy khi sản phẩm được phép chọn topping
         * ==========================================================
         */

        if ($allow_topping) {

            $products = wc_get_products(array(
                'status'   => 'publish',
                'limit'    => -1,
                'category' => array('topping'),
                'orderby'  => 'menu_order',
                'order'    => 'ASC',
            ));

            foreach ($products as $topping_product) {

                $toppings[] = array(
                    'id'    => $topping_product->get_id(),
                    'name'  => $topping_product->get_name(),
                    'price' => (float) $topping_product->get_price()
                );

            }

        }


        /*
         * ==========================================================
         * MENU ORDER
         * ==========================================================
         */

        return array(

            /*
             * ======================================================
             * LOẠI ĐỒ UỐNG
             * ======================================================
             */

            'type' => array(

                array(
                    'value' => 'cold',
                    'label' => 'Lạnh'
                ),

                array(
                    'value' => 'hot',
                    'label' => 'Nóng'
                ),

                array(
                    'value' => 'separate_ice',
                    'label' => 'Đá Riêng'
                )

            ),


            /*
             * ======================================================
             * SIZE
             * ======================================================
             *
             * Giá chỉ dùng để tính tiền.
             * Không hiển thị trực tiếp trên nút size.
             */

            'size' => array(

                array(
                    'value' => 'S',
                    'label' => 'S',
                    'price' => 0
                ),

                array(
                    'value' => 'M',
                    'label' => 'M',
                    'price' => 5000
                ),

                array(
                    'value' => 'L',
                    'label' => 'L',
                    'price' => 10000
                )

            ),


            /*
             * ======================================================
             * ĐƯỜNG
             * ======================================================
             */

            'sugar' => array(

                array(
                    'value' => '100%',
                    'label' => '100% đường'
                ),

                array(
                    'value' => 'less',
                    'label' => 'Ít đường'
                ),

                array(
                    'value' => 'none',
                    'label' => 'Không đường'
                )

            ),


            /*
             * ======================================================
             * ĐÁ
             * ======================================================
             */

            'ice' => array(

                array(
                    'value' => 'normal',
                    'label' => '100% đá'
                ),

                array(
                    'value' => 'less',
                    'label' => 'Ít đá'
                ),

                array(
                    'value' => 'none',
                    'label' => 'Không đá'
                )

            ),


            /*
             * ======================================================
             * TOPPING
             * ======================================================
             */

            'topping' => $toppings,

            'config' => array(

                'allow_type'     => true,
                'allow_size'     => true,
                'allow_sugar'    => true,
                'allow_ice'      => true,
                'allow_topping'  => $allow_topping

            )

        );

    }

}


