<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            ĐƠN HÀNG
        </span>
        <h1>
            <?= e($order['order_code']) ?>
        </h1>
        <p class="text-secondary mb-0">
            Đặt lúc
            <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?>
        </p>
    </div>
    <a class="btn btn-outline-dark" href="<?= e(url('admin/orders')) ?>">
        ← Danh sách đơn
    </a>
</div>
<div class="row g-4">
    <div class="col-lg-8">
        <section class="admin-panel mb-4">
            <h2 class="h5">
                Sản phẩm trong đơn
            </h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>
                                Sản phẩm
                            </th>
                            <th>
                                Số lượng
                            </th>
                            <th>
                                Đơn giá
                            </th>
                            <th>
                                Thành tiền
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $item): ?>
                        <tr>
                            <td>
                                <?= e($item['car_name']) ?>
                            </td>
                            <td>
                                <?= (int)$item['quantity'] ?>
                            </td>
                            <td>
                                <?= money($item['unit_price']) ?>
                            </td>
                            <td>
                                <?= money($item['unit_price']*$item['quantity']) ?>
                            </td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">
                                Tổng cộng
                            </th>
                            <th>
                                <?= money($order['total_amount']) ?>
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        <section class="admin-panel">
            <h2 class="h5">
                Lịch sử trạng thái
            </h2>
            <?php if(!$history): ?>
            <p class="text-secondary">
                Chưa có lịch sử.
            </p>
            <?php else: ?>
            <div class="admin-timeline">
                <?php foreach($history as $h): ?>
                <div>
                    <strong>
                        <?= e(order_status_label($h['status'])) ?>
                    </strong>
                    <span>
                        <?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?>
                    </span>
                    <p>
                        <?= e($h['note']) ?>
                    </p>
                </div>
                <?php endforeach ?>
            </div>
            <?php endif ?>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="admin-panel mb-4">
            <h2 class="h5">
                Khách hàng
            </h2>
            <p class="mb-1">
                <strong>
                    <?= e($order['buyer_name']) ?>
                </strong>
            </p>
            <p class="mb-1">
                <?= e($order['buyer_phone']) ?>
            </p>
            <p>
                <?= e($order['email']) ?>
            </p>
            <hr>
            <p class="mb-1">
                Thanh toán:
                <strong>
                    <?= e(payment_status_label($order['payment_status'])) ?>
                </strong>
            </p>
            <p class="mb-1">
                Phương thức:
                <?= e(payment_method_label($order['payment_method'])) ?>
            </p>
            <p class="mb-0">
                Đơn hàng:
                <?= e(order_status_label($order['order_status'])) ?>
            </p>
        </section>
        <section class="admin-panel mb-4">
            <h2 class="h5">
                Cập nhật trạng thái
            </h2>
            <p class="small text-secondary">Khi chọn “Đã xác nhận” hoặc trạng thái xử lý tiếp theo, thao tác này cũng xác nhận đã nhận thanh toán và gửi biên nhận tới email khách hàng.</p>
            <form method="post" action="<?= e(url('admin/orders/status')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <select class="form-select mb-2" name="status">
                    <?php foreach($statuses as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s===$order['order_status']?'selected':'' ?>>
                        <?= e(order_status_label($s)) ?>
                    </option>
                    <?php endforeach ?>
                </select>
                <textarea class="form-control mb-2" name="note" rows="2" placeholder="Ghi chú lịch sử">
                </textarea>
                <?php if($order['payment_status']==='PAID'): ?>
                <small class="text-warning d-block mb-2">
                    Đơn đã thanh toán. Hãy kiểm tra trước khi hủy.
                </small>
                <?php endif ?>
                <button class="btn btn-primary w-100">
                    Lưu trạng thái
                </button>
            </form>
        </section>
        <section class="admin-panel">
            <h2 class="h5">
                Giao dịch thanh toán
            </h2>
            <?php if(!$payments): ?>
            <p class="text-secondary mb-0">
                Chưa có giao dịch.
            </p>
            <?php else: foreach($payments as $payment): ?>
            <div class="border-bottom py-2">
                <strong>
                    <?= e($payment['transaction_code']) ?>
                </strong>
                <div>
                    <?= e(payment_method_label($payment['provider'])) ?>
                    ·
                    <?= e(payment_status_label($payment['status'])) ?>
                </div>
                <small>
                    <?= money($payment['amount']) ?>
                    ·
                    <?= e(date('d/m/Y H:i', strtotime($payment['created_at']))) ?>
                </small>
            </div>
            <?php endforeach; endif ?>
        </section>
    </div>
</div>
