document.addEventListener("DOMContentLoaded", function () {

    const ingredient = document.getElementById("hpi-ingredient");
    const quantity = document.getElementById("hpi-quantity");
    const result = document.getElementById("hpi-conversion");

    if (!ingredient || !quantity || !result) {
        return;
    }

    const pack = document.getElementById('hpi-pack');
    const size = document.getElementById('hpi-rate');
    const label = document.getElementById('hpi-rate-unit');
    if (!pack || !size || !label) return;

    function defaults() {
        const opt = ingredient.selectedOptions[0];
        const name = opt?.dataset.package || '';
        pack.querySelector('[data-extra]')?.remove();
        if (name && !Array.from(pack.options).some(x => x.value === name)) {
            const extra = new Option(name, name);
            extra.dataset.extra = '1';
            pack.add(extra);
        }
        pack.value = name;
        size.value = Number(opt?.dataset.rate) || '';
        calculateStock();
    }

    function calculateStock() {

        const selected = ingredient.options[ingredient.selectedIndex];

        const rate = Number(size.value);
        const unit = selected.dataset.unit;
        const packageUnit = pack.value;
        label.textContent = unit ? '(' + unit + ' / ' + (packageUnit || 'bao bì') + ')' : '';
        const amount = Number(quantity.value);

        if (!ingredient.value || !packageUnit || rate <= 0 || amount <= 0) {
            result.textContent =
                "Chọn nguyên liệu, bao bì và nhập lượng quy đổi cùng số lượng bao bì.";
            return;
        }

        const total = amount * rate;

        const format = new Intl.NumberFormat("vi-VN", {
            maximumFractionDigits: 3
        });

        result.textContent =
            format.format(amount) +
            " " +
            packageUnit +
            " × " +
            format.format(rate) +
            " " +
            unit +
            " = " +
            format.format(total) +
            " " +
            unit;
    }

    ingredient.addEventListener("change", defaults);
    pack.addEventListener("change", calculateStock);
    size.addEventListener("input", calculateStock);
    quantity.addEventListener("input", calculateStock);

    defaults();

});
document.addEventListener('DOMContentLoaded', () => {
    const ingredient = document.getElementById('hpi-ingredient');
    const code = document.getElementById('hpi-batch');
    if (ingredient && code) {
        const sync = () => { code.value = ingredient.selectedOptions[0]?.dataset.batch || ''; };
        ingredient.addEventListener('change', sync);
        window.addEventListener('pageshow', sync);
        sync();
    }
    const expiry = document.querySelector('.hpi-dashboard input[name="expiry_date"]');
    if (!expiry) return;
    const received = expiry.form.elements.received_date;
    const row = document.createElement('div');
    row.className = 'hpi-periods';
    expiry.after(row);
    let months = 0;
    function select(n) {
        months = n;
        for (const button of row.children) {
            button.setAttribute('aria-pressed', String(Number(button.value) === n));
        }
        if (!n) return;
        if (!received.value) { expiry.value = ''; return; }
        const [year, month, day] = received.value.split('-').map(Number);
        const last = new Date(Date.UTC(year, month + n, 0));
        last.setUTCDate(Math.min(day, last.getUTCDate()));
        expiry.value = last.toISOString().slice(0, 10);
    }
    for (const n of [3, 6, 12]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.value = n;
        button.textContent = n === 12 ? '1 năm' : n + ' tháng';
        button.addEventListener('click', () => select(n));
        row.append(button);
    }
    expiry.addEventListener('input', () => select(0));
    expiry.addEventListener('change', () => select(0));
    received.addEventListener('input', () => select(months));
    received.addEventListener('change', () => select(months));
    select(0);
});
