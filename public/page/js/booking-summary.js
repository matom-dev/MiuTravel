function changeCount(fieldId, delta) {
    var input = document.getElementById(fieldId);
    if (!input) return;
    input.value = Math.max(Number(input.min) || 0, (parseInt(input.value, 10) || 0) + delta);
    input.dispatchEvent(new Event('input', { bubbles: true }));
}
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('bookTourForm');
    if (!form) return;
    var date = form.elements.b_start_date;
    var rows = document.getElementById('booking-price-rows');
    var total = document.getElementById('booking-grand-total');
    var capacityError = document.getElementById('booking-capacity-error');
    var translate = function (key) { return window.miuT ? window.miuT(key) : key; };
    var money = function (amount) { return new Intl.NumberFormat(window.miuLocale || 'vi-VN').format(amount) + ' ₫'; };
    var dateText = function (value) { return value ? value.split('-').reverse().join('/') : '—'; };
    var submitting = false;
    function refresh() {
        var selected = date.selectedOptions[0];
        var ready = selected && !!selected.value;
        document.getElementById('booking-price-table').hidden = !ready;
        document.getElementById('booking-summary-date').textContent = ready ? dateText(selected.value) + ' → ' + dateText(selected.dataset.end) : translate('Chọn đợt khởi hành để xem giá áp dụng.');
        document.getElementById('expectedEndHint').textContent = ready ? dateText(selected.dataset.end) : translate('Theo đợt khởi hành đã chọn');
        var adult = ready ? Math.trunc(Number(selected.dataset.adult)) : 0;
        var child = ready ? Math.trunc(Number(selected.dataset.child)) : 0;
        var lines = [
            ['Người lớn (trên 12)', 'b_number_adults', adult],
            ['Trẻ em (6-12)', 'b_number_children', child],
            ['Trẻ nhỏ (2-6)', 'b_number_child6', Math.trunc(child * .5)],
            ['Sơ sinh (dưới 2)', 'b_number_child2', Math.trunc(child * .25)]
        ];
        var amount = 0, guests = 0;
        rows.replaceChildren();
        lines.forEach(function (line) {
            var count = Math.max(0,parseInt(form.elements[line[1]].value, 10) || 0);
            guests += count; amount += count * line[2];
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
        document.getElementById('booking-action-total').textContent = total.textContent;
        document.getElementById('booking-action-guests').textContent = guests + ' ' + translate('khách');
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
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
    window.addEventListener('pageshow', function () { submitting = false; form.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = false; }); });
    refresh();
});
