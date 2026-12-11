<div class="form-shell">
    <h1>
        Tư vấn trả góp
    </h1>
    <p>
        Tiền trả hàng tháng được tính trên máy chủ theo giá xe và lãi suất năm bạn nhập.
    </p>
    <form method="post">
        <?= csrf_field() ?>
        <input class="form-control mb-3" name="name" placeholder="Họ tên" required>
        <input class="form-control mb-3" type="email" name="email" placeholder="Email" required>
        <input class="form-control mb-3" name="phone" placeholder="Số điện thoại" required>
        <select class="form-select mb-3" name="car_id" required>
            <option value="">
                Chọn xe
            </option>
            <?php foreach($cars as $c): ?>
            <option value="<?= (int)$c['id'] ?>">
                <?= e($c['name']) ?>
                —
                <?= money($c['price']) ?>
            </option>
            <?php endforeach ?>
        </select>
        <label class="form-label">
            Tiền trả trước (VNĐ)
        </label>
        <input class="form-control mb-3" type="number" min="0" name="down_payment" required>
        <label class="form-label">
            Kỳ hạn (tháng)
        </label>
        <input class="form-control mb-3" type="number" min="1" max="120" name="months" value="60" required>
        <label class="form-label">
            Lãi suất năm (%)
        </label>
        <input class="form-control mb-3" type="number" min="0" max="100" step="0.01" name="annual_rate" value="8" required>
        <button class="btn btn-primary">
            Tính và gửi yêu cầu
        </button>
    </form>
</div>
