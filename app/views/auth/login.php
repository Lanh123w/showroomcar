<section class="site-form">
    <span class="site-kicker">Chào mừng quay lại</span>
    <h1>Đăng nhập</h1>
    <form method="post" action="<?= e(url('login')) ?>">
        <?= csrf_field() ?>
        <label for="login-email">Email</label>
        <input class="form-control" id="login-email" type="email" name="email" autocomplete="email" required>
        <label for="login-password">Mật khẩu</label>
        <input class="form-control" id="login-password" type="password" name="password" autocomplete="current-password" required>
        <button class="btn btn-primary w-100 mt-2" type="submit">Đăng nhập</button>
    </form>
    <p>Chưa có tài khoản? <a href="<?= e(url('register')) ?>">Tạo tài khoản</a></p>
    <p><a href="<?= e(url('forgot-password')) ?>">Quên mật khẩu?</a></p>
</section>
