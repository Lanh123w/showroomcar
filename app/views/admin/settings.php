<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title"><div><span class="admin-kicker">THIẾT LẬP</span><h1>Cấu hình showroom</h1><p class="text-secondary mb-0">Quản lý thông tin liên hệ và các thiết lập đang dùng trên website.</p></div></div>
<form method="post" action="<?= e(url('admin/settings/save')) ?>" class="admin-panel" id="settings-form">
    <?= csrf_field() ?>
    <section class="qr-admin-setting mb-4" aria-labelledby="qr-mode-title">
        <div><span class="site-kicker">THANH TOÁN CHUYỂN KHOẢN</span><h2 id="qr-mode-title">Số tiền trên mã QR</h2><p class="mb-0">Áp dụng cho QR chuyển khoản ngân hàng. Cổng thanh toán trực tuyến SePay không bị thay đổi.</p></div>
        <div class="qr-admin-setting-control">
            <label class="form-check d-flex align-items-center gap-2 mb-2" for="qr-fixed-amount-enabled">
                <input class="form-check-input mt-0" type="checkbox" id="qr-fixed-amount-enabled" name="qr_fixed_amount_enabled" value="1" <?= !empty($qrFixedAmountEnabled)?'checked':'' ?>>
                <span>Dùng số tiền cố định do admin chọn cho QR đơn hàng</span>
            </label>
            <small>Khi tắt, QR lấy đúng tổng đơn. Khi bật, QR dùng mức bên dưới, nhưng không cao hơn tổng đơn; khoản thấp hơn tổng đơn được ghi nhận là thanh toán một phần và chờ showroom xác nhận.</small>
            <label for="receive-qr-default-amount" class="mt-2">Số tiền cố định</label>
            <select class="form-select" id="receive-qr-default-amount" name="receive_qr_default_amount">
                <?php foreach ([50000=>'50.000 ₫',100000=>'100.000 ₫',200000=>'200.000 ₫'] as $amount=>$label): ?><option value="<?= $amount ?>" <?= (int)$receiveQrDefaultAmount===$amount?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?>
            </select>
            <small>Mức này cũng là số tiền mặc định trên trang QR nhận tiền riêng.</small>
            <a class="btn btn-outline-primary" href="<?= e(url('payment/receive')) ?>">Mở trang QR nhận tiền riêng</a>
        </div>
    </section>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th style="width:30%">Mã cấu hình</th><th>Giá trị</th><th></th></tr></thead><tbody id="settings-rows">
    <?php foreach($settings as $setting): ?><tr><td><input class="form-control" name="setting_key[]" value="<?= e($setting['setting_key']) ?>" pattern="[A-Za-z0-9_-]{2,100}" required></td><td><textarea class="form-control" name="setting_value[]" rows="2"><?= e($setting['setting_value']) ?></textarea></td><td><button type="button" class="btn btn-outline-danger btn-sm remove-setting">Xóa</button></td></tr><?php endforeach ?>
    </tbody></table></div>
    <div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-outline-primary" id="add-setting">Thêm cấu hình</button><button class="btn btn-primary">Lưu cấu hình</button></div>
</form>
<template id="setting-template"><tr><td><input class="form-control" name="setting_key[]" placeholder="ví dụ: showroom_phone" pattern="[A-Za-z0-9_-]{2,100}" required></td><td><textarea class="form-control" name="setting_value[]" rows="2"></textarea></td><td><button type="button" class="btn btn-outline-danger btn-sm remove-setting">Xóa</button></td></tr></template>
<section class="admin-panel qr-upload-panel mt-4" aria-labelledby="qr-upload-title">
    <div><span class="site-kicker">THANH TOÁN CHUYỂN KHOẢN</span><h2 id="qr-upload-title">Ảnh QR nhận tiền</h2><p>Chọn ảnh QR ngân hàng để khách quét trực tiếp. Ảnh được lưu trong cơ sở dữ liệu nên vẫn còn sau khi deploy lại Vercel.</p></div>
    <?php if (empty($qrImageSchemaReady)): ?><p class="alert alert-warning">Cần chạy file <code>database/migrations/2026-12-14-payment-qr-image.sql</code> trên TiDB trước khi tải ảnh QR.</p><?php endif ?>
    <?php if (!empty($qrImageAvailable)): ?><div class="qr-upload-current"><img src="<?= e(url('payment/qr-image')) ?>?v=<?= e((string)($qrImageUpdatedAt ?? '')) ?>" alt="QR nhận tiền hiện tại" width="220" height="220"><span>QR hiện tại<?php if (!empty($qrImageUpdatedAt)): ?> · cập nhật <?= e(date('d/m/Y H:i', strtotime($qrImageUpdatedAt))) ?><?php endif ?></span></div><?php else: ?><p class="text-secondary">Chưa có ảnh QR. Website sẽ dùng QR tự tạo nếu đã cấu hình tài khoản ngân hàng.</p><?php endif ?>
    <form method="post" action="<?= e(url('admin/settings/qr-image')) ?>" enctype="multipart/form-data" class="qr-upload-form">
        <?= csrf_field() ?>
        <label for="qr-image">Chọn ảnh QR (PNG, JPG hoặc WEBP, tối đa 2 MB)</label>
        <input class="form-control" type="file" name="qr_image" id="qr-image" accept="image/png,image/jpeg,image/webp" required>
        <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">Lưu ảnh QR</button><?php if (!empty($qrImageAvailable)): ?><button class="btn btn-outline-danger" type="submit" name="remove_qr_image" value="1" formnovalidate onclick="return confirm('Xóa ảnh QR hiện tại?')">Xóa ảnh QR</button><?php endif ?></div>
    </form>
</section>
<script>document.getElementById('add-setting').addEventListener('click',()=>document.getElementById('settings-rows').append(document.getElementById('setting-template').content.cloneNode(true)));document.getElementById('settings-rows').addEventListener('click',e=>{if(e.target.closest('.remove-setting'))e.target.closest('tr').remove()})</script>
