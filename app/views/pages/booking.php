<div class="form-shell">
    <h1>
        Đặt lịch dịch vụ
    </h1>
    <form method="post">
        <?= csrf_field() ?>
        <input class="form-control mb-3" name="name" placeholder="Họ tên" required>
        <input class="form-control mb-3" name="phone" placeholder="Số điện thoại" required>
        <select class="form-select mb-3" name="service_type">
            <option>
                Bảo dưỡng
            </option>
            <option>
                Sửa chữa
            </option>
            <option>
                Tư vấn
            </option>
        </select>
        <input class="form-control mb-3" type="date" name="booking_date" min="<?= date('Y-m-d') ?>" required>
        <textarea class="form-control mb-3" name="note" placeholder="Ghi chú">
        </textarea>
        <button class="btn btn-primary">
            Gửi yêu cầu
        </button>
    </form>
</div>
