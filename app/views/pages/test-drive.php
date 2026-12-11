<div class="form-shell">
    <h1>
        Đăng ký lái thử
    </h1>
    <form method="post">
        <?= csrf_field() ?>
        <input class="form-control mb-3" name="name" value="<?= e(current_user()['name']??'') ?>" placeholder="Họ tên" required>
        <input class="form-control mb-3" name="phone" placeholder="Số điện thoại" required>
        <select class="form-select mb-3" name="car_id" required>
            <option value="">
                Chọn xe
            </option>
            <?php foreach($cars as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)($_GET['car']??0)===(int)$c['id']?'selected':'' ?>>
                <?= e($c['name']) ?>
                —
                <?= money($c['price']) ?>
            </option>
            <?php endforeach ?>
        </select>
        <textarea class="form-control mb-3" name="note" placeholder="Ghi chú / thời gian mong muốn">
        </textarea>
        <button class="btn btn-primary">
            Gửi đăng ký
        </button>
    </form>
</div>
