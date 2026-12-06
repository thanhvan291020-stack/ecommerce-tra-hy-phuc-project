<?php

if (!defined('ABSPATH')) {
    exit;
}

class HyPhuc_AI_Knowledge
{
    public function get_products()
    {
        if (!class_exists('WooCommerce')) {
            return array();
        }

        return wc_get_products(array(
            'status' => 'publish',
            'limit' => -1
        ));
    }

    public function get_total_products()
    {
        return count($this->get_products());
    }
}