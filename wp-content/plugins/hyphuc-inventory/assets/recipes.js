(() => {
    const form = document.getElementById('hpi-recipe');
    if (!form) return;
    const cups = form.querySelector('#hpi-cups');
    const status = form.querySelector('#hpi-status');
    const fields = Array.from(form.querySelectorAll('[data-stock]'));
    const scaled = n => Math.round(Number(n)*1000);
    for (const input of fields) {
        const row = input.closest('tr');
        const unit = row.querySelector('.hpi-mode');
        const grams = row.querySelector('.hpi-grams');
        if (!grams) continue;
        if (!unit) {
            grams.value = input.value;
            input.addEventListener('input', () => { grams.value = input.value; });
            continue;
        }
        const hidden = row.querySelector('.hpi-ratio');
        const rates = JSON.parse(unit.dataset.rates);
        let previous = unit.value;
        function sync() {
            const count = unit.value !== 'base';
            const rate = rates[unit.value];
            input.min = input.step = count ? '1' : '0.001';
            input.max = count ? '9999' : '999999999.999';
            grams.readOnly = !count;
            grams.required = count && !!input.value;
            grams.placeholder = count ? 'Nhập g' : '—';
            hidden.disabled = !count || !rate || !input.value;
            hidden.value = JSON.stringify(rate || []);
        }
        function calculate() {
            sync();
            const rate = rates[unit.value];
            if (unit.value === 'base') {
                grams.value = input.value;
            } else if (input.value && input.validity.valid && rate) {
                grams.value = Math.round(scaled(rate[1]) * Number(input.value) / Number(rate[0])) / 1000;
            } else {
                grams.value = '';
            }
        }
        unit.addEventListener('change', () => {
            if (unit.value === previous) return;
            if (unit.value === 'base') input.value = grams.value;
            else input.value = '';
            previous = unit.value;
            calculate();
            input.focus();
            update();
        });
        input.addEventListener('input', calculate);
        grams.addEventListener('input', () => {
            if (unit.value === 'base') return;
            if (grams.value && grams.validity.valid && input.value && input.validity.valid) {
                rates[unit.value] = [input.value, grams.value];
            } else {
                delete rates[unit.value];
            }
            sync();
        });
        sync();
    }
    function portion(input) {
        const row = input.closest('tr');
        const grams = row.querySelector('.hpi-grams');
        const unit = row.querySelector('.hpi-mode');
        if (!input.validity.valid) return null;
        if (!unit || unit.value === 'base') return scaled(input.value);
        if (!input.value) return 0;
        if (!grams.value || !grams.validity.valid) return null;
        return scaled(grams.value);
    }
    function update() {
        let min = Infinity;
        let invalid = false;
        for (const input of fields) {
            const cell = input.closest('tr').querySelector('.hpi-max');
            cell.textContent = '—';
            const need = portion(input);
            if (need === null) {
                invalid = true;
                continue;
            }
            if (!need) continue;
            const count = Math.floor(scaled(input.dataset.stock)/need);
            cell.textContent = count + ' ly';
            min = Math.min(min, count);
        }
        if (!Number.isFinite(min) || invalid) {
            cups.className = status.className = '';
            cups.textContent = invalid ? 'Kiểm tra lại định lượng.' : 'Nhập định lượng để xem số ly có thể pha.';
            status.textContent = '';
            return;
        }
        cups.textContent = 'Có thể pha ' + min + ' ly';
        cups.className = min ? 'hpi-green' : 'hpi-red';
        const low = min < Number(form.dataset.threshold);
        status.className = !min ? 'hpi-red' : low ? 'hpi-yellow' : 'hpi-green';
        status.textContent = !min ? 'Hết nguyên liệu' : low ? 'Cần nhập thêm nguyên liệu' : 'Đủ nguyên liệu';
    }
    form.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
})();
