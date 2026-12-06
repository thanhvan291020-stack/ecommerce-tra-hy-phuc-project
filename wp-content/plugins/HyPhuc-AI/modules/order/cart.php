<?php

if (!defined('ABSPATH')) {
    exit;
}


/*
 * ==========================================================
 * HYPHUC - THÊM OPTION VÀO CART ITEM
 * ==========================================================
 *
 * Lưu:
 * - Size
 * - Đường
 * - Đá
 * - Topping ID
 *
 * Giá topping luôn lấy từ WooCommerce,
 * không tin giá gửi từ trình duyệt.
 *
 * ==========================================================
 */


add_filter(
    'woocommerce_add_cart_item_data',
    'hyphuc_add_cart_item_data',
    10,
    3
);


function hyphuc_add_cart_item_data(
    $cart_item_data,
    $product_id,
    $variation_id
) {


    /*
     * ======================================================
     * SIZE
     * ======================================================
     */

    if (isset($_POST['hyphuc_size'])) {

        $size = sanitize_text_field(
            wp_unslash($_POST['hyphuc_size'])
        );


        /*
         * Giá size được xác thực
         * ở phía server.
         */

        $allowed_sizes = array(

            'S' => 0,

            'M' => 5000,

            'L' => 10000

        );


        if (isset($allowed_sizes[$size])) {

            $cart_item_data['hyphuc_size'] =
                $size;


            $cart_item_data['hyphuc_size_price'] =
                (float) $allowed_sizes[$size];

        }

    }


    /*
     * ======================================================
     * ĐƯỜNG
     * ======================================================
     */

    if (isset($_POST['hyphuc_sugar'])) {

        $sugar = sanitize_text_field(
            wp_unslash($_POST['hyphuc_sugar'])
        );


        $allowed_sugar = array(

            '100%',
            'less',
            'none'

        );


        if (
            in_array(
                $sugar,
                $allowed_sugar,
                true
            )
        ) {

            $cart_item_data['hyphuc_sugar'] =
                $sugar;

        }

    }


    /*
     * ======================================================
     * ĐÁ
     * ======================================================
     */

    if (isset($_POST['hyphuc_ice'])) {

        $ice = sanitize_text_field(
            wp_unslash($_POST['hyphuc_ice'])
        );


        $allowed_ice = array(

            'normal',
            'less',
            'none'

        );


        if (
            in_array(
                $ice,
                $allowed_ice,
                true
            )
        ) {

            $cart_item_data['hyphuc_ice'] =
                $ice;

        }

    }


    /*
     * ======================================================
     * TOPPING
     * ======================================================
     *
     * Renderer gửi:
     *
     * hyphuc_topping[] = PRODUCT ID
     *
     * Ở đây:
     *
     * ID
     * ↓
     * wc_get_product()
     * ↓
     * kiểm tra danh mục Topping
     * ↓
     * lưu ID hợp lệ
     *
     * KHÔNG lấy giá từ data-price của JS.
     *
     * ======================================================
     */

    $current_product = wc_get_product($product_id);

    $allow_topping = true;

    if ($current_product) {

        if (
            $current_product->get_name() ===
            'Trà Sữa Dịu Nhẹ'
        ) {

            $allow_topping = false;

        }

    }


    if (
        $allow_topping &&
        isset($_POST['hyphuc_topping']) &&
        is_array($_POST['hyphuc_topping'])
    ) {

        $topping_ids = array();


        foreach (
            $_POST['hyphuc_topping']
            as $topping_id
        ) {

            $topping_id = absint(
                $topping_id
            );


            if (!$topping_id) {
                continue;
            }


            $topping_product =
                wc_get_product(
                    $topping_id
                );


            if (!$topping_product) {
                continue;
            }


            /*
             * Chỉ cho phép sản phẩm
             * thuộc danh mục Topping.
             */

            if (
                !has_term(
                    'topping',
                    'product_cat',
                    $topping_id
                )
            ) {

                continue;

            }


            /*
             * Chỉ cho phép sản phẩm
             * đang publish.
             */

            if (
                $topping_product->get_status()
                !== 'publish'
            ) {

                continue;

            }


            $topping_ids[] =
                $topping_id;

        }


        /*
         * Loại ID trùng.
         */

        $topping_ids =
            array_values(
                array_unique(
                    $topping_ids
                )
            );


        if (!empty($topping_ids)) {

            $cart_item_data['hyphuc_toppings'] =
                $topping_ids;

        }

    }


    /*
     * ======================================================
     * TÍNH TỔNG GIÁ OPTION
     * ======================================================
     */

    $extra_price = 0;


    /*
     * SIZE
     */

    if (
        isset(
            $cart_item_data[
                'hyphuc_size_price'
            ]
        )
    ) {

        $extra_price +=
            (float)
            $cart_item_data[
                'hyphuc_size_price'
            ];

    }


    /*
     * TOPPING
     *
     * Lấy giá thật từ WooCommerce.
     */

    if (
        !empty(
            $cart_item_data[
                'hyphuc_toppings'
            ]
        )
    ) {

        foreach (
            $cart_item_data[
                'hyphuc_toppings'
            ]
            as $topping_id
        ) {

            $topping_product =
                wc_get_product(
                    $topping_id
                );


            if (!$topping_product) {
                continue;
            }


            $topping_price =
                (float)
                $topping_product->get_price();


            if ($topping_price > 0) {

                $extra_price +=
                    $topping_price;

            }

        }

    }


    /*
     * Lưu tổng tiền option.
     */

    $cart_item_data['hyphuc_extra_price'] =
        $extra_price;


    /*
     * ======================================================
     * UNIQUE KEY
     * ======================================================
     *
     * Cùng một sản phẩm nhưng:
     *
     * Size M
     * khác
     * Size L
     *
     * hoặc topping khác nhau
     *
     * thì WooCommerce không gộp chung.
     *
     * ======================================================
     */

    $cart_item_data['hyphuc_unique_key'] =
        md5(
            microtime(true) .
            wp_rand()
        );


    return $cart_item_data;

}


/*
 * ==========================================================
 * KHÔI PHỤC DỮ LIỆU KHI CART ĐƯỢC LOAD
 * ==========================================================
 *
 * WooCommerce có thể load lại cart từ session.
 *
 * ==========================================================
 */

add_filter(
    'woocommerce_get_cart_item_from_session',
    'hyphuc_get_cart_item_from_session',
    10,
    2
);


function hyphuc_get_cart_item_from_session(
    $cart_item,
    $values
) {

    $keys = array(

        'hyphuc_size',
        'hyphuc_size_price',
        'hyphuc_sugar',
        'hyphuc_ice',
        'hyphuc_toppings',
        'hyphuc_extra_price',
        'hyphuc_unique_key'

    );


    foreach ($keys as $key) {

        if (isset($values[$key])) {

            $cart_item[$key] =
                $values[$key];

        }

    }


    return $cart_item;

}


/*
 * ==========================================================
 * THAY ĐỔI GIÁ THẬT TRONG CART
 * ==========================================================
 */


add_action(
    'woocommerce_before_calculate_totals',
    'hyphuc_set_cart_item_price',
    20
);


function hyphuc_set_cart_item_price(
    $cart
) {


    /*
     * Không chạy trong admin bình thường.
     */

    if (
        is_admin() &&
        !defined('DOING_AJAX')
    ) {

        return;

    }


    if (!$cart) {
        return;
    }


    /*
     * Tránh xử lý nhiều lần
     * trong cùng request.
     */

    static $running = false;


    if ($running) {
        return;
    }


    $running = true;


    foreach (
        $cart->get_cart()
        as $cart_item_key => $cart_item
    ) {


        /*
         * Chỉ xử lý sản phẩm
         * có option Hỷ Phúc.
         */

        if (
            !isset(
                $cart_item[
                    'hyphuc_extra_price'
                ]
            )
        ) {

            continue;

        }


        if (
            !isset(
                $cart_item['data']
            )
        ) {

            continue;

        }


        $product =
            $cart_item['data'];


        if (!$product) {
            continue;
        }


        /*
         * ==================================================
         * LẤY GIÁ GỐC THẬT
         * ==================================================
         *
         * Không dùng:
         *
         * $product->get_price()
         *
         * vì giá này có thể đã bị
         * thay đổi trong quá trình
         * WooCommerce tính Cart.
         *
         * ==================================================
         */

        $product_id =
            $product->get_id();


        $original_product =
            wc_get_product(
                $product_id
            );


        if (!$original_product) {
            continue;
        }


        $base_price =
            (float)
            $original_product->get_price();


        /*
         * ==================================================
         * TÍNH LẠI GIÁ TOPPING TỪ WOOCOMMERCE
         * ==================================================
         *
         * Không chỉ tin vào
         * hyphuc_extra_price được lưu.
         *
         * Mỗi lần tính Cart,
         * lấy lại giá topping thật.
         *
         * ==================================================
         */

        $size_price = 0;

        $topping_price = 0;


        /*
         * SIZE
         */

        if (
            !empty(
                $cart_item[
                    'hyphuc_size'
                ]
            )
        ) {

            $size =
                $cart_item[
                    'hyphuc_size'
                ];


            $allowed_sizes = array(

                'S' => 0,

                'M' => 5000,

                'L' => 10000

            );


            if (
                isset(
                    $allowed_sizes[$size]
                )
            ) {

                $size_price =
                    (float)
                    $allowed_sizes[$size];

            }

        }


        /*
         * TOPPING
         */

        $allow_topping = true;

        if (
            $original_product->get_name() ===
            'Trà Sữa Dịu Nhẹ'
        ) {

            $allow_topping = false;

        }


        if (
            $allow_topping &&
            !empty(
                $cart_item[
                    'hyphuc_toppings'
                ]
            )
        ) {

            foreach (
                $cart_item[
                    'hyphuc_toppings'
                ]
                as $topping_id
            ) {

                $topping_product =
                    wc_get_product(
                        $topping_id
                    );


                if (!$topping_product) {
                    continue;
                }


                /*
                 * Kiểm tra lại danh mục.
                 */

                if (
                    !has_term(
                        'topping',
                        'product_cat',
                        $topping_id
                    )
                ) {

                    continue;

                }


                $topping_price +=
                    (float)
                    $topping_product->get_price();

            }

        }


        /*
         * ==================================================
         * GIÁ CUỐI
         * ==================================================
         */

        $final_price =
            $base_price +
            $size_price +
            $topping_price;


        /*
         * Gán giá thật cho Cart Item.
         */

        $product->set_price(
            $final_price
        );

    }


    $running = false;

}


/*
 * ==========================================================
 * HIỂN THỊ OPTION TRONG GIỎ HÀNG
 * ==========================================================
 */


add_filter(
    'woocommerce_get_item_data',
    'hyphuc_display_cart_item_data',
    10,
    2
);


function hyphuc_display_cart_item_data(
    $item_data,
    $cart_item
) {


    /*
     * ======================================================
     * SIZE
     * ======================================================
     */

    if (
        !empty(
            $cart_item[
                'hyphuc_size'
            ]
        )
    ) {

        $size_text =
            $cart_item[
                'hyphuc_size'
            ];


        $item_data[] = array(

            'key' =>
                'Size',

            'value' =>
                esc_html(
                    $size_text
                )

        );

    }


    /*
     * ======================================================
     * ĐƯỜNG
     * ======================================================
     */

    if (
    !empty(
        $cart_item[
            'hyphuc_sugar'
        ]
    )
        ) {

            $sugar_labels = array(

                '100%' => '100% đường',

                'less' => 'Ít đường',

                'none' => 'Không đường'

            );


            $sugar_value =
                $cart_item['hyphuc_sugar'];


            if (
                isset(
                    $sugar_labels[$sugar_value]
                )
            ) {

                $sugar_value =
                    $sugar_labels[$sugar_value];

            }


            $item_data[] = array(

                'key' =>
                    'Đường',

                'value' =>
                    esc_html(
                        $sugar_value
                    )

            );

        }


    /*
     * ======================================================
     * ĐÁ
     * ======================================================
     */

    if (
    !empty(
        $cart_item[
            'hyphuc_ice'
        ]
    )
    ) {

        $ice_labels = array(

            'normal' => '100% đá',

            'less' => 'Ít đá',

            'none' => 'Không đá'

        );


        $ice_value =
            $cart_item['hyphuc_ice'];


        if (
            isset(
                $ice_labels[$ice_value]
            )
        ) {

            $ice_value =
                $ice_labels[$ice_value];

        }


        $item_data[] = array(

            'key' =>
                'Đá',

            'value' =>
                esc_html(
                    $ice_value
                )

        );

    }


    /*
     * ======================================================
     * TOPPING
     * ======================================================
     */

    if (
        !empty(
            $cart_item[
                'hyphuc_toppings'
            ]
        )
    ) {

        $topping_names = array();


        foreach (
            $cart_item[
                'hyphuc_toppings'
            ]
            as $topping_id
        ) {

            $topping_product =
                wc_get_product(
                    $topping_id
                );


            if (!$topping_product) {
                continue;
            }


            $topping_names[] =
                $topping_product->get_name();

        }


        if (!empty($topping_names)) {

            $item_data[] = array(

                'key' =>
                    'Topping',

                'value' =>
                    esc_html(
                        implode(
                            ', ',
                            $topping_names
                        )
                    )

            );

        }

    }


    return $item_data;

}


/*
 * ==========================================================
 * LƯU OPTION VÀO ĐƠN HÀNG
 * ==========================================================
 */


add_action(
    'woocommerce_checkout_create_order_line_item',
    'hyphuc_save_order_item_data',
    10,
    4
);


function hyphuc_save_order_item_data(
    $item,
    $cart_item_key,
    $values,
    $order
) {


    /*
     * ======================================================
     * SIZE
     * ======================================================
     */

    if (
        !empty(
            $values[
                'hyphuc_size'
            ]
        )
    ) {

        $item->add_meta_data(

            'Size',

            $values[
                'hyphuc_size'
            ],

            true

        );

    }


    /*
     * ======================================================
     * ĐƯỜNG
     * ======================================================
     */

    if (
        !empty(
            $values[
                'hyphuc_sugar'
            ]
        )
    ) {

        $item->add_meta_data(

            'Đường',

            $values[
                'hyphuc_sugar'
            ],

            true

        );

    }


    /*
     * ======================================================
     * ĐÁ
     * ======================================================
     */

    if (
        !empty(
            $values[
                'hyphuc_ice'
            ]
        )
    ) {

        $item->add_meta_data(

            'Đá',

            $values[
                'hyphuc_ice'
            ],

            true

        );

    }


    /*
     * ======================================================
     * TOPPING
     * ======================================================
     */

    if (
        !empty(
            $values[
                'hyphuc_toppings'
            ]
        )
    ) {

        $topping_names = array();


        foreach (
            $values[
                'hyphuc_toppings'
            ]
            as $topping_id
        ) {

            $topping_product =
                wc_get_product(
                    $topping_id
                );


            if (!$topping_product) {
                continue;
            }


            $topping_names[] =
                $topping_product->get_name();

        }


        if (!empty($topping_names)) {

            $item->add_meta_data(

                'Topping',

                implode(
                    ', ',
                    $topping_names
                ),

                true

            );

        }

    }

}