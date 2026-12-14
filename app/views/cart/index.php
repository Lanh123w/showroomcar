<header class="catalog-heading">
    <div><span class="site-kicker">Phụ tùng sẵn sàng cho xe của bạn</span><h1>Giỏ phụ tùng</h1></div>
    <a class="text-link" href="<?= e(url('parts')) ?>">Tiếp tục xem phụ tùng <span aria-hidden="true">→</span></a>
</header>

<?php if (!$items): ?>
    <div class="empty-state"><h2>Giỏ phụ tùng đang trống</h2><p>Chọn phụ tùng tương thích với xe để tiếp tục đặt hàng.</p><a class="btn btn-primary" href="<?= e(url('parts')) ?>">Mở danh mục phụ tùng</a></div>
<?php else: ?>
    <div class="cart-layout">
        <section class="cart-panel" aria-label="Phụ tùng trong giỏ hàng"><div class="table-responsive"><table class="table align-middle">
            <thead><tr><th scope="col">Phụ tùng</th><th scope="col">Đơn giá</th><th scope="col">Số lượng</th><th scope="col">Tạm tính</th><th scope="col"><span class="visually-hidden">Thao tác</span></th></tr></thead>
            <tbody><?php foreach ($items as $part): ?><tr>
                <td><div class="cart-part-cell"><img src="<?= e(media_url($part['image_url'])) ?>" alt="" loading="lazy"><div><a class="cart-product-name" href="<?= e(url('part?id=' . (int)$part['id'])) ?>"><?= e($part['name']) ?></a><small><?= e($part['vehicle_brand'] . ' ' . $part['vehicle_model']) ?></small></div></div></td>
                <td><?= money($part['price']) ?></td>
                <td><form class="cart-quantity-form" method="post" action="<?= e(url('cart/update')) ?>"><?= csrf_field() ?><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><label class="visually-hidden" for="quantity-<?= (int)$part['id'] ?>">Số lượng <?= e($part['name']) ?></label><input class="form-control cart-quantity" id="quantity-<?= (int)$part['id'] ?>" type="number" name="quantity" value="<?= (int)$part['qty'] ?>" min="1" max="<?= max(1, min(10, (int)$part['stock'])) ?>"><button class="btn btn-sm btn-outline-dark" type="submit">Cập nhật</button></form><small class="cart-quantity-status text-danger" role="alert" aria-live="polite"></small></td>
                <td class="fw-semibold cart-line-total" data-unit-price="<?= (int)$part['price'] ?>" aria-live="polite"><?= money($part['line']) ?></td>
                <td><form method="post" action="<?= e(url('cart/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><button class="btn btn-sm btn-outline-dark" type="submit" aria-label="Xóa <?= e($part['name']) ?>">Xóa</button></form></td>
            </tr><?php endforeach ?></tbody>
        </table></div></section>

        <aside class="summary-card cart-summary-wrap" aria-labelledby="summary-title">
            <h2 id="summary-title">Tóm tắt đơn hàng</h2>
            <div class="summary-line"><span>Số loại phụ tùng</span><strong><?= count($items) ?></strong></div>
            <div class="summary-line"><span>Giao hàng</span><strong>Showroom xác nhận</strong></div>
            <div class="summary-line summary-total"><span>Tổng tạm tính</span><strong data-cart-total aria-live="polite"><?= money($sum) ?></strong></div>
            <?php if (current_user()): ?>
                <form class="checkout-fields" method="post" action="<?= e(url('checkout')) ?>">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="buyer-name">Họ và tên</label><input class="form-control" id="buyer-name" name="buyer_name" value="<?= e(current_user()['name']) ?>" placeholder="Họ và tên" required>
                    <label class="visually-hidden" for="buyer-phone">Số điện thoại</label><input class="form-control" id="buyer-phone" name="buyer_phone" type="tel" inputmode="numeric" autocomplete="tel-national" pattern="0[0-9]{9}" minlength="10" maxlength="10" title="Nhập đúng 10 chữ số, bắt đầu bằng số 0" placeholder="Số điện thoại (10 chữ số)" required>
                    <label class="visually-hidden" for="payment-method">Phương thức thanh toán</label><select class="form-select" id="payment-method" name="payment_method"><option value="SHOWROOM">Tiền mặt tại showroom</option><option value="BANK_TRANSFER">Chuyển khoản ngân hàng qua QR</option><option value="SEPAY">Thanh toán trực tuyến qua SePay</option></select>
                    <button class="btn btn-primary w-100" type="submit">Đặt mua phụ tùng</button>
                </form>
            <?php else: ?>
                <p class="small text-secondary mt-3">Đăng nhập để lưu đơn hàng và tiếp tục đặt mua.</p><a class="btn btn-primary w-100" href="<?= e(url('login')) ?>">Đăng nhập để tiếp tục</a>
            <?php endif ?>
            <p class="detail-note mb-0">Giá và mã hàng trong danh mục mẫu cần được showroom xác nhận trước khi giao.</p>
        </aside>
    </div>
<?php endif ?>
