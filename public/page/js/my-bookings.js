(() => {
    'use strict';

    const t = (key) => typeof window.miuT === 'function' ? window.miuT(key) : key;
    function prepareOrganizerLogos(root = document) {
        root.querySelectorAll('[data-booking-organizer-logo]').forEach(image => {
            image.addEventListener('error', () => { image.hidden = true; }, {once: true});
            if (image.complete && !image.naturalWidth) image.hidden = true;
        });
    }
    prepareOrganizerLogos();
    const menu = document.querySelector('.cb-account-menu');
    const mobile = window.matchMedia('(max-width: 1000px)');
    if (menu) {
        const syncMenu = () => { menu.open = !mobile.matches; };
        syncMenu();
        mobile.addEventListener('change', syncMenu);
        menu.addEventListener('toggle', () => {
            if (!mobile.matches && !menu.open) menu.open = true;
        });
    }

    const fromDate = document.getElementById('booking-date-from');
    const toDate = document.getElementById('booking-date-to');
    if (fromDate && toDate) fromDate.addEventListener('change', () => { toDate.min = fromDate.value; });

    const dialog = document.getElementById('booking-detail-dialog');
    const content = document.getElementById('booking-detail-content');
    let currentRequest;
    let trigger;
    let triggerHref;
    let previousOverflow = '';
    let needsRefresh = false;
    let submitting = false;

    function loading() {
        const node = document.createElement('div');
        node.className = 'cb-loading';
        node.textContent = t('Đang tải thông tin…');
        content.replaceChildren(node);
        content.setAttribute('aria-busy', 'true');
    }

    function showLoadError(url, target = content) {
        const node = document.createElement('div');
        node.className = 'cb-load-error';
        const message = document.createElement('p');
        message.textContent = t('Chưa tải được thông tin. Vui lòng thử lại.');
        const link = document.createElement('a');
        link.className = 'cb-button cb-button--quiet';
        link.href = url;
        link.textContent = t('Mở trang chi tiết');
        node.append(message, link);
        target.replaceChildren(node);
    }

    async function fetchDetail(url, signal) {
        const response = await fetch(url, {
            credentials: 'same-origin', cache: 'no-store', signal,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
        });
        if (!response.ok) throw new Error('Unable to load booking');
        const document = new DOMParser().parseFromString(await response.text(), 'text/html');
        const detail = document.getElementById('customer-booking-detail');
        if (!detail) throw new Error('Invalid booking response');
        return detail;
    }

    function canClose() {
        if (submitting) return false;
        const reason = content?.querySelector('[name="cancel_reason"]');
        return !reason?.value.trim() || window.confirm(t('Bạn đang nhập lý do hủy. Đóng chi tiết và bỏ nội dung này?'));
    }

    async function refreshList() {
        const results = document.getElementById('my-bookings-results');
        if (!results) return;
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' } });
            if (!response.ok) throw new Error('Unable to refresh bookings');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = parsed.getElementById('my-bookings-results');
            if (!replacement) throw new Error('Invalid list response');
            results.replaceWith(replacement);
            const nextTrigger = Array.from(replacement.querySelectorAll('[data-booking-detail]')).find((link) => link.href === triggerHref);
            (nextTrigger || document.getElementById('my-bookings-heading'))?.focus({ preventScroll: true });
        } catch (_) {
            const notice = document.createElement('p');
            notice.className = 'cb-alert';
            notice.textContent = t('Đơn đã cập nhật. Tải lại danh sách để xem trạng thái mới.');
            const link = document.createElement('a');
            link.href = window.location.href;
            link.textContent = t('Tải lại danh sách');
            notice.append(' ', link);
            results.prepend(notice);
        } finally {
            results.removeAttribute('aria-busy');
        }
    }

    if (dialog && typeof dialog.showModal === 'function' && window.fetch) {
        document.addEventListener('click', async (event) => {
            const link = event.target.closest('a[data-booking-detail]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            trigger = link;
            triggerHref = link.href;
            currentRequest?.abort();
            const controller = new AbortController();
            currentRequest = controller;
            loading();
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            dialog.showModal();
            try {
                const detail = await fetchDetail(link.href, controller.signal);
                if (dialog.open && currentRequest === controller) {
                    content.replaceChildren(detail);
                    prepareOrganizerLogos(content);
                    content.scrollTop = 0;
                }
            } catch (error) {
                if (error.name !== 'AbortError' && dialog.open) showLoadError(link.href);
            } finally {
                if (currentRequest === controller) content.removeAttribute('aria-busy');
            }
        });
        dialog.querySelector('[data-booking-close]').addEventListener('click', () => { if (canClose()) dialog.close(); });
        dialog.addEventListener('cancel', (event) => { if (!canClose()) event.preventDefault(); });
        dialog.addEventListener('click', (event) => {
            const rect = dialog.getBoundingClientRect();
            const outside = event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
            if (event.target === dialog && outside && canClose()) dialog.close();
        });
        dialog.addEventListener('close', () => {
            currentRequest?.abort();
            document.body.style.overflow = previousOverflow;
            content.replaceChildren();
            trigger?.focus({ preventScroll: true });
            if (needsRefresh) {
                needsRefresh = false;
                refreshList();
            }
        });
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-booking-cancel]');
        if (!form) return;
        event.preventDefault();
        if (submitting || !form.reportValidity()) return;
        if (!window.confirm(t('Bạn có chắc muốn hủy booking đang chờ xác nhận này?'))) return;
        const detail = form.closest('#customer-booking-detail');
        const button = form.querySelector('button[type="submit"]');
        const errorBox = form.querySelector('.cb-cancel-error');
        const buttonLabel = button.textContent;
        errorBox.hidden = true;
        submitting = true;
        button.disabled = true;
        button.textContent = t('Đang xử lý…');
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin', body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            const result = await response.json();
            if (!response.ok || result.status_code !== 200) {
                const validationError = result.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(validationError || result.message || t('Không thể hủy đơn hàng'));
            }
            needsRefresh = true;
            // The mutation succeeded: prevent a second submit even if the follow-up GET fails.
            form.remove();
            try {
                const replacement = await fetchDetail(detail.dataset.bookingUrl);
                detail.replaceWith(replacement);
                prepareOrganizerLogos(replacement);
                const notice = replacement.querySelector('.cb-detail-message');
                notice.textContent = result.message;
                notice.hidden = false;
            } catch (_) {
                showLoadError(detail.dataset.bookingUrl, detail);
            }
        } catch (error) {
            errorBox.textContent = error instanceof SyntaxError ? t('Không thể hủy đơn hàng') : error.message;
            errorBox.hidden = false;
        } finally {
            submitting = false;
            button.disabled = false;
            button.textContent = buttonLabel;
        }
    });
})();
