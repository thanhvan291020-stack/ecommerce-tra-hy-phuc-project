<?php

if (!defined('ABSPATH')) {
    exit;
}

class HyPhuc_AI_Dashboard
{
    public function get_modules()
    {
        return array(

            array(
                'name' => 'Dashboard',
                'status' => '✅ Hoàn thành'
            ),

            array(
                'name' => 'Cấu trúc Plugin',
                'status' => '✅ Hoàn thành'
            ),

            array(
                'name' => 'Knowledge Builder',
                'status' => '⏳ Đang phát triển'
            ),

            array(
                'name' => 'WooCommerce Connector',
                'status' => '⏳ Chưa hoàn thành'
            ),

            array(
                'name' => 'RAG Engine',
                'status' => '⏳ Chưa hoàn thành'
            ),

            array(
                'name' => 'Gemini AI',
                'status' => '⏳ Chưa hoàn thành'
            ),

            array(
                'name' => 'Chat Widget',
                'status' => '⏳ Chưa hoàn thành'
            )

        );
    }
}