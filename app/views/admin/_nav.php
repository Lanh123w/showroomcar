
<nav class="admin-nav mb-4" aria-label="Quản trị">
    <a href="<?= e(url('admin')) ?>">
        Tổng quan
    </a>
    <a href="<?= e(url('admin/cars')) ?>">
        Xe
    </a>
    <a href="<?= e(url('admin/parts')) ?>">
        Phụ tùng
    </a>
    <a href="<?= e(url('admin/orders')) ?>">
        Đơn hàng
        <?php $pendingBankTransfers = (int) db()->query("SELECT COUNT(*) FROM orders o WHERE o.payment_method='BANK_TRANSFER' AND o.order_status='PENDING_CONFIRMATION' AND ((o.payment_status='PENDING' AND EXISTS (SELECT 1 FROM payments p WHERE p.order_id=o.id AND p.provider='BANK_TRANSFER' AND p.status='PENDING')) OR (o.payment_status='PARTIAL' AND EXISTS (SELECT 1 FROM payments p WHERE p.order_id=o.id AND p.provider='BANK_TRANSFER' AND p.status='SUCCESS')))")->fetchColumn(); ?>
        <span class="badge rounded-pill text-bg-danger" data-pending-bank-transfers aria-label="<?= $pendingBankTransfers ?> yêu cầu chuyển khoản cần kiểm tra" <?= $pendingBankTransfers > 0 ? '' : 'hidden' ?>><?= $pendingBankTransfers ?></span>
        <span class="badge rounded-pill text-bg-primary" data-order-notification-count aria-label="0 cập nhật đơn hàng mới" hidden>0</span>
    </a>
    <a href="<?= e(url('admin/leads')) ?>">
        Yêu cầu khách
    </a>
    <a href="<?= e(url('admin/banners')) ?>">
        Banner
    </a>
    <a href="<?= e(url('admin/content?type=news')) ?>">
        Nội dung
    </a>
    <a href="<?= e(url('admin/settings')) ?>">
        Cấu hình
    </a>
    <a href="<?= e(url('admin/users')) ?>">
        Khách hàng
    </a>
    <a href="<?= e(url('staff/chats')) ?>">
        Tư vấn trực tiếp
    </a>
    <a href="<?= e(url('admin/feedback')) ?>">
        Đánh giá
    </a>
    <a class="ms-auto" href="<?= e(url()) ?>" target="_blank" rel="noopener">
        Mở website ↗
    </a>
</nav>
