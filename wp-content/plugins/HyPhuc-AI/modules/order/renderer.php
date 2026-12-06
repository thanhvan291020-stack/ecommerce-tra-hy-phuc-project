<?php

if (!defined('ABSPATH')) {
    exit;
}


/**
 * =========================================================
 * HYPHUC AI - PRODUCT ORDER MENU
 * =========================================================
 */

function hyphuc_render_product_menu()
{
    global $product;

    /*
     * Không có product thì dừng
     */
    if (!$product) {
        return;
    }


    /*
     * =====================================================
     * LẤY MENU CỦA SẢN PHẨM
     * =====================================================
     */

    $menu = Hyphuc_Menu_Loader::load_product_menu(
        $product->get_id()
    );


    /*
     * =====================================================
     * GIÁ SẢN PHẨM
     * =====================================================
     */

    $base_price = (float) $product->get_price();

    ?>

    <div
        class="hyphuc-order-box"
        data-product-id="<?php echo esc_attr($product->get_id()); ?>"
        data-base-price="<?php echo esc_attr($base_price); ?>"
    >


        <!-- =====================================================
             LOẠI
        ====================================================== -->

        <div class="hyphuc-option-group">

            <h3>🌡️ Chọn loại</h3>

            <div class="hyphuc-choice-grid hyphuc-type-grid">

                <?php foreach ($menu['type'] as $index => $type): ?>

                    <label class="hyphuc-choice-card">

                        <input
                            type="radio"
                            name="hyphuc_type"
                            value="<?php echo esc_attr($type['value']); ?>"
                            <?php checked($index, 0); ?>
                        >

                        <span>
                            <?php echo esc_html($type['label']); ?>
                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- =====================================================
             SIZE
        ====================================================== -->

        <div class="hyphuc-option-group">

            <h3>🥤 Chọn size</h3>

            <div class="hyphuc-choice-grid hyphuc-size-grid">

                <?php foreach ($menu['size'] as $index => $size): ?>

                    <label class="hyphuc-choice-card hyphuc-size-card">

                        <input
                            type="radio"
                            name="hyphuc_size"
                            value="<?php echo esc_attr($size['value']); ?>"
                            data-price="<?php echo esc_attr($size['price']); ?>"
                            <?php checked($index, 0); ?>
                        >

                        <span>
                            <?php echo esc_html($size['label']); ?>
                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- =====================================================
             ĐƯỜNG
        ====================================================== -->

        <div class="hyphuc-option-group">

            <h3>🍬 Chọn đường</h3>

            <div class="hyphuc-choice-grid hyphuc-sugar-grid">

                <?php foreach ($menu['sugar'] as $index => $sugar): ?>

                    <label class="hyphuc-choice-card">

                        <input
                            type="radio"
                            name="hyphuc_sugar"
                            value="<?php echo esc_attr($sugar['value']); ?>"
                            <?php checked($index, 0); ?>
                        >

                        <span>
                            <?php echo esc_html($sugar['label']); ?>
                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- =====================================================
             ĐÁ
        ====================================================== -->

        <div class="hyphuc-option-group hyphuc-ice-group">

            <h3>🧊 Chọn đá</h3>

            <div class="hyphuc-choice-grid hyphuc-ice-grid">

                <?php foreach ($menu['ice'] as $index => $ice): ?>

                    <label class="hyphuc-choice-card">

                        <input
                            type="radio"
                            name="hyphuc_ice"
                            value="<?php echo esc_attr($ice['value']); ?>"
                            <?php checked($index, 0); ?>
                        >

                        <span>
                            <?php echo esc_html($ice['label']); ?>
                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- =====================================================
             TOPPING
        ====================================================== -->

        <?php if ($menu['config']['allow_topping']): ?>

            <div class="hyphuc-option-group">

                <h3>🍮 Chọn topping</h3>

                <div class="hyphuc-topping-selector">


                    <!-- NÚT DROPDOWN -->

                    <button
                        type="button"
                        class="hyphuc-topping-toggle"
                        aria-expanded="false"
                    >

                        <span class="hyphuc-topping-label">
                            Chọn topping
                        </span>

                        <span class="hyphuc-topping-arrow">
                            ▼
                        </span>

                    </button>


                    <!-- DROPDOWN -->

                    <div class="hyphuc-topping-dropdown">

                        <?php if (!empty($menu['topping'])): ?>

                            <?php foreach ($menu['topping'] as $tp): ?>

                                <label class="hyphuc-topping-option">

                                    <input
                                        type="checkbox"
                                        name="hyphuc_topping[]"
                                        value="<?php echo esc_attr($tp['id']); ?>"
                                        data-name="<?php echo esc_attr($tp['name']); ?>"
                                        data-price="<?php echo esc_attr($tp['price']); ?>"
                                    >

                                    <span class="hyphuc-topping-name">
                                        <?php echo esc_html($tp['name']); ?>
                                    </span>

                                    <?php if ((float) $tp['price'] > 0): ?>

                                        <small>
                                            +<?php echo esc_html(
                                                number_format(
                                                    $tp['price'] / 1000,
                                                    0
                                                )
                                            ); ?>k
                                        </small>

                                    <?php endif; ?>

                                </label>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="hyphuc-no-topping">
                                Chưa có topping.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- TOPPING ĐÃ CHỌN -->

                <div class="hyphuc-selected-toppings"></div>

            </div>

        <?php endif; ?>


        <!-- =====================================================
             TẠM TÍNH
        ====================================================== -->

        <div class="hyphuc-price-card">

            <!-- HEADER -->

            <div class="hyphuc-price-header">

                <span>
                    Tạm tính
                </span>

            </div>


            <!-- PRICE LIST -->

            <div class="hyphuc-price-list">


                <!-- =================================================
                     GIÁ GỐC
                ================================================== -->

                <div class="hyphuc-price-row">

                    <span>
                        Giá sản phẩm
                    </span>

                    <strong class="hyphuc-base-price">
                        <?php echo esc_html(
                            number_format($base_price)
                        ); ?>đ
                    </strong>

                </div>


                <!-- =================================================
                     SIZE
                ================================================== -->

                <div class="hyphuc-price-row">

                    <span>
                        Size
                    </span>

                    <strong class="hyphuc-size-price">
                        +0đ
                    </strong>

                </div>


                <!-- =================================================
                     TOPPING
                ================================================== -->

                <div class="hyphuc-price-row">

                    <span>
                        Topping
                    </span>

                    <strong class="hyphuc-topping-price">
                        +0đ
                    </strong>

                </div>


                <!-- =================================================
                     SỐ LƯỢNG
                     CHỈ HIỂN THỊ
                ================================================== -->

                <div class="hyphuc-price-row hyphuc-quantity-row">

                    <span>
                        Số lượng
                    </span>

                    <div class="hyphuc-quantity-control">

                        <input
                            type="number"
                            class="hyphuc-quantity-input"
                            value="1"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            aria-label="Số lượng"
                            readonly
                        >

                    </div>

                </div>

            </div>


            <!-- =================================================
                 TỔNG
            ================================================== -->

            <div class="hyphuc-price-total">

                <span>
                    Thành tiền
                </span>

                <strong>

                    <span class="hyphuc-total-price">
                        <?php echo esc_html(
                            number_format($base_price)
                        ); ?>
                    </span>đ

                </strong>

            </div>

        </div>


    </div>

    <?php
}


/**
 * =========================================================
 * RENDER MENU TRƯỚC NÚT ADD TO CART
 * =========================================================
 */

add_action(
    'woocommerce_before_add_to_cart_button',
    'hyphuc_render_product_menu'
);


/**
 * =========================================================
 * ĐỔI TEXT NÚT ADD TO CART
 * =========================================================
 */

function hyphuc_custom_add_to_cart_text($text)
{
    return 'Thêm vào giỏ';
}

add_filter(
    'woocommerce_product_single_add_to_cart_text',
    'hyphuc_custom_add_to_cart_text'
);
