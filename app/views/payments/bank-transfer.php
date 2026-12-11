<section class="bank-transfer-card" data-reveal>
    <span class="site-kicker">THANH TOÁN ĐƠN HÀNG</span>
    <h1>Chuyển khoản bằng mã QR</h1>
    <p class="bank-transfer-intro">Quét mã QR bằng ứng dụng ngân hàng. Nội dung chuyển khoản đã điền mã đơn và tên khách hàng.</p>
    <div class="bank-transfer-layout">
        <div class="bank-transfer-qr"><img src="<?= e($qrUrl) ?>" alt="Mã QR chuyển khoản đến <?= e($bank['account_name']) ?>" width="360" height="420"><p>Số tiền chuyển khoản trên mã QR: <strong><?= money((int)$bank['fixed_amount']) ?></strong>.</p></div>
        <div class="bank-transfer-details">
            <h2>Thông tin đơn hàng</h2>
            <dl><dt>Mã đơn</dt><dd><?= e($order['order_code']) ?></dd><dt>Ngày đặt đơn</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd><dt>Khách hàng</dt><dd><?= e($order['buyer_name']) ?></dd><dt>Tổng giá trị đơn</dt><dd><?= money((int)$order['total_amount']) ?></dd><dt>Số tiền QR</dt><dd><?= money((int)$bank['fixed_amount']) ?></dd><dt>Ngân hàng</dt><dd><?= e($bank['bank_name']) ?></dd><dt>Chủ tài khoản</dt><dd><?= e($bank['account_name']) ?></dd><dt>Số tài khoản</dt><dd><?= e($bank['account_number']) ?></dd><dt>Nội dung chuyển khoản</dt><dd class="bank-transfer-note"><?= e($transferNote) ?></dd></dl>
            <p class="detail-note">Đơn hàng được xác nhận sau khi showroom kiểm tra giao dịch. Hãy giữ lại biên nhận chuyển khoản.</p>
            <?php if ($order['order_status'] === 'PENDING_PAYMENT' && $order['payment_attempt'] === 'PENDING'): ?>
            <form method="post" action="<?= e(url('bank-transfer/confirm')) ?>" class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-primary">Tôi đã chuyển khoản</button>
            </form>
            <?php elseif ($order['order_status'] === 'PENDING_CONFIRMATION' && $order['payment_status'] === 'PENDING'): ?>
            <p class="alert alert-info" role="status">Bạn đã báo chuyển khoản. Showroom đang kiểm tra giao dịch trước khi xác nhận đơn hàng.</p>
            <?php endif ?>
            <a class="btn btn-outline-dark" href="<?= e(url('orders')) ?>">Xem đơn hàng và hóa đơn</a>
        </div>
    </div>
</section>
