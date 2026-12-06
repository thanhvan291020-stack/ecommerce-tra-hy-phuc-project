<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================
 * HYPHUC AI - ORDER DETECTOR
 * ==========================================================
 *
 * Nhiệm vụ:
 * - Phân tích câu nói của khách.
 * - Xác định intent.
 * - Nhận diện các thông tin order nếu có.
 *
 * Detector KHÔNG:
 * - Tính giá.
 * - Thêm vào cart.
 * - Kiểm tra giá.
 * - Tự quyết định sản phẩm WooCommerce.
 * - Reset Session.
 *
 * Detector chỉ trả về dữ liệu nhận diện.
 *
 * ==========================================================
 */

class Hyphuc_Order_Detector
{

    /**
     * ======================================================
     * DETECT
     * ======================================================
     */
    public static function detect($message)
    {

        $message = self::normalize($message);

        if ($message === '') {

            return self::result(
                'UNKNOWN',
                $message
            );
        }


        /*
         * ==================================================
         * 1. CANCEL ORDER
         * ==================================================
         *
         * Phải kiểm tra trước các intent khác.
         *
         * Ví dụ:
         * "Thôi không mua nữa"
         * "Hủy đơn"
         * "Không đặt nữa"
         */

        if (self::is_cancel($message)) {

            return self::result(
                'CANCEL_ORDER',
                $message
            );
        }


        /*
         * ==================================================
         * 2. RESET ORDER
         * ==================================================
         */

        if (self::is_reset($message)) {

            return self::result(
                'RESET_ORDER',
                $message
            );
        }


        /*
         * ==================================================
         * 3. CONFIRM ORDER
         * ==================================================
         */

        if (self::is_confirm($message)) {

            return self::result(
                'CONFIRM_ORDER',
                $message
            );
        }


        /*
         * ==================================================
         * 4. REMOVE TOPPING
         * ==================================================
         *
         * Phải đứng trước ADD_TOPPING.
         *
         * "Không lấy trân châu"
         * không được hiểu thành "thêm trân châu".
         */

        $remove_topping =
            self::detect_remove_topping(
                $message
            );

        if ($remove_topping !== null) {

            return self::result(
                'REMOVE_TOPPING',
                $message,
                array(
                    'topping_name' =>
                        $remove_topping,
                )
            );
        }


        /*
         * ==================================================
         * 5. ADD TOPPING
         * ==================================================
         */

         $add_toppings =
        self::detect_add_topping(
            $message
        );

        if ($add_toppings !== null) {

            return self::result(
                'ADD_TOPPING',
                $message,
                array(
                    /*
                     * Giữ topping_name để tương thích
                     * với Flow cũ nếu chỉ có 1 topping.
                     */
                    'topping_name' =>
                        count($add_toppings) === 1
                            ? $add_toppings[0]
                            : null,

                    /*
                     * Danh sách topping mới.
                     * Hỗ trợ chọn nhiều topping một lần.
                     */
                    'topping_names' =>
                        $add_toppings,
                )
            );
        }


        /*
         * ==================================================
         * 6. TYPE
         * ==================================================
         */

        $type =
            self::detect_type(
                $message
            );

        if ($type !== null) {

            return self::result(
                'UPDATE_OPTION',
                $message,
                array(
                    'option' => 'type',
                    'value'  => $type,
                )
            );
        }


        /*
         * ==================================================
         * 7. SIZE
         * ==================================================
         */

        $size =
            self::detect_size(
                $message
            );

        if ($size !== null) {

            return self::result(
                'UPDATE_OPTION',
                $message,
                array(
                    'option' => 'size',
                    'value'  => $size,
                )
            );
        }


        /*
         * ==================================================
         * 8. SUGAR
         * ==================================================
         */

        $sugar =
            self::detect_sugar(
                $message
            );

        if ($sugar !== null) {

            return self::result(
                'UPDATE_OPTION',
                $message,
                array(
                    'option' => 'sugar',
                    'value'  => $sugar,
                )
            );
        }


        /*
         * ==================================================
         * 9. ICE
         * ==================================================
         */

        $ice =
            self::detect_ice(
                $message
            );

        if ($ice !== null) {

            return self::result(
                'UPDATE_OPTION',
                $message,
                array(
                    'option' => 'ice',
                    'value'  => $ice,
                )
            );
        }


        /*
         * ==================================================
         * 10. QUANTITY
         * ==================================================
         */

        $quantity =
            self::detect_quantity(
                $message
            );

        if ($quantity !== null) {

            return self::result(
                'UPDATE_OPTION',
                $message,
                array(
                    'option' => 'quantity',
                    'value'  => $quantity,
                )
            );
        }


        /*
         * ==================================================
         * 11. ORDER
         * ==================================================
         *
         * Các câu thể hiện ý định đặt món.
         */

        if (self::is_order($message)) {

            return self::result(
                'ORDER',
                $message
            );
        }


        /*
         * ==================================================
         * 12. CONSULTATION
         * ==================================================
         */

        if (self::is_consultation($message)) {

            return self::result(
                'CONSULTATION',
                $message
            );
        }


        /*
         * ==================================================
         * 13. UNKNOWN
         * ==================================================
         */

        return self::result(
            'UNKNOWN',
            $message
        );
    }


    /**
     * ======================================================
     * RESULT
     * ======================================================
     */
    private static function result(
        $intent,
        $message,
        $data = array()
    ) {

        return array(
            'intent'  => $intent,
            'message' => $message,
            'data'    => $data,
        );
    }


    /**
     * ======================================================
     * NORMALIZE
     * ======================================================
     */
    private static function normalize($message)
    {

        $message = wp_strip_all_tags(
            (string) $message
        );

        $message = trim(
            mb_strtolower(
                $message,
                'UTF-8'
            )
        );

        $message = preg_replace(
            '/\s+/u',
            ' ',
            $message
        );

        return $message;
    }

    /**
     * ======================================================
     * NORMALIZE PLAIN TEXT
     * ======================================================
     *
     * Có dấu:
     * "Lấy trà sữa truyền thống"
     *
     * Không dấu:
     * "lay tra sua truyen thong"
     *
     * đều về cùng một dạng.
     */
    private static function normalize_plain(
        $message
    ) {

        $message =
            self::normalize(
                $message
            );


        if (
            function_exists(
                'remove_accents'
            )
        ) {

            $message =
                remove_accents(
                    $message
                );
        }


        $message =
            mb_strtolower(
                $message,
                'UTF-8'
            );


        $message =
            preg_replace(
                '/[.,!?;:]+/u',
                ' ',
                $message
            );


        $message =
            preg_replace(
                '/\s+/u',
                ' ',
                $message
            );


        return trim(
            $message
        );
    }


    /**
     * ======================================================
     * CANCEL
     * ======================================================
     */
    private static function is_cancel($message)
    {

        /*
        * Dùng bản không dấu để hiểu:
        *
        * "dẹp khỏi mua nữa"
        * "dep khoi mua nua"
        * "dẹp khỏi mua nửa"
        * "thôi khỏi"
        * "khỏi mua"
        */
        $plain =
            self::normalize_plain(
                $message
            );


        $patterns =
            array(
                'thoi khong mua nua',
                'khong mua nua',
                'ko mua nua',

                'khong dat nua',
                'ko dat nua',

                'thoi khong dat',

                'huy don',
                'huy mon',

                'bo don',
                'bo mon',

                'khong can nua',
                'ko can nua',

                /*
                * Cách nói đời thường.
                */
                'dep khoi mua',
                'dep di',

                'khoi mua',
                'thoi khoi mua',
                'thoi khoi',

                'khoi dat',
                'thoi nghi',
            );


        return self::contains_any(
            $plain,
            $patterns
        );
    }


    /**
     * ======================================================
     * RESET
     * ======================================================
     */
    private static function is_reset($message)
    {

        $patterns = array(
            'đặt lại từ đầu',
            'làm lại từ đầu',
            'chọn lại từ đầu',
            'bắt đầu lại',
            'reset đơn',
            'reset lại',
        );

        return self::contains_any(
            $message,
            $patterns
        );
    }


    /**
     * ======================================================
     * CONFIRM
     * ======================================================
     */
    private static function is_confirm($message)
    {
        $patterns = array(
            'xác nhận',
            'xác nhận đặt',
            'đúng rồi',
            'đúng rồi đó',

            'ok',
            'okay',
            'oke',
            'ok đặt',
            'ok nhé',
            'ok nha',
            'ok luôn',

            'đồng ý',
            'đồng ý đặt',
            'đặt đi',
            'chốt đơn',
            'chốt món',
            'chốt đi',
            'lấy món này',
            'lấy món đó',
            'đặt món này',
            'đặt món đó',
        );

        /*
        * Tránh biến các câu như:
        * "không ok"
        * thành xác nhận.
        */
        if (
            self::contains_any(
                $message,
                array(
                    'không ok',
                    'không đồng ý',
                    'chưa đồng ý',
                )
            )
        ) {
            return false;
        }

        /*
        * Trường hợp câu chỉ là:
        * ok / okay / oke
        *
        * hoặc có thêm cách nói lịch sự:
        * dạ ok
        * vâng ok
        * ok ạ
        */
        if (
            preg_match(
                '/^(dạ\s+|vâng\s+|vâng,\s*|ừ\s+|uh\s+|ừm\s+)?(ok|okay|oke)(\s+ạ|\s+nhé|\s+nha)?[.!]*$/u',
                $message
            )
        ) {
            return true;
        }

        return self::contains_any(
            $message,
            $patterns
        );
    }


    /**
     * ======================================================
     * REMOVE TOPPING
     * ======================================================
     */
    private static function detect_remove_topping(
    $message
    ) {

        /*
        * Không được coi ĐÁ / ĐƯỜNG / SIZE
        * là topping.
        */
        $plain =
            self::normalize_plain(
                $message
            );


        if (
            preg_match(
                '/\b(?:da|duong|size)\b/u',
                $plain
            )
        ) {

            return null;
        }


        /*
        * Pattern cụ thể phải đứng trước
        * pattern tổng quát.
        */
        $patterns =
            array(
                '/không lấy topping (.+)$/u',
                '/không thêm topping (.+)$/u',
                '/bỏ topping (.+)$/u',
                '/bỏ phần topping (.+)$/u',

                '/không lấy (.+)$/u',
                '/không thêm (.+)$/u',
                '/bỏ (.+)$/u',
            );


        foreach ($patterns as $pattern) {

            if (
                preg_match(
                    $pattern,
                    $message,
                    $matches
                )
            ) {

                return trim(
                    $matches[1]
                );
            }
        }


        return null;
    }


    /**
     * ======================================================
     * ADD TOPPING
     * ======================================================
     */
        private static function detect_add_topping(
        $message
        ) {

                $plain =
            self::normalize_plain(
                $message
            );


        /*
        * Câu đang nói về option đồ uống,
        * không phải topping.
        */
        if (
            preg_match(
                '/\b(?:da|duong|size)\b/u',
                $plain
            )
        ) {

            return null;
        }


        /*
         * ==================================================
         * NHẬN DIỆN Ý ĐỊNH THÊM / CHỌN TOPPING
         * ==================================================
         *
         * Ví dụ:
         *
         * thêm thạch sâm dứa
         * thêm topping thạch sâm dứa
         * lấy topping thạch sâm dứa
         * chọn topping thạch sâm dứa
         *
         * lấy topping thạch sâm dứa,
         * thạch quế hoa,
         * thạch lựu đỏ
         *
         * ==================================================
         */

        $patterns = array(

        /*
        * Detector toàn cục chỉ nhận ADD_TOPPING
        * khi khách nói rõ chữ "topping".
        *
        * Các câu:
        *
        * "thêm ô long"
        * "thêm hạt sen"
        *
        * khi bot ĐANG HỎI TOPPING
        * đã được Flow xử lý theo ngữ cảnh.
        *
        * Nhờ vậy:
        *
        * "lấy thêm chè"
        * "thêm trà sữa"
        *
        * không bị hiểu nhầm thành topping.
        */

        '/^(?:mình\s+)?(?:muốn\s+)?thêm\s+topping\s+(.+)$/u',

        '/^(?:mình\s+)?(?:muốn\s+)?lấy\s+topping\s+(.+)$/u',

        '/^(?:mình\s+)?(?:muốn\s+)?chọn\s+topping\s+(.+)$/u',

        '/^(?:mình\s+)?(?:muốn\s+)?cho\s+thêm\s+topping\s+(.+)$/u',
    );


        $raw_toppings = null;


        foreach ($patterns as $pattern) {

            if (
                preg_match(
                    $pattern,
                    $message,
                    $matches
                )
            ) {

                $raw_toppings =
                    isset($matches[1])
                        ? trim($matches[1])
                        : '';

                break;
            }
        }


        if (
            $raw_toppings === null ||
            $raw_toppings === ''
        ) {

            return null;
        }


        /*
         * ==================================================
         * TÁCH NHIỀU TOPPING
         * ==================================================
         *
         * Hỗ trợ:
         *
         * A, B, C
         * A và B
         * A với B
         * A + B
         *
         * ==================================================
         */

        $parts =
            preg_split(
                '/\s*(?:,|;|\+|\bvà\b|\bvoi\b|\bvới\b)\s*/u',
                $raw_toppings
            );


        if (
            !is_array($parts) ||
            empty($parts)
        ) {

            return null;
        }


        $toppings =
            array();


        foreach ($parts as $part) {

            $part =
                trim(
                    $part
                );


            /*
             * Dọn các từ thừa có thể còn sót lại.
             */
            $part =
                preg_replace(
                    '/^(?:topping\s+)/u',
                    '',
                    $part
                );


            $part =
                trim(
                    $part
                );


            if ($part === '') {
                continue;
            }


            if (
                !in_array(
                    $part,
                    $toppings,
                    true
                )
            ) {

                $toppings[] =
                    $part;
            }
        }


        if (empty($toppings)) {
            return null;
        }


        return $toppings;
    }


    /**
     * ======================================================
     * TYPE
     * ======================================================
     */
    private static function detect_type($message)
    {

        if (
            self::contains_any(
                $message,
                array(
                    'đá riêng',
                    'da rieng',
                )
            )
        ) {
            return 'separate_ice';
        }


        if (
            self::contains_any(
                $message,
                array(
                    'nóng',
                    'nong',
                    'nóng nha',
                    'nóng nhé',
                )
            )
        ) {
            return 'hot';
        }


        if (
            self::contains_any(
                $message,
                array(
                    'lạnh',
                    'lanh',
                )
            )
        ) {
            return 'cold';
        }

        return null;
    }


    /**
     * ======================================================
     * SIZE
     * ======================================================
     */
    private static function detect_size($message)
    {
        /*
        * Chỉ nhận diện S / M / L khi đây thực sự là
        * một lựa chọn size độc lập.
        *
        * Ví dụ hợp lệ:
        * - size S
        * - size M
        * - size L
        * - S
        * - M
        * - L
        *
        * Không được nhận:
        * - em
        * - làm
        * - trà sữa
        * - muốn
        */

        if (
            preg_match(
                '/(?:^|\s)(?:size\s*)?L(?:\s|$)/iu',
                $message
            )
        ) {
            return 'L';
        }

        if (
            preg_match(
                '/(?:^|\s)(?:size\s*)?M(?:\s|$)/iu',
                $message
            )
        ) {
            return 'M';
        }

        if (
            preg_match(
                '/(?:^|\s)(?:size\s*)?S(?:\s|$)/iu',
                $message
            )
        ) {
            return 'S';
        }

        return null;
    }


    /**
     * ======================================================
     * SUGAR
     * ======================================================
     */
    private static function detect_sugar(
        $message
    ) {

        if (
            self::contains_any(
                $message,
                array(
                    'không đường',
                    'khong duong',
                    '0 đường',
                    '0 duong',
                )
            )
        ) {
            return 'none';
        }


        if (
            self::contains_any(
                $message,
                array(
                    'ít đường',
                    'it duong',
                    'ít ngọt',
                    'it ngot',
                )
            )
        ) {
            return 'less';
        }


        if (
            self::contains_any(
                $message,
                array(
                    '100% đường',
                    'đủ đường',
                    'du duong',
                    'bình thường',
                    'binh thuong',
                )
            )
        ) {
            return '100%';
        }

        return null;
    }


    /**
     * ======================================================
     * ICE
     * ======================================================
     */
    private static function detect_ice(
        $message
    ) {

        if (
            self::contains_any(
                $message,
                array(
                    'không đá',
                    'khong da',
                    'bỏ đá',
                    'bo da',
                )
            )
        ) {
            return 'none';
        }


        if (
            self::contains_any(
                $message,
                array(
                    'ít đá',
                    'it da',
                )
            )
        ) {
            return 'less';
        }


        if (
            self::contains_any(
                $message,
                array(
                    '100% đá',
                    'đá bình thường',
                    'da binh thuong',
                    'nhiều đá',
                    'nhieu da',
                )
            )
        ) {
            return 'normal';
        }

        return null;
    }


    /**
     * ======================================================
     * QUANTITY
     * ======================================================
     */
    private static function detect_quantity(
        $message
    ) {

        if (
            preg_match(
                '/(?:^|\s)(\d+)\s*(?:ly|cốc|coc|phần|phan|chai)\b/u',
                $message,
                $matches
            )
        ) {

            $quantity =
                absint(
                    $matches[1]
                );

            if ($quantity > 0) {
                return $quantity;
            }
        }


        if (
            preg_match(
                '/(?:số lượng|so luong|sl)\s*(\d+)/u',
                $message,
                $matches
            )
        ) {

            $quantity =
                absint(
                    $matches[1]
                );

            if ($quantity > 0) {
                return $quantity;
            }
        }

        return null;
    }

    /**
     * ======================================================
     * ORDER
     * ======================================================
     *
     * Nhận diện ý định đặt món theo ngôn ngữ đời thường.
     *
     * Hỗ trợ:
     * - Có dấu / không dấu.
     * - Câu lịch sự.
     * - Câu cộc lốc.
     * - Cách nói Nam / Bắc.
     *
     * Không xử lý:
     * - không lấy topping
     * - không lấy đá
     * - lấy thêm topping
     *
     * Vì các intent đó đã được xử lý trước ORDER.
     */
    private static function is_order(
        $message
    ) {

        $plain =
            self::normalize_plain(
                $message
            );


        if ($plain === '') {
            return false;
        }


        /*
        * ==============================================
        * CÁC CÂU KHÔNG PHẢI ORDER MỚI
        * ==============================================
        */
        if (
            preg_match(
                '/\b(?:khong|ko|k)\s+lay\b/u',
                $plain
            )
        ) {

            return false;
        }


        if (
            preg_match(
                '/\blay\s+them\s+(?:topping|thach|tran chau|khuc bach)\b/u',
                $plain
            )
        ) {

            return false;
        }


        /*
        * ==============================================
        * ĐỘNG TỪ ĐẶT MÓN RÕ RÀNG
        * ==============================================
        *
        * đặt...
        * order...
        * mua...
        * gọi...
        */
        if (
            preg_match(
                '/\b(?:dat|order|mua|goi mon)\b/u',
                $plain
            )
        ) {

            return true;
        }

        /*
        * ==============================================
        * "LẤY THÊM MÓN KHÁC"
        * ==============================================
        *
        * Hợp lệ:
        *
        * lấy thêm chè
        * lấy thêm trà sữa
        * lấy thêm món khác
        *
        * Không hợp lệ:
        *
        * lấy thêm topping
        * lấy thêm thạch
        * lấy thêm trân châu
        * lấy thêm khúc bạch
        */
        if (
            preg_match(
                '/(?:^|\s)lay\s+them\s+(?!topping\b|thach\b|tran chau\b|khuc bach\b).+/u',
                $plain
            )
        ) {

            return true;
        }

        /*
        * ==============================================
        * "LẤY ..."
        * ==============================================
        *
        * lấy trà sữa truyền thống
        * lấy ly này
        * lấy 2 ly
        */
        if (
            preg_match(
                '/(?:^|\s)lay\s+(?!them\b|bot\b|ra\b|topping\b).+/u',
                $plain
            )
        ) {

            return true;
        }


        /*
        * ==============================================
        * "CHO ..."
        * ==============================================
        *
        * cho em trà sữa...
        * cho mình...
        * cho tôi...
        * cho anh...
        * cho chị...
        *
        * hoặc nói cộc:
        *
        * cho 2 ly truyền thống
        */
        if (
            preg_match(
                '/(?:^|\s)cho\s+(?:(?:em|minh|toi|anh|chi)\s+)?(?:\d+\s+)?(?:ly\s+)?\S+/u',
                $plain
            )
        ) {

            return true;
        }


        /*
        * ==============================================
        * "MUỐN ..."
        * ==============================================
        */
        if (
            preg_match(
                '/\b(?:em|minh|toi|anh|chi)?\s*muon\s+(?:dat|mua|lay|goi)?\s*\S+/u',
                $plain
            )
        ) {

            return true;
        }


        /*
        * ==============================================
        * CÁCH NÓI ĐỜI THƯỜNG
        * ==============================================
        *
        * làm cho ly...
        * làm ly...
        * quất ly...
        */
        if (
            preg_match(
                '/(?:^|\s)(?:lam|quat)\s+(?:(?:cho\s+)?(?:em|minh|toi|anh|chi)\s+)?(?:\d+\s+)?(?:ly\s+)?\S+/u',
                $plain
            )
        ) {

            return true;
        }


        /*
        * ==============================================
        * CÂU CỘC LỐC CÓ SỐ LƯỢNG
        * ==============================================
        *
        * 2 ly trà sữa truyền thống
        * 1 cốc thảo mộc
        * 3 chai ...
        */
        if (
            preg_match(
                '/(?:^|\s)\d+\s*(?:ly|coc|chai|phan)\s+\S+/u',
                $plain
            )
        ) {

            return true;
        }


        return false;
    }


    /**
     * ======================================================
     * CONSULTATION
     * ======================================================
     */
    private static function is_consultation(
        $message
    ) {

        $patterns = array(
            'bao nhiêu tiền',
            'giá bao nhiêu',
            'giá',
            'có những gì',
            'có món gì',
            'tư vấn',
            'nên uống gì',
            'nên chọn gì',
            'món nào',
            'thành phần',
        );

        return self::contains_any(
            $message,
            $patterns
        );
    }


    /**
     * ======================================================
     * CONTAINS ANY
     * ======================================================
     */
    private static function contains_any(
        $message,
        $patterns
    ) {

        foreach ($patterns as $pattern) {

            if (
                mb_strpos(
                    $message,
                    $pattern,
                    0,
                    'UTF-8'
                ) !== false
            ) {
                return true;
            }
        }

        return false;
    }
}