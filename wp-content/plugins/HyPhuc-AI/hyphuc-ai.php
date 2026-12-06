<?php
/**
 * Plugin Name: HyPhuc A.I - Trợ lý ảo
 * Plugin URI: https://trahyphuc.com
 * Description: Trợ lý ảo hỗ trợ tư vấn sản phẩm và đặt hàng trên website Trà Hỷ Phúc.
 * Version: 0.3.3
 * Author: Nguyễn Phi Long
 * Author URI: https://trahyphuc.com
 * License: GPL-2.0-or-later
 * Text Domain: hyphuc-ai
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HYPHUC_AI_VERSION', '0.3.3');
define('HYPHUC_AI_PATH', plugin_dir_path(__FILE__));
define('HYPHUC_AI_URL', plugin_dir_url(__FILE__));

require_once HYPHUC_AI_PATH . 'includes/loader.php';