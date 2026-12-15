<div class="catalog-heading"><div><span class="site-kicker">Tài khoản của bạn</span><h1>Đơn hàng</h1></div><a class="text-link" href="<?= e(url('parts')) ?>">Tiếp tục xem phụ tùng <span aria-hidden="true">→</span></a></div>
<?php if (!$orders): ?>
    <div class="empty-state"><h2>Bạn chưa có đơn hàng</h2><p>Đơn phụ tùng bạn đặt sẽ được lưu và cập nhật trạng thái tại đây.</p><a class="btn btn-primary" href="<?= e(url('parts')) ?>">Mở danh mục phụ tùng</a></div>
<?php else: ?>
    <div class="orders-list">
        <?php foreach ($orders as $order): ?>
            <?php $status = (string)$order['order_status']; $statusClass = str_contains($status, 'PENDING') ? 'is-pending' : (str_contains($status, 'CANCEL') ? 'is-muted' : ''); $paymentStatusClass = $order['payment_status'] === 'PAID' ? '' : 'is-pending'; ?>
            <article class="orders-card" data-reveal><div><div class="order-code">Đơn <?= e($order['order_code']) ?></div><div class="order-date">Đặt lúc <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></div></div><div class="order-amount"><?= money($order['total_amount']) ?></div><div class="order-details"><span class="status-pill <?= e($statusClass) ?>"><?= e(order_status_label($status)) ?></span><span class="status-pill <?= e($paymentStatusClass) ?>">Thanh toán: <?= e(payment_status_label($order['payment_status'])) ?></span><span><?= e(payment_method_label($order['payment_method'])) ?></span><?php if ($order['payment_method'] === 'BANK_TRANSFER' && !in_array($order['payment_status'], ['PAID','PARTIAL'], true)): ?><a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('bank-transfer?order=' . $order['id'])) ?>">Mở mã QR</a><?php elseif ($order['payment_method'] === 'BANK_TRANSFER' && $order['payment_status'] === 'PARTIAL'): ?><a class="btn btn-sm btn-outline-primary ms-auto" href="<?= e(url('bank-transfer?order=' . $order['id'])) ?>">Xem thanh toán</a><?php elseif ($order['payment_method'] === 'CPAY' && $order['payment_status'] !== 'PAID'): ?><a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('cpay?order=' . $order['id'])) ?>">Tiếp tục thanh toán</a><?php endif ?></div></article>
        <?php endforeach ?>
    </div>
<?php endif ?>
