<section class="site-form">
    <span class="site-kicker">Cùng bắt đầu hành trình</span>
    <h1>Tạo tài khoản</h1>
    <form method="post" action="<?= e(url('register')) ?>">
        <?= csrf_field() ?>
        <label for="register-name">Họ và tên</label>
        <input class="form-control" id="register-name" name="name" autocomplete="name" required>
        <label for="register-email">Email</label>
        <input class="form-control" id="register-email" type="email" name="email" autocomplete="email" required>
        <label for="register-password">Mật khẩu</label>
        <input class="form-control" id="register-password" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Tối thiểu 12 ký tự" required>
        <button class="btn btn-primary w-100 mt-2" type="submit">Tạo tài khoản</button>
    </form>
    <p>Đã có tài khoản? <a href="<?= e(url('login')) ?>">Đăng nhập</a></p>
</section>
