<?php
$transferAmount = (int)$bank['fixed_amount'];
$paymentReceived = in_array($order['payment_status'], ['PARTIAL', 'PAID'], true) || $order['payment_attempt'] === 'SUCCESS';
?>
<section class="bank-transfer-card" data-reveal data-order-status-feed="<?= e(url('orders/status')) ?>" data-order-id="<?= (int)$order['id'] ?>" data-order-status-value="<?= e($order['order_status']) ?>" data-payment-status-value="<?= e($order['payment_status']) ?>" data-order-code="<?= e($order['order_code']) ?>" data-orders-url="<?= e(url('orders')) ?>" data-bank-transfer-amount="<?= $transferAmount ?>" data-bank-transfer-live>
    <span class="site-kicker">THANH TOÁN ĐƠN HÀNG</span>
    <h1>Chuyển khoản bằng mã QR</h1>
    <p class="bank-transfer-intro">Quét mã QR bằng ứng dụng ngân hàng. Vui lòng kiểm tra số tiền và nội dung chuyển khoản trước khi xác nhận.</p>
    <div class="bank-transfer-layout">
        <div class="bank-transfer-qr">
            <div data-bank-transfer-qr <?= $paymentReceived ? 'hidden' : '' ?>>
                <?php if (!$paymentReceived): ?><img src="<?= e($qrUrl) ?>" alt="Mã QR chuyển khoản showroom" width="360" height="360"><?php endif ?>
                <p>Số tiền cần chuyển: <strong data-bank-transfer-amount><?= money($transferAmount) ?></strong></p>
                <p class="detail-note">Số tiền trên QR là số tiền cần thanh toán cho đơn hàng.</p>
                <?php if ($hasUploadedQr): ?><p class="detail-note">Đây là ảnh QR do showroom cung cấp. Hãy đối chiếu số tiền và thông tin người nhận trước khi chuyển khoản.</p><?php endif ?>
            </div>
            <div class="alert <?= $order['payment_status'] === 'PAID' ? 'alert-success' : 'alert-info' ?> mb-0" data-bank-transfer-received <?= $paymentReceived ? '' : 'hidden' ?> role="status" aria-live="polite">
                <strong data-bank-transfer-received-title><?= $order['payment_status'] === 'PAID' ? 'Đã nhận đủ tiền chuyển khoản' : 'Đã nhận khoản chuyển theo QR' ?></strong>
                <p class="mb-0 mt-2" data-bank-transfer-received-message><?php if ($order['payment_status'] === 'PAID'): ?>Showroom đã nhận <?= money($transferAmount) ?>. Đơn hàng đã được xác nhận.<?php else: ?>Showroom đã nhận <?= money($transferAmount) ?> theo mã QR. Đơn hàng đang chờ showroom xử lý.<?php endif ?></p>
            </div>
        </div>
        <div class="bank-transfer-details">
            <h2>Thông tin đơn hàng</h2>
            <dl>
                <dt>Mã đơn</dt><dd><?= e($order['order_code']) ?></dd>
                <dt>Ngày đặt đơn</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd>
                <dt>Khách hàng</dt><dd><?= e($order['buyer_name']) ?></dd>
                <dt>Tổng giá trị đơn</dt><dd><?= money((int)$order['total_amount']) ?></dd>
                <dt>Số tiền cần chuyển</dt><dd data-bank-transfer-amount><?= money($transferAmount) ?></dd>
                <?php if (!empty($bank['bank_name'])): ?><dt>Ngân hàng</dt><dd><?= e($bank['bank_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_name'])): ?><dt>Chủ tài khoản</dt><dd><?= e($bank['account_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_number'])): ?><dt>Số tài khoản</dt><dd><?= e($bank['account_number']) ?></dd><?php endif ?>
                <dt>Nội dung chuyển khoản</dt><dd class="bank-transfer-note"><?= e($transferNote) ?></dd>
            </dl>
            <p class="detail-note">Trạng thái sẽ tự cập nhật khi SePay ghi nhận khoản tiền đúng với mã QR.</p>
            <?php if ($order['order_status'] === 'PENDING_PAYMENT' && $order['payment_attempt'] === 'PENDING'): ?>
            <form method="post" action="<?= e(url('bank-transfer/confirm')) ?>" class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-primary">Tôi đã chuyển khoản</button>
            </form>
            <?php endif ?>
            <p class="alert alert-info" data-bank-transfer-pending-status <?= $order['order_status'] === 'PENDING_CONFIRMATION' && $order['payment_status'] === 'PENDING' ? '' : 'hidden' ?> role="status">Bạn đã báo chuyển khoản. Showroom đang kiểm tra giao dịch trước khi xác nhận đơn hàng.</p>
            <a class="btn btn-outline-dark" href="<?= e(url('orders')) ?>">Xem đơn hàng và hóa đơn</a>
        </div>
    </div>
</section>
