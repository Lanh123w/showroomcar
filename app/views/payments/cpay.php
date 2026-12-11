<div class="form-shell">
    <span class="badge text-bg-primary">
        CPAY · MÔ PHỎNG
    </span>
    <h1 class="mt-2">
        Thanh toán đơn hàng
    </h1>
    <p>
        Mã đơn:
        <b>
            <?= e($order['order_code']) ?>
        </b>
    </p>
    <p>
        Mã giao dịch:
        <b>
            <?= e($order['transaction_code']) ?>
        </b>
    </p>
    <h2 class="price">
        <?= money($order['amount']) ?>
    </h2>
    <p>
        Chọn một kết quả demo. Không nhập thông tin thẻ.
    </p>
    <?php foreach(['success'=>'Thanh toán thành công','failed'=>'Thanh toán thất bại','cancel'=>'Hủy thanh toán'] as $value=>$label): ?>
    <form method="post" action="<?= e(url('cpay/result')) ?>" class="mb-2">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
        <input type="hidden" name="payment_id" value="<?= (int)$order['payment_id'] ?>">
        <input type="hidden" name="result" value="<?= e($value) ?>">
        <button class="btn <?= $value==='success'?'btn-success':'btn-outline-secondary' ?> w-100">
            <?= e($label) ?>
        </button>
    </form>
    <?php endforeach ?>
</div>
