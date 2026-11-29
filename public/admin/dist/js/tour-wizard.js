document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('tour-wizard-form');
    if (!form) return;
    var panels = Array.from(form.querySelectorAll('[data-panel]'));
    var tabs = Array.from(form.querySelectorAll('[data-step]'));
    var next = document.getElementById('wizard-next');
    var back = document.getElementById('wizard-back');
    var submit = document.getElementById('wizard-submit');
    var alert = document.getElementById('wizard-validation');
    var current = 0;
    var sending = false;
    form.noValidate = true;

    function syncEditors() {
        if (window.CKEDITOR) Object.values(CKEDITOR.instances).forEach(function (editor) { editor.updateElement(); });
    }
    function validate(index) {
        syncEditors();
        var days = form.elements.t_duration_days;
        var nights = form.elements.t_duration_nights;
        nights.setCustomValidity(Number(nights.value) > Number(days.value) ? 'Số đêm không được lớn hơn số ngày.' : '');
        var invalid = Array.from(panels[index].querySelectorAll('input,select,textarea')).find(function (input) { return !input.checkValidity(); });
        alert.hidden = !invalid;
        if (invalid) {
            alert.textContent = 'Vui lòng kiểm tra: ' + (invalid.closest('.form-group')?.querySelector('label')?.textContent.trim() || invalid.name) + '. ' + invalid.validationMessage;
            invalid.reportValidity();
            invalid.focus();
        }
        return !invalid;
    }
    function review() {
        var value = function (name) { return form.elements[name]?.value || ''; };
        var money = function (name) { return new Intl.NumberFormat('vi-VN').format(Number(value(name)) || 0) + ' ₫'; };
        var rows = [
            ['Tên tour', value('t_title')],
            ['Địa điểm', form.elements.t_location_id.selectedOptions[0]?.textContent.trim()],
            ['Thời lượng', value('t_duration_days') + ' ngày ' + value('t_duration_nights') + ' đêm'],
            ['Điểm khởi hành', value('t_starting_gate') || 'Chưa bổ sung'],
            ['Giá người lớn', money('t_price_adults')], ['Giá trẻ em', money('t_price_children')],
            ['Khuyến mãi', (value('t_sale') || '0') + '%'],
            ['Nội dung & lịch trình', (value('t_content').replace(/<[^>]*>/g, '').trim() ? 'Đã nhập nội dung' : 'Chưa có nội dung') + ' · ' + (value('t_description').replace(/<[^>]*>/g, '').trim() ? 'Đã nhập lịch trình' : 'Chưa có lịch trình')]
        ];
        var target = document.getElementById('wizard-review');
        target.replaceChildren();
        rows.forEach(function (row) {
            var cell = document.createElement('div');
            var label = document.createElement('dt'); label.textContent = row[0];
            var content = document.createElement('dd'); content.textContent = row[1];
            cell.append(label, content); target.append(cell);
        });
        var status = form.elements.t_status;
        submit.textContent = status?.value === '4' ? 'Gửi duyệt' : (status?.value === '3' ? 'Lưu bản nháp' : 'Xác nhận & lưu tour');
    }
    function show(index, focus) {
        current = index;
        panels.forEach(function (panel, i) { panel.hidden = i !== index; });
        tabs.forEach(function (tab, i) {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            tab.classList.toggle('is-complete', i < index);
        });
        back.disabled = index === 0;
        next.hidden = index === panels.length - 1;
        submit.hidden = index !== panels.length - 1;
        document.getElementById('wizard-position').textContent = 'Bước ' + (index + 1) + ' / ' + panels.length;
        if (index === panels.length - 1) { syncEditors(); review(); }
        if (focus) { panels[index].focus({ preventScroll: true }); form.scrollIntoView({ block: 'start', behavior: 'auto' }); }
    }
    function go(index) {
        if (index > current) {
            for (var i = current; i < index; i++) {
                show(i, false);
                if (!validate(i)) return;
            }
        }
        alert.hidden = true; show(index, true);
    }
    next.addEventListener('click', function () { go(current + 1); });
    back.addEventListener('click', function () { go(current - 1); });
    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { go(index); });
        tab.addEventListener('keydown', function (event) {
            if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
            event.preventDefault();
            var target = event.key === 'Home' ? 0 : event.key === 'End' ? panels.length - 1 : Math.max(0,Math.min(panels.length - 1,index + (event.key === 'ArrowRight' ? 1 : -1)));
            go(target); tabs[current].focus();
        });
    });
    form.addEventListener('change', function () { if (current === panels.length - 1) review(); });
    form.addEventListener('submit', function (event) {
        if (sending) { event.preventDefault(); return; }
        if (current !== panels.length - 1) { event.preventDefault(); go(Math.min(current + 1, panels.length - 1)); return; }
        for (var i = 0; i < panels.length; i++) {
            show(i, false);
            if (!validate(i)) { event.preventDefault(); return; }
        }
        show(panels.length - 1, false);
        sending = true; submit.disabled = true; submit.textContent = 'Đang lưu tour…';
    });
    var errorPanel = panels.findIndex(function (panel) { return panel.querySelector('.has-error, .text-danger.small'); });
    show(errorPanel >= 0 ? errorPanel : 0, false);
});
