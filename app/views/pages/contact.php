<div class="form-shell">
    <h1>
        Liên hệ showroom
    </h1>
    <p>
        Hotline 1800 8888 · TP. Hồ Chí Minh
    </p>
    <form method="post">
        <?= csrf_field() ?>
        <input class="form-control mb-3" name="name" placeholder="Họ tên" required>
        <input class="form-control mb-3" name="phone" placeholder="Số điện thoại" required>
        <textarea class="form-control mb-3" name="message" rows="4" placeholder="Bạn cần hỗ trợ nội dung gì?" required>
        </textarea>
        <button class="btn btn-primary">
            Gửi liên hệ
        </button>
    </form>
</div>
