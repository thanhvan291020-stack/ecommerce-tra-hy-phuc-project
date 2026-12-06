<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Đăng ký cài đặt HyPhuc AI.
 */
function hyphuc_ai_register_settings()
{
    register_setting(
        'hyphuc_ai_settings_group',
        'hyphuc_ai_gemini_api_key',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        )
    );

    register_setting(
        'hyphuc_ai_settings_group',
        'hyphuc_ai_gemini_model',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'gemini-2.0-flash',
        )
    );
}

add_action(
    'admin_init',
    'hyphuc_ai_register_settings'
);


/**
 * Kiểm tra kết nối Gemini.
 */
function hyphuc_ai_test_gemini_connection()
{
    if (!current_user_can('manage_options')) {
        wp_die('Bạn không có quyền thực hiện thao tác này.');
    }

    if (
        !isset($_POST['hyphuc_ai_test_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['hyphuc_ai_test_nonce']
                )
            ),
            'hyphuc_ai_test_gemini'
        )
    ) {
        wp_die('Yêu cầu không hợp lệ.');
    }

    $api_key = get_option(
        'hyphuc_ai_gemini_api_key',
        ''
    );

    $model = get_option(
        'hyphuc_ai_gemini_model',
        'gemini-2.0-flash'
    );

    if (empty($api_key)) {

        wp_safe_redirect(
            admin_url(
                'admin.php?page=hyphuc-ai-settings&gemini_test=no_key'
            )
        );

        exit;
    }

    $url = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode($model)
    );

    $body = array(
        'contents' => array(
            array(
                'parts' => array(
                    array(
                        'text' => 'Hãy trả lời đúng câu: Kết nối Gemini thành công.'
                    )
                )
            )
        )
    );

    $response = wp_remote_post(
        $url,
        array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ),
            'body' => wp_json_encode($body),
        )
    );

    if (is_wp_error($response)) {

        set_transient(
            'hyphuc_ai_gemini_test_result',
            array(
                'success' => false,
                'message' => $response->get_error_message(),
            ),
            60
        );

    } else {

        $status_code = wp_remote_retrieve_response_code(
            $response
        );

        $response_body = wp_remote_retrieve_body(
            $response
        );

        $data = json_decode(
            $response_body,
            true
        );

        if (
            $status_code >= 200 &&
            $status_code < 300 &&
            isset(
                $data['candidates'][0]['content']['parts'][0]['text']
            )
        ) {

            $answer =
                $data['candidates'][0]['content']['parts'][0]['text'];

            set_transient(
                'hyphuc_ai_gemini_test_result',
                array(
                    'success' => true,
                    'message' => $answer,
                ),
                60
            );

        } else {

            $error_message =
                'Không nhận được phản hồi hợp lệ từ Gemini.';

            if (
                isset(
                    $data['error']['message']
                )
            ) {

                $error_message =
                    $data['error']['message'];

            }

            set_transient(
                'hyphuc_ai_gemini_test_result',
                array(
                    'success' => false,
                    'message' => $error_message,
                ),
                60
            );
        }
    }

    wp_safe_redirect(
        admin_url(
            'admin.php?page=hyphuc-ai-settings&gemini_test=done'
        )
    );

    exit;
}

add_action(
    'admin_post_hyphuc_ai_test_gemini',
    'hyphuc_ai_test_gemini_connection'
);


/**
 * Hiển thị trang cài đặt Gemini.
 */
function hyphuc_ai_settings_page()
{
    $api_key = get_option(
        'hyphuc_ai_gemini_api_key',
        ''
    );

    $model = get_option(
        'hyphuc_ai_gemini_model',
        'gemini-2.0-flash'
    );

    $test_result = get_transient(
        'hyphuc_ai_gemini_test_result'
    );
    ?>

    <div class="wrap">

        <h1>⚙️ Cài đặt HyPhuc AI</h1>

        <p>
            Cấu hình Gemini AI cho chatbot
            Tiệm Trà Hỷ Phúc.
        </p>

        <hr>

        <?php

        if (
            isset($_GET['gemini_test']) &&
            $_GET['gemini_test'] === 'no_key'
        ) {
            ?>

            <div class="notice notice-error">
                <p>
                    <strong>
                        ❌ Chưa có Gemini API key.
                    </strong>
                </p>
            </div>

            <?php
        }

        if (
            isset($_GET['gemini_test']) &&
            $_GET['gemini_test'] === 'done' &&
            is_array($test_result)
        ) {

            if (!empty($test_result['success'])) {
                ?>

                <div class="notice notice-success">
                    <p>
                        <strong>
                            ✅ Gemini đã kết nối thành công!
                        </strong>
                    </p>

                    <p>
                        Phản hồi:
                        <?php
                        echo esc_html(
                            $test_result['message']
                        );
                        ?>
                    </p>
                </div>

                <?php

            } else {
                ?>

                <div class="notice notice-error">
                    <p>
                        <strong>
                            ❌ Không thể kết nối Gemini.
                        </strong>
                    </p>

                    <p>
                        <?php
                        echo esc_html(
                            $test_result['message']
                        );
                        ?>
                    </p>
                </div>

                <?php
            }

            delete_transient(
                'hyphuc_ai_gemini_test_result'
            );
        }

        ?>

        <form
            method="post"
            action="options.php"
        >

            <?php
            settings_fields(
                'hyphuc_ai_settings_group'
            );
            ?>

            <table class="form-table">

                <tr>

                    <th scope="row">

                        <label
                            for="hyphuc_ai_gemini_api_key"
                        >
                            Gemini API Key
                        </label>

                    </th>

                    <td>

                        <input
                            type="password"
                            id="hyphuc_ai_gemini_api_key"
                            name="hyphuc_ai_gemini_api_key"
                            value="<?php
                                echo esc_attr(
                                    $api_key
                                );
                            ?>"
                            class="regular-text"
                            autocomplete="new-password"
                        >

                        <p class="description">
                            Dán Gemini API key vào đây.
                            Không chia sẻ API key công khai.
                        </p>

                    </td>

                </tr>

                <tr>

                    <th scope="row">

                        <label
                            for="hyphuc_ai_gemini_model"
                        >
                            Gemini Model
                        </label>

                    </th>

                    <td>

                        <input
                            type="text"
                            id="hyphuc_ai_gemini_model"
                            name="hyphuc_ai_gemini_model"
                            value="<?php
                                echo esc_attr(
                                    $model
                                );
                            ?>"
                            class="regular-text"
                        >

                    </td>

                </tr>

            </table>

            <?php

            submit_button(
                '💾 Lưu cấu hình Gemini'
            );

            ?>

        </form>

        <hr>

        <h2>Kiểm tra Gemini</h2>

        <p>
            Bấm nút để kiểm tra API key,
            model và kết nối Gemini.
        </p>

        <form
            method="post"
            action="<?php
                echo esc_url(
                    admin_url(
                        'admin-post.php'
                    )
                );
            ?>"
        >

            <input
                type="hidden"
                name="action"
                value="hyphuc_ai_test_gemini"
            >

            <?php

            wp_nonce_field(
                'hyphuc_ai_test_gemini',
                'hyphuc_ai_test_nonce'
            );

            submit_button(
                '🔌 Kiểm tra kết nối Gemini',
                'secondary',
                'submit',
                false
            );

            ?>

        </form>

        <hr>

        <h2>Trạng thái</h2>

        <p>

            <strong>
                Gemini API:
            </strong>

            <?php

            if (!empty($api_key)) {

                echo '✅ Đã lưu API key';

            } else {

                echo '⏳ Chưa cấu hình';

            }

            ?>

        </p>

    </div>

    <?php
}