<?php
$user = require_staff();
$chatFilter = $user['role'] === 'admin' ? (string)($_GET['status'] ?? (!empty($_GET['id']) ? 'all' : 'open')) : 'open';
if (!in_array($chatFilter, ['open', 'closed', 'all'], true)) $chatFilter = 'open';
?>
<section class="staff-chat-page" data-poll-url="<?= e(url('staff/chats/poll')) ?>" data-messages-url="<?= e(url('staff/chat/messages')) ?>" data-claim-url="<?= e(url('staff/chat/claim')) ?>" data-reply-url="<?= e(url('staff/chat/reply')) ?>" data-close-url="<?= e(url('staff/chat/close')) ?>" data-reopen-url="<?= e(url('staff/chat/reopen')) ?>" data-csrf="<?= e(csrf_token()) ?>" data-role="<?= e($user['role']) ?>" data-filter="<?= e($chatFilter) ?>">
    <header class="staff-chat-heading">
        <div><span class="site-kicker">CHĂM SÓC KHÁCH HÀNG</span><h1>Tư vấn trực tiếp</h1><p>Hội thoại được lưu lại khi khách chuyển trang. Nhân viên nhận khách trong hàng chờ và tiếp tục đúng cuộc trò chuyện.</p></div>
        <span id="staff-online-state" class="staff-online"><i></i> Đang trực</span>
    </header>
    <?php if ($user['role'] === 'admin'): ?>
        <nav class="staff-chat-filters" aria-label="Lọc hội thoại">
            <a href="<?= e(url('staff/chats?status=open')) ?>" data-filter-link="open" class="<?= $chatFilter === 'open' ? 'is-active' : '' ?>" aria-current="<?= $chatFilter === 'open' ? 'page' : 'false' ?>">Đang mở</a>
            <a href="<?= e(url('staff/chats?status=closed')) ?>" data-filter-link="closed" class="<?= $chatFilter === 'closed' ? 'is-active' : '' ?>" aria-current="<?= $chatFilter === 'closed' ? 'page' : 'false' ?>">Đã đóng</a>
            <a href="<?= e(url('staff/chats?status=all')) ?>" data-filter-link="all" class="<?= $chatFilter === 'all' ? 'is-active' : '' ?>" aria-current="<?= $chatFilter === 'all' ? 'page' : 'false' ?>">Tất cả</a>
        </nav>
    <?php endif; ?>
    <div class="staff-chat-layout">
        <aside class="staff-chat-list"><div class="staff-chat-list-title" id="staff-chat-list-title">Hàng chờ và hội thoại đang mở</div><div id="staff-chat-queue" class="staff-chat-queue"><p class="text-secondary">Đang tải hội thoại…</p></div></aside>
        <section class="staff-chat-panel">
            <div id="staff-chat-empty" class="staff-chat-empty">Chọn một hội thoại để xem tin nhắn.</div>
            <div id="staff-chat-detail" hidden>
                <header class="staff-chat-detail-head"><div><strong id="staff-chat-customer"></strong><span id="staff-chat-state"></span></div><div id="staff-chat-actions"></div></header>
                <div id="staff-chat-messages" class="staff-chat-messages" aria-live="polite"></div>
                <p id="staff-chat-error" class="text-danger" role="status" hidden></p>
                <form id="staff-chat-reply-form" method="post" action="<?= e(url('staff/chat/reply')) ?>" class="staff-chat-reply" hidden><?= csrf_field() ?><input type="hidden" name="id"><textarea class="form-control" name="message" rows="2" maxlength="2000" placeholder="Nhập phản hồi cho khách hàng…" required></textarea><button class="btn btn-primary" type="submit">Gửi</button></form>
            </div>
        </section>
    </div>
</section>
<script>
(() => {
    const root = document.querySelector('.staff-chat-page');
    if (!root) return;
    const list = document.getElementById('staff-chat-queue');
    const detail = document.getElementById('staff-chat-detail');
    const empty = document.getElementById('staff-chat-empty');
    const messages = document.getElementById('staff-chat-messages');
    const actions = document.getElementById('staff-chat-actions');
    const form = document.getElementById('staff-chat-reply-form');
    const error = document.getElementById('staff-chat-error');
    const admin = root.dataset.role === 'admin';
    let filter = root.dataset.filter || 'open';
    let selected = Number(new URLSearchParams(location.search).get('id') || 0);
    let renderedSignature = '';
    let pollRunning = false;

    const setUrl = (id = selected) => {
        const url = new URL(location.href);
        if (id) url.searchParams.set('id', id); else url.searchParams.delete('id');
        if (admin) url.searchParams.set('status', filter);
        history.replaceState({}, '', url);
    };
    const postForm = (url, id, label) => {
        const actionForm = document.createElement('form');
        actionForm.method = 'post'; actionForm.action = url;
        const csrf = document.createElement('input'); csrf.type = 'hidden'; csrf.name = '_csrf'; csrf.value = root.dataset.csrf; actionForm.append(csrf);
        const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'id'; hidden.value = id; actionForm.append(hidden);
        const button = document.createElement('button'); button.className = 'btn btn-sm btn-outline-secondary'; button.textContent = label; actionForm.append(button);
        return actionForm;
    };
    const showError = (exception) => { error.textContent = exception.message || 'Đã xảy ra lỗi. Vui lòng thử lại.'; error.hidden = false; };

    const loadMessages = async (id, force = false) => {
        const response = await fetch(`${root.dataset.messagesUrl}?id=${encodeURIComponent(id)}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!response.ok) throw new Error('Không tải được hội thoại. Quyền truy cập có thể đã thay đổi.');
        const data = await response.json();
        selected = id; setUrl(id); empty.hidden = true; detail.hidden = false;
        document.getElementById('staff-chat-customer').textContent = data.customer || 'Khách hàng';
        const stateLabel = { waiting: 'Đang chờ nhân viên', active: 'Đang tư vấn', closed: 'Đã đóng' };
        document.getElementById('staff-chat-state').textContent = `#${id} · ${stateLabel[data.conversation.status] || data.conversation.status}`;
        const rows = data.messages || [];
        const signature = `${rows.length}:${rows.length ? rows[rows.length - 1].id : 0}`;
        if (force || signature !== renderedSignature) {
            const wasAtBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 60;
            messages.replaceChildren();
            for (const message of rows) {
                const bubble = document.createElement('div');
                bubble.className = `staff-chat-message ${message.sender_type}`;
                bubble.textContent = message.content;
                messages.append(bubble);
                if (message.payload?.cars?.length || message.payload?.parts?.length) {
                    const note = document.createElement('small');
                    note.textContent = `Sản phẩm đã gợi ý: ${[...(message.payload.cars || []), ...(message.payload.parts || [])].map(item => item.name).join(', ')}`;
                    messages.append(note);
                }
            }
            if (wasAtBottom || force) messages.scrollTop = messages.scrollHeight;
            renderedSignature = signature;
        }
        actions.replaceChildren();
        if (data.conversation.status === 'waiting') actions.append(postForm(root.dataset.claimUrl, id, 'Nhận tư vấn'));
        else if (data.conversation.status === 'active') actions.append(postForm(root.dataset.closeUrl, id, 'Kết thúc'));
        else if (admin && data.conversation.status === 'closed') actions.append(postForm(root.dataset.reopenUrl, id, 'Mở lại hội thoại'));
        form.elements.id.value = id;
        form.hidden = data.conversation.status !== 'active';
        error.hidden = true;
    };

    const poll = async () => {
        if (pollRunning) return;
        pollRunning = true;
        try {
            const url = new URL(root.dataset.pollUrl, location.href);
            if (admin) url.searchParams.set('status', filter);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('poll failed');
            const data = await response.json();
            const rows = data.conversations || [];
            const labels = { open: 'Hàng chờ và hội thoại đang mở', closed: 'Lịch sử hội thoại đã đóng', all: 'Tất cả hội thoại' };
            document.getElementById('staff-chat-list-title').textContent = labels[filter] || labels.open;
            const online = document.getElementById('staff-online-state');
            online.replaceChildren(); const dot = document.createElement('i'); online.append(dot, document.createTextNode(' Đang trực'));
            list.replaceChildren();
            if (!rows.length) {
                const p = document.createElement('p'); p.className = 'text-secondary';
                p.textContent = filter === 'closed' ? 'Chưa có hội thoại đã đóng.' : 'Chưa có khách cần tư vấn.';
                list.append(p);
            }
            for (const conversation of rows) {
                const button = document.createElement('button'); button.type = 'button';
                button.className = `staff-chat-queue-item${Number(conversation.id) === selected ? ' is-selected' : ''}`;
                const name = document.createElement('strong'); name.textContent = conversation.customer || 'Khách';
                const status = document.createElement('span');
                status.textContent = conversation.status === 'waiting' ? 'Đang chờ' : conversation.status === 'closed' ? 'Đã đóng' : `Đang tư vấn${conversation.assigned_staff_name ? ` · ${conversation.assigned_staff_name}` : ''}`;
                const preview = document.createElement('small'); preview.textContent = conversation.last_message || 'Chưa có tin nhắn';
                button.append(name, status, preview);
                button.addEventListener('click', () => loadMessages(Number(conversation.id), true).catch(showError));
                list.append(button);
            }
            if (selected && rows.some(row => Number(row.id) === selected)) await loadMessages(selected);
            else if (!selected && !admin && rows.some(row => row.status === 'active')) await loadMessages(Number(rows.find(row => row.status === 'active').id), true);
            else if (selected && !rows.some(row => Number(row.id) === selected) && !admin) { selected = 0; renderedSignature = ''; detail.hidden = true; empty.hidden = false; setUrl(0); }
        } catch (exception) {
            const online = document.getElementById('staff-online-state'); online.textContent = 'Mất kết nối';
            list.replaceChildren(); const p = document.createElement('p'); p.className = 'alert alert-warning'; p.textContent = 'Không cập nhật được hàng chờ. Đang thử kết nối lại…'; list.append(p);
        } finally { pollRunning = false; }
    };

    document.querySelectorAll('[data-filter-link]').forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault(); filter = link.dataset.filterLink; selected = 0; renderedSignature = ''; detail.hidden = true; empty.hidden = false;
        document.querySelectorAll('[data-filter-link]').forEach((item) => { item.classList.toggle('is-active', item === link); item.setAttribute('aria-current', item === link ? 'page' : 'false'); });
        setUrl(0); poll();
    }));
    form.addEventListener('submit', async (event) => {
        event.preventDefault(); if (!form.elements.message.value.trim()) return;
        const button = form.querySelector('button[type="submit"]'); button.disabled = true; error.hidden = true;
        try {
            const response = await fetch(root.dataset.replyUrl, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Không gửi được tin nhắn. Hãy thử lại.');
            form.elements.message.value = ''; renderedSignature = ''; await loadMessages(selected, true);
        } catch (exception) { showError(exception); }
        finally { button.disabled = false; }
    });
    poll(); window.setInterval(poll, 4000);
})();
</script>
