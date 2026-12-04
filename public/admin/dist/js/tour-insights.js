document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    var root = document.getElementById('tour-competitive-insights');
    var criteriaForm = document.getElementById('tour-insight-criteria-form');
    if (!root || !criteriaForm) return;
    var query = function (id) { return root.querySelector('#' + id); };
    var button = query('insight-analyze');
    var compareButton = query('insight-compare');
    var result = query('insight-result');
    var status = query('insight-state');
    var error = query('insight-error');
    var controller = null;
    var requestNumber = 0;
    var current = null;
    var hasAnalyzed = false;
    var lastSnapshot = '';
    var plan = { fields: {}, services: [], policy: '' };
    var nextChoice = 1;
    var renderedEditors = [];
    var transferring = false;
    var money = function (value) { return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(value); };
    function node(tag, text, className) {
        var element = document.createElement(tag);
        if (text !== undefined && text !== null) element.textContent = text;
        if (className) element.className = className;
        return element;
    }
    function values() {
        var data = {};
        [['keyword', 'insight-keyword'], ['t_location_id', 'insight-location'], ['t_type', 'insight-type'],
            ['t_starting_gate', 'insight-origin'], ['t_duration_days', 'insight-days'], ['t_duration_nights', 'insight-nights'],
            ['t_price_adults', 'insight-price'], ['t_sale', 'insight-sale'], ['departure_date', 'insight-departure'],
            ['estimated_cost', 'insight-cost'], ['additional_cost', 'insight-extra-cost'], ['minimum_margin', 'insight-margin']].forEach(function (pair) {
            var value = query(pair[1]).value;
            if (value !== '') data[pair[0]] = value;
        });
        if (root.dataset.tourId) data.tour_id = root.dataset.tourId;
        return data;
    }
    function invalidate() {
        if (JSON.stringify(values()) === lastSnapshot) return;
        if (controller) controller.abort();
        requestNumber++;
        controller = null;
        current = null;
        result.hidden = true;
        error.hidden = true;
        button.disabled = false;
        compareButton.disabled = false;
        status.textContent = hasAnalyzed ? 'Tiêu chí tham khảo đã thay đổi. Phân tích lại để lấy kết quả phù hợp.' : 'Sẵn sàng tham khảo theo tiêu chí đã nhập.';
    }
    criteriaForm.addEventListener('input', invalidate);
    criteriaForm.addEventListener('change', invalidate);
    function selectedIds() {
        return Array.from(query('insight-matches').querySelectorAll('input[data-competitor]:checked')).map(function (input) { return Number(input.value); });
    }
    function updateSelectionCount() {
        var count = selectedIds().length;
        query('insight-selected-count').textContent = count + ' tour đã chọn · Tối đa 5 tour tham chiếu';
        compareButton.disabled = count === 0;
    }
    query('insight-matches').addEventListener('change', function (event) {
        if (!event.target.matches('input[data-competitor]')) return;
        if (controller) controller.abort();
        requestNumber++; controller = null; button.disabled = false;
        if (current) { current.phase = 'search'; current.competitors = []; current.opportunities = []; }
        query('insight-competitors').replaceChildren(); query('insight-opportunities').replaceChildren();
        query('insight-mode').textContent = 'Chờ phân tích lựa chọn';
        query('insight-notice').textContent = 'Danh sách đối thủ đã thay đổi. Bấm phân tích để lấy nhận định cho các tour đang chọn.';
        query('insight-summary').textContent = 'Chọn các tour cần đối chiếu rồi nhờ AI phân tích ưu điểm, hạn chế và cơ hội cho tour mới.';
        query('insight-applied').textContent = ''; error.hidden = true;
        status.textContent = 'Chưa phân tích danh sách đối thủ đang chọn.';
        updateSelectionCount();
    });
    function setPlanField(name, value) {
        plan.fields[name] = value;
    }
    function renderPlan() {
        var hasChoice = Object.keys(plan.fields).length > 0 || plan.services.length > 0 || plan.policy.trim() !== '';
        query('insight-plan').hidden = !hasChoice;
        query('insight-plan-link').hidden = !hasChoice;
        query('insight-create-tour').disabled = !hasChoice || transferring;
        var summary = [];
        if (plan.fields.t_title) summary.push(plan.fields.t_title);
        if (plan.fields.t_location_id) {
            var option = Array.from(query('insight-location').options).find(function (item) { return item.value === String(plan.fields.t_location_id); });
            if (option) summary.push(option.textContent.trim());
        }
        if (plan.fields.t_duration_days) summary.push(plan.fields.t_duration_days + ' ngày ' + (plan.fields.t_duration_nights ?? '') + ' đêm');
        if (plan.fields.t_starting_gate) summary.push('Từ ' + plan.fields.t_starting_gate);
        if (plan.fields.t_price_adults !== undefined) summary.push('Giá dự kiến ' + money(Number(plan.fields.t_price_adults)) + ' · Giảm ' + (plan.fields.t_sale || 0) + '%');
        query('insight-plan-summary').textContent = summary.join(' · ');
        var list = query('insight-plan-services'); list.replaceChildren();
        plan.services.forEach(function (service) {
            var item = node('li'); item.append(node('strong', service.title), node('p', service.description));
            var remove = node('button', 'Bỏ chọn', 'btn btn-outline-secondary btn-sm'); remove.type = 'button';
            remove.setAttribute('aria-label', 'Bỏ chọn ' + service.title);
            remove.addEventListener('click', function () {
                plan.services = plan.services.filter(function (record) { return record.id !== service.id; });
                if (service.editor) { service.editor.button.disabled = false; service.editor.button.textContent = 'Chọn dịch vụ này'; service.editor.appliedProposal = null; service.editor.choiceId = null; }
                renderPlan();
            });
            item.append(remove); list.append(item);
        });
        if (query('insight-plan-policy').value !== plan.policy) query('insight-plan-policy').value = plan.policy;
    }
    function selectCriteria() {
        if (!current || JSON.stringify(values()) !== lastSnapshot) return;
        var data = values();
        plan.fields = {};
        ['t_location_id', 't_type', 't_starting_gate', 't_duration_days', 't_duration_nights', 't_price_adults'].forEach(function (name) {
            if (data[name] !== undefined) setPlanField(name, data[name]);
        });
        if (data.t_duration_days !== undefined && data.t_duration_nights === undefined) setPlanField('t_duration_nights', Math.max(0, Number(data.t_duration_days) - 1));
        if (data.t_price_adults !== undefined) setPlanField('t_sale', data.t_sale || '0');
        if (!data.t_location_id) {
            var locations = [...new Set(current.matches.map(function (match) { return match.location_id; }).filter(function (id) { return id !== null; }))];
            if (locations.length === 1) setPlanField('t_location_id', locations[0]);
        }
        if (data.keyword) setPlanField('t_title', /^tour\s/i.test(data.keyword) ? data.keyword : 'Tour ' + data.keyword);
        renderPlan();
    }
    query('insight-use-criteria').addEventListener('click', function () {
        selectCriteria();
        query('insight-applied').textContent = 'Đã chọn tiêu chí cho ý tưởng tour mới. Chọn thêm đề xuất hoặc bấm “Tạo tour từ đề xuất” khi sẵn sàng.';
    });
    query('insight-plan-policy').addEventListener('input', function () {
        plan.policy = this.value;
        renderedEditors.forEach(function (editor) {
            if (editor.kind === 'policy' && editor.appliedProposal && !plan.policy.includes(editor.appliedProposal)) {
                editor.button.disabled = false; editor.button.textContent = 'Chọn chính sách này';
            }
        });
        renderPlan();
    });
    query('insight-create-tour').addEventListener('click', async function () {
        if (transferring || !query('insight-plan-policy').reportValidity()) return;
        var create = query('insight-create-tour'), transferError = query('insight-transfer-error');
        var body = Object.assign({}, plan.fields, { cancellation_policy: plan.policy, activities: plan.services.map(function (service) { return {title:service.title,description:service.description}; }) });
        transferring = true; create.disabled = true; create.textContent = 'Đang chuyển sang tạo tour…'; transferError.hidden = true;
        try {
            var response = await fetch(root.dataset.prepareEndpoint, {method:'POST',credentials:'same-origin',
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':criteriaForm.querySelector('[name="_token"]').value},body:JSON.stringify(body)});
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
            var data = await response.json();
            if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : 'Chưa thể chuyển đề xuất sang tour. Vui lòng thử lại.');
            if (typeof data.redirect_url !== 'string' || new URL(data.redirect_url, window.location.href).origin !== window.location.origin) throw new Error('Chưa nhận được địa chỉ tạo tour hợp lệ.');
            window.location.assign(data.redirect_url);
        } catch (exception) {
            transferring = false; create.disabled = false; create.textContent = 'Tạo tour từ đề xuất';
            transferError.textContent = exception.message || 'Kết nối bị gián đoạn. Vui lòng thử lại.'; transferError.hidden = false;
        }
    });
    function link(match, text) {
        var a = node('a', text || match.title);
        a.href = match.url;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        return a;
    }
    function renderMatches(matches, selected) {
        var target = query('insight-matches');
        target.replaceChildren();
        if (!matches.length) { target.append(node('p', 'Không có tour phù hợp với các điều kiện đã nhập. Hệ thống không tự nới điều kiện tìm kiếm.', 'tour-insights__empty')); return; }
        var wrapper = node('div', null, 'table-responsive');
        var table = node('table', null, 'tour-insights__table');
        table.setAttribute('aria-label', 'So sánh tour công khai tương tự');
        var head = node('thead'), header = node('tr');
        ['STT', 'Chọn', 'Tour và đại lý', 'Hành trình', 'Giá người lớn', 'Thông tin công khai'].forEach(function (label) { var cell = node('th', label); cell.scope = 'col'; header.append(cell); });
        head.append(header); table.append(head);
        var body = node('tbody');
        matches.forEach(function (match, index) {
            var row = node('tr'), tour = node('td'), selection = node('td');
            var checkbox = node('input'); checkbox.type = 'checkbox'; checkbox.value = match.tour_id;
            checkbox.dataset.competitor = 'true'; checkbox.checked = selected.includes(match.tour_id);
            checkbox.setAttribute('aria-label', 'Chọn ' + match.title); selection.append(checkbox);
            tour.append(link(match), node('span', match.agency_name, 'small text-muted'));
            var route = node('td');
            route.append(node('div', match.duration), node('span', match.origin || 'Chưa công bố điểm khởi hành', 'small text-muted'));
            var price = node('td');
            price.append(node('div', money(match.effective_price), 'tour-insights__price'), node('span', match.price_basis, 'small text-muted'));
            var info = node('td'), details = node('details');
            details.append(node('summary', 'Dịch vụ & chính sách'));
            if (match.services.length) {
                var list = node('ul');
                match.services.forEach(function (service) { list.append(node('li', service.title + (service.description ? ': ' + service.description : ''))); });
                details.append(list);
            } else details.append(node('p', 'Chưa công bố danh sách hoạt động / dịch vụ.'));
            if (match.description) details.append(node('p', match.description));
            details.append(node('p', match.cancellation_policy || 'Chưa công bố chính sách hủy trong hệ thống.'));
            if (match.updated_at) details.append(node('p', 'Cập nhật: ' + new Intl.DateTimeFormat('vi-VN', { dateStyle: 'short', timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date(match.updated_at))));
            info.append(details); row.append(node('td', String(index + 1), 'text-center'), selection, tour, route, price, info); body.append(row);
        });
        table.append(body); wrapper.append(table); target.append(wrapper);
        target.append(node('p', 'Các tour có thể khác thời lượng, nơi khởi hành và phạm vi dịch vụ nếu chưa chọn tiêu chí tương ứng. Giá chỉ để tham khảo; mở tour để kiểm tra phụ thu và lịch trình chi tiết.', 'small text-muted mt-2'));
    }
    function renderCompetitors(data) {
        var target = query('insight-competitors'); target.replaceChildren();
        if (!data.competitors.length) return;
        target.append(node('h3', 'Ưu, nhược điểm của từng tour đã chọn'));
        target.append(node('p', 'Nhận định dựa trên dữ liệu công khai tại thời điểm phân tích. Thông tin chưa công bố được tách riêng, không đồng nghĩa dịch vụ kém hoặc không tồn tại.', 'small text-muted mt-2'));
        data.competitors.forEach(function (profile) {
            var match = data.matches.find(function (item) { return item.tour_id === profile.tour_id; });
            if (!match) return;
            var article = node('article', null, 'tour-insights__competitor');
            var heading = node('h4'); heading.append(link(match)); article.append(heading, node('p', match.agency_name + ' · ' + match.duration + ' · ' + money(match.effective_price), 'small text-muted'));
            var grid = node('div', null, 'tour-insights__assessment-grid');
            [['strengths', 'Ưu điểm', 'Chưa đủ dữ liệu xác nhận ưu điểm cụ thể.'], ['weaknesses', 'Hạn chế có căn cứ', 'Chưa đủ căn cứ để kết luận hạn chế.'], ['unknowns', 'Thông tin còn thiếu', 'Không có mục thiếu dữ liệu được nêu trong lần phân tích này.']].forEach(function (category) {
                var column = node('section', null, 'tour-insights__assessment ' + 'is-' + category[0]);
                column.append(node('h5', category[1]));
                if (!profile[category[0]].length) column.append(node('p', category[2], 'small text-muted'));
                else {
                    var list = node('ul');
                    profile[category[0]].forEach(function (finding) {
                        var item = node('li'); item.append(node('span', finding.point));
                        if (category[0] !== 'unknowns') {
                            var evidence = node('details'); evidence.append(node('summary', 'Căn cứ: ' + finding.evidence_label), node('p', finding.evidence, 'small text-muted'));
                            item.append(evidence);
                        }
                        list.append(item);
                    });
                    column.append(list);
                }
                grid.append(column);
            });
            article.append(grid); target.append(article);
        });
    }
    function renderPricing(pricing) {
        var target = query('insight-pricing');
        target.replaceChildren();
        target.hidden = values().t_price_adults === undefined;
        if (target.hidden) return;
        target.classList.toggle('is-warning', pricing.below_minimum);
        target.append(node('h3', 'Giá & lợi nhuận dự kiến / người lớn'));
        target.append(node('p', 'Giá chương trình sau giảm: ' + money(pricing.selling_price)));
        if (pricing.profit !== null) {
            target.append(node('p', 'Chi phí: ' + money(pricing.estimated_total_cost) + ' · Phí nền tảng ' + (pricing.platform_fee_basis_points / 100) + '%: ' + money(pricing.platform_fee)));
            var margin = pricing.margin_percent === null ? 'Không xác định' : new Intl.NumberFormat('vi-VN', {maximumFractionDigits:2}).format(pricing.margin_percent) + '%';
            target.append(node('p', 'Lợi nhuận: ' + money(pricing.profit) + ' · Biên lợi nhuận: ' + margin));
            if (pricing.below_minimum) target.append(node('p', 'Đang dưới mức tối thiểu ' + pricing.minimum_margin + '%. Hãy điều chỉnh giá, chi phí hoặc ưu đãi trước khi lưu.', 'text-danger'));
        }
        target.append(node('p', pricing.note, 'small text-muted'));
        if (pricing.suggested_sale_percent !== null) {
            target.append(node('p', 'Có thể cân nhắc giảm ' + pricing.suggested_sale_percent + '%: còn ' + money(pricing.suggested_price) + ', trong giới hạn lợi nhuận đã nhập. Mức giảm áp dụng chung cho giá tour, gồm cả trẻ em; chưa kiểm tra lợi nhuận của nhóm trẻ em.'));
            var apply = node('button', 'Chọn giá và mức giảm ' + pricing.suggested_sale_percent + '% cho tour mới', 'btn btn-outline-primary btn-sm');
            apply.type = 'button';
            apply.addEventListener('click', function () {
                if (!current || JSON.stringify(values()) !== lastSnapshot) return;
                selectCriteria();
                setPlanField('t_price_adults', values().t_price_adults);
                setPlanField('t_sale', pricing.suggested_sale_percent); renderPlan();
                apply.disabled = true;
                apply.textContent = 'Đã chọn giá và mức giảm';
                query('insight-applied').textContent = 'Đã chọn giá dự kiến. Khi tạo tour, hãy kiểm tra giá trẻ em và chi phí trước khi lưu.';
            });
            target.append(apply);
        }
    }
    function applyOpportunity(item, apply, editor) {
        if (!current || JSON.stringify(values()) !== lastSnapshot) return;
        editor.title.setCustomValidity(editor.title.value.trim() ? '' : 'Vui lòng nhập tiêu đề.');
        editor.proposal.setCustomValidity(editor.proposal.value.trim() ? '' : 'Vui lòng nhập nội dung ưu đãi hoặc dịch vụ.');
        if (!editor.title.reportValidity() || !editor.proposal.reportValidity()) return;
        var title = editor.title.value.trim(), proposal = editor.proposal.value.trim();
        if (!Object.keys(plan.fields).length) selectCriteria();
        if (item.kind === 'policy') {
            var updated = plan.policy;
            if (editor.appliedProposal && updated.includes(editor.appliedProposal)) updated = updated.replace(editor.appliedProposal, function () { return proposal; });
            else if (!updated.includes(proposal)) updated = updated.trim() + (updated.trim() ? '\n\n' : '') + proposal;
            if (updated.length > 10000) { error.textContent = 'Chính sách vượt quá 10.000 ký tự. Hãy rút gọn trước khi đưa vào tour.'; error.hidden = false; return; }
            plan.policy = updated;
        } else {
            var service = plan.services.find(function (record) { return record.id === editor.choiceId; }) || plan.services.find(function (record) { return record.title === title && record.description === proposal; });
            if (!service) {
                if (plan.services.length >= 30) { query('insight-applied').textContent = 'Đã chọn tối đa 30 dịch vụ. Bỏ bớt mục trước khi chọn thêm.'; return; }
                service = {id:nextChoice++}; plan.services.push(service);
            }
            service.title = title; service.description = proposal; service.editor = editor; editor.choiceId = service.id;
        }
        editor.appliedProposal = proposal;
        error.hidden = true;
        apply.disabled = true; apply.textContent = 'Đã chọn'; renderPlan();
        query('insight-applied').textContent = 'Đã chọn “' + title + '”. Nội dung sẽ chuyển sang biểu mẫu khi bấm “Tạo tour từ đề xuất”.';
    }
    function render(data) {
        query('insight-mode').textContent = data.phase === 'search' ? 'Đã tìm tour · Chưa phân tích AI' : data.mode === 'gemini' ? 'Phân tích bằng Gemini' : 'Phân tích theo quy tắc';
        query('insight-notice').textContent = data.notice;
        query('insight-summary').textContent = data.summary;
        query('insight-applied').textContent = '';
        var stats = query('insight-statistics'); stats.replaceChildren();
        if (data.matches.length) {
            [['Tour tham khảo tìm được', data.statistics.count + ' tour'], ['Giá thấp nhất', money(data.statistics.lowest_price)], ['Giá trung vị', money(data.statistics.median_price)]].forEach(function (item) {
                var group = node('div', null, 'tour-insights__stat'); group.append(node('span', item[0]), node('strong', item[1])); stats.append(group);
            });
        }
        renderMatches(data.matches, data.selected_tour_ids); renderPricing(data.pricing); renderCompetitors(data);
        query('insight-analysis-actions').hidden = !data.matches.length;
        updateSelectionCount();
        var opportunities = query('insight-opportunities'); opportunities.replaceChildren();
        renderedEditors = [];
        if (data.opportunities.length) opportunities.append(node('h3', 'Ưu đãi & chính sách tạo khác biệt cho tour mới'));
        data.opportunities.forEach(function (item, index) {
            var card = node('article', null, 'tour-insights__opportunity');
            card.append(node('h3', item.title), node('p', 'Căn cứ cạnh tranh: ' + item.reason), node('p', 'Lợi ích cho khách: ' + item.advantage), node('p', 'Điều kiện áp dụng: ' + item.conditions, 'tour-insights__conditions'));
            var editor = { title: node('input', null, 'form-control'), proposal: node('textarea', null, 'form-control') };
            editor.title.id = 'insight-opportunity-title-' + index;
            editor.title.value = item.title; editor.title.maxLength = 150; editor.title.required = true;
            editor.proposal.id = 'insight-opportunity-proposal-' + index;
            editor.proposal.value = item.proposal; editor.proposal.maxLength = 1000; editor.proposal.required = true; editor.proposal.rows = 3;
            var titleLabel = node('label', 'Tiêu đề gợi ý', 'mt-2'); titleLabel.htmlFor = editor.title.id;
            var proposalLabel = node('label', item.kind === 'policy' ? 'Chính sách của đại lý' : 'Ưu đãi / dịch vụ của đại lý', 'mt-3'); proposalLabel.htmlFor = editor.proposal.id;
            card.append(titleLabel, editor.title, proposalLabel, editor.proposal);
            var sources = node('div', null, 'tour-insights__sources'); sources.append(node('span', 'Tham chiếu:'));
            item.source_ids.forEach(function (id) { var match = data.matches.find(function (m) { return m.tour_id === id; }); if (match) sources.append(link(match, match.title)); });
            card.append(sources);
            var apply = node('button', item.kind === 'policy' ? 'Chọn chính sách này' : 'Chọn dịch vụ này', 'btn btn-outline-primary btn-sm');
            editor.kind = item.kind; editor.button = apply; renderedEditors.push(editor);
            apply.type = 'button'; apply.addEventListener('click', function () { applyOpportunity(item, apply, editor); });
            [editor.title, editor.proposal].forEach(function (field) { field.addEventListener('input', function () {
                field.setCustomValidity(''); apply.disabled = false; apply.textContent = editor.appliedProposal ? 'Cập nhật đề xuất đã chọn' : 'Chọn đề xuất này';
            }); });
            card.append(apply); opportunities.append(card);
        });
        result.hidden = false;
    }
    async function requestInsights(action) {
        query('insight-nights').setCustomValidity(query('insight-nights').value !== '' && (query('insight-days').value === '' || Number(query('insight-nights').value) > Number(query('insight-days').value)) ? 'Nhập số ngày trước; số đêm không được lớn hơn số ngày.' : '');
        var fields = Array.from(criteriaForm.querySelectorAll('input, select'));
        var invalid = fields.find(function (field) { return field && !field.checkValidity(); });
        if (invalid) { var details = invalid.closest('details'); if (details) details.open = true; invalid.reportValidity(); return; }
        if (!values().keyword && !values().t_location_id) { error.textContent = 'Nhập điểm đến hoặc chọn địa điểm để AI tìm tour tham khảo.'; error.hidden = false; query('insight-keyword').focus(); return; }
        var selection = selectedIds();
        if (action === 'analyze' && !selection.length) { error.textContent = 'Chọn ít nhất một tour để phân tích cạnh tranh.'; error.hidden = false; return; }
        if (controller) controller.abort();
        controller = new AbortController();
        var active = ++requestNumber;
        var data = values(); lastSnapshot = JSON.stringify(data);
        data.action = action;
        if (action === 'analyze') data.reference_ids = selection;
        error.hidden = true; if (action === 'search') result.hidden = true;
        button.disabled = true; compareButton.disabled = true;
        status.textContent = action === 'search' ? 'Đang tìm tour tương tự trên nền tảng…' : 'AI đang phân tích ưu nhược điểm và đề xuất chính sách mới…';
        try {
            var response = await fetch(root.dataset.endpoint, {
                method: 'POST', credentials: 'same-origin', signal: controller.signal,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': criteriaForm.querySelector('[name="_token"]').value },
                body: JSON.stringify(data)
            });
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng mở lại trang sau khi đăng nhập.');
            var payload = await response.json();
            if (!response.ok) {
                var validation = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                throw new Error(response.status === 429 ? 'Bạn đã phân tích nhiều lần. Vui lòng đợi một phút rồi thử lại.' : validation || 'Chưa thể phân tích. Vui lòng kiểm tra phiên đăng nhập và thử lại.');
            }
            if (active !== requestNumber || lastSnapshot !== JSON.stringify(values()) || (action === 'analyze' && JSON.stringify(selection) !== JSON.stringify(selectedIds()))) return;
            current = payload; hasAnalyzed = true; render(payload);
            status.textContent = !payload.matches.length ? 'Chưa tìm thấy tour cùng điều kiện.' : action === 'search'
                ? 'Đã tìm thấy ' + payload.matches.length + ' tour tham khảo. Chọn tour để phân tích cạnh tranh.'
                : 'Đã phân tích ' + payload.competitors.length + ' tour đã chọn. Chọn đề xuất phù hợp để bắt đầu tour mới.';
        } catch (exception) {
            if (exception.name === 'AbortError' || active !== requestNumber) return;
            query('insight-competitors').replaceChildren(); query('insight-opportunities').replaceChildren();
            query('insight-mode').textContent = 'Chưa hoàn tất phân tích';
            current = null; error.textContent = exception.message || 'Kết nối bị gián đoạn. Vui lòng thử lại.'; error.hidden = false;
            status.textContent = 'Chưa hoàn tất phân tích.';
        } finally {
            if (active === requestNumber) { button.disabled = false; controller = null; updateSelectionCount(); }
        }
    }
    criteriaForm.addEventListener('submit', function (event) {
        event.preventDefault(); requestInsights('search');
    });
    compareButton.addEventListener('click', function () { requestInsights('analyze'); });
    lastSnapshot = JSON.stringify(values());
});
