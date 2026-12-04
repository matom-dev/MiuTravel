(function () {
    var embedded = document.documentElement.classList.contains('admin-embedded');
    var drawer, frame, status, closeButton, trigger;
    var refreshNeeded = false;
    var refreshing = false;
    var previousOverflow = '';

    function prepareContent(root) {
        root.querySelectorAll('img[data-admin-avatar]').forEach(function (photo) {
            if (photo.dataset.avatarReady) return;
            photo.dataset.avatarReady = 'true';
            var fallbacks = [photo.dataset.avatarFallback, photo.dataset.avatarDefault];
            var useFallback = function () {
                while (fallbacks.length) {
                    var next = fallbacks.shift();
                    if (next && new URL(next, location.href).href !== photo.src) {
                        photo.src = next;
                        return;
                    }
                }
                photo.removeEventListener('error', useFallback);
            };
            photo.addEventListener('error', useFallback);
            if (photo.complete && !photo.naturalWidth) useFallback();
        });
        root.querySelectorAll('[data-admin-filter-toggle]').forEach(function (button) {
            var panel = document.getElementById(button.getAttribute('aria-controls'));
            var summary = panel && panel.querySelector(':scope > summary');
            if (!panel || panel.tagName !== 'DETAILS' || !summary || button.dataset.filterReady) return;
            button.dataset.filterReady = 'true';
            var updateFilterToggle = function () {
                panel.hidden = !panel.open;
                button.setAttribute('aria-expanded', String(panel.open));
                button.querySelector('[data-admin-filter-label]').textContent = panel.open ? 'Ẩn bộ lọc' : 'Hiện bộ lọc';
            };
            summary.hidden = true;
            button.hidden = false;
            button.addEventListener('click', function () {
                panel.open = !panel.open;
                updateFilterToggle();
            });
            panel.addEventListener('toggle', updateFilterToggle);
            updateFilterToggle();
        });
        root.querySelectorAll('table.admin-record-table').forEach(function (table) {
            table.setAttribute('role', 'table');
            var headers = Array.from(table.querySelectorAll(':scope > thead > tr:first-child > th')).map(function (header) {
                header.scope = 'col';
                return header.textContent.replace(/\s+/g, ' ').trim();
            });
            var imageIndex = headers.findIndex(function (label) { return /^(Ảnh|Hình)/i.test(label); });
            var primaryIndex = headers.findIndex(function (label) { return /^(Tên|Tiêu|Dịch vụ|Nhân sự|Người bình luận|Chương trình|Đơn đặt|Tour$|Đại lý)/i.test(label); });
            if (primaryIndex < 0) primaryIndex = headers[0] === 'STT' ? 1 : 0;
            table.querySelectorAll(':scope > tbody > tr').forEach(function (row) {
                row.setAttribute('role', 'row');
                if (imageIndex >= 0 && row.cells.length === headers.length) row.classList.add('admin-row-has-image');
                Array.from(row.cells).forEach(function (cell, index) {
                    cell.setAttribute('role', 'cell');
                    if (cell.colSpan > 1) return;
                    var label = headers[index] || '';
                    cell.dataset.label = label;
                    cell.classList.toggle('admin-cell-primary', index === primaryIndex);
                    cell.classList.toggle('admin-cell-image', index === imageIndex);
                    cell.classList.toggle('admin-cell-index', /^STT$/i.test(label));
                    cell.classList.toggle('admin-cell-actions', /^(Hành động|Thao tác|Tác vụ|Chi tiết)$/i.test(label));
                    cell.querySelectorAll('a,button').forEach(function (action) {
                        if (!action.textContent.trim() && !action.hasAttribute('aria-label') && action.title) action.setAttribute('aria-label', action.title);
                    });
                });
            });
        });
        root.querySelectorAll('.admin-filter-form input:not([type="hidden"]),.admin-filter-form select').forEach(function (input, index) {
            if (!input.id) input.id = 'admin-filter-' + input.name.replace(/[^a-z0-9_-]/gi, '') + '-' + index;
            var group = input.closest('.form-group') || input.parentElement;
            var label = group.querySelector('label:not([for])');
            if (label) label.htmlFor = input.id;
        });
        root.querySelectorAll('a[href]').forEach(function (link) {
            if (link.hasAttribute('data-admin-drawer')) return;
            var url = new URL(link.href, location.href);
            if (url.origin !== location.origin || !url.pathname.startsWith('/admin/')) return;
            if (/\/(create|update)(\/\d+)?\/?$/.test(url.pathname) || /\/(tour\/preview\/\d+|book-tour\/\d+)$/.test(url.pathname)) {
                link.dataset.adminDrawer = '';
                link.dataset.drawerTitle = /\/create\/?$/.test(url.pathname) ? 'Thêm mới' : url.pathname.includes('/preview/') ? 'Chi tiết tour' : /\/book-tour\/\d+$/.test(url.pathname) ? 'Chi tiết đặt tour' : 'Chỉnh sửa thông tin';
            }
        });
        if (window.jQuery && jQuery.fn.select2) jQuery(root).find('.select2').not('.select2-hidden-accessible').select2({ width: '100%' });
    }

    async function refreshList() {
        var content = document.querySelector('.content-wrapper');
        if (!refreshNeeded || refreshing || !content || !content.querySelector('.admin-record-table, .agency-tour-grid')) return;
        refreshing = true;
        content.setAttribute('aria-busy', 'true');
        try {
            var response = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('List refresh failed');
            var page = new DOMParser().parseFromString(await response.text(), 'text/html');
            var updated = page.querySelector('.content-wrapper');
            if (!updated) throw new Error('List unavailable');
            var previousScroll = window.scrollY;
            if (window.jQuery && jQuery.fn.select2) jQuery(content).find('.select2-hidden-accessible').select2('destroy');
            content.replaceChildren(...Array.from(updated.childNodes));
            prepareContent(content);
            window.scrollTo(0, previousScroll);
            refreshNeeded = false;
            if (window.toastr) toastr.success('Danh sách đã được cập nhật.');
        } catch (error) {
            if (window.toastr) toastr.warning('Đã lưu dữ liệu. Chưa tải được danh sách mới, bạn có thể tải lại trang để cập nhật.');
        } finally {
            refreshing = false;
            content.removeAttribute('aria-busy');
        }
    }

    function closeDrawer() {
        var dirty = false;
        try { dirty = frame.contentDocument.documentElement.dataset.adminDirty === 'true'; } catch (error) {}
        if (dirty && !window.confirm('Bạn có thay đổi chưa lưu. Đóng panel và bỏ các thay đổi này?')) return;
        drawer.close();
        document.body.style.overflow = previousOverflow;
        frame.removeAttribute('src');
        frame.title = 'Thông tin quản trị';
        if (trigger && trigger.isConnected) trigger.focus({ preventScroll: true });
        refreshList();
    }

    document.addEventListener('DOMContentLoaded', function () {
        prepareContent(document);
        if (embedded) {
            document.documentElement.dataset.adminDirty = 'false';
            document.addEventListener('input', function (event) {
                var form = event.target.closest('form');
                if (form && (form.method || '').toLowerCase() === 'post') document.documentElement.dataset.adminDirty = 'true';
            });
            document.addEventListener('change', function (event) {
                var form = event.target.closest('form');
                if (form && (form.method || '').toLowerCase() === 'post') document.documentElement.dataset.adminDirty = 'true';
            });
            if (window.CKEDITOR) {
                Object.values(CKEDITOR.instances).forEach(function (editor) {
                    editor.on('change', function () { if (editor.checkDirty()) document.documentElement.dataset.adminDirty = 'true'; });
                });
            }
            document.addEventListener('click', function (event) {
                var back = event.target.closest('[data-close-admin-panel]');
                if (back) { event.preventDefault(); window.parent.postMessage({ type: 'admin-panel-close' }, location.origin); }
            });
            var data = document.getElementById('admin-panel-state');
            var state = data ? JSON.parse(data.textContent) : {};
            window.parent.postMessage({ type: 'admin-panel-ready', success: state.success || state.warning || null }, location.origin);
            return;
        }
        drawer = document.getElementById('admin-record-drawer');
        frame = document.getElementById('admin-drawer-frame');
        status = document.getElementById('admin-drawer-status');
        closeButton = document.getElementById('admin-drawer-close');
        if (!drawer || typeof drawer.showModal !== 'function') return;

        closeButton.addEventListener('click', closeDrawer);
        drawer.addEventListener('cancel', function (event) { event.preventDefault(); closeDrawer(); });
        drawer.addEventListener('click', function (event) {
            var rect = drawer.getBoundingClientRect();
            if (event.target === drawer && (event.clientX < rect.left || event.clientX > rect.right)) closeDrawer();
        });
        frame.addEventListener('load', function () {
            if (!drawer.open) return;
            drawer.setAttribute('aria-busy', 'false');
            try {
                var currentPath = frame.contentWindow.location.pathname;
                if (currentPath === '/admin/login' || currentPath === '/dai-ly/dang-nhap') status.textContent = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập để tiếp tục.';
            } catch (error) { status.textContent = 'Không tải được nội dung. Bạn có thể chọn “Mở riêng”.'; }
        });
        window.addEventListener('message', function (event) {
            if (event.origin !== location.origin || event.source !== frame.contentWindow || !drawer.open) return;
            if (event.data?.type === 'admin-panel-close') closeDrawer();
            if (event.data?.type === 'admin-panel-ready') {
                drawer.setAttribute('aria-busy', 'false');
                if (event.data.success) {
                    refreshNeeded = true;
                    status.textContent = 'Đã lưu · Danh sách sẽ cập nhật khi bạn đóng panel';
                } else status.textContent = 'Giữ nguyên danh sách phía sau';
            }
        });
        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[data-admin-drawer]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            var targetUrl = new URL(link.href, location.href);
            if (targetUrl.origin !== location.origin) return;
            event.preventDefault();
            trigger = link;
            document.getElementById('admin-drawer-title').textContent = link.dataset.drawerTitle || link.textContent.trim() || link.title || 'Thông tin';
            document.getElementById('admin-drawer-fallback').href = targetUrl.href;
            status.textContent = 'Giữ nguyên danh sách phía sau';
            drawer.setAttribute('aria-busy', 'true');
            frame.title = document.getElementById('admin-drawer-title').textContent;
            frame.src = targetUrl.href;
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            drawer.showModal();
            closeButton.focus();
        });
    });
})();
