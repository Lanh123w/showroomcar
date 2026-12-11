<section class="site-form">
    <span class="site-kicker">BẢO MẬT TÀI KHOẢN</span>
    <h1>Khôi phục mật khẩu</h1>
    <p>Nhập email đã đăng ký. Nếu tài khoản đang hoạt động, hướng dẫn đặt lại sẽ được gửi đến hộp thư.</p>
    <form method="post" action="<?= e(url('forgot-password')) ?>">
        <?= csrf_field() ?>
        <label for="reset-email">Email</label>
        <input class="form-control" id="reset-email" type="email" name="email" autocomplete="email" required maxlength="190">
        <button class="btn btn-primary w-100 mt-3" type="submit">Gửi hướng dẫn</button>
    </form>
    <p><a href="<?= e(url('login')) ?>">Quay lại đăng nhập</a></p>
</section>
