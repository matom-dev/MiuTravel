(function ($) {
    'use strict';
    $(function () {
        const root = document.getElementById('chat-widget');
        if (!root) return;
        const box = $('#chat-box');
        const dialog = box[0];
        const input = $('#message-input');
        const messages = $('#chat-messages');
        const status = $('#chat-status');
        const nodes = new Map();
        let sending = false;
        let loading = false;
        let loaded = false;
        let lastFailed = null;
        let backdropPressed = false;
        const questionTopics = [
            {id: 'destinations', label: 'Điểm đến', icon: 'pin', questions: [
                'Những địa điểm du lịch nổi tiếng ở Quảng Trị?',
                'Có những tour khám phá Phong Nha nào?',
                'Gợi ý điểm đến phù hợp cho gia đình có trẻ nhỏ.'
            ]},
            {id: 'itineraries', label: 'Lịch trình', icon: 'calendar', questions: [
                'Gợi ý lịch trình du lịch Quảng Trị 2 ngày 1 đêm.',
                'Một ngày ở Phong Nha nên tham quan những đâu?',
                'Có tour nào phù hợp cho chuyến đi cuối tuần?'
            ]},
            {id: 'food', label: 'Ăn uống', icon: 'food', questions: [
                'Những đặc sản nên thử khi đến Quảng Trị?',
                'Đi Phong Nha nên thưởng thức những món ăn nào?',
                'Tour có bao gồm bữa ăn không?'
            ]},
            {id: 'seasons', label: 'Thời điểm', icon: 'sun', questions: [
                'Du lịch Quảng Trị mùa nào đẹp nhất?',
                'Nên đi Phong Nha vào thời gian nào trong năm?',
                'Cần chuẩn bị gì khi đi tham quan hang động?'
            ]},
            {id: 'stays', label: 'Lưu trú', icon: 'hotel', questions: [
                'Gợi ý khách sạn và nơi lưu trú ở Phong Nha.',
                'Có nơi lưu trú nào phù hợp cho gia đình?',
                'Làm thế nào để kiểm tra giá và tình trạng phòng?'
            ]},
            {id: 'booking', label: 'Đặt tour', icon: 'ticket', questions: [
                'Làm thế nào để đặt tour trên Miu Travel?',
                'Làm sao để xem lịch khởi hành và số chỗ còn lại?',
                'Khi đặt tour cho trẻ em cần cung cấp thông tin gì?'
            ]}
        ];

        function updateSend() {
            $('#send-btn').prop('disabled', sending || loading || !input.val().trim());
            $(root).find('[data-chat-prompt], #chat-questions-toggle').prop('disabled', sending || loading);
        }
        function resizeInput() {
            input.css('height', 'auto');
            input.css('height', Math.min(input[0].scrollHeight, 120) + 'px');
        }
        function scrollToEnd() { messages.scrollTop(messages[0].scrollHeight); }
        function travelIcon(name) {
            return $('<svg viewBox="0 0 24 24" aria-hidden="true" class="chat-detail-icon"><use href="#miu-chat-' + name + '"></use></svg>');
        }
        function questionPanel(parent) {
            const panel = $('<section>', {id: 'chat-question-panel', class: 'chat-question-panel', 'aria-labelledby': 'chat-question-title'}).appendTo(parent);
            $('<h4>', {id: 'chat-question-title', text: window.miuT('Bạn có thể hỏi Miu')}).appendTo(panel);
            $('<p>', {class: 'chat-question-hint', text: window.miuT('Chọn một câu hỏi, Miu sẽ trả lời ngay.')}).appendTo(panel);
            const topics = $('<div>', {class: 'chat-question-topics', role: 'group', 'aria-label': window.miuT('Chủ đề du lịch')}).appendTo(panel);
            [{id: 'all', label: 'Gợi ý cho bạn'}, ...questionTopics].forEach(function (topic) {
                $('<button>', {type: 'button', 'data-chat-topic': topic.id, 'aria-pressed': topic.id === 'all' ? 'true' : 'false', text: window.miuT(topic.label)}).appendTo(topics);
            });
            $('<div>', {class: 'chat-question-list'}).appendTo(panel);
            renderQuestions(panel, 'all');
            $('#chat-questions-toggle').attr('aria-expanded', 'true');
            return panel;
        }
        function renderQuestions(panel, topicId) {
            const list = panel.find('.chat-question-list').empty();
            panel.find('[data-chat-topic]').each(function () {
                $(this).attr('aria-pressed', $(this).attr('data-chat-topic') === topicId ? 'true' : 'false');
            });
            const topics = topicId === 'all' ? questionTopics : questionTopics.filter(topic => topic.id === topicId);
            topics.forEach(function (topic) {
                const questions = topicId === 'all' ? topic.questions.slice(0, 1) : topic.questions;
                questions.forEach(function (question) {
                    const text = window.miuT(question);
                    const button = $('<button>', {type: 'button', class: 'chat-question', 'data-chat-prompt': text, disabled: sending || loading}).appendTo(list);
                    $('<span>', {class: 'chat-question-icon', 'aria-hidden': 'true'}).append(travelIcon(topic.icon)).appendTo(button);
                    const copy = $('<span>', {class: 'chat-question-copy'}).appendTo(button);
                    $('<span>', {class: 'chat-question-category', text: window.miuT(topic.label)}).appendTo(copy);
                    $('<span>', {class: 'chat-question-text', text: text}).appendTo(copy);
                    $('<svg viewBox="0 0 24 24" class="chat-question-chevron" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>').appendTo(button);
                });
            });
        }
        function showQuestions(resetTopic) {
            const existing = $('#chat-question-panel');
            const panel = existing.length ? existing.prop('hidden', false) : questionPanel(messages);
            if (existing.length && resetTopic) renderQuestions(panel, 'all');
            $('#chat-questions-toggle').attr('aria-expanded', 'true');
            if (dialog.open) {
                messages.scrollTop(messages.scrollTop() + panel[0].getBoundingClientRect().top - messages[0].getBoundingClientRect().top - 16);
            }
        }
        function setStatus(text, retry) {
            status.empty().append(document.createTextNode(text));
            if (retry) $('<button>', {type: 'button', class: 'chat-retry', text: window.miuT('Thử tải lại')}).on('click', retry).appendTo(status);
        }
        function localUrl(value) {
            if (typeof value !== 'string' || !value.trim()) return null;
            try {
                const url = new URL(value, window.location.origin);
                return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
            } catch (_) { return null; }
        }
        function appendCards(turn, cards) {
            if (!Array.isArray(cards) || !cards.length) return;
            const results = $('<div>', {class: 'chat-results'});
            for (const card of cards.slice(0, 4)) {
                const url = localUrl(card.url);
                if (!url || !card.title) continue;
                const article = $('<article>', {class: 'chat-result-card'});
                const visual = $('<div>', {class: 'chat-result-visual'}).appendTo(article);
                $('<span>', {class: 'chat-result-placeholder', 'aria-hidden': 'true'}).append(travelIcon(card.type === 'hotel' ? 'hotel' : 'compass')).appendTo(visual);
                const image = $('<img>', {class: 'chat-result-image', alt: '', loading: 'lazy', src: localUrl(card.image_url) || root.dataset.placeholderImage});
                image.on('error', function () { $(this).hide(); });
                if (image.attr('src') === root.dataset.placeholderImage) image.hide();
                visual.append(image);
                $('<span>', {class: 'chat-result-type'}).append(travelIcon(card.type === 'hotel' ? 'hotel' : 'plane'), document.createTextNode(card.type === 'hotel' ? window.miuT('Nơi lưu trú') : window.miuT('Tour du lịch'))).appendTo(visual);
                const content = $('<div>', {class: 'chat-result-content'}).appendTo(article);
                $('<h3>', {class: 'chat-result-title', text: card.title}).appendTo(content);
                if (card.subtitle) $('<p>', {class: 'chat-result-subtitle'}).append(travelIcon(card.type === 'hotel' ? 'pin' : 'clock'), $('<span>').text(card.subtitle)).appendTo(content);
                if (card.price_label) $('<p>', {class: 'chat-result-price', text: card.price_label}).appendTo(content);
                if (card.note) $('<p>', {class: 'chat-result-note'}).append(travelIcon('calendar'), $('<span>').text(card.note)).appendTo(content);
                $('<a>', {class: 'chat-result-link', href: url, 'aria-label': window.miuT('Xem chi tiết ') + card.title}).append($('<span>').text(window.miuT('Xem chi tiết')), travelIcon('arrow')).appendTo(content);
                results.append(article);
            }
            if (results.children().length) {
                $('<p>', {class: 'chat-results-label'}).append(travelIcon('pin'), document.createTextNode(window.miuT('Gợi ý cho chuyến đi'))).appendTo(turn);
                turn.append(results);
            }
        }
        function appendOne(message) {
            if (message.id && nodes.has(message.id)) return nodes.get(message.id);
            const isUser = message.sender === 'user';
            const turn = $('<div>', {
                class: 'chat-turn ' + (isUser ? 'chat-turn--user' : 'chat-turn--bot'),
                role: 'group',
                'aria-label': isUser ? window.miuT('Tin nhắn của khách hàng') : window.miuT('Câu trả lời của trợ lý Miu')
            });
            $('<span>', {class: 'chat-message-avatar', 'aria-hidden': 'true'}).append(travelIcon(isUser ? 'user' : 'bot')).appendTo(turn);
            const bubble = $('<div>', {class: isUser ? 'user-msg' : 'bot-msg'}).appendTo(turn);
            if (!isUser && typeof message.message_html === 'string') {
                bubble.html(message.message_html);
                bubble.find('a').each(function () {
                    const href = $(this).attr('href');
                    if (href && !localUrl(href)) $(this).attr({target: '_blank', rel: 'noopener noreferrer'});
                });
            } else {
                bubble.text(message.message);
            }
            if (!isUser) appendCards(turn, message.cards);
            messages.append(turn);
            if (message.id) nodes.set(message.id, turn);
            return turn;
        }
        function welcome() {
            messages.html(`
                <div class="chat-welcome">
                    <div class="chat-welcome-hero">
                        <div class="chat-welcome-copy">
                            <span class="chat-eyebrow"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#miu-chat-pin" /></svg><span class="chat-welcome-eyebrow"></span></span>
                            <h3></h3>
                            <p></p>
                        </div>
                        <div class="chat-welcome-art" aria-hidden="true">
                            <svg viewBox="0 0 190 165">
                                <circle cx="95" cy="83" r="67" fill="#f8ecd8" stroke="none" />
                                <circle cx="139" cy="46" r="13" fill="#edbd63" stroke="none" />
                                <path d="m22 126 47-70 48 70Z" fill="#34766a" stroke="none" />
                                <path d="m67 126 37-51 37 51Z" fill="#72a997" stroke="none" />
                                <path d="m52 81 17-25 17 25-10-4-7 7-7-7Z" fill="#eef4e9" stroke="none" />
                                <path d="M15 143c32-7 16-39 40-43s33-46 71-62" fill="none" stroke="#cd714b" stroke-dasharray="4 5" />
                                <use href="#miu-chat-plane" x="113" y="11" width="35" height="35" transform="rotate(40 130 28)" stroke="#245b52" />
                                <g transform="translate(115 88) rotate(8 21 25)">
                                    <rect x="0" y="5" width="43" height="54" rx="8" fill="#e77549" stroke="#b94f2a" />
                                    <path d="M14 5V0h15v5" stroke="#85442b" /><path d="M10 17v30m23-30v30" stroke="#f9c49d" />
                                    <circle cx="10" cy="61" r="3" fill="#28584e" stroke="none" /><circle cx="33" cy="61" r="3" fill="#28584e" stroke="none" />
                                </g>
                                <use href="#miu-chat-pin" x="20" y="26" width="24" height="30" stroke="#34766a" />
                            </svg>
                        </div>
                    </div>
                </div>`);
            messages.find('.chat-welcome h3').text(window.miuT('Xin chào, mình là Miu!'));
            messages.find('.chat-welcome-copy > p').text(window.miuT('Miu giúp bạn khám phá điểm đến, lên lịch trình và tìm chuyến đi phù hợp. Bạn muốn tìm hiểu điều gì?'));
            messages.find('.chat-welcome-eyebrow').text(window.miuT('Cùng bạn khám phá'));
            questionPanel(messages.find('.chat-welcome'));
        }
        function loadHistory() {
            if (loading || sending) return;
            loading = true;
            setStatus(window.miuT('Đang tải cuộc trò chuyện…'));
            updateSend();
            $.ajax({url: '/chat/messages', timeout: 10000}).done(function (items) {
                messages.empty();
                nodes.clear();
                $('#chat-questions-toggle').attr('aria-expanded', 'false');
                if (Array.isArray(items) && items.length) items.forEach(appendOne);
                else welcome();
                loaded = true;
                setStatus('');
                showQuestions(true);
            }).fail(function () {
                if (!messages.children().length) welcome();
                setStatus(window.miuT('Chưa tải được lịch sử. '), loadHistory);
                showQuestions(true);
            }).always(function () { loading = false; updateSend(); });
        }
        function updateViewport() {
            const viewport = window.visualViewport;
            root.style.setProperty('--chat-viewport-height', (viewport ? viewport.height : window.innerHeight) + 'px');
            root.style.setProperty('--chat-viewport-top', (viewport ? viewport.offsetTop : 0) + 'px');
        }
        function closeChat() {
            if (dialog.open) dialog.close();
        }
        function isBackdrop(event) {
            if (event.target !== dialog) return false;
            const rect = dialog.getBoundingClientRect();
            return event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom;
        }
        function requestId() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (char) {
                const random = Math.floor(Math.random() * 16);
                return (char === 'x' ? random : (random & 3) | 8).toString(16);
            });
        }
        function send(text, record) {
            if (!text || sending || loading) return;
            sending = true;
            messages.find('.chat-welcome, .chat-question-panel').remove();
            $('#chat-questions-toggle').attr('aria-expanded', 'false');
            record = record || {text: text, requestId: requestId(), turn: appendOne({sender: 'user', message: text})};
            if (lastFailed === record) lastFailed = null;
            record.turn.find('.chat-delivery').remove();
            $('<div>', {class: 'chat-delivery', text: window.miuT('Đang gửi…')}).appendTo(record.turn);
            if (input.val().trim() === text) input.val('');
            resizeInput();
            updateSend();
            const typing = $('<div>', {class: 'chat-typing', 'aria-hidden': 'true'}).append('<span></span><span></span><span></span>').appendTo(messages);
            setStatus(window.miuT('Miu đang chuẩn bị câu trả lời…'));
            scrollToEnd();
            $.ajax({
                url: '/chat/send', method: 'POST', timeout: 45000,
                data: {message: text, request_id: record.requestId},
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
            }).done(function (response) {
                if (!response.user || !response.bot) {
                    showFailure(window.miuT('Miu chưa nhận được câu trả lời đầy đủ. Bạn thử lại nhé.'));
                    return;
                }
                record.turn.find('.chat-delivery').remove();
                nodes.set(response.user.id, record.turn);
                appendOne(response.bot);
                loaded = true;
                setStatus('');
                scrollToEnd();
            }).fail(function (xhr) {
                showFailure(xhr.status === 419 ? window.miuT('Phiên trò chuyện đã hết hạn. Bạn tải lại trang nhé.')
                    : (xhr.responseJSON && xhr.responseJSON.message) || window.miuT('Không gửi được tin nhắn. Bạn thử lại nhé.'));
            }).always(function () {
                typing.remove();
                sending = false;
                updateSend();
            });
            function showFailure(text) {
                record.turn.find('.chat-delivery').remove();
                const delivery = $('<div>', {class: 'chat-delivery chat-delivery--error'}).text(text + ' ').appendTo(record.turn);
                $('<button>', {type: 'button', class: 'chat-retry', text: window.miuT('Thử lại')}).on('click', function () { send(record.text, record); }).appendTo(delivery);
                lastFailed = record;
                if (!input.val().trim()) { input.val(record.text); resizeInput(); }
                setStatus(window.miuT('Tin nhắn chưa hoàn tất. Nội dung của bạn đã được giữ lại.'));
                scrollToEnd();
            }
        }
        $('#chat-toggle').on('click', function () {
            if (dialog.open) return;
            updateViewport();
            dialog.showModal();
            document.documentElement.classList.add('chat-modal-open');
            $(this).prop('hidden', true).attr('aria-expanded', 'true');
            resizeInput();
            if (!messages.children().length) welcome();
            showQuestions(true);
            messages[0].focus({preventScroll: true});
            if (!loaded && !loading && !sending) loadHistory();
        });
        $('#chat-close').on('click', closeChat);
        box.on('close', function () {
            document.documentElement.classList.remove('chat-modal-open');
            $('#chat-toggle').prop('hidden', false).attr('aria-expanded', 'false');
            document.getElementById('chat-toggle').focus({preventScroll: true});
            backdropPressed = false;
        });
        box.on('pointerdown', function (event) { backdropPressed = isBackdrop(event); });
        box.on('click', function (event) {
            if (backdropPressed && isBackdrop(event)) closeChat();
            backdropPressed = false;
        });
        box.on('keydown', function (event) {
            if (event.key !== 'Tab') return;
            const controls = Array.from(dialog.querySelectorAll('a[href], button:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'))
                .filter(control => control.getClientRects().length && !control.hidden);
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus({preventScroll: true});
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus({preventScroll: true});
            }
        });
        window.addEventListener('resize', updateViewport);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', updateViewport);
            window.visualViewport.addEventListener('scroll', updateViewport);
        }
        input.on('input', function () { resizeInput(); updateSend(); });
        input.on('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey && !event.originalEvent?.isComposing && event.originalEvent?.keyCode !== 229) {
                event.preventDefault();
                $('#chat-input').trigger('submit');
            }
        });
        $(root).on('click', '[data-chat-prompt]', function () {
            if (sending || loading) return;
            const text = ($(this).attr('data-chat-prompt') || '').trim();
            send(text, lastFailed && lastFailed.text === text ? lastFailed : null);
            messages[0].focus({preventScroll: true});
        });
        $(root).on('click', '[data-chat-topic]', function () {
            renderQuestions($(this).closest('.chat-question-panel'), $(this).attr('data-chat-topic'));
        });
        $('#chat-questions-toggle').on('click', function () {
            if (sending || loading) return;
            const existing = $('#chat-question-panel');
            if (existing.length && !existing.prop('hidden')) {
                existing.prop('hidden', true);
                $(this).attr('aria-expanded', 'false');
                return;
            }
            showQuestions(false);
        });
        $('#chat-input').on('submit', function (event) {
            event.preventDefault();
            const text = input.val().trim();
            send(text, lastFailed && lastFailed.text === text ? lastFailed : null);
        });
    });
})(jQuery);
