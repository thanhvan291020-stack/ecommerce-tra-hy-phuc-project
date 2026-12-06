<?php

if (!defined('ABSPATH')) {
    exit;
}

class HyPhuc_AI_Knowledge_Builder
{
    /**
     * Lấy toàn bộ sản phẩm
     * WooCommerce đang xuất bản.
     */
    public function get_products()
    {
        if (
            !class_exists(
                'WooCommerce'
            )
        ) {
            return array();
        }

        $args = array(
            'status' => 'publish',
            'limit'  => -1,
        );

        return wc_get_products(
            $args
        );
    }


    /**
     * Lấy toàn bộ bài Tin tức
     * đang được xuất bản.
     */
    public function get_posts()
    {
        $args = array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        return get_posts(
            $args
        );
    }


    /**
     * Tạo dữ liệu Knowledge Base
     * từ WooCommerce và Tin tức.
     */
    public function build_knowledge()
    {
        $products =
            $this->get_products();

        $posts =
            $this->get_posts();

        $knowledge = array(
            'site_name' =>
                get_bloginfo(
                    'name'
                ),

            'generated_at' =>
                current_time(
                    'mysql'
                ),

            'total_products' =>
                count(
                    $products
                ),

            'total_posts' =>
                count(
                    $posts
                ),

            'products' =>
                array(),

            'posts' =>
                array(),
        );


        /*
         * Đọc sản phẩm WooCommerce.
         */
        foreach (
            $products
            as $product
        ) {

            $categories =
                wp_get_post_terms(
                    $product->get_id(),
                    'product_cat',
                    array(
                        'fields' =>
                            'names',
                    )
                );

            $knowledge['products'][] =
                array(

                    'id' =>
                        $product->get_id(),

                    'name' =>
                        $product->get_name(),

                    'price' =>
                        $product->get_price(),

                    'price_text' =>
                        wp_strip_all_tags(
                            $product
                                ->get_price_html()
                        ),

                    'categories' =>
                        $categories,

                    'description' =>
                        wp_strip_all_tags(
                            $product
                                ->get_description()
                        ),

                    'short_description' =>
                        wp_strip_all_tags(
                            $product
                                ->get_short_description()
                        ),

                    'status' =>
                        $product
                            ->get_status(),

                    'url' =>
                        get_permalink(
                            $product
                                ->get_id()
                        ),

                );
        }


        /*
         * Đọc bài Tin tức WordPress.
         */
        foreach (
            $posts
            as $post
        ) {

            $categories =
                wp_get_post_categories(
                    $post->ID,
                    array(
                        'fields' =>
                            'names',
                    )
                );

            $knowledge['posts'][] =
                array(

                    'id' =>
                        $post->ID,

                    'title' =>
                        get_the_title(
                            $post->ID
                        ),

                    'date' =>
                        get_the_date(
                            'd/m/Y',
                            $post->ID
                        ),

                    'categories' =>
                        $categories,

                    'excerpt' =>
                        wp_strip_all_tags(
                            get_the_excerpt(
                                $post->ID
                            )
                        ),

                    'content' =>
                        wp_strip_all_tags(
                            apply_filters(
                                'the_content',
                                $post
                                    ->post_content
                            )
                        ),

                    'url' =>
                        get_permalink(
                            $post->ID
                        ),

                );
        }


        return $knowledge;
    }


    /**
     * Chuyển Knowledge Base
     * thành văn bản gửi Gemini.
     */
    public function get_knowledge_text()
    {
        $knowledge =
            $this->build_knowledge();

        $text = '';


        /*
         * Thông tin cửa hàng.
         */
        $text .=
            'THÔNG TIN CỬA HÀNG: ';

        $text .=
            $knowledge[
                'site_name'
            ];

        $text .=
            "\n";


        /*
         * Tổng sản phẩm.
         */
        $text .=
            'TỔNG SỐ SẢN PHẨM: ';

        $text .=
            $knowledge[
                'total_products'
            ];

        $text .=
            "\n";


        /*
         * Tổng bài Tin tức.
         */
        $text .=
            'TỔNG SỐ BÀI TIN TỨC: ';

        $text .=
            $knowledge[
                'total_posts'
            ];

        $text .=
            "\n\n";


        /*
         * Dữ liệu sản phẩm.
         */
        foreach (
            $knowledge[
                'products'
            ]
            as $product
        ) {

            $text .=
                'SẢN PHẨM: ';

            $text .=
                $product[
                    'name'
                ];

            $text .=
                "\n";


            $text .=
                'GIÁ: ';

            $text .=
                $product[
                    'price_text'
                ];

            $text .=
                "\n";


            $text .=
                'DANH MỤC: ';

            $text .=
                implode(
                    ', ',
                    $product[
                        'categories'
                    ]
                );

            $text .=
                "\n";


            if (
                !empty(
                    $product[
                        'short_description'
                    ]
                )
            ) {

                $text .=
                    'MÔ TẢ NGẮN: ';

                $text .=
                    $product[
                        'short_description'
                    ];

                $text .=
                    "\n";

            }


            if (
                !empty(
                    $product[
                        'description'
                    ]
                )
            ) {

                $text .=
                    'MÔ TẢ: ';

                $text .=
                    $product[
                        'description'
                    ];

                $text .=
                    "\n";

            }


            $text .=
                'LIÊN KẾT: ';

            $text .=
                $product[
                    'url'
                ];

            $text .=
                "\n";


            $text .=
                "--------------------\n";

        }


        /*
         * Dữ liệu Tin tức.
         */
        $text .=
            "\n";

        $text .=
            'TIN TỨC VÀ BÀI VIẾT:';

        $text .=
            "\n";

        $text .=
            "====================\n";


        foreach (
            $knowledge[
                'posts'
            ]
            as $post
        ) {

            $text .=
                'TIÊU ĐỀ: ';

            $text .=
                $post[
                    'title'
                ];

            $text .=
                "\n";


            $text .=
                'NGÀY ĐĂNG: ';

            $text .=
                $post[
                    'date'
                ];

            $text .=
                "\n";


            if (
                !empty(
                    $post[
                        'categories'
                    ]
                )
            ) {

                $text .=
                    'DANH MỤC: ';

                $text .=
                    implode(
                        ', ',
                        $post[
                            'categories'
                        ]
                    );

                $text .=
                    "\n";

            }


            if (
                !empty(
                    $post[
                        'excerpt'
                    ]
                )
            ) {

                $text .=
                    'TÓM TẮT: ';

                $text .=
                    $post[
                        'excerpt'
                    ];

                $text .=
                    "\n";

            }


            if (
                !empty(
                    $post[
                        'content'
                    ]
                )
            ) {

                $text .=
                    'NỘI DUNG: ';

                $text .=
                    $post[
                        'content'
                    ];

                $text .=
                    "\n";

            }


            $text .=
                'LIÊN KẾT: ';

            $text .=
                $post[
                    'url'
                ];

            $text .=
                "\n";


            $text .=
                "--------------------\n";

        }


        return $text;
    }
}


/**
 * Khởi tạo Knowledge Builder.
 */
$GLOBALS[
    'hyphuc_ai_kb'
] =
new HyPhuc_AI_Knowledge_Builder();