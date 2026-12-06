<?php
/**
 * Plugin Name: HyPhuc Payment - Cổng thanh toán đa phương thức
 * Plugin URI: https://trahyphuc.com
 * Description: Cổng thanh toán điện tử đa phương thức cho website Trà Hỷ Phúc.
 * Version: 1.3.0
 * Author: Nguyễn Phi Long
 * Author URI: https://trahyphuc.com
 * Text Domain: hyphuc-payment-gateway
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin constants
 */
define('HYPHUC_PAYMENT_VERSION', '1.3.0');
define('HYPHUC_PAYMENT_FILE', __FILE__);
define('HYPHUC_PAYMENT_PATH', plugin_dir_path(__FILE__));
define('HYPHUC_PAYMENT_URL', plugin_dir_url(__FILE__));

/**
 * Kiểm tra WooCommerce
 */
function hyphuc_payment_check_woocommerce()
{
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            ?>
            <div class="notice notice-error">
                <p>
                    <strong>HyPhuc Payment Gateway</strong>
                    yêu cầu WooCommerce phải được kích hoạt.
                </p>
            </div>
            <?php
        });

        return false;
    }

    return true;
}

/**
 * Đăng ký Autoloader
 */
require_once HYPHUC_PAYMENT_PATH . 'includes/core/class-autoloader.php';

Hyphuc_Payment_Autoloader::register();


/**
 * Khởi động plugin
 */
function hyphuc_payment_init()
{
    if (!hyphuc_payment_check_woocommerce()) {
        return;
    }

    /**
     * Khởi tạo Payment Manager và đăng ký
     * VNPay + SePay + PayPal + 2C2P.
     */
    if (
        class_exists('Hyphuc_Payment_Status') &&
        class_exists('Hyphuc_Payment_Transaction') &&
        class_exists('Hyphuc_Payment_Logger') &&
        class_exists('Hyphuc_Payment_Manager') &&
        class_exists('Hyphuc_Vnpay') &&
        class_exists('Hyphuc_SePay_Config') &&
        class_exists('Hyphuc_SePay') &&
        class_exists('Hyphuc_PayPal_Config') &&
        class_exists('Hyphuc_PayPal')&&
        class_exists('Hyphuc_2C2P_Config') &&
        class_exists('Hyphuc_2C2P')
    ) {
        /**
         * Khởi tạo VNPay Gateway Engine.
         */
        $vnpay = new Hyphuc_Vnpay();

        /**
         * Khởi tạo SePay Gateway Engine.
         *
         * Cấu hình tài khoản ngân hàng sẽ được
         * WooCommerce Gateway truyền vào khi checkout.
         *
         * Instance tại Payment Manager dùng để đăng ký
         * engine SePay vào Core.
         */
        $sepay = new Hyphuc_SePay();

        /**
         * Khởi tạo PayPal Gateway Engine.
         */
        $paypal = new Hyphuc_PayPal();

        /**
         * Khởi tạo 2C2P Gateway Engine.
         */
        $twoc2p = new Hyphuc_2C2P();

        /**
         * TEST VNPay Config.
         */
        if (class_exists('Hyphuc_VNPay_Config')) {
            Hyphuc_Payment_Logger::info(
                'VNPay Config hoạt động bình thường.',
                array(
                    'configured' =>
                        Hyphuc_VNPay_Config::is_configured(),

                    'tmn_code' =>
                        Hyphuc_VNPay_Config::get_tmn_code(),

                    'version' =>
                        Hyphuc_VNPay_Config::get_version(),

                    'command' =>
                        Hyphuc_VNPay_Config::get_command(),

                    'currency' =>
                        Hyphuc_VNPay_Config::get_currency(),
                )
            );
        }

        /**
         * Đăng ký các Gateway Engine
         * vào Payment Manager.
         */
        Hyphuc_Payment_Manager::register_gateway(
            $vnpay
        );

        Hyphuc_Payment_Manager::register_gateway(
            $sepay
        );

        Hyphuc_Payment_Manager::register_gateway(
            $paypal
        );

        Hyphuc_Payment_Manager::register_gateway(
            $twoc2p
        );

        /**
         * Ghi log kiểm tra Core.
         */
        Hyphuc_Payment_Logger::info(
            'HyPhuc Payment Gateway Core + VNPay + SePay + PayPal hoạt động bình thường.',
            array(
                'gateway_count' =>
                    Hyphuc_Payment_Manager::count_gateways(),

                'vnpay_registered' =>
                    Hyphuc_Payment_Manager::has_gateway(
                        'vnpay'
                    ),

                'sepay_registered' =>
                    Hyphuc_Payment_Manager::has_gateway(
                        'sepay'
                    ),

                'paypal_registered' =>
                    Hyphuc_Payment_Manager::has_gateway(
                        'hyphuc_paypal'
                    ),
                '2c2p_registered' =>
                    Hyphuc_Payment_Manager::has_gateway(
                        'hyphuc_2c2p'
                    ),    
            )
        );
    }
}


/**
 * =========================================================
 * HYPHUC VNPAY - RETURN URL HANDLER
 * =========================================================
 *
 * Nhận callback từ VNPay thông qua query parameter:
 *
 * ?hyphuc_vnpay_return=1
 */
function hyphuc_payment_handle_vnpay_return()
{
    /**
     * Chỉ xử lý đúng request VNPay Return.
     *
     * Đặt kiểm tra route lên đầu để tránh ghi log
     * trên homepage, cron, AJAX, robots.txt...
     */
    if (
        !isset($_GET['hyphuc_vnpay_return']) ||
        sanitize_text_field(
            wp_unslash(
                $_GET['hyphuc_vnpay_return']
            )
        ) !== '1'
    ) {
        return;
    }

    /**
     * Từ đây mới là request VNPay Return thật.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'VNPay Return Route được phát hiện.'
        );
    }

    /**
     * Kiểm tra Return Handler.
     */
    if (!class_exists('Hyphuc_VNPay_Return')) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'VNPay Return không tìm thấy class Hyphuc_VNPay_Return.'
            );
        }

        wp_die(
            'Không tìm thấy thành phần xử lý VNPay Return.',
            'HyPhuc VNPay',
            array(
                'response' => 500,
            )
        );
    }

    /**
     * Xử lý và xác thực dữ liệu VNPay.
     *
     * Hyphuc_VNPay_Return sẽ:
     * - kiểm tra Secure Hash
     * - tìm WooCommerce Order
     * - kiểm tra TxnRef
     * - kiểm tra Amount
     * - kiểm tra trạng thái giao dịch
     * - gọi payment_complete() khi hợp lệ
     */
    $result = Hyphuc_VNPay_Return::handle();

    /**
     * Ghi log kết quả.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'VNPay Return Handler đã nhận kết quả.',
            array(
                'success' =>
                    !empty($result['success']),

                'paid' =>
                    !empty($result['paid']),

                'order_id' =>
                    isset($result['order_id'])
                        ? absint($result['order_id'])
                        : 0,

                'message' =>
                    isset($result['message'])
                        ? $result['message']
                        : '',
            )
        );
    }

    /**
     * Thanh toán hợp lệ.
     *
     * Đưa khách về trang Order Received chuẩn
     * của WooCommerce.
     */
    if (
        !empty($result['success']) &&
        !empty($result['paid']) &&
        !empty($result['order_id'])
    ) {
        $order = wc_get_order(
            absint($result['order_id'])
        );

        if ($order) {
            $redirect_url =
                $order->get_checkout_order_received_url();

            if (
                class_exists(
                    'Hyphuc_Payment_Logger'
                )
            ) {
                Hyphuc_Payment_Logger::info(
                    'VNPay Return: Redirect tới trang Order Received.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Giao dịch không thành công hoặc
     * dữ liệu không hợp lệ.
     */
    wp_die(
        esc_html(
            isset($result['message'])
                ? $result['message']
                : 'VNPay Return không thể hoàn tất.'
        ),
        'HyPhuc VNPay',
        array(
            'response' => 200,
        )
    );
}

add_action(
    'init',
    'hyphuc_payment_handle_vnpay_return'
);


/**
 * =========================================================
 * HYPHUC PAYPAL - RETURN URL HANDLER
 * =========================================================
 *
 * PayPal đưa khách trở lại website thông qua:
 *
 * ?hyphuc_paypal_return=1
 *
 * Luồng:
 * PayPal Return
 * -> Hyphuc_PayPal_Return
 * -> Capture PayPal Order
 * -> payment_complete()
 * -> WooCommerce Order Received
 */
function hyphuc_payment_handle_paypal_return()
{
    /**
     * Chỉ xử lý đúng PayPal Return request.
     */
    if (
        !isset($_GET['hyphuc_paypal_return']) ||
        '1' !== sanitize_text_field(
            wp_unslash(
                $_GET['hyphuc_paypal_return']
            )
        )
    ) {
        return;
    }

    /**
     * Đây là PayPal Return thật.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'PayPal Return Route được phát hiện.'
        );
    }

    /**
     * Kiểm tra Return Handler.
     */
    if (!class_exists('Hyphuc_PayPal_Return')) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'PayPal Return: Không tìm thấy class Hyphuc_PayPal_Return.'
            );
        }

        wp_die(
            esc_html(
                'Không tìm thấy thành phần xử lý PayPal Return.'
            ),
            esc_html('HyPhuc PayPal'),
            array(
                'response' => 500,
            )
        );
    }

    /**
     * Handler sẽ:
     *
     * - kiểm tra WooCommerce Order
     * - kiểm tra Order Key
     * - kiểm tra Payment Method
     * - đối chiếu PayPal Order ID
     * - gọi Capture
     * - xác minh currency + amount
     * - gọi payment_complete()
     */
    $result = Hyphuc_PayPal_Return::handle();

    /**
     * Ghi log kết quả Return.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'PayPal Return Handler đã nhận kết quả.',
            array(
                'success' =>
                    !empty($result['success']),

                'paid' =>
                    !empty($result['paid']),

                'order_id' =>
                    isset($result['order_id'])
                        ? absint($result['order_id'])
                        : 0,

                'message' =>
                    isset($result['message'])
                        ? sanitize_text_field(
                            $result['message']
                        )
                        : '',
            )
        );
    }

    /**
     * Capture thành công.
     *
     * Đưa khách về Order Received chuẩn WooCommerce.
     */
    if (
        !empty($result['success']) &&
        !empty($result['paid']) &&
        !empty($result['order_id'])
    ) {
        $order = wc_get_order(
            absint($result['order_id'])
        );

        if (
            $order &&
            $order->is_paid()
        ) {
            $redirect_url =
                $order->get_checkout_order_received_url();

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::info(
                    'PayPal Return: Redirect tới trang Order Received.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Capture thất bại hoặc dữ liệu Return
     * không vượt qua xác thực.
     */
    $message =
        isset($result['message'])
            ? sanitize_text_field(
                $result['message']
            )
            : 'PayPal Return không thể hoàn tất.';

    wp_die(
        esc_html($message),
        esc_html('HyPhuc PayPal'),
        array(
            'response' => 200,
        )
    );
}

add_action(
    'init',
    'hyphuc_payment_handle_paypal_return'
);

/**
 * =========================================================
 * HYPHUC 2C2P - RETURN URL HANDLER
 * =========================================================
 *
 * 2C2P đưa khách trở lại website thông qua:
 *
 * ?hyphuc_2c2p_return=1
 *
 * QUAN TRỌNG:
 * Route này không tin trạng thái thanh toán từ browser.
 *
 * Hyphuc_2C2P_Return sẽ gọi Payment Inquiry
 * trực tiếp tới backend 2C2P trước khi
 * WooCommerce được phép payment_complete().
 */
function hyphuc_payment_handle_2c2p_return()
{
    /**
     * Chỉ xử lý đúng request 2C2P Return.
     */
    if (
        !isset($_GET['hyphuc_2c2p_return']) ||
        '1' !== sanitize_text_field(
            wp_unslash(
                $_GET['hyphuc_2c2p_return']
            )
        )
    ) {
        return;
    }

    /**
     * Đây là 2C2P Return thật.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            '2C2P Return Route được phát hiện.'
        );
    }

    /**
     * Kiểm tra Return Handler.
     */
    if (!class_exists('Hyphuc_2C2P_Return')) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                '2C2P Return: Không tìm thấy class Hyphuc_2C2P_Return.'
            );
        }

        wp_die(
            esc_html(
                'Không tìm thấy thành phần xử lý 2C2P Return.'
            ),
            esc_html('HyPhuc 2C2P'),
            array(
                'response' => 500,
            )
        );
    }

    /**
     * Handler sẽ:
     *
     * - kiểm tra WooCommerce Order
     * - kiểm tra Order Key
     * - kiểm tra Payment Method
     * - lấy Invoice No đã lưu
     * - gọi 2C2P Payment Inquiry
     * - verify JWT HS256
     * - đối chiếu Merchant + Invoice
     * - đối chiếu Amount + Currency
     * - gọi payment_complete()
     */
    $result = Hyphuc_2C2P_Return::handle();

    /**
     * Ghi log kết quả.
     *
     * Không ghi JWT, Secret Key hoặc Payment Token.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            '2C2P Return Handler đã nhận kết quả.',
            array(
                'success' =>
                    !empty($result['success']),

                'paid' =>
                    !empty($result['paid']),

                'order_id' =>
                    isset($result['order_id'])
                        ? absint($result['order_id'])
                        : 0,

                'message' =>
                    isset($result['message'])
                        ? sanitize_text_field(
                            $result['message']
                        )
                        : '',
            )
        );
    }

    /**
     * Payment Inquiry đã xác minh giao dịch.
     *
     * Chỉ redirect về Order Received khi
     * WooCommerce cũng xác nhận order đã Paid.
     */
    if (
        !empty($result['success']) &&
        !empty($result['paid']) &&
        !empty($result['order_id'])
    ) {
        $order = wc_get_order(
            absint($result['order_id'])
        );

        if (
            $order &&
            $order->is_paid()
        ) {
            $redirect_url =
                $order->get_checkout_order_received_url();

            if (class_exists('Hyphuc_Payment_Logger')) {
                Hyphuc_Payment_Logger::info(
                    '2C2P Return: Redirect tới trang Order Received.',
                    array(
                        'order_id' =>
                            $order->get_id(),
                    )
                );
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Payment Inquiry không xác nhận thành công,
     * dữ liệu không khớp hoặc request không hợp lệ.
     */
    $message =
        isset($result['message'])
            ? sanitize_text_field(
                $result['message']
            )
            : '2C2P Return không thể hoàn tất.';

    wp_die(
        esc_html($message),
        esc_html('HyPhuc 2C2P'),
        array(
            'response' => 200,
        )
    );
}

add_action(
    'init',
    'hyphuc_payment_handle_2c2p_return'
);

/**
 * =========================================================
 * REGISTER HYPHUC PAYMENT GATEWAYS WITH WOOCOMMERCE
 * =========================================================
 *
 * Đăng ký:
 * - VNPay
 * - SePay
 * - PayPal
 *
 * Mỗi gateway được kiểm tra độc lập.
 *
 * Một gateway lỗi autoload sẽ không làm
 * các gateway còn lại bị mất khỏi WooCommerce.
 *
 * @param array $gateways
 * @return array
 */
function hyphuc_payment_register_woocommerce_gateway(
    $gateways
) {
    /**
     * Xác nhận WooCommerce đã gọi filter.
     */
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'WooCommerce Gateway Filter đã được gọi.',
            array(
                'wc_payment_gateway_exists' =>
                    class_exists(
                        'WC_Payment_Gateway'
                    ),
            )
        );
    }

    /**
     * WooCommerce Payment Gateway base class
     * phải tồn tại trước khi đăng ký gateway.
     */
    if (!class_exists('WC_Payment_Gateway')) {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce Gateway Filter: Không tìm thấy WC_Payment_Gateway.'
            );
        }

        return $gateways;
    }


    /**
     * =====================================================
     * VNPAY
     * =====================================================
     */
    if (class_exists('Hyphuc_WC_VNPay_Gateway')) {
        $gateways[] =
            'Hyphuc_WC_VNPay_Gateway';

        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::info(
                'WooCommerce Gateway Filter: Đã thêm HyPhuc VNPay vào danh sách gateway.'
            );
        }
    } else {
        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce Gateway Filter: Không load được Hyphuc_WC_VNPay_Gateway.'
            );
        }
    }


    /**
     * =====================================================
     * SEPAY
     * =====================================================
     */
    if (class_exists('Hyphuc_WC_SePay_Gateway')) {
        $gateways[] =
            'Hyphuc_WC_SePay_Gateway';

        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::info(
                'WooCommerce Gateway Filter: Đã thêm HyPhuc SePay vào danh sách gateway.'
            );
        }
    } else {
        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce Gateway Filter: Không load được Hyphuc_WC_SePay_Gateway.'
            );
        }
    }


    /**
     * =====================================================
     * PAYPAL
     * =====================================================
     */
    if (class_exists('Hyphuc_WC_PayPal_Gateway')) {
        $gateways[] =
            'Hyphuc_WC_PayPal_Gateway';

        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::info(
                'WooCommerce Gateway Filter: Đã thêm HyPhuc PayPal vào danh sách gateway.'
            );
        }
    } else {
        if (
            class_exists(
                'Hyphuc_Payment_Logger'
            )
        ) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce Gateway Filter: Không load được Hyphuc_WC_PayPal_Gateway.'
            );
        }
    }

    /**
     * =====================================================
     * 2C2P
     * =====================================================
     */
    if (class_exists('Hyphuc_WC_2C2P_Gateway')) {
        $gateways[] =
            'Hyphuc_WC_2C2P_Gateway';

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::info(
                'WooCommerce Gateway Filter: Đã thêm HyPhuc 2C2P vào danh sách gateway.'
            );
        }
    } else {
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'WooCommerce Gateway Filter: Không load được Hyphuc_WC_2C2P_Gateway.'
            );
        }
    }

    return $gateways;
}

add_filter(
    'woocommerce_payment_gateways',
    'hyphuc_payment_register_woocommerce_gateway'
);


/**
 * Khởi động HyPhuc Payment Gateway
 * sau khi WordPress load plugin.
 */
add_action(
    'plugins_loaded',
    'hyphuc_payment_init'
);

/**
 * =========================================================
 * HYPHUC VNPAY - PREMIUM THANK YOU HERO
 * =========================================================
 *
 * Hiển thị khối xác nhận thanh toán riêng cho VNPay
 * trên trang WooCommerce Order Received.
 *
 * Không thay đổi logic thanh toán.
 * Không override template WooCommerce / Flatsome.
 */
function hyphuc_vnpay_render_thank_you_hero($order_id)
{
    if (!$order_id || !function_exists('wc_get_order')) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ áp dụng cho HyPhuc VNPay.
     */
    if ('hyphuc_vnpay' !== $order->get_payment_method()) {
        return;
    }

    /**
     * Chỉ hiển thị giao diện thành công
     * khi WooCommerce xác nhận đơn đã thanh toán.
     */
    if (!$order->is_paid()) {
        return;
    }

    $customer_name = trim(
        $order->get_billing_first_name() . ' ' .
        $order->get_billing_last_name()
    );

    $shop_url = function_exists('wc_get_page_permalink')
        ? wc_get_page_permalink('shop')
        : home_url('/');

    $account_order_url = '';

    /**
     * Chỉ tạo nút "Xem đơn hàng" nếu khách
     * đang đăng nhập và sở hữu đơn hàng.
     */
    if (
        is_user_logged_in() &&
        (int) $order->get_user_id() === get_current_user_id()
    ) {
        $account_order_url = $order->get_view_order_url();
    }

    ?>
    <section
        class="hyphuc-vnpay-success"
        aria-labelledby="hyphuc-vnpay-success-title"
    >
        <div
            class="hyphuc-vnpay-success__icon"
            aria-hidden="true"
        >
            <span>✓</span>
        </div>

        <div class="hyphuc-vnpay-success__eyebrow">
            TRÀ HỶ PHÚC
        </div>

        <h1
            id="hyphuc-vnpay-success-title"
            class="hyphuc-vnpay-success__title"
        >
            Thanh toán thành công
        </h1>

        <p class="hyphuc-vnpay-success__message">
            <?php if ('' !== $customer_name) : ?>
                Cảm ơn
                <strong>
                    <?php echo esc_html($customer_name); ?>
                </strong>
                đã lựa chọn Trà Hỷ Phúc.
            <?php else : ?>
                Cảm ơn bạn đã lựa chọn Trà Hỷ Phúc.
            <?php endif; ?>

            Đơn hàng của bạn đã được xác nhận
            và đang được chuẩn bị.
        </p>

        <div class="hyphuc-vnpay-success__status">
            <span
                class="hyphuc-vnpay-success__status-dot"
                aria-hidden="true"
            ></span>

            Đã thanh toán
        </div>

        <div class="hyphuc-vnpay-success__summary">

            <div class="hyphuc-vnpay-success__item">
                <span class="hyphuc-vnpay-success__label">
                    Mã đơn hàng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    #<?php echo esc_html($order->get_order_number()); ?>
                </strong>
            </div>

            <div class="hyphuc-vnpay-success__item">
                <span class="hyphuc-vnpay-success__label">
                    Tổng cộng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    <?php
                    echo wp_kses_post(
                        $order->get_formatted_order_total()
                    );
                    ?>
                </strong>
            </div>

            <div class="hyphuc-vnpay-success__item">
                <span class="hyphuc-vnpay-success__label">
                    Thanh toán
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    VNPay
                </strong>
            </div>

        </div>

        <div class="hyphuc-vnpay-success__actions">

            <a
                class="
                    hyphuc-vnpay-success__button
                    hyphuc-vnpay-success__button--primary
                "
                href="<?php echo esc_url($shop_url); ?>"
            >
                Tiếp tục mua sắm
            </a>

            <?php if ('' !== $account_order_url) : ?>

                <a
                    class="
                        hyphuc-vnpay-success__button
                        hyphuc-vnpay-success__button--secondary
                    "
                    href="<?php echo esc_url($account_order_url); ?>"
                >
                    Xem đơn hàng
                </a>

            <?php endif; ?>

        </div>

        <p class="hyphuc-vnpay-success__support">
            Thông tin chi tiết đơn hàng và giao hàng
            được hiển thị bên dưới.
        </p>

    </section>
    <?php
}

add_action(
    'woocommerce_thankyou_hyphuc_vnpay',
    'hyphuc_vnpay_render_thank_you_hero',
    5
);

function hyphuc_vnpay_enqueue_thank_you_style()
{
    if (!function_exists('is_order_received_page')) {
        return;
    }

    if (!is_order_received_page()) {
        return;
    }

    wp_enqueue_style(
        'hyphuc-vnpay-thank-you',
        HYPHUC_PAYMENT_URL . 'assets/css/thank-you.css',
        array(),
        HYPHUC_PAYMENT_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'hyphuc_vnpay_enqueue_thank_you_style'
);


/**
 * =========================================================
 * DEBUG TẠM - SEPAY PAY FOR ORDER REQUEST
 * =========================================================
 *
 * Mục đích:
 * Kiểm tra WooCommerce nhận dữ liệu gì khi khách
 * nhấn "Thanh toán cho đơn hàng".
 *
 * Không ghi:
 * - Webhook Secret
 * - Order Key
 * - Password
 * - Toàn bộ $_POST
 */
function hyphuc_debug_sepay_pay_request()
{
    if (!class_exists('Hyphuc_Payment_Logger')) {
        return;
    }

    /**
     * Chỉ debug request POST.
     */
    if (
        !isset($_SERVER['REQUEST_METHOD']) ||
        'POST' !== strtoupper(
            sanitize_text_field(
                wp_unslash($_SERVER['REQUEST_METHOD'])
            )
        )
    ) {
        return;
    }

    /**
     * Chỉ quan tâm trang Pay for Order.
     */
    if (
        !function_exists('is_checkout_pay_page') ||
        !is_checkout_pay_page()
    ) {
        return;
    }

    $payment_method = '';

    if (isset($_POST['payment_method'])) {
        $payment_method = sanitize_text_field(
            wp_unslash($_POST['payment_method'])
        );
    }

    $woocommerce_pay = '';

    if (isset($_POST['woocommerce_pay'])) {
        $woocommerce_pay = sanitize_text_field(
            wp_unslash($_POST['woocommerce_pay'])
        );
    }

    $order_id = absint(
        get_query_var('order-pay')
    );

    $order_payment_method = '';

    if (
        $order_id > 0 &&
        function_exists('wc_get_order')
    ) {
        $order = wc_get_order($order_id);

        if ($order) {
            $order_payment_method =
                $order->get_payment_method();
        }
    }

    Hyphuc_Payment_Logger::info(
        'DEBUG SePay Pay Request.',
        array(
            'is_post'              => true,
            'is_checkout_pay_page' => true,
            'order_id'             => $order_id,
            'payment_method_post'  => $payment_method,
            'woocommerce_pay'      => $woocommerce_pay,
            'order_payment_method' => $order_payment_method,
        )
    );
}

add_action(
    'wp',
    'hyphuc_debug_sepay_pay_request',
    1
);

/**
 * =========================================================
 * DEBUG TẠM - WOOCOMMERCE PAY ACTION
 * =========================================================
 *
 * Kiểm tra gateway mà WooCommerce thực sự load
 * khi xử lý Pay for Order.
 */
function hyphuc_debug_sepay_gateway_runtime()
{
    if (!class_exists('Hyphuc_Payment_Logger')) {
        return;
    }

    if (
        !function_exists('WC') ||
        !WC() ||
        !WC()->payment_gateways()
    ) {
        Hyphuc_Payment_Logger::error(
            'DEBUG SePay Runtime: Payment Gateways chưa sẵn sàng.'
        );

        return;
    }

    $gateways =
        WC()->payment_gateways()->payment_gateways();

    $exists = isset(
        $gateways['hyphuc_sepay']
    );

    $class_name = '';

    $available = false;

    if ($exists) {
        $class_name = get_class(
            $gateways['hyphuc_sepay']
        );

        $available =
            $gateways['hyphuc_sepay']->is_available();
    }

    Hyphuc_Payment_Logger::info(
        'DEBUG SePay Gateway Runtime.',
        array(
            'exists'    => $exists,
            'class'     => $class_name,
            'available' => $available,
        )
    );
}

add_action(
    'woocommerce_before_pay_action',
    'hyphuc_debug_sepay_gateway_runtime',
    1
);

/**
 * =========================================================
 * HYPHUC SEPAY - VIETQR PAYMENT PANEL
 * =========================================================
 *
 * Hiển thị thông tin VietQR trên trang Order Received
 * khi đơn hàng sử dụng HyPhuc SePay và chưa thanh toán.
 */
function hyphuc_sepay_render_payment_panel($order_id)
{
    if (
        !$order_id ||
        !function_exists('wc_get_order')
    ) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ áp dụng cho HyPhuc SePay.
     */
    if (
        'hyphuc_sepay' !==
        $order->get_payment_method()
    ) {
        return;
    }

    /**
     * Nếu đơn đã thanh toán thì không còn
     * hiển thị giao diện VietQR chờ thanh toán.
     */
    if ($order->is_paid()) {
        return;
    }

    /**
     * Dữ liệu đã được process_payment()
     * lưu vào order meta.
     */
    $qr_url = $order->get_meta(
        '_hyphuc_sepay_qr_url',
        true
    );

    $amount = $order->get_meta(
        '_hyphuc_sepay_amount',
        true
    );

    $description = $order->get_meta(
        '_hyphuc_sepay_description',
        true
    );

    /**
     * Không có QR thì không render panel.
     */
    if (empty($qr_url)) {
        
        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'SePay Payment Panel: Không tìm thấy QR URL.',
                array(
                    'order_id' => $order->get_id(),
                )
            );
        }

        return;
    }

    /**
     * Nếu amount meta chưa có thì lấy lại
     * trực tiếp từ tổng đơn hàng.
     */
    if (empty($amount)) {
        $amount = (int) round(
            (float) $order->get_total()
        );
    }

    ?>
    <section
        class="hyphuc-sepay-payment"
        aria-labelledby="hyphuc-sepay-payment-title"
    >

        <div class="hyphuc-sepay-payment__header">

            <div class="hyphuc-sepay-payment__eyebrow">
                TRÀ HỶ PHÚC · SEPAY
            </div>

            <h1
                id="hyphuc-sepay-payment-title"
                class="hyphuc-sepay-payment__title"
            >
                Quét mã VietQR để thanh toán
            </h1>

            <p class="hyphuc-sepay-payment__message">
                Mở ứng dụng ngân hàng và quét mã QR
                bên dưới để hoàn tất thanh toán đơn hàng.
            </p>

            <div
                class="hyphuc-sepay-payment__status"
                role="status"
            >
                <span
                    class="hyphuc-sepay-payment__status-dot"
                    aria-hidden="true"
                ></span>

                Đang chờ thanh toán
            </div>

        </div>

        <div class="hyphuc-sepay-payment__content">

            <div class="hyphuc-sepay-payment__qr-card">

                <div class="hyphuc-sepay-payment__qr">

                    <img
                        src="<?php echo esc_url($qr_url); ?>"
                        alt="<?php
                        echo esc_attr(
                            sprintf(
                                'Mã VietQR thanh toán đơn hàng #%s',
                                $order->get_order_number()
                            )
                        );
                        ?>"
                    >

                </div>

                <p class="hyphuc-sepay-payment__qr-hint">
                    Quét bằng ứng dụng ngân hàng
                    hỗ trợ VietQR
                </p>

            </div>

            <div class="hyphuc-sepay-payment__details">

                <div class="hyphuc-sepay-payment__detail">

                    <span class="hyphuc-sepay-payment__label">
                        Mã đơn hàng
                    </span>

                    <strong class="hyphuc-sepay-payment__value">
                        #<?php
                        echo esc_html(
                            $order->get_order_number()
                        );
                        ?>
                    </strong>

                </div>

                <div class="hyphuc-sepay-payment__detail">

                    <span class="hyphuc-sepay-payment__label">
                        Số tiền thanh toán
                    </span>

                    <strong
                        class="
                            hyphuc-sepay-payment__value
                            hyphuc-sepay-payment__value--amount
                        "
                    >
                        <?php
                        echo wp_kses_post(
                            wc_price(
                                $amount,
                                array(
                                    'currency' =>
                                        $order->get_currency(),
                                )
                            )
                        );
                        ?>
                    </strong>

                </div>

                <?php if (!empty($description)) : ?>

                    <div class="hyphuc-sepay-payment__detail">

                        <span class="hyphuc-sepay-payment__label">
                            Nội dung chuyển khoản
                        </span>

                        <div class="hyphuc-sepay-payment__transfer-content">

                            <strong
                                id="hyphuc-sepay-transfer-content"
                                class="
                                    hyphuc-sepay-payment__value
                                    hyphuc-sepay-payment__value--code
                                "
                            >
                                <?php
                                echo esc_html($description);
                                ?>
                            </strong>

                            <button
                                type="button"
                                class="hyphuc-sepay-payment__copy"
                                data-copy-text="<?php
                                echo esc_attr($qr_url);
                                ?>"
                                aria-label="Sao chép thông tin VietQR"
                            >
                                <span
                                    class="hyphuc-sepay-payment__copy-icon"
                                    aria-hidden="true"
                                >
                                    ⧉
                                </span>

                                <span class="hyphuc-sepay-payment__copy-text">
                                    Sao chép
                                </span>
                            </button>

                        </div>

                    </div>

                <?php endif; ?>

                <div class="hyphuc-sepay-payment__notice">

                    <span
                        class="hyphuc-sepay-payment__notice-icon"
                        aria-hidden="true"
                    >
                        !
                    </span>

                    <p>
                        Vui lòng giữ nguyên
                        <strong>số tiền</strong>
                        và
                        <strong>nội dung chuyển khoản</strong>
                        để hệ thống xác nhận thanh toán
                        tự động.
                    </p>

                </div>

                <p class="hyphuc-sepay-payment__auto-check">
                    Trang này sẽ tự động cập nhật
                    sau khi nhận được thanh toán.
                </p>

            </div>

        </div>

    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const copyButton = document.querySelector(
            '.hyphuc-sepay-payment__copy'
        );

        if (!copyButton) {
            return;
        }

        const copyText = copyButton.querySelector(
            '.hyphuc-sepay-payment__copy-text'
        );

        const copyIcon = copyButton.querySelector(
            '.hyphuc-sepay-payment__copy-icon'
        );

        const transferContent =
            copyButton.getAttribute('data-copy-text');

        if (!transferContent) {
            return;
        }

        function showCopiedState() {

            copyButton.classList.add('is-copied');

            if (copyText) {
                copyText.textContent = 'Đã sao chép';
            }

            if (copyIcon) {
                copyIcon.textContent = '✓';
            }

            window.setTimeout(function () {

                copyButton.classList.remove('is-copied');

                if (copyText) {
                    copyText.textContent = 'Sao chép';
                }

                if (copyIcon) {
                    copyIcon.textContent = '⧉';
                }

            }, 2000);
        }

        function fallbackCopy(text) {

            const textarea =
                document.createElement('textarea');

            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';

            document.body.appendChild(textarea);

            textarea.select();

            textarea.setSelectionRange(
                0,
                textarea.value.length
            );

            let copied = false;

            try {
                copied = document.execCommand('copy');
            } catch (error) {
                copied = false;
            }

            document.body.removeChild(textarea);

            if (copied) {
                showCopiedState();
            }
        }

        copyButton.addEventListener(
            'click',
            function () {

                if (
                    navigator.clipboard &&
                    window.isSecureContext
                ) {
                    navigator.clipboard
                        .writeText(transferContent)
                        .then(function () {
                            showCopiedState();
                        })
                        .catch(function () {
                            fallbackCopy(
                                transferContent
                            );
                        });

                    return;
                }

                fallbackCopy(transferContent);
            }
        );

    });
    </script>

    <?php

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay Payment Panel: Đã render VietQR.',
            array(
                'order_id' => $order->get_id(),
            )
        );
    }
}

add_action(
    'woocommerce_thankyou_hyphuc_sepay',
    'hyphuc_sepay_render_payment_panel',
    5
);

/**
 * =========================================================
 * HYPHUC SEPAY - PREMIUM SUCCESS HERO
 * =========================================================
 *
 * Hiển thị giao diện xác nhận thanh toán thành công
 * cho đơn hàng sử dụng HyPhuc SePay.
 *
 * Chỉ hiển thị khi WooCommerce đã xác nhận
 * đơn hàng được thanh toán.
 */
function hyphuc_sepay_render_success_hero($order_id)
{
    if (
        !$order_id ||
        !function_exists('wc_get_order')
    ) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ áp dụng cho HyPhuc SePay.
     */
    if (
        'hyphuc_sepay' !==
        $order->get_payment_method()
    ) {
        return;
    }

    /**
     * Chỉ hiển thị Success Hero khi
     * WooCommerce xác nhận đã thanh toán.
     */
    if (!$order->is_paid()) {
        return;
    }

    $customer_name = trim(
        $order->get_billing_first_name() . ' ' .
        $order->get_billing_last_name()
    );

    $shop_url = function_exists('wc_get_page_permalink')
        ? wc_get_page_permalink('shop')
        : home_url('/');

    $account_order_url = '';

    /**
     * Chỉ cho khách đang đăng nhập và sở hữu
     * đơn hàng xem trang chi tiết tài khoản.
     */
    if (
        is_user_logged_in() &&
        (int) $order->get_user_id() ===
        get_current_user_id()
    ) {
        $account_order_url =
            $order->get_view_order_url();
    }

    ?>
    <section
        class="
            hyphuc-vnpay-success
            hyphuc-sepay-success
        "
        aria-labelledby="hyphuc-sepay-success-title"
    >

        <div
            class="hyphuc-vnpay-success__icon"
            aria-hidden="true"
        >
            <span>✓</span>
        </div>

        <div class="hyphuc-vnpay-success__eyebrow">
            TRÀ HỶ PHÚC · SEPAY
        </div>

        <h1
            id="hyphuc-sepay-success-title"
            class="hyphuc-vnpay-success__title"
        >
            Thanh toán thành công
        </h1>

        <p class="hyphuc-vnpay-success__message">

            <?php if ('' !== $customer_name) : ?>

                Cảm ơn
                <strong>
                    <?php
                    echo esc_html($customer_name);
                    ?>
                </strong>
                đã lựa chọn Trà Hỷ Phúc.

            <?php else : ?>

                Cảm ơn bạn đã lựa chọn
                Trà Hỷ Phúc.

            <?php endif; ?>

            Giao dịch SePay đã được xác nhận
            và đơn hàng của bạn đang được chuẩn bị.

        </p>

        <div class="hyphuc-vnpay-success__status">

            <span
                class="hyphuc-vnpay-success__status-dot"
                aria-hidden="true"
            ></span>

            Đã thanh toán

        </div>

        <div class="hyphuc-vnpay-success__summary">

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Mã đơn hàng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    #<?php
                    echo esc_html(
                        $order->get_order_number()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Tổng cộng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    <?php
                    echo wp_kses_post(
                        $order->get_formatted_order_total()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Thanh toán
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    SePay · VietQR
                </strong>

            </div>

        </div>

        <div class="hyphuc-vnpay-success__actions">

            <a
                class="
                    hyphuc-vnpay-success__button
                    hyphuc-vnpay-success__button--primary
                "
                href="<?php echo esc_url($shop_url); ?>"
            >
                Tiếp tục mua sắm
            </a>

            <?php if ('' !== $account_order_url) : ?>

                <a
                    class="
                        hyphuc-vnpay-success__button
                        hyphuc-vnpay-success__button--secondary
                    "
                    href="<?php
                    echo esc_url($account_order_url);
                    ?>"
                >
                    Xem đơn hàng
                </a>

            <?php endif; ?>

        </div>

        <p class="hyphuc-vnpay-success__support">
            Thông tin chi tiết đơn hàng và giao hàng
            được hiển thị bên dưới.
        </p>

    </section>
    <?php
}

add_action(
    'woocommerce_thankyou_hyphuc_sepay',
    'hyphuc_sepay_render_success_hero',
    5
);

/**
 * =========================================================
 * HYPHUC PAYPAL - PREMIUM SUCCESS HERO
 * =========================================================
 *
 * Hiển thị giao diện xác nhận thanh toán thành công
 * cho đơn hàng sử dụng HyPhuc PayPal.
 *
 * Chỉ hiển thị khi WooCommerce đã xác nhận
 * đơn hàng được thanh toán.
 *
 * Không gọi lại PayPal API.
 * Không Capture lại giao dịch.
 */
function hyphuc_paypal_render_success_hero($order_id)
{
    if (
        !$order_id ||
        !function_exists('wc_get_order')
    ) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ áp dụng cho HyPhuc PayPal.
     */
    if (
        'hyphuc_paypal' !==
        $order->get_payment_method()
    ) {
        return;
    }

    /**
     * Chỉ hiển thị Success Hero khi
     * WooCommerce xác nhận đã thanh toán.
     */
    if (!$order->is_paid()) {
        return;
    }

    $customer_name = trim(
        $order->get_billing_first_name() . ' ' .
        $order->get_billing_last_name()
    );

    $shop_url = function_exists('wc_get_page_permalink')
        ? wc_get_page_permalink('shop')
        : home_url('/');

    $account_order_url = '';

    /**
     * Chỉ cho khách đang đăng nhập và sở hữu
     * đơn hàng xem trang chi tiết tài khoản.
     */
    if (
        is_user_logged_in() &&
        (int) $order->get_user_id() ===
        get_current_user_id()
    ) {
        $account_order_url =
            $order->get_view_order_url();
    }

    /**
     * Dữ liệu Capture đã được lưu trong Order
     * khi PayPal xác nhận thanh toán thành công.
     *
     * Chỉ dùng để hiển thị.
     * Không gọi lại PayPal API.
     */
    $captured_currency = strtoupper(
        sanitize_text_field(
            (string) $order->get_meta(
                '_hyphuc_paypal_captured_currency',
                true
            )
        )
    );

    $captured_amount = sanitize_text_field(
        (string) $order->get_meta(
            '_hyphuc_paypal_captured_amount',
            true
        )
    );

    $paypal_paid_display = '';

    if (
        '' !== $captured_currency &&
        '' !== $captured_amount &&
        is_numeric($captured_amount)
    ) {
        $paypal_paid_display =
            number_format(
                (float) $captured_amount,
                2,
                '.',
                ','
            ) .
            ' ' .
            $captured_currency;
    }

    ?>
    <section
        class="
            hyphuc-vnpay-success
            hyphuc-paypal-success
        "
        aria-labelledby="hyphuc-paypal-success-title"
    >

        <div
            class="hyphuc-vnpay-success__icon"
            aria-hidden="true"
        >
            <span>✓</span>
        </div>

        <div class="hyphuc-vnpay-success__eyebrow">
            TRÀ HỶ PHÚC · PAYPAL
        </div>

        <h1
            id="hyphuc-paypal-success-title"
            class="hyphuc-vnpay-success__title"
        >
            Thanh toán thành công
        </h1>

        <p class="hyphuc-vnpay-success__message">

            <?php if ('' !== $customer_name) : ?>

                Cảm ơn
                <strong>
                    <?php
                    echo esc_html($customer_name);
                    ?>
                </strong>
                đã lựa chọn Trà Hỷ Phúc.

            <?php else : ?>

                Cảm ơn bạn đã lựa chọn
                Trà Hỷ Phúc.

            <?php endif; ?>

            Giao dịch PayPal đã được xác nhận
            và đơn hàng của bạn đang được chuẩn bị.

        </p>

        <div class="hyphuc-vnpay-success__status">

            <span
                class="hyphuc-vnpay-success__status-dot"
                aria-hidden="true"
            ></span>

            Đã thanh toán

        </div>

        <div class="hyphuc-vnpay-success__summary">

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Mã đơn hàng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    #<?php
                    echo esc_html(
                        $order->get_order_number()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Tổng cộng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    <?php
                    echo wp_kses_post(
                        $order->get_formatted_order_total()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Thanh toán
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    PayPal
                </strong>

            </div>

        </div>

        <div class="hyphuc-vnpay-success__actions">

            <a
                class="
                    hyphuc-vnpay-success__button
                    hyphuc-vnpay-success__button--primary
                "
                href="<?php echo esc_url($shop_url); ?>"
            >
                Tiếp tục mua sắm
            </a>

            <?php if ('' !== $account_order_url) : ?>

                <a
                    class="
                        hyphuc-vnpay-success__button
                        hyphuc-vnpay-success__button--secondary
                    "
                    href="<?php
                    echo esc_url($account_order_url);
                    ?>"
                >
                    Xem đơn hàng
                </a>

            <?php endif; ?>

        </div>

        <p class="hyphuc-vnpay-success__support">

            <?php if ('' !== $paypal_paid_display) : ?>

                PayPal đã xác nhận thanh toán
                <strong>
                    <?php
                    echo esc_html($paypal_paid_display);
                    ?>
                </strong>.
                Thông tin chi tiết đơn hàng và giao hàng
                được hiển thị bên dưới.

            <?php else : ?>

                Giao dịch PayPal đã được xác nhận.
                Thông tin chi tiết đơn hàng và giao hàng
                được hiển thị bên dưới.

            <?php endif; ?>

        </p>

    </section>
    <?php
}

add_action(
    'woocommerce_thankyou_hyphuc_paypal',
    'hyphuc_paypal_render_success_hero',
    5
);

/**
 * =========================================================
 * HYPHUC 2C2P - PREMIUM SUCCESS HERO
 * =========================================================
 *
 * Hiển thị giao diện xác nhận thanh toán thành công
 * cho đơn hàng sử dụng HyPhuc 2C2P.
 *
 * Chỉ hiển thị khi WooCommerce đã xác nhận
 * đơn hàng được thanh toán.
 *
 * Không gọi lại 2C2P API.
 * Không thực hiện Payment Inquiry lần nữa.
 */
function hyphuc_2c2p_render_success_hero($order_id)
{
    if (
        !$order_id ||
        !function_exists('wc_get_order')
    ) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ áp dụng cho HyPhuc 2C2P.
     */
    if (
        'hyphuc_2c2p' !==
        $order->get_payment_method()
    ) {
        return;
    }

    /**
     * Chỉ hiển thị Success Hero khi
     * WooCommerce xác nhận đã thanh toán.
     */
    if (!$order->is_paid()) {
        return;
    }

    $customer_name = trim(
        $order->get_billing_first_name() . ' ' .
        $order->get_billing_last_name()
    );

    $shop_url = function_exists('wc_get_page_permalink')
        ? wc_get_page_permalink('shop')
        : home_url('/');

    $account_order_url = '';

    /**
     * Chỉ cho khách đang đăng nhập và sở hữu
     * đơn hàng xem trang chi tiết tài khoản.
     */
    if (
        is_user_logged_in() &&
        (int) $order->get_user_id() ===
        get_current_user_id()
    ) {
        $account_order_url =
            $order->get_view_order_url();
    }

    ?>
    <section
        class="
            hyphuc-vnpay-success
            hyphuc-2c2p-success
        "
        aria-labelledby="hyphuc-2c2p-success-title"
    >

        <div
            class="hyphuc-vnpay-success__icon"
            aria-hidden="true"
        >
            <span>✓</span>
        </div>

        <div class="hyphuc-vnpay-success__eyebrow">
            TRÀ HỶ PHÚC · 2C2P
        </div>

        <h1
            id="hyphuc-2c2p-success-title"
            class="hyphuc-vnpay-success__title"
        >
            Thanh toán thành công
        </h1>

        <p class="hyphuc-vnpay-success__message">

            <?php if ('' !== $customer_name) : ?>

                Cảm ơn
                <strong>
                    <?php
                    echo esc_html($customer_name);
                    ?>
                </strong>
                đã lựa chọn Trà Hỷ Phúc.

            <?php else : ?>

                Cảm ơn bạn đã lựa chọn
                Trà Hỷ Phúc.

            <?php endif; ?>

            Giao dịch 2C2P đã được xác nhận
            và đơn hàng của bạn đang được chuẩn bị.

        </p>

        <div class="hyphuc-vnpay-success__status">

            <span
                class="hyphuc-vnpay-success__status-dot"
                aria-hidden="true"
            ></span>

            Đã thanh toán

        </div>

        <div class="hyphuc-vnpay-success__summary">

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Mã đơn hàng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    #<?php
                    echo esc_html(
                        $order->get_order_number()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Tổng cộng
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    <?php
                    echo wp_kses_post(
                        $order->get_formatted_order_total()
                    );
                    ?>
                </strong>

            </div>

            <div class="hyphuc-vnpay-success__item">

                <span class="hyphuc-vnpay-success__label">
                    Thanh toán
                </span>

                <strong class="hyphuc-vnpay-success__value">
                    2C2P
                </strong>

            </div>

        </div>

        <div class="hyphuc-vnpay-success__actions">

            <a
                class="
                    hyphuc-vnpay-success__button
                    hyphuc-vnpay-success__button--primary
                "
                href="<?php echo esc_url($shop_url); ?>"
            >
                Tiếp tục mua sắm
            </a>

            <?php if ('' !== $account_order_url) : ?>

                <a
                    class="
                        hyphuc-vnpay-success__button
                        hyphuc-vnpay-success__button--secondary
                    "
                    href="<?php
                    echo esc_url($account_order_url);
                    ?>"
                >
                    Xem đơn hàng
                </a>

            <?php endif; ?>

        </div>

        <p class="hyphuc-vnpay-success__support">
            Giao dịch đã được 2C2P xác nhận.
            Thông tin chi tiết đơn hàng và giao hàng
            được hiển thị bên dưới.
        </p>

    </section>
    <?php
}

add_action(
    'woocommerce_thankyou_hyphuc_2c2p',
    'hyphuc_2c2p_render_success_hero',
    5
);

/**
 * =========================================================
 * HYPHUC SEPAY - REGISTER WEBHOOK REST ROUTE
 * =========================================================
 */
function hyphuc_payment_register_sepay_webhook()
{
    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay Webhook DEBUG: rest_api_init đã chạy.'
        );
    }

    $webhook_class_exists =
        class_exists('Hyphuc_SePay_Webhook');

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay Webhook DEBUG: Kiểm tra class.',
            array(
                'class_exists' =>
                    $webhook_class_exists,
            )
        );
    }

    if (!$webhook_class_exists) {

        if (class_exists('Hyphuc_Payment_Logger')) {
            Hyphuc_Payment_Logger::error(
                'SePay Webhook: Không load được Hyphuc_SePay_Webhook.'
            );
        }

        return;
    }

    Hyphuc_SePay_Webhook::register();

    if (class_exists('Hyphuc_Payment_Logger')) {
        Hyphuc_Payment_Logger::info(
            'SePay Webhook DEBUG: Đã gọi register().'
        );
    }
}

add_action(
    'rest_api_init',
    'hyphuc_payment_register_sepay_webhook'
);

/**
 * =========================================================
 * HYPHUC SEPAY - PAYMENT STATUS CHECK
 * =========================================================
 *
 * Cho trang Order Received kiểm tra trạng thái thanh toán
 * của đơn SePay mà không cần gọi trực tiếp tới SePay.
 */
function hyphuc_sepay_check_payment_status()
{
    $order_id = isset($_GET['order_id'])
        ? absint($_GET['order_id'])
        : 0;

    $order_key = isset($_GET['order_key'])
        ? wc_clean(
            wp_unslash($_GET['order_key'])
        )
        : '';

    if ($order_id <= 0 || '' === $order_key) {
        wp_send_json_error(
            array(
                'message' => 'Invalid request.',
            ),
            400
        );
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        wp_send_json_error(
            array(
                'message' => 'Order not found.',
            ),
            404
        );
    }

    /**
     * Không cho người ngoài dò trạng thái order
     * chỉ bằng order ID.
     */
    if (
        !hash_equals(
            (string) $order->get_order_key(),
            (string) $order_key
        )
    ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid order key.',
            ),
            403
        );
    }

    /**
     * Endpoint này chỉ phục vụ HyPhuc SePay.
     */
    if (
        'hyphuc_sepay' !==
        $order->get_payment_method()
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    'Invalid payment method.',
            ),
            400
        );
    }

    wp_send_json_success(
        array(
            'order_id' => $order->get_id(),
            'paid'     => $order->is_paid(),
            'status'   => $order->get_status(),
        )
    );
}

add_action(
    'wp_ajax_hyphuc_sepay_check_status',
    'hyphuc_sepay_check_payment_status'
);

add_action(
    'wp_ajax_nopriv_hyphuc_sepay_check_status',
    'hyphuc_sepay_check_payment_status'
);

/**
 * =========================================================
 * HYPHUC SEPAY - AUTO CHECK PAYMENT STATUS
 * =========================================================
 *
 * Trên trang Order Received của SePay:
 * - kiểm tra trạng thái mỗi 3 giây
 * - nếu order đã thanh toán thì tự reload trang
 */
function hyphuc_sepay_auto_check_payment_status($order_id)
{
    if (!$order_id) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    /**
     * Chỉ chạy cho HyPhuc SePay.
     */
    if (
        'hyphuc_sepay' !==
        $order->get_payment_method()
    ) {
        return;
    }

    /**
     * Nếu đã thanh toán thì không cần polling nữa.
     */
    if ($order->is_paid()) {
        return;
    }

    $ajax_url = admin_url('admin-ajax.php');

    $order_key = $order->get_order_key();
    ?>
    <script>
    (function () {
        'use strict';

        const ajaxUrl =
            <?php echo wp_json_encode($ajax_url); ?>;

        const orderId =
            <?php echo (int) $order->get_id(); ?>;

        const orderKey =
            <?php echo wp_json_encode($order_key); ?>;

        let checking = false;
        let completed = false;

        async function checkPaymentStatus() {

            if (checking || completed) {
                return;
            }

            checking = true;

            try {

                const params = new URLSearchParams({
                    action:
                        'hyphuc_sepay_check_status',

                    order_id:
                        String(orderId),

                    order_key:
                        orderKey
                });

                const response = await fetch(
                    ajaxUrl + '?' + params.toString(),
                    {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store'
                    }
                );

                if (!response.ok) {
                    return;
                }

                const result = await response.json();

                if (
                    result &&
                    result.success === true &&
                    result.data &&
                    result.data.paid === true
                ) {
                    completed = true;

                    clearInterval(timer);

                    window.location.reload();
                }

            } catch (error) {

                /**
                 * Không làm gián đoạn trang thanh toán
                 * nếu một lần polling bị lỗi mạng.
                 */

            } finally {

                checking = false;
            }
        }

        /**
         * Kiểm tra ngay một lần.
         */
        checkPaymentStatus();

        /**
         * Sau đó kiểm tra mỗi 3 giây.
         */
        const timer = setInterval(
            checkPaymentStatus,
            3000
        );

    })();
    </script>
    <?php
}

add_action(
    'woocommerce_thankyou_hyphuc_sepay',
    'hyphuc_sepay_auto_check_payment_status',
    20
);

/**
 * Load Checkout CSS.
 */
function hyphuc_payment_enqueue_checkout_style()
{
    if (
        !function_exists('is_checkout') ||
        !is_checkout()
    ) {
        return;
    }

    wp_enqueue_style(
        'hyphuc-payment-checkout',
        HYPHUC_PAYMENT_URL . 'assets/css/checkout.css',
        array(),
        HYPHUC_PAYMENT_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'hyphuc_payment_enqueue_checkout_style'
);