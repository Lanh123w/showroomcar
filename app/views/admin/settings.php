<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title"><div><span class="admin-kicker">THIẾT LẬP</span><h1>Cấu hình showroom</h1><p class="text-secondary mb-0">Quản lý thông tin liên hệ và các thiết lập đang dùng trên website.</p></div></div>
<form method="post" action="<?= e(url('admin/settings/save')) ?>" class="admin-panel" id="settings-form">
    <?= csrf_field() ?>
    <section class="qr-admin-setting mb-4" aria-labelledby="qr-mode-title">
        <div><span class="site-kicker">THANH TOÁN CHUYỂN KHOẢN</span><h2 id="qr-mode-title">Số tiền trên mã QR</h2><p class="mb-0">Chọn cách tạo mã QR cho các đơn hàng chuyển khoản mới.</p></div>
        <div class="qr-admin-setting-control"><label for="qr-fixed-amount-enabled">Chế độ số tiền</label><select class="form-select" id="qr-fixed-amount-enabled" name="qr_fixed_amount_enabled"><option value="1" <?= !empty($qrFixedAmountEnabled) ? 'selected' : '' ?>>Số tiền mặc định 2.000₫</option><option value="0" <?= empty($qrFixedAmountEnabled) ? 'selected' : '' ?>>Theo tổng tiền đơn hàng</option></select><small><?= !empty($qrFixedAmountEnabled) ? 'QR cho đơn mới sẽ luôn đặt 2.000₫.' : 'QR cho đơn mới sẽ lấy đúng tổng giá trị đơn hàng.' ?></small></div>
    </section>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th style="width:30%">Mã cấu hình</th><th>Giá trị</th><th></th></tr></thead><tbody id="settings-rows">
    <?php foreach($settings as $setting): ?><tr><td><input class="form-control" name="setting_key[]" value="<?= e($setting['setting_key']) ?>" pattern="[A-Za-z0-9_-]{2,100}" required></td><td><textarea class="form-control" name="setting_value[]" rows="2"><?= e($setting['setting_value']) ?></textarea></td><td><button type="button" class="btn btn-outline-danger btn-sm remove-setting">Xóa</button></td></tr><?php endforeach ?>
    </tbody></table></div>
    <div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-outline-primary" id="add-setting">Thêm cấu hình</button><button class="btn btn-primary">Lưu cấu hình</button></div>
</form>
<template id="setting-template"><tr><td><input class="form-control" name="setting_key[]" placeholder="ví dụ: showroom_phone" pattern="[A-Za-z0-9_-]{2,100}" required></td><td><textarea class="form-control" name="setting_value[]" rows="2"></textarea></td><td><button type="button" class="btn btn-outline-danger btn-sm remove-setting">Xóa</button></td></tr></template>
<script>document.getElementById('add-setting').addEventListener('click',()=>document.getElementById('settings-rows').append(document.getElementById('setting-template').content.cloneNode(true)));document.getElementById('settings-rows').addEventListener('click',e=>{if(e.target.closest('.remove-setting'))e.target.closest('tr').remove()})</script>
