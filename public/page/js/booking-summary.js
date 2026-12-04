function changeCount(fieldId, delta) {
    var input = document.getElementById(fieldId);
    if (!input) return;
    input.value = Math.max(Number(input.min) || 0, (parseInt(input.value, 10) || 0) + delta);
    input.dispatchEvent(new Event('input', { bubbles: true }));
}
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('bookTourForm');
    if (!form) return;
    var hasAvailableDepartures = !!form.querySelector('input[name="b_start_date"]:not(:disabled)');
    var rows = document.getElementById('booking-price-rows');
    var total = document.getElementById('booking-grand-total');
    var capacityError = document.getElementById('booking-capacity-error');
    var picker = document.getElementById('departure-picker-dropdown');
    var pickerToggle = picker ? picker.querySelector('summary') : null;
    var couponInput = document.getElementById('booking-discount-code');
    var couponButton = document.getElementById('booking-discount-apply');
    var couponStatus = document.getElementById('booking-discount-status');
    var couponQuote = null, couponRequest = 0, couponPending = false;
    var translate = function (key, replacements) {
        if (window.miuT) return window.miuT(key, replacements);
        Object.keys(replacements || {}).forEach(function (name) { key = key.split(':' + name).join(String(replacements[name])); });
        return key;
    };
    var money = function (amount) { return new Intl.NumberFormat(window.miuLocale || 'vi-VN').format(amount) + ' ₫'; };
    var dateText = function (value) { return value ? value.split('-').reverse().join('/') : '—'; };
    var submitting = false;
    function refresh() {
        var selected = form.querySelector('input[name="b_start_date"]:checked');
        var ready = selected && !selected.disabled;
        document.getElementById('booking-price-table').hidden = !ready;
        document.getElementById('booking-summary-date').textContent = ready ? dateText(selected.value) + ' → ' + dateText(selected.dataset.end) : translate('Chọn đợt khởi hành để xem giá áp dụng.');
        document.getElementById('expectedEndHint').textContent = ready ? dateText(selected.dataset.end) : translate('Theo đợt khởi hành đã chọn');
        var baseAdult = ready ? Math.trunc(Number(selected.dataset.adult)) : 0;
        var baseChild = ready ? Math.trunc(Number(selected.dataset.child)) : 0;
        var applied = ready && couponQuote && couponQuote.departure_date === selected.value
            && couponInput.value.trim().toUpperCase() === couponQuote.discount_code;
        var adult = applied ? couponQuote.prices.b_price_adults : baseAdult;
        var child = applied ? couponQuote.prices.b_price_children : baseChild;
        if (picker) {
            document.getElementById('departure-picker-value').textContent = ready ? dateText(selected.value) + ' → ' + dateText(selected.dataset.end) : translate('Chọn đợt khởi hành');
            var pickerSeats = document.getElementById('departure-picker-seats');
            pickerSeats.hidden = !ready;
            pickerSeats.textContent = ready ? selected.closest('.departure-option').querySelector('.departure-option__seats').textContent.trim() : '';
            document.getElementById('departure-picker-selection-price').hidden = !ready;
            document.getElementById('departure-picker-price').textContent = ready ? money(baseAdult) : '';
        }
        var lines = [
            ['Người lớn (trên 12)', 'b_number_adults', adult, baseAdult],
            ['Trẻ em (6-12)', 'b_number_children', child, baseChild],
            ['Trẻ nhỏ (2-6)', 'b_number_child6', Math.trunc(child * .5), Math.trunc(baseChild * .5)],
            ['Sơ sinh (dưới 2)', 'b_number_child2', Math.trunc(child * .25), Math.trunc(baseChild * .25)]
        ];
        var amount = 0, baseAmount = 0, guests = 0;
        rows.replaceChildren();
        lines.forEach(function (line) {
            var count = Math.max(0,parseInt(form.elements[line[1]].value, 10) || 0);
            guests += count; amount += count * line[2]; baseAmount += count * line[3];
            if (!count || !ready) return;
            var row = document.createElement('tr');
            var label = document.createElement('td'); label.textContent = translate(line[0]) + ' × ' + count;
            var price = document.createElement('td'); price.textContent = money(count * line[2]);
            var unit = document.createElement('small'); unit.className = 'booking-unit-price'; unit.textContent = money(line[2]) + ' / ' + translate('khách'); label.append(unit);
            row.append(label, price); rows.append(row);
        });
        var overCapacity = ready && guests > Number(selected.dataset.seats);
        form.elements.b_number_adults.setCustomValidity(overCapacity ? translate('Số lượng hành khách vượt quá số chỗ còn lại của đợt khởi hành.') : '');
        capacityError.hidden = !overCapacity;
        capacityError.textContent = overCapacity ? translate('Số lượng hành khách vượt quá số chỗ còn lại của đợt khởi hành.') : '';
        document.getElementById('booking-guest-total').textContent = guests;
        total.textContent = ready ? money(amount) : '—';
        document.getElementById('booking-discount-badge').hidden = !applied;
        document.getElementById('booking-discount-badge').textContent = applied ? translate('Giảm :value1%', {value1: couponQuote.discount_percent}) : '';
        document.getElementById('booking-discount-summary').hidden = !applied;
        document.getElementById('booking-subtotal').textContent = money(baseAmount);
        document.getElementById('booking-discount-amount').textContent = '−' + money(baseAmount - amount);
    }
    function paymentAvailability() {
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.disabled = !hasAvailableDepartures || couponPending || submitting;
        });
    }
    function couponMessage(message, error) {
        couponStatus.hidden = !message;
        couponStatus.textContent = message;
        couponStatus.classList.toggle('booking-coupon__status--error', !!error);
        couponInput.setCustomValidity(error ? message : '');
    }
    function resetCoupon() {
        couponRequest++;
        couponQuote = null;
        couponPending = false;
        couponButton.disabled = false;
        paymentAvailability();
    }
    async function applyCoupon() {
        var selected = form.querySelector('input[name="b_start_date"]:checked:not(:disabled)');
        var code = couponInput.value.trim().toUpperCase();
        resetCoupon();
        if (!code) { couponMessage('', false); refresh(); return; }
        if (!selected) {
            couponMessage(translate('Vui lòng chọn đợt khởi hành trước khi áp dụng mã.'), true);
            if (picker) { picker.open = true; pickerToggle.focus(); }
            return;
        }
        couponInput.value = code;
        var requestId = ++couponRequest;
        couponPending = true;
        couponButton.disabled = true;
        paymentAvailability();
        couponMessage(translate('Đang kiểm tra mã giảm giá…'), true);
        refresh();
        try {
            var response = await fetch(form.dataset.discountUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({b_start_date: selected.value, discount_code: code})
            });
            var result = await response.json();
            if (requestId !== couponRequest) return;
            if (!response.ok) {
                var errors = result.errors || {};
                throw new Error((errors.discount_code || errors.b_start_date || [translate('Không thể kiểm tra mã. Vui lòng thử lại.')])[0]);
            }
            couponQuote = result;
            couponMessage(translate('Đã áp dụng mã :code, giảm :percent%.', {code: result.discount_code, percent: result.discount_percent}), false);
        } catch (error) {
            if (requestId !== couponRequest) return;
            couponQuote = null;
            couponMessage(result && result.errors ? error.message : translate('Không thể kiểm tra mã. Vui lòng thử lại.'), true);
        } finally {
            if (requestId === couponRequest) {
                couponPending = false;
                couponButton.disabled = false;
                paymentAvailability();
                refresh();
            }
        }
    }
    function closePicker(returnFocus) {
        if (!picker) return;
        picker.open = false;
        if (returnFocus) pickerToggle.focus();
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', function (event) {
        refresh();
        if (event.target.matches('input[name="b_start_date"]')) {
            closePicker(true);
            resetCoupon();
            if (couponInput.value.trim()) applyCoupon();
            else couponMessage('', false);
            refresh();
        }
    });
    couponButton.addEventListener('click', applyCoupon);
    couponInput.addEventListener('input', function () {
        resetCoupon();
        var hasCode = !!couponInput.value.trim();
        couponMessage(hasCode ? translate('Bấm Áp dụng để kiểm tra mã giảm giá.') : '', hasCode);
    });
    couponInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); applyCoupon(); }
    });
    if (picker) {
        // A click also closes the list when the customer chooses the current departure again.
        picker.addEventListener('click', function (event) {
            if (event.target.matches('input[name="b_start_date"]:not(:disabled)')) {
                refresh();
                closePicker(true);
            }
        });
        picker.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && picker.open) {
                event.preventDefault();
                closePicker(true);
            }
        });
        document.addEventListener('click', function (event) {
            if (picker.open && !picker.contains(event.target)) closePicker(false);
        });
        form.addEventListener('invalid', function (event) {
            if (event.target.matches('input[name="b_start_date"]')) picker.open = true;
        }, true);
    }
    form.addEventListener('submit', function (event) {
        if (submitting) { event.preventDefault(); return; }
        refresh();
        if (!form.reportValidity()) { event.preventDefault(); return; }
        document.getElementById('bookingPaymentMethod').value = event.submitter?.dataset.payment === 'vnpay' ? 'vnpay' : 'later';
        submitting = true;
        form.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = true; });
        if (event.submitter) event.submitter.textContent = translate('Đang xử lý…');
    });
    // Re-enable after returning from a payment provider through browser history.
    window.addEventListener('pageshow', function () { submitting = false; paymentAvailability(); });
    refresh();
    if (couponInput.value.trim()) applyCoupon();
});
