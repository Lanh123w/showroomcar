<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            TỔNG QUAN
        </span>
        <h1>
            Quản trị showroom
        </h1>
        <p class="text-secondary mb-0">
            Theo dõi hoạt động và xử lý công việc gần đây.
        </p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/cars/edit')) ?>">
        + Thêm xe
    </a>
    <a class="btn btn-outline-primary" href="<?= e(url('admin/parts/edit')) ?>">
        + Thêm phụ tùng
    </a>
</div>
<?php if(!$geminiConfigured): ?><div class="alert alert-warning" role="status"><strong>Chatbot Gemini chưa được kết nối.</strong> Trên Vercel, thêm biến môi trường <code>GEMINI_API_KEY</code> (và tùy chọn <code>GEMINI_MODEL</code>), sau đó redeploy để bật AI tư vấn.</div><?php endif ?>
<?php if($pendingBankTransferCount > 0): ?>
<section class="alert alert-warning" role="status">
    <strong><?= number_format($pendingBankTransferCount) ?> yêu cầu xác nhận chuyển khoản đang chờ kiểm tra.</strong>
    <a class="alert-link ms-2" href="<?= e(url('admin/orders?status=PENDING_CONFIRMATION')) ?>">Mở danh sách đơn chờ xác nhận</a>
</section>
<?php endif ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2">
        <a class="admin-stat" href="<?= e(url('admin/cars')) ?>">
            <span>
                Xe đang bán
            </span>
            <strong>
                <?= number_format($stats['cars']) ?>
            </strong>
        </a>
    </div>
    <div class="col-6 col-xl-2">
        <a class="admin-stat" href="<?= e(url('admin/orders')) ?>">
            <span>
                Đơn cần xử lý
            </span>
            <strong>
                <?= number_format($stats['orders']) ?>
            </strong>
        </a>
    </div>
    <div class="col-6 col-xl-2">
        <a class="admin-stat" href="<?= e(url('admin/leads')) ?>">
            <span>
                Yêu cầu mới
            </span>
            <strong>
                <?= number_format($stats['requests']) ?>
            </strong>
        </a>
    </div>
    <div class="col-6 col-xl-2">
        <a class="admin-stat" href="<?= e(url('admin/feedback')) ?>">
            <span>
                Đánh giá chờ duyệt
            </span>
            <strong>
                <?= number_format($stats['reviews']) ?>
            </strong>
        </a>
    </div>
    <div class="col-6 col-xl-2">
        <a class="admin-stat" href="<?= e(url('admin/users')) ?>">
            <span>
                Khách hàng
            </span>
            <strong>
                <?= number_format($stats['users']) ?>
            </strong>
        </a>
    </div>
    <div class="col-6 col-xl-2">
        <div class="admin-stat">
            <span>
                Doanh thu đã thu
            </span>
            <strong class="fs-5">
                <?= money($stats['sales']) ?>
            </strong>
        </div>
    </div>
</div>
<section class="admin-panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">
            Đơn hàng gần đây
        </h2>
        <a href="<?= e(url('admin/orders')) ?>">
            Xem tất cả
        </a>
    </div>
    <?php if(!$latest): ?>
    <p class="text-secondary mb-0">
        Chưa có đơn hàng.
    </p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>
                        Mã đơn
                    </th>
                    <th>
                        Khách hàng
                    </th>
                    <th>
                        Ngày tạo
                    </th>
                    <th>
                        Tổng tiền
                    </th>
                    <th>
                        Trạng thái
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($latest as $o): ?>
                <tr>
                    <td class="fw-semibold">
                        <?= e($o['order_code']) ?>
                    </td>
                    <td>
                        <?= e($o['buyer_name']) ?>
                    </td>
                    <td>
                        <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?>
                    </td>
                    <td>
                        <?= money($o['total_amount']) ?>
                    </td>
                    <td>
                        <span class="admin-badge">
                            <?= e(order_status_label($o['order_status'])) ?>
                        </span>
                    </td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/order?id='.$o['id'])) ?>">
                            Chi tiết
                        </a>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
</section>
