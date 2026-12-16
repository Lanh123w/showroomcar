<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            BÁN HÀNG
        </span>
        <h1>
            Quản lý đơn hàng
        </h1>
        <p class="text-secondary mb-0">
            Tra cứu khách hàng, thanh toán và cập nhật tiến độ đơn hàng.
        </p>
    </div>
</div>
<section class="admin-panel mb-4">
    <form class="row g-2">
        <div class="col-md-6">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên hoặc số điện thoại">
        </div>
        <div class="col-md-4">
            <select class="form-select" name="status">
                <option value="">
                    Mọi trạng thái
                </option>
                <?php foreach($statuses as $s): ?>
                <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>>
                    <?= e(order_status_label($s)) ?>
                </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">
                Tìm đơn
            </button>
        </div>
    </form>
</section>
<section class="admin-panel" data-order-status-feed="<?= e(url('admin/orders/feed' . ($q !== '' ? '?' . http_build_query(['q' => $q]) : ''))) ?>" data-order-status-filter="<?= e($status) ?>" data-order-search-query="<?= e($q) ?>">
    <div class="table-responsive">
        <table class="table align-middle">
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
                        Thanh toán
                    </th>
                    <th>
                        Trạng thái
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($orders as $o): ?>
                <tr data-order-id="<?= (int)$o['id'] ?>">
                    <td>
                        <a class="fw-semibold" href="<?= e(url('admin/order?id='.$o['id'])) ?>">
                            <?= e($o['order_code']) ?>
                        </a>
                    </td>
                    <td>
                        <?= e($o['buyer_name']) ?>
                        <div class="small text-secondary">
                            <?= e($o['buyer_phone']) ?>
                        </div>
                    </td>
                    <td>
                        <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?>
                    </td>
                    <td>
                        <?= money($o['total_amount']) ?>
                    </td>
                    <td>
                        <span class="admin-badge <?= $o['payment_status'] === 'PAID' ? 'is-good' : '' ?>" data-payment-status>
                            <?= e(payment_status_label($o['payment_status'])) ?>
                        </span>
                        <div class="small text-secondary">
                            <?= e(payment_method_label($o['payment_method'])) ?>
                        </div>
                    </td>
                    <td>
                        <span class="admin-badge <?= $o['order_status'] === 'CANCELLED' ? 'is-muted' : (in_array($o['order_status'], ['CONFIRMED','PROCESSING','COMPLETED'], true) ? 'is-good' : '') ?>" data-order-status>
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
    <?php if(!$orders): ?>
    <p class="text-secondary mb-0">
        Chưa có đơn hàng phù hợp.
    </p>
    <?php endif ?>
</section>
