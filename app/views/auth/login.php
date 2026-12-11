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
    <div class="auth-divider" aria-hidden="true"><span>hoặc</span></div>
    <a class="btn btn-outline-secondary w-100 google-login-button" href="<?= e(url('auth/google')) ?>" aria-label="Đăng nhập bằng Google">
        <svg class="google-login-icon" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.74 7.18l7.72 5.99c4.5-4.16 7.06-10.3 7.06-17.64z"/><path fill="#FBBC05" d="M10.54 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.97 23.97 0 0 0 0 21.56l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.81l-7.72-5.99c-2.14 1.44-4.88 2.3-8.19 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
        Tiếp tục với Google
    </a>
    <p>Chưa có tài khoản? <a href="<?= e(url('register')) ?>">Tạo tài khoản</a></p>
    <p><a href="<?= e(url('forgot-password')) ?>">Quên mật khẩu?</a></p>
</section>
