<?php

if (!defined('ABSPATH')) {
    exit;
}

class HyPhuc_AI_Gemini
{
    /**
     * ======================================================
     * CẤU HÌNH RETRY
     * ======================================================
     */

    private const MAX_ATTEMPTS = 3;

    /**
     * Thời gian chờ giữa các lần retry
     * tính bằng microsecond.
     *
     * 800000  = 0.8 giây
     * 1600000 = 1.6 giây
     */
    private const RETRY_DELAYS = array(
        800000,
        1600000,
    );


    /**
     * ======================================================
     * GỬI CÂU HỎI ĐẾN GEMINI
     * ======================================================
     */
    public function ask($prompt)
    {
        $api_key = get_option(
            'hyphuc_ai_gemini_api_key',
            ''
        );

        $model = get_option(
            'hyphuc_ai_gemini_model',
            'gemini-3.1-flash-lite'
        );


        /*
         * ==================================================
         * API KEY
         * ==================================================
         */

        if (empty($api_key)) {

            $this->log_error(
                'Gemini API Key chưa được cấu hình.'
            );

            return $this->fallback_response();
        }


        /*
         * ==================================================
         * ENDPOINT
         * ==================================================
         */

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($model)
        );


        /*
         * ==================================================
         * REQUEST BODY
         * ==================================================
         */

        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array(
                            'text' => $prompt
                        )
                    )
                )
            )
        );


        /*
         * ==================================================
         * RETRY LOOP
         * ==================================================
         */

        for (
            $attempt = 1;
            $attempt <= self::MAX_ATTEMPTS;
            $attempt++
        ) {

            $response = wp_remote_post(
                $url,
                array(
                    'timeout' => 60,

                    'headers' => array(
                        'Content-Type' =>
                            'application/json',

                        'x-goog-api-key' =>
                            $api_key,
                    ),

                    'body' =>
                        wp_json_encode(
                            $body
                        ),
                )
            );


            /*
             * ==============================================
             * WORDPRESS / NETWORK ERROR
             * ==============================================
             */

            if (is_wp_error($response)) {

                $this->log_error(
                    sprintf(
                        'Gemini network error. Attempt %d/%d. Error: %s',
                        $attempt,
                        self::MAX_ATTEMPTS,
                        $response->get_error_message()
                    )
                );


                /*
                 * Còn lượt
                 * → retry.
                 */
                if (
                    $attempt <
                    self::MAX_ATTEMPTS
                ) {

                    $this->wait_before_retry(
                        $attempt
                    );

                    continue;
                }


                return $this->fallback_response();
            }


            /*
             * ==============================================
             * HTTP STATUS
             * ==============================================
             */

            $status_code =
                wp_remote_retrieve_response_code(
                    $response
                );


            $response_body =
                wp_remote_retrieve_body(
                    $response
                );


            $data =
                json_decode(
                    $response_body,
                    true
                );


            /*
             * ==============================================
             * SUCCESS
             * ==============================================
             */

            if (
                $status_code >= 200 &&
                $status_code < 300 &&
                isset(
                    $data['candidates'][0]
                         ['content']
                         ['parts'][0]
                         ['text']
                )
            ) {

                $answer =
                    trim(
                        $data['candidates'][0]
                             ['content']
                             ['parts'][0]
                             ['text']
                    );


                if ($answer !== '') {

                    return array(
                        'success' => true,
                        'message' => $answer
                    );
                }
            }


            /*
             * ==============================================
             * LẤY THÔNG TIN LỖI ĐỂ GHI LOG
             * ==============================================
             */

            $technical_error =
                'Gemini không trả về phản hồi hợp lệ.';


            if (
                isset(
                    $data['error']['message']
                )
            ) {

                $technical_error =
                    $data['error']['message'];
            }


            $this->log_error(
                sprintf(
                    'Gemini API error. HTTP %d. Attempt %d/%d. Model: %s. Error: %s',
                    $status_code,
                    $attempt,
                    self::MAX_ATTEMPTS,
                    $model,
                    $technical_error
                )
            );


            /*
             * ==============================================
             * LỖI CÓ THỂ RETRY
             * ==============================================
             *
             * 429 = Too Many Requests
             * 500 = Server Error
             * 502 = Bad Gateway
             * 503 = Service Unavailable / High Demand
             * 504 = Gateway Timeout
             */

            if (
                $this->should_retry(
                    $status_code
                )
            ) {

                if (
                    $attempt <
                    self::MAX_ATTEMPTS
                ) {

                    $this->wait_before_retry(
                        $attempt
                    );

                    continue;
                }
            }


            /*
             * ==============================================
             * LỖI KHÔNG NÊN RETRY
             * ==============================================
             *
             * Ví dụ:
             * 400 request sai
             * 401 API key sai
             * 403 không có quyền
             * 404 model sai
             *
             * Không retry vô ích.
             */

            return $this->fallback_response();
        }


        /*
         * Fallback an toàn.
         */
        return $this->fallback_response();
    }


    /**
     * ======================================================
     * KIỂM TRA HTTP CODE CÓ NÊN RETRY KHÔNG
     * ======================================================
     */
    private function should_retry(
        $status_code
    ) {

        $retryable_codes = array(
            429,
            500,
            502,
            503,
            504,
        );


        return in_array(
            (int) $status_code,
            $retryable_codes,
            true
        );
    }


    /**
     * ======================================================
     * CHỜ TRƯỚC KHI RETRY
     * ======================================================
     */
    private function wait_before_retry(
        $attempt
    ) {

        $index =
            $attempt - 1;


        if (
            isset(
                self::RETRY_DELAYS[$index]
            )
        ) {

            usleep(
                self::RETRY_DELAYS[$index]
            );
        }
    }


    /**
     * ======================================================
     * FALLBACK CHO KHÁCH
     * ======================================================
     *
     * Không bao giờ đưa lỗi kỹ thuật của Google
     * ra giao diện chat.
     */
    private function fallback_response()
    {

        return array(
            'success' => false,

            'message' =>
                'Dạ, Hỷ Phúc A.I đang bận xử lý một chút ạ. Anh/chị thử gửi lại câu hỏi giúp em nhé.'
        );
    }


    /**
     * ======================================================
     * GHI LOG KỸ THUẬT
     * ======================================================
     *
     * Khách không thấy lỗi.
     * Admin vẫn có thể kiểm tra WooCommerce Logs.
     */
    private function log_error(
        $message
    ) {

        if (
            function_exists(
                'wc_get_logger'
            )
        ) {

            $logger =
                wc_get_logger();


            $logger->error(
                $message,
                array(
                    'source' =>
                        'hyphuc-ai-gemini'
                )
            );


            return;
        }


        /*
         * Nếu WooCommerce logger
         * chưa sẵn sàng.
         */
        if (
            defined('WP_DEBUG') &&
            WP_DEBUG
        ) {

            error_log(
                '[HyPhuc AI Gemini] ' .
                $message
            );
        }
    }
}