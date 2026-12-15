<section class="bank-transfer-card receive-qr-card" data-reveal>
    <span class="site-kicker">THANH TOÁN CHUYỂN KHOẢN</span>
    <h1>QR nhận tiền riêng</h1>
    <p class="bank-transfer-intro">Chọn mức tiền muốn chuyển, quét QR bằng ứng dụng ngân hàng và kiểm tra thông tin người nhận trước khi xác nhận.</p>
    <div class="bank-transfer-layout">
        <div class="bank-transfer-qr">
            <?php if ($configured): ?>
                <img src="<?= e($qrUrl) ?>" alt="Mã QR nhận <?= e(money($amount)) ?>" width="360" height="360">
                <p>Số tiền chuyển: <strong><?= money($amount) ?></strong></p>
            <?php else: ?>
                <p class="alert alert-warning mb-0">Chưa cấu hình đủ thông tin ngân hàng để tạo QR. Vui lòng liên hệ showroom.</p>
            <?php endif ?>
        </div>
        <div class="bank-transfer-details">
            <h2>Chọn số tiền</h2>
            <form method="get" action="<?= e(url('payment/receive')) ?>" class="receive-qr-form">
                <label for="receive-qr-amount">Số tiền trên mã QR</label>
                <select class="form-select" name="amount" id="receive-qr-amount">
                    <?php foreach ($amountOptions as $option): ?><option value="<?= $option ?>" <?= (int)$amount===$option?'selected':'' ?>><?= e(money($option)) ?></option><?php endforeach ?>
                </select>
                <button class="btn btn-primary" type="submit">Cập nhật mã QR</button>
            </form>
            <dl>
                <?php if (!empty($bank['bank_name'])): ?><dt>Ngân hàng</dt><dd><?= e($bank['bank_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_name'])): ?><dt>Chủ tài khoản</dt><dd><?= e($bank['account_name']) ?></dd><?php endif ?>
                <?php if (!empty($bank['account_number'])): ?><dt>Số tài khoản</dt><dd><?= e($bank['account_number']) ?></dd><?php endif ?>
            </dl>
            <p class="detail-note">QR này nhận tiền riêng, không gắn với mã đơn hàng và không tự đổi trạng thái đơn. Với đơn mua hàng, hãy thanh toán bằng QR trong trang đơn hàng.</p>
        </div>
    </div>
</section>
