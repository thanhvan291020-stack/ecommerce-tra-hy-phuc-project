<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Trang kiểm tra HyPhuc AI.
 */
function hyphuc_ai_test_page()
{
    $question = '';
    $answer = '';
    $error = '';

    if (
        isset($_POST['hyphuc_ai_question'])
    ) {

        if (
            !isset($_POST['hyphuc_ai_test_nonce']) ||
            !wp_verify_nonce(
                sanitize_text_field(
                    wp_unslash(
                        $_POST['hyphuc_ai_test_nonce']
                    )
                ),
                'hyphuc_ai_test'
            )
        ) {

            $error = 'Yêu cầu không hợp lệ.';

        } else {

            $question = sanitize_textarea_field(
                wp_unslash(
                    $_POST['hyphuc_ai_question']
                )
            );

            if (empty($question)) {

                $error =
                    'Vui lòng nhập câu hỏi.';

            } else {

                $prompt =
                    hyphuc_ai_build_rag_prompt(
                        $question
                    );

                $gemini =
                    new HyPhuc_AI_Gemini();

                $result =
                    $gemini->ask(
                        $prompt
                    );

                if (
                    !empty(
                        $result['success']
                    )
                ) {

                    $answer =
                        $result['message'];

                } else {

                    $error =
                        $result['message'];
                }
            }
        }
    }

    ?>

    <div class="wrap">

        <h1>
            🤖 HyPhuc AI Test
        </h1>

        <p>
            Kiểm tra khả năng AI đọc
            dữ liệu WooCommerce và trả lời
            câu hỏi của khách hàng.
        </p>

        <hr>

        <?php

        if (!empty($error)) {
            ?>

            <div class="notice notice-error">

                <p>

                    <strong>
                        ❌ Có lỗi:
                    </strong>

                    <?php
                    echo esc_html(
                        $error
                    );
                    ?>

                </p>

            </div>

            <?php
        }

        if (!empty($answer)) {
            ?>

            <div class="notice notice-success">

                <h2>
                    ✅ Phản hồi của HyPhuc AI
                </h2>

                <div
                    style="
                        background:#fff;
                        border:1px solid #ccd0d4;
                        padding:20px;
                        max-width:900px;
                        white-space:pre-wrap;
                    "
                >

                    <?php
                    echo esc_html(
                        $answer
                    );
                    ?>

                </div>

            </div>

            <?php
        }

        ?>

        <form
            method="post"
        >

            <?php

            wp_nonce_field(
                'hyphuc_ai_test',
                'hyphuc_ai_test_nonce'
            );

            ?>

            <table
                class="form-table"
            >

                <tr>

                    <th
                        scope="row"
                    >

                        <label
                            for="hyphuc_ai_question"
                        >

                            Câu hỏi của khách

                        </label>

                    </th>

                    <td>

                        <textarea
                            id="hyphuc_ai_question"
                            name="hyphuc_ai_question"
                            rows="5"
                            class="large-text"
                            placeholder="Ví dụ: Trà Hỷ Phúc Dưỡng Nhan giá bao nhiêu?"
                        ><?php
                        echo esc_textarea(
                            $question
                        );
                        ?></textarea>

                    </td>

                </tr>

            </table>

            <?php

            submit_button(
                '🤖 Hỏi HyPhuc AI'
            );

            ?>

        </form>

        <hr>

        <h2>
            Câu hỏi gợi ý
        </h2>

        <ul>

            <li>
                Trà Hỷ Phúc Dưỡng Nhan
                giá bao nhiêu?
            </li>

            <li>
                Cửa hàng hiện có
                những topping nào?
            </li>

            <li>
                Gợi ý cho tôi một
                loại trà thanh mát.
            </li>

            <li>
                Trà sữa thảo mộc
                giá bao nhiêu?
            </li>

        </ul>

    </div>

    <?php
}