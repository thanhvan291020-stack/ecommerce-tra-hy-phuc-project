<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'hyphuc_ai_menu');

function hyphuc_ai_menu()
{
    add_menu_page(
        'HyPhuc AI',
        'HyPhuc AI',
        'manage_options',
        'hyphuc-ai',
        'hyphuc_ai_dashboard',
        'dashicons-format-chat',
        30
    );

    add_submenu_page(
        'hyphuc-ai',
        'Dashboard',
        'Dashboard',
        'manage_options',
        'hyphuc-ai',
        'hyphuc_ai_dashboard'
    );

    add_submenu_page(
        'hyphuc-ai',
        'Cài đặt',
        'Cài đặt',
        'manage_options',
        'hyphuc-ai-settings',
        'hyphuc_ai_settings_page'
    );
    
    add_submenu_page(
    'hyphuc-ai',
    'AI Test',
    'AI Test',
    'manage_options',
    'hyphuc-ai-test',
    'hyphuc_ai_test_page'
    );
}