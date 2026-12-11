<section class="site-form">
    <span class="site-kicker">BẢO MẬT TÀI KHOẢN</span>
    <h1>Đặt mật khẩu mới</h1>
    <?php if (!$valid): ?>
        <p>Liên kết đã hết hạn, đã được sử dụng hoặc không hợp lệ. Hãy yêu cầu liên kết mới.</p>
        <a class="btn btn-primary" href="<?= e(url('forgot-password')) ?>">Yêu cầu liên kết mới</a>
    <?php else: ?>
        <p>Liên kết chỉ sử dụng một lần và có hiệu lực 60 phút.</p>
        <form method="post" action="<?= e(url('reset-password')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label for="reset-password">Mật khẩu mới</label>
            <input class="form-control" id="reset-password" type="password" name="password" minlength="12" maxlength="1024" autocomplete="new-password" required>
            <label class="mt-3" for="reset-password-confirm">Nhập lại mật khẩu mới</label>
            <input class="form-control" id="reset-password-confirm" type="password" name="password_confirm" minlength="12" maxlength="1024" autocomplete="new-password" required>
            <button class="btn btn-primary w-100 mt-3" type="submit">Đổi mật khẩu</button>
        </form>
    <?php endif ?>
</section>
