<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action(
    'woocommerce_before_add_to_cart_button',
    'hyphuc_render_product_menu'
);