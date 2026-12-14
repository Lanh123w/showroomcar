<nav class="parts-breadcrumb" aria-label="Điều hướng"><a href="<?= e(url('parts')) ?>">Phụ tùng</a><span>/</span><span><?= e($part['category']) ?></span></nav>
<section class="part-detail">
    <div class="part-detail-image"><img src="<?= e(media_url($part['image_url'])) ?>" alt="<?= e($part['name'] . ' phù hợp ' . $part['vehicle_brand'] . ' ' . $part['vehicle_model']) ?>"></div>
    <div class="part-detail-info">
        <span class="site-kicker"><?= e($part['category']) ?></span>
        <h1><?= e($part['name']) ?></h1>
        <p class="part-detail-fitment"><span class="fitment-dot"></span> Phù hợp dòng xe <strong><?= e($part['vehicle_brand'] . ' ' . $part['vehicle_model']) ?></strong> · đời <?= (int)$part['year_from'] ?>–<?= (int)$part['year_to'] ?></p>
        <div class="part-detail-price"><?= money($part['price']) ?></div>
        <p class="part-sku-large">Mã sản phẩm: <strong><?= e($part['sku']) ?></strong></p>
        <p class="part-description"><?= e($part['description']) ?></p>
        <div class="part-stock-panel"><span class="part-stock <?= (int)$part['stock'] > 0 ? 'in-stock' : 'out-stock' ?>"><?= (int)$part['stock'] > 0 ? 'Đang có hàng' : 'Tạm hết hàng' ?></span><span><?= (int)$part['stock'] > 0 ? 'Còn ' . (int)$part['stock'] . ' sản phẩm' : 'Vui lòng liên hệ showroom để được hỗ trợ' ?></span></div>
        <form class="part-detail-add" method="post" action="<?= e(url('cart/add')) ?>" data-cart-add>
            <?= csrf_field() ?><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><input type="hidden" name="return_to" value="part?id=<?= (int)$part['id'] ?>">
            <label for="part-quantity">Số lượng</label><input class="form-control" id="part-quantity" type="number" name="quantity" min="1" max="<?= max(1, min(10, (int)$part['stock'])) ?>" value="1" <?= (int)$part['stock'] < 1 ? 'disabled' : '' ?>>
            <button class="btn btn-primary btn-lg" type="submit" <?= (int)$part['stock'] < 1 ? 'disabled' : '' ?>>Thêm vào giỏ hàng</button>
            <span class="cart-add-status visually-hidden" aria-live="polite"></span>
        </form>
        <a class="part-contact-link" href="<?= e(url('contact')) ?>">Cần kiểm tra theo số VIN? Liên hệ tư vấn →</a>
        <div class="part-detail-callout"><strong>Lưu ý lắp đặt</strong><p>Thông số, mã hàng và độ tương thích có thể khác theo phiên bản và năm sản xuất. Vui lòng xác nhận với showroom trước khi thanh toán hoặc lắp đặt.</p></div>
    </div>
</section>
