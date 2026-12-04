(() => {
    'use strict';
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const inbox = document.querySelector('[data-direct-inbox]');
    const fallback = inbox?.dataset.fallbackAvatar;
    const badges = count => document.querySelectorAll('[data-direct-message-count]').forEach(badge => {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.hidden = !count;
    });
    const request = async (url, options = {}) => {
        const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store', ...options,
            headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': token || '', ...options.headers}});
        let data;
        try { data = await response.json(); } catch (_) { data = {}; }
        if (!response.ok) {
            const error = new Error(response.status === 401 || response.status === 419
                ? 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.'
                : response.status === 403 ? 'Tài khoản hiện không được phép thao tác trong hội thoại này.'
                : response.status === 429 ? 'Bạn thao tác quá nhanh. Vui lòng chờ một lát.'
                : Object.values(data.errors || {}).flat()[0] || 'Chưa kết nối được hộp thư. Đang thử kết nối lại.');
            error.status = response.status;
            throw error;
        }
        return data;
    };
    const post = (url, data) => request(url, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data)});
    const avatar = src => {
        const img = document.createElement('img');
        img.className = 'dm-avatar'; img.alt = ''; img.dataset.dmAvatar = ''; img.src = src;
        return img;
    };
    const bindAvatars = root => root.querySelectorAll('[data-dm-avatar]').forEach(img => {
        if (img.dataset.fallbackBound) return;
        img.dataset.fallbackBound = '1';
        const recover = () => { if (img.src !== fallback && fallback) img.src = fallback; };
        img.addEventListener('error', recover, {once: true});
        if (img.complete && !img.naturalWidth) recover();
    });
    const unreadLink = document.querySelector('[data-direct-unread-url]');
    let unreadBusy = false, stopped = false;
    const refreshUnread = async () => {
        if (!unreadLink || document.hidden || unreadBusy || stopped) return;
        unreadBusy = true;
        try { badges((await request(unreadLink.dataset.directUnreadUrl)).unread); }
        catch (error) { if ([401, 403, 419].includes(error.status)) stopped = true; }
        finally { unreadBusy = false; }
    };
    if (unreadLink) setInterval(refreshUnread, 15000);
    if (!inbox) return;
    bindAvatars(inbox);
    const status = inbox.querySelector('[data-dm-status]');
    const report = error => {
        if (status) status.textContent = error.message;
        if ([401, 403, 419].includes(error.status)) stopped = true;
    };
    const list = inbox.querySelector('[data-dm-conversations]');
    const paging = inbox.querySelector('[data-dm-paging]');
    let listBusy = false;
    const refreshList = async () => {
        if (listBusy || document.hidden || stopped) return;
        listBusy = true;
        try {
            const data = await request(inbox.dataset.indexUrl);
            const rows = document.createDocumentFragment();
            data.conversations.forEach(row => {
                const a = document.createElement('a'); a.href = row.url; a.className = 'dm-contact';
                if (String(row.id) === inbox.dataset.activeId) {a.classList.add('is-active'); a.setAttribute('aria-current', 'page');}
                a.append(avatar(row.avatar));
                const copy = document.createElement('span'); copy.className = 'dm-contact-copy';
                ['strong', 'small', 'span'].forEach((tag, i) => {const el = document.createElement(tag); el.textContent = [row.name, row.type, row.preview][i]; copy.append(el);});
                a.append(copy);
                if (row.unread) {const count = document.createElement('span'); count.className = 'dm-count'; count.textContent = row.unread > 99 ? '99+' : row.unread; a.append(count);}
                rows.append(a);
            });
            if (!data.conversations.length) {const empty = document.createElement('p'); empty.className = 'dm-empty-list'; empty.textContent = 'Chưa có cuộc trò chuyện phù hợp.'; rows.append(empty);}
            list.replaceChildren(rows); bindAvatars(list);
            paging.replaceChildren();
            if (data.paging.previous) {const a = document.createElement('a'); a.href = data.paging.previous; a.textContent = '← Trước'; paging.append(a);}
            const page = document.createElement('span'); page.textContent = `${data.paging.current} / ${data.paging.last}`; paging.append(page);
            if (data.paging.next) {const a = document.createElement('a'); a.href = data.paging.next; a.textContent = 'Sau →'; paging.append(a);}
        } catch (error) { report(error); } finally { listBusy = false; }
    };
    const thread = inbox.querySelector('[data-dm-thread]');
    let refreshFeed = async () => {};
    if (thread) {
        const history = thread.querySelector('[data-dm-history]');
        const messages = thread.querySelector('[data-dm-messages]');
        const form = thread.querySelector('[data-dm-compose]');
        const textarea = form.querySelector('textarea');
        const older = thread.querySelector('[data-dm-older]');
        const seen = new Set(Array.from(messages.children, el => Number(el.dataset.messageId)));
        let cursor = Math.max(0, ...seen), first = seen.size ? Math.min(...seen) : 0;
        let feedPromise = null, readCursor = 0, readBusy = false;
        const renderMessage = message => {
            const article = document.createElement('article');
            article.className = `dm-message${message.mine ? ' is-mine' : ''}`; article.dataset.messageId = message.id;
            article.append(avatar(message.avatar));
            const bubble = document.createElement('div'); bubble.className = 'dm-bubble';
            const name = document.createElement('small'); name.textContent = `${message.name} · ${message.role}`;
            const body = document.createElement('p'); body.textContent = message.body;
            const time = document.createElement('time'); time.textContent = message.time;
            bubble.append(name, body, time); article.append(bubble);
            return article;
        };
        const markRead = async () => {
            if (!cursor || document.hidden || readBusy || cursor <= readCursor || stopped) return;
            readBusy = true; const sentCursor = cursor;
            try {badges((await post(thread.dataset.readUrl, {message_id: sentCursor})).unread); readCursor = sentCursor;}
            catch (error) {report(error);} finally {readBusy = false;}
        };
        refreshFeed = async () => {
            if (document.hidden || stopped) return;
            if (feedPromise) return feedPromise;
            feedPromise = (async () => {
                try {
                    let more, batches = 0;
                    do {
                        const url = new URL(thread.dataset.feedUrl, location.href); url.searchParams.set('after', cursor);
                        const data = await request(url);
                        const atBottom = history.scrollHeight - history.scrollTop - history.clientHeight < 100;
                        data.messages.forEach(message => {
                            if (!seen.has(message.id)) { messages.append(renderMessage(message)); seen.add(message.id); }
                            cursor = Math.max(cursor, message.id); first = first ? Math.min(first, message.id) : message.id;
                        });
                        bindAvatars(messages);
                        thread.querySelector('[data-dm-empty]').hidden = seen.size > 0;
                        form.hidden = !data.can_reply; thread.querySelector('[data-dm-unavailable]').hidden = data.can_reply;
                        if (atBottom) history.scrollTop = history.scrollHeight;
                        more = data.has_more && data.messages.length > 0;
                        batches++;
                    } while (more && batches < 10 && !document.hidden);
                    status.textContent = '';
                    await markRead();
                } catch (error) {report(error);}
            })();
            try {await feedPromise;} finally {feedPromise = null;}
        };
        older.addEventListener('click', async () => {
            if (!first || older.disabled || stopped) return;
            older.disabled = true;
            try {
                const url = new URL(thread.dataset.feedUrl, location.href); url.searchParams.set('before', first);
                const data = await request(url); const height = history.scrollHeight; const fragment = document.createDocumentFragment();
                data.messages.forEach(message => {if (!seen.has(message.id)) {fragment.append(renderMessage(message)); seen.add(message.id);} first = Math.min(first, message.id);});
                messages.prepend(fragment); bindAvatars(messages); history.scrollTop += history.scrollHeight - height;
                older.hidden = !data.has_more;
            } catch (error) {report(error);} finally {older.disabled = false;}
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (!textarea.value.trim() || form.dataset.sending || stopped) return;
            form.dataset.sending = '1'; const button = form.querySelector('button[type="submit"]'); button.disabled = true;
            const body = textarea.value; textarea.readOnly = true;
            try {
                const data = await post(form.action, {body, client_message_id: form.elements.client_message_id.value});
                textarea.value = ''; form.elements.client_message_id.value = data.next_client_id;
                // Read from the existing cursor so an incoming reply during sending is never skipped.
                if (feedPromise) await feedPromise;
                await refreshFeed(); history.scrollTop = history.scrollHeight; await refreshList();
            } catch (error) {report(error);} finally {delete form.dataset.sending; button.disabled = false; textarea.readOnly = false; textarea.focus({preventScroll: true});}
        });
        textarea.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            if (!event.repeat) form.requestSubmit();
        });
        history.scrollTop = history.scrollHeight;
        refreshFeed();
    }
    setInterval(() => {refreshFeed(); refreshList();}, 5000);
    document.addEventListener('visibilitychange', () => {if (!document.hidden) {refreshUnread(); refreshFeed(); refreshList();}});
})();
