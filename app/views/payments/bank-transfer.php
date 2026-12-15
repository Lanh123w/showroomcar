<section class="bank-transfer-card" data-reveal>
    <span class="site-kicker">THANH TOÁN ĐƠN HÀNG</span>
    <h1>Chuyển khoản bằng mã QR</h1>
    <p class="bank-transfer-intro">Quét mã QR bằng ứng dụng ngân hàng. Vui lòng kiểm tra số tiền và nội dung chuyển khoản trước khi xác nhận.</p>
    <div class="bank-transfer-layout">
        <div class="bank-transfer-qr">
            <?php if ($order['payment_attempt'] === 'SUCCESS'): ?>
                <div class="alert alert-success" role="status">Showroom đã nhận <?= money((int)$bank['fixed_amount']) ?> qua chuyển khoản.</div>
                <?php if ($order['payment_status'] === 'PARTIAL'): ?><p>Số tiền còn lại theo tổng đơn: <strong><?= money(max(0, (int)$order['total_amount'] - (int)$bank['fixed_amount'])) ?></strong>. Showroom sẽ xác nhận đơn sau khi kiểm tra phần thanh toán còn lại.</p><?php endif ?>
            <?php else: ?>
                <img src="<?= e($qrUrl) ?>" alt="Mã QR chuyển khoản showroom" width="360" height="360">
                <p>Số tiền cần chuyển: <strong><?= money((int)$bank['fixed_amount']) ?></strong></p>
                <?php if ((int)$bank['fixed_amount'] < (int)$order['total_amount']): ?><p class="detail-note">Showroom đang dùng số tiền QR cố định. Đây là khoản thanh toán một phần; phần còn lại là <strong><?= money((int)$order['total_amount'] - (int)$bank['fixed_amount']) ?></strong> và cần showroom xác nhận.</p><?php endif ?>
                <?php if ($hasUploadedQr): ?><p class="detail-note">Đây là ảnh QR do showroom cung cấp. Hãy đối chiếu số tiền và thông tin người nhận trước khi chuyển khoản.</p><?php endif ?>
            <?php endif ?>
        </div>
        <div class="bank-transfer-details">
            <h2>Thông tin đơn hàng</h2>
            <dl>
                <dt>Mã đơn</dt><dd><?= e($order['order_code']) ?></dd>
                <dt>Ngày đặt đơn</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd>
                <dt>Khách hàng</dt><dd><?= e($order['buyer_name']) ?></dd>
                <dt>Tổng giá trị đơn</dt><dd><?= money((int)$order['total_amount']) ?></dd>
                <dt>Số tiền cần chuyển</dt><dd><?= money((int)$bank['fixed_amount']) ?></dd>
                <?php if (!empty($bank['bank_name'])): ?><dt>Ngân hàng</dt><dd><?= e($bank['bank_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_name'])): ?><dt>Chủ tài khoản</dt><dd><?= e($bank['account_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_number'])): ?><dt>Số tài khoản</dt><dd><?= e($bank['account_number']) ?></dd><?php endif ?>
                <dt>Nội dung chuyển khoản</dt><dd class="bank-transfer-note"><?= e($transferNote) ?></dd>
            </dl>
            <p class="detail-note">Đơn hàng được xác nhận sau khi showroom kiểm tra giao dịch. Hãy giữ lại biên nhận chuyển khoản.</p>
            <?php if ($order['order_status'] === 'PENDING_PAYMENT' && $order['payment_attempt'] === 'PENDING'): ?>
            <form method="post" action="<?= e(url('bank-transfer/confirm')) ?>" class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-primary">Tôi đã chuyển khoản</button>
            </form>
            <?php elseif ($order['order_status'] === 'PENDING_CONFIRMATION' && $order['payment_status'] === 'PENDING'): ?>
            <p class="alert alert-info" role="status">Bạn đã báo chuyển khoản. Showroom đang kiểm tra giao dịch trước khi xác nhận đơn hàng.</p>
            <?php elseif ($order['payment_status'] === 'PARTIAL'): ?>
            <p class="alert alert-info" role="status">Khoản chuyển theo QR đã được nhận. Đơn hàng đang chờ showroom xác nhận phần thanh toán còn lại.</p>
            <?php endif ?>
            <a class="btn btn-outline-dark" href="<?= e(url('orders')) ?>">Xem đơn hàng và hóa đơn</a>
        </div>
    </div>
</section>
