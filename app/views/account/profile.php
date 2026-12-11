<section class="page-heading"><span class="site-kicker">TÀI KHOẢN</span><h1>Thông tin cá nhân</h1><p>Tên của bạn được đồng bộ vào đơn hàng và các yêu cầu tư vấn đã gửi.</p></section>
<section class="account-profile-card" data-reveal>
    <form method="post" action="<?= e(url('account/save')) ?>" class="account-profile-form">
        <?= csrf_field() ?>
        <label for="account-name" class="form-label">Tên hiển thị</label>
        <input id="account-name" class="form-control" name="name" value="<?= e($user['name']) ?>" minlength="2" maxlength="120" required autocomplete="name">
        <label class="form-label mt-3">Email</label><p class="account-profile-email"><?= e($user['email']) ?></p>
        <button class="btn btn-primary mt-3" type="submit">Lưu thay đổi</button>
    </form>
</section>
<section class="account-profile-card" data-reveal>
    <h2>Đổi mật khẩu</h2>
    <form method="post" action="<?= e(url('account/password')) ?>" class="account-profile-form">
        <?= csrf_field() ?>
        <label class="form-label" for="current-password">Mật khẩu hiện tại</label>
        <input class="form-control" id="current-password" name="current_password" type="password" autocomplete="current-password" required>
        <label class="form-label mt-3" for="new-password">Mật khẩu mới</label>
        <input class="form-control" id="new-password" name="new_password" type="password" minlength="12" autocomplete="new-password" required>
        <label class="form-label mt-3" for="new-password-confirm">Nhập lại mật khẩu mới</label>
        <input class="form-control" id="new-password-confirm" name="new_password_confirm" type="password" minlength="12" autocomplete="new-password" required>
        <button class="btn btn-primary mt-3" type="submit">Cập nhật mật khẩu</button>
    </form>
</section>
