/*
 * =========================================================
 * HYPHUC AI - ORDER JS
 * QUANTITY SYNC STABLE VERSION
 *
 * Chức năng:
 * - Chọn loại nóng / lạnh
 * - Chọn size
 * - Chọn đường
 * - Chọn đá
 * - Chọn topping
 * - Tính giá
 * - Đồng bộ quantity WooCommerce
 * - Quantity trong Tạm tính chỉ hiển thị
 * - Mặc định quantity = 1
 * - Hỗ trợ Product Page
 * - Hỗ trợ Quick View / AJAX
 * =========================================================
 */


/* =========================================================
 * 1. FORMAT PRICE
 * =========================================================
 */

function hyphucFormatPrice(price) {

    return new Intl.NumberFormat('vi-VN').format(
        Math.round(price)
    );

}


/* =========================================================
 * 2. INIT ORDER BOX
 * =========================================================
 */

function initHyphucOrder(orderBox) {

    /*
     * Không có order box
     */

    if (!orderBox) {
        return;
    }


    /*
     * Không khởi tạo lại
     */

    if (
        orderBox.dataset.hyphucInitialized === 'true'
    ) {
        return;
    }


    /*
     * Đánh dấu đã khởi tạo
     */

    orderBox.dataset.hyphucInitialized = 'true';


    /* =====================================================
     * 3. ELEMENT
     * =====================================================
     */

    const totalBox =
        orderBox.querySelector(
            '.hyphuc-total-price'
        );


    const sizePriceBox =
        orderBox.querySelector(
            '.hyphuc-size-price'
        );


    const toppingPriceBox =
        orderBox.querySelector(
            '.hyphuc-topping-price'
        );


    const quantityInput =
        orderBox.querySelector(
            '.hyphuc-quantity-input'
        );


    const toppingSelector =
        orderBox.querySelector(
            '.hyphuc-topping-selector'
        );


    const toppingToggle =
        orderBox.querySelector(
            '.hyphuc-topping-toggle'
        );


    const toppingLabel =
        orderBox.querySelector(
            '.hyphuc-topping-label'
        );


    const selectedToppingsBox =
        orderBox.querySelector(
            '.hyphuc-selected-toppings'
        );


    const iceGroup =
        orderBox.querySelector(
            '.hyphuc-ice-group'
        );


    /* =====================================================
     * 4. BASE PRICE
     * =====================================================
     */

    const basePrice =
        parseFloat(
            orderBox.dataset.basePrice
        ) || 0;


    /* =====================================================
     * 5. TÌM FORM WOOCOMMERCE
     * =====================================================
     */

    function getWooForm() {

        return orderBox.closest(
            'form.cart'
        );

    }


    /* =====================================================
     * 6. TÌM QUANTITY WOOCOMMERCE
     * =====================================================
     */

    function getWooQuantityInput() {

        const form =
            getWooForm();


        if (!form) {
            return null;
        }


        return form.querySelector(
            'input.qty'
        );

    }


    /* =====================================================
     * 7. LẤY QUANTITY THẬT
     *
     * WooCommerce là nguồn dữ liệu duy nhất.
     * =====================================================
     */

    function getHyphucQuantity() {

        const wooInput =
            getWooQuantityInput();


        /*
         * Nếu tìm thấy quantity WooCommerce
         */

        if (wooInput) {

            let quantity =
                parseInt(
                    wooInput.value,
                    10
                );


            /*
             * Quantity không hợp lệ
             */

            if (
                isNaN(quantity) ||
                quantity < 1
            ) {

                quantity = 1;

            }


            return quantity;

        }


        /*
         * Nếu Quick View chưa có
         * quantity WooCommerce
         *
         * thì mặc định = 1
         */

        return 1;

    }


    /* =====================================================
     * 8. UPDATE QUANTITY HIỂN THỊ
     * =====================================================
     */

    function updateHyphucQuantityDisplay() {

        if (!quantityInput) {
            return;
        }


        const quantity =
            getHyphucQuantity();


        quantityInput.value =
            quantity;


        /*
         * Đảm bảo luôn hiển thị số nguyên
         */

        quantityInput.setAttribute(
            'value',
            quantity
        );

    }


    /* =====================================================
     * 9. SIZE PRICE
     * =====================================================
     */

    function getSizePrice() {

        const selectedSize =
            orderBox.querySelector(
                'input[name="hyphuc_size"]:checked'
            );


        if (!selectedSize) {
            return 0;
        }


        return parseFloat(
            selectedSize.dataset.price
        ) || 0;

    }


    /* =====================================================
     * 10. TOPPING PRICE
     * =====================================================
     */

    function getToppingPrice() {

        let total = 0;


        orderBox
            .querySelectorAll(
                'input[name="hyphuc_topping[]"]:checked'
            )
            .forEach(
                function (input) {

                    total +=
                        parseFloat(
                            input.dataset.price
                        ) || 0;

                }
            );


        return total;

    }


    /* =====================================================
     * 11. SELECTED TOPPINGS
     * =====================================================
     */

    function getSelectedToppings() {

        return Array.from(
            orderBox.querySelectorAll(
                'input[name="hyphuc_topping[]"]:checked'
            )
        );

    }


    /* =====================================================
     * 12. TOPPING LABEL
     * =====================================================
     */

    function updateToppingLabel() {

        if (!toppingLabel) {
            return;
        }


        const selected =
            getSelectedToppings();


        if (
            selected.length === 0
        ) {

            toppingLabel.textContent =
                'Chọn topping';

            return;

        }


        toppingLabel.textContent =
            selected.length +
            ' topping đã chọn';

    }


    /* =====================================================
     * 13. RENDER TOPPING TAG
     * =====================================================
     */

    function renderSelectedToppings() {

        if (!selectedToppingsBox) {
            return;
        }


        selectedToppingsBox.innerHTML =
            '';


        const selected =
            getSelectedToppings();


        selected.forEach(
            function (item) {

                const name =
                    item.dataset.name ||
                    item.value;


                /*
                 * TAG
                 */

                const tag =
                    document.createElement(
                        'span'
                    );


                tag.className =
                    'hyphuc-selected-topping';


                /*
                 * TEXT
                 */

                const text =
                    document.createElement(
                        'span'
                    );


                text.textContent =
                    name;


                /*
                 * REMOVE BUTTON
                 */

                const removeButton =
                    document.createElement(
                        'button'
                    );


                removeButton.type =
                    'button';


                removeButton.className =
                    'hyphuc-selected-topping-remove';


                removeButton.setAttribute(
                    'aria-label',
                    'Xóa ' + name
                );


                removeButton.textContent =
                    '×';


                removeButton.addEventListener(
                    'click',
                    function (event) {

                        event.preventDefault();

                        event.stopPropagation();


                        item.checked =
                            false;


                        updateToppingLabel();

                        renderSelectedToppings();

                        updateHyphucPrice();

                    }
                );


                tag.appendChild(
                    text
                );


                tag.appendChild(
                    removeButton
                );


                selectedToppingsBox.appendChild(
                    tag
                );

            }
        );

    }


    /* =====================================================
     * 14. NÓNG / LẠNH
     * =====================================================
     */

function updateDrinkType() {

    const selectedType =
        orderBox.querySelector(
            'input[name="hyphuc_type"]:checked'
        );


    if (!selectedType) {
        return;
    }


    const type =
        selectedType.value;


    if (!iceGroup) {
        return;
    }


    /*
     * =====================================================
     * NÓNG
     * =====================================================
     */

    if (type === 'hot') {

        iceGroup.style.display =
            'none';


        const selectedIce =
            orderBox.querySelector(
                'input[name="hyphuc_ice"]:checked'
            );


        if (selectedIce) {

            selectedIce.checked =
                false;

        }


        return;

    }


    /*
     * =====================================================
     * LẠNH / ĐÁ RIÊNG
     * =====================================================
     */

    iceGroup.style.display = '';

}


    /* =====================================================
     * 15. UPDATE PRICE
     * =====================================================
     */

function updateHyphucPrice() {

    /*
     * =====================================================
     * GIÁ SIZE
     * =====================================================
     */

    const sizePrice =
        getSizePrice();


    /*
     * =====================================================
     * GIÁ TOPPING
     * =====================================================
     */

    const toppingPrice =
        getToppingPrice();


    /*
     * =====================================================
     * QUANTITY
     * =====================================================
     *
     * Quantity thật lấy từ WooCommerce.
     */

    const quantity =
        getHyphucQuantity();


    /*
     * =====================================================
     * GIÁ 1 LY
     * =====================================================
     */

    const unitPrice =
        basePrice +
        sizePrice +
        toppingPrice;


    /*
     * =====================================================
     * THÀNH TIỀN
     * =====================================================
     */

    const total =
        unitPrice *
        quantity;


    /*
     * =====================================================
     * HIỂN THỊ SIZE
     * =====================================================
     */

    if (sizePriceBox) {

        sizePriceBox.textContent =
            '+' +
            hyphucFormatPrice(sizePrice) +
            'đ';

    }


    /*
     * =====================================================
     * HIỂN THỊ TOPPING
     * =====================================================
     */

    if (toppingPriceBox) {

        toppingPriceBox.textContent =
            '+' +
            hyphucFormatPrice(toppingPrice) +
            'đ';

    }


    /*
     * =====================================================
     * HIỂN THỊ QUANTITY
     * =====================================================
     */

    updateHyphucQuantityDisplay();


    /*
     * =====================================================
     * HIỂN THỊ THÀNH TIỀN
     * =====================================================
     */

    if (totalBox) {

        totalBox.textContent =
            hyphucFormatPrice(total);

    }

}


    /* =====================================================
     * 16. SYNC QUANTITY
     *
     * Hàm trung tâm để cập nhật Tạm tính.
     * =====================================================
     */

    function syncHyphucQuantity() {

        updateHyphucQuantityDisplay();

        updateHyphucPrice();

    }

    orderBox.addEventListener(
    'hyphuc_quantity_changed',
    function () {

        syncHyphucQuantity();

    }
    );


    /* =====================================================
     * 17. BIND WOOCOMMERCE QUANTITY
     * =====================================================
     */

    function bindWooQuantity() {

        const wooInput =
            getWooQuantityInput();


        const form =
            getWooForm();


        /*
         * Nếu chưa có WooCommerce quantity
         */

        if (!wooInput) {

            /*
             * Tạm tính luôn hiển thị 1
             */

            if (quantityInput) {

                quantityInput.value =
                    1;

            }


            /*
             * Không dừng hẳn.
             *
             * Quick View có thể thêm input
             * sau đó.
             */

            return;

        }


        /*
         * -------------------------------------------------
         * INPUT
         * -------------------------------------------------
         */

        wooInput.addEventListener(
            'input',
            function () {

                syncHyphucQuantity();

            }
        );


        /*
         * -------------------------------------------------
         * CHANGE
         * -------------------------------------------------
         */

        wooInput.addEventListener(
            'change',
            function () {

                syncHyphucQuantity();

            }
        );


        /*
         * -------------------------------------------------
         * BLUR
         * -------------------------------------------------
         */

        wooInput.addEventListener(
            'blur',
            function () {

                syncHyphucQuantity();

            }
        );


        /*
         * -------------------------------------------------
         * CLICK + / -
         * -------------------------------------------------
         */

        if (form) {

            form.addEventListener(
                'click',
                function (event) {

                    const button =
                        event.target.closest(
                            '.quantity button'
                        );


                    if (!button) {
                        return;
                    }


                    /*
                     * WooCommerce/theme thường
                     * cập nhật input sau click.
                     *
                     * Vì vậy kiểm tra nhiều lần.
                     */

                    setTimeout(
                        syncHyphucQuantity,
                        0
                    );


                    setTimeout(
                        syncHyphucQuantity,
                        50
                    );


                    setTimeout(
                        syncHyphucQuantity,
                        150
                    );


                    setTimeout(
                        syncHyphucQuantity,
                        300
                    );

                }
            );

        }


        /*
         * -------------------------------------------------
         * THEME / PLUGIN THAY ĐỔI VALUE BẰNG JS
         * -------------------------------------------------
         *
         * MutationObserver không bắt được
         * mọi trường hợp value property bị thay đổi.
         *
         * Vì vậy dùng polling ngắn để phát hiện
         * quantity thay đổi.
         */

        let lastQuantity =
            getHyphucQuantity();


        const quantityWatcher =
            setInterval(
                function () {

                    /*
                     * Nếu order box đã bị xóa
                     * khỏi DOM thì dừng watcher.
                     */

                    if (
                        !document.body.contains(
                            orderBox
                        )
                    ) {

                        clearInterval(
                            quantityWatcher
                        );

                        return;

                    }


                    const currentQuantity =
                        getHyphucQuantity();


                    if (
                        currentQuantity !==
                        lastQuantity
                    ) {

                        lastQuantity =
                            currentQuantity;


                        syncHyphucQuantity();

                    }

                },
                100
            );

    }


    /* =====================================================
     * 18. TOPPING DROPDOWN
     * =====================================================
     */

    if (toppingToggle) {

        toppingToggle.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();


                if (!toppingSelector) {
                    return;
                }


                toppingSelector.classList.toggle(
                    'active'
                );


                const isOpen =
                    toppingSelector.classList.contains(
                        'active'
                    );


                toppingToggle.setAttribute(
                    'aria-expanded',
                    isOpen
                        ? 'true'
                        : 'false'
                );


                const arrow =
                    toppingToggle.querySelector(
                        '.hyphuc-topping-arrow'
                    );


                if (arrow) {

                    arrow.textContent =
                        isOpen
                            ? '▲'
                            : '▼';

                }

            }
        );

    }


    /* =====================================================
     * 19. TOPPING CHANGE
     * =====================================================
     */

    orderBox
        .querySelectorAll(
            'input[name="hyphuc_topping[]"]'
        )
        .forEach(
            function (input) {

                input.addEventListener(
                    'change',
                    function () {

                        updateToppingLabel();

                        renderSelectedToppings();

                        updateHyphucPrice();

                    }
                );

            }
        );


    /* =====================================================
     * 20. RADIO CHANGE
     * =====================================================
     */

    orderBox
        .querySelectorAll(
            'input[type="radio"]'
        )
        .forEach(
            function (input) {

                input.addEventListener(
                    'change',
                    function () {

                        updateDrinkType();

                        updateHyphucPrice();

                    }
                );

            }
        );


    /* =====================================================
     * 21. CLICK RA NGOÀI TOPPING
     * =====================================================
     */

    document.addEventListener(
        'click',
        function (event) {

            if (!toppingSelector) {
                return;
            }


            if (
                !toppingSelector.contains(
                    event.target
                )
            ) {

                toppingSelector.classList.remove(
                    'active'
                );


                if (toppingToggle) {

                    toppingToggle.setAttribute(
                        'aria-expanded',
                        'false'
                    );

                }


                const arrow =
                    toppingSelector.querySelector(
                        '.hyphuc-topping-arrow'
                    );


                if (arrow) {

                    arrow.textContent =
                        '▼';

                }

            }

        }
    );


    /* =====================================================
     * 22. KHỞI TẠO
     * =====================================================
     */

    updateDrinkType();

    updateToppingLabel();

    renderSelectedToppings();

    bindWooQuantity();

    updateHyphucPrice();

}


/* =========================================================
 * 23. INIT ALL ORDER BOX
 * =========================================================
 */

function initAllHyphucOrders() {

    document
        .querySelectorAll(
            '.hyphuc-order-box'
        )
        .forEach(
            function (orderBox) {

                initHyphucOrder(
                    orderBox
                );

            }
        );

}


/* =========================================================
 * 24. GLOBAL INPUT QUANTITY
 *
 * WooCommerce quantity thay đổi
 * → tìm HyPhuc Order Box
 * → gọi lại hệ thống tính giá trung tâm.
 * =========================================================
 */

document.addEventListener(
    'input',
    function (event) {

        if (
            !event.target.matches(
                'form.cart .quantity input.qty'
            )
        ) {

            return;

        }


        const form =
            event.target.closest(
                'form.cart'
            );


        if (!form) {
            return;
        }


        const orderBox =
            form.querySelector(
                '.hyphuc-order-box'
            );


        if (!orderBox) {
            return;
        }


        /*
         * Gọi lại hệ thống HyPhuc.
         *
         * Không tự tính giá ở đây.
         */

        const display =
            orderBox.querySelector(
                '.hyphuc-quantity-input'
            );


        const quantity =
            parseInt(
                event.target.value,
                10
            ) || 1;


        if (display) {

            display.value =
                quantity;

        }


        /*
         * Dispatch event để instance HyPhuc
         * xử lý lại giá.
         */

        orderBox.dispatchEvent(
            new CustomEvent(
                'hyphuc_quantity_changed'
            )
        );

    }
);


/* =========================================================
 * 25. GLOBAL CHANGE QUANTITY
 * =========================================================
 */

document.addEventListener(
    'change',
    function (event) {

        if (
            !event.target.matches(
                'form.cart .quantity input.qty'
            )
        ) {

            return;

        }


        /*
         * Kích hoạt lại input event
         * để đồng bộ.
         */

        event.target.dispatchEvent(
            new Event(
                'input',
                {
                    bubbles: true
                }
            )
        );

    }
);


/* =========================================================
 * 26. WOOCOMMERCE / THEME EVENTS
 * =========================================================
 */

if (
    typeof jQuery !== 'undefined'
) {

    jQuery(
        document
    ).on(
        'updated_wc_div',
        function () {

            initAllHyphucOrders();

        }
    );


    jQuery(
        document
    ).on(
        'wc_fragments_loaded',
        function () {

            initAllHyphucOrders();

        }
    );


    /*
     * Một số Quick View plugin dùng AJAX.
     */

    jQuery(
        document
    ).on(
        'ajaxComplete',
        function () {

            setTimeout(
                function () {

                    initAllHyphucOrders();

                },
                100
            );

        }
    );

}


/* =========================================================
 * 27. MUTATION OBSERVER
 *
 * Hỗ trợ Quick View / AJAX
 * =========================================================
 */

function startHyphucObserver() {

    if (
        typeof MutationObserver ===
        'undefined'
    ) {

        return;

    }


    const observer =
        new MutationObserver(
            function (mutations) {

                let shouldInit =
                    false;


                mutations.forEach(
                    function (mutation) {

                        mutation.addedNodes.forEach(
                            function (node) {

                                if (
                                    node.nodeType !== 1
                                ) {

                                    return;

                                }


                                /*
                                 * Node chính là order box
                                 */

                                if (
                                    node.matches &&
                                    node.matches(
                                        '.hyphuc-order-box'
                                    )
                                ) {

                                    shouldInit =
                                        true;

                                }


                                /*
                                 * Node chứa order box
                                 */

                                if (
                                    node.querySelector &&
                                    node.querySelector(
                                        '.hyphuc-order-box'
                                    )
                                ) {

                                    shouldInit =
                                        true;

                                }

                            }
                        );

                    }
                );


                if (shouldInit) {

                    /*
                     * Chờ DOM ổn định
                     */

                    setTimeout(
                        function () {

                            initAllHyphucOrders();

                        },
                        50
                    );

                }

            }
        );


    observer.observe(
        document.body,
        {
            childList: true,
            subtree: true
        }
    );

}


/* =========================================================
 * 28. DOM READY
 * =========================================================
 */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        initAllHyphucOrders();

        startHyphucObserver();

    }
);