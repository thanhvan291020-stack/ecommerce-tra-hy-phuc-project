<?php

if (!defined('ABSPATH')) {
    exit;
}

$product_categories = get_terms(
    array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
    )
);

?>

<div class="wrap">

    <h1>☕ Menu Builder</h1>

    <p>
        Quản lý menu của Tiệm Trà Hỷ Phúc.
    </p>

    <table class="widefat striped">

        <thead>

            <tr>

                <th width="60">
                    STT
                </th>

                <th>
                    Danh mục
                </th>

                <th width="180">
                    Trạng thái
                </th>

            </tr>

        </thead>

        <tbody>

        <?php

        if (!empty($product_categories)) :

            $i = 1;

            foreach ($product_categories as $category) :

        ?>

            <tr>

                <td>

                    <?php echo $i++; ?>

                </td>

                <td>

                    <?php
                    echo esc_html(
                        $category->name
                    );
                    ?>

                </td>

                <td>

                    <span
                    style="
                    color:#c97b00;
                    font-weight:bold;
                    ">

                    ⚙ Chưa cấu hình

                    </span>

                </td>

            </tr>

        <?php

            endforeach;

        else :

        ?>

            <tr>

                <td
                colspan="3">

                    Chưa có danh mục.

                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>