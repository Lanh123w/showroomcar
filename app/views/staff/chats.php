<?php require_staff(); ?>
<section class="staff-chat-page" data-poll-url="<?= e(url('staff/chats/poll')) ?>" data-messages-url="<?= e(url('staff/chat/messages')) ?>" data-claim-url="<?= e(url('staff/chat/claim')) ?>" data-reply-url="<?= e(url('staff/chat/reply')) ?>" data-close-url="<?= e(url('staff/chat/close')) ?>" data-csrf="<?= e(csrf_token()) ?>">
    <header class="staff-chat-heading">
        <div><span class="site-kicker">CHĂM SÓC KHÁCH HÀNG</span><h1>Tư vấn trực tiếp</h1><p>Cuộc trò chuyện được giao cho nhân viên đang rảnh. Mỗi nhân viên nhận tối đa một khách tại một thời điểm.</p></div>
        <span id="staff-online-state" class="staff-online"><i></i> Đang trực</span>
    </header>
    <div class="staff-chat-layout">
        <aside class="staff-chat-list"><div class="staff-chat-list-title">Hàng đợi và đang tư vấn</div><div id="staff-chat-queue" class="staff-chat-queue"><p class="text-secondary">Đang tải cuộc trò chuyện…</p></div></aside>
        <section class="staff-chat-panel">
            <div id="staff-chat-empty" class="staff-chat-empty">Chọn cuộc trò chuyện để xem tin nhắn.</div>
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
    let selected = Number(new URLSearchParams(location.search).get('id') || 0);
    let rows = [];

    const postForm = (url, id, actionText) => {
        const form = document.createElement('form'); form.method = 'post'; form.action = url;
        const csrf = document.createElement('input'); csrf.type = 'hidden'; csrf.name = '_csrf'; csrf.value = root.dataset.csrf; form.append(csrf);
        const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'id'; hidden.value = id; form.append(hidden);
        const button = document.createElement('button'); button.className = 'btn btn-sm btn-outline-secondary'; button.textContent = actionText; form.append(button);
        return form;
    };
    const loadMessages = async (id) => {
        const response = await fetch(`${root.dataset.messagesUrl}?id=${encodeURIComponent(id)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Không tải được cuộc trò chuyện. Quyền truy cập có thể đã thay đổi.');
        const data = await response.json();
        selected = id; history.replaceState({}, '', `?id=${id}`); empty.hidden = true; detail.hidden = false;
        document.getElementById('staff-chat-customer').textContent = data.customer || 'Khách hàng';
        document.getElementById('staff-chat-state').textContent = data.conversation.status === 'waiting' ? 'Đang chờ nhân viên' : 'Đang tư vấn';
        messages.replaceChildren();
        for (const message of data.messages || []) {
            const bubble = document.createElement('div'); bubble.className = `staff-chat-message ${message.sender_type}`; bubble.textContent = message.content; messages.append(bubble);
            if (message.payload?.cars?.length || message.payload?.parts?.length) {
                const note = document.createElement('small'); note.textContent = `Sản phẩm đã gợi ý: ${[...(message.payload.cars || []), ...(message.payload.parts || [])].map(item => item.name).join(', ')}`; messages.append(note);
            }
        }
        messages.scrollTop = messages.scrollHeight;
        actions.replaceChildren();
        if (data.conversation.status === 'waiting') actions.append(postForm(root.dataset.claimUrl, id, 'Nhận tư vấn'));
        else actions.append(postForm(root.dataset.closeUrl, id, 'Kết thúc'));
        form.elements.id.value = id; form.hidden = data.conversation.status !== 'active'; error.hidden = true;
    };

    const poll = async () => {
        try {
            const response = await fetch(root.dataset.pollUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('poll failed');
            const data = await response.json(); rows = data.conversations || [];
            document.getElementById('staff-online-state').innerHTML = '<i></i> Đang trực';
            list.replaceChildren();
            if (!rows.length) { const p = document.createElement('p'); p.className = 'text-secondary'; p.textContent = 'Chưa có khách cần tư vấn.'; list.append(p); }
            for (const conversation of rows) {
                const button = document.createElement('button'); button.type = 'button'; button.className = `staff-chat-queue-item${Number(conversation.id) === selected ? ' is-selected' : ''}`;
                const name = document.createElement('strong'); name.textContent = conversation.customer || 'Khách';
                const status = document.createElement('span'); status.textContent = conversation.status === 'waiting' ? 'Đang chờ' : 'Đang tư vấn';
                button.append(name, status); button.addEventListener('click', () => loadMessages(Number(conversation.id)).catch(showError)); list.append(button);
            }
            if (selected && rows.some(conversation => Number(conversation.id) === selected)) await loadMessages(selected);
            else if (!selected && rows.some(conversation => conversation.status === 'active')) await loadMessages(Number(rows.find(conversation => conversation.status === 'active').id));
            else if (selected) { selected = 0; detail.hidden = true; empty.hidden = false; }
        } catch (exception) {
            document.getElementById('staff-online-state').textContent = 'Mất kết nối';
            list.replaceChildren(); const p = document.createElement('p'); p.className = 'alert alert-warning'; p.textContent = 'Không cập nhật được hàng đợi. Đang thử kết nối lại…'; list.append(p);
        }
    };
    const showError = (exception) => { error.textContent = exception.message || 'Đã xảy ra lỗi. Vui lòng thử lại.'; error.hidden = false; };
    form.addEventListener('submit', async (event) => {
        event.preventDefault(); if (!form.elements.message.value.trim()) return;
        const button = form.querySelector('button[type="submit"]'); button.disabled = true; error.hidden = true;
        try {
            const response = await fetch(root.dataset.replyUrl, { method: 'POST', body: new FormData(form) });
            if (!response.ok) throw new Error('Không gửi được tin nhắn. Hãy thử lại.');
            form.elements.message.value = ''; await loadMessages(selected);
        } catch (exception) { showError(exception); }
        finally { button.disabled = false; }
    });
    poll(); window.setInterval(poll, 3500);
})();
</script>
