<article class="card part-card h-100" data-reveal data-scroll-zoom>
    <a class="part-image" href="<?= e(url('part?id=' . (int)$part['id'])) ?>" aria-label="Xem <?= e($part['name']) ?>">
        <img src="<?= e(media_url($part['image_url'])) ?>" srcset="<?= e(media_srcset($part['image_url'])) ?>" sizes="(max-width: 576px) 50vw, (max-width: 992px) 50vw, 25vw" alt="<?= e($part['name'] . ' tương thích ' . $part['vehicle_brand'] . ' ' . $part['vehicle_model']) ?>" loading="lazy" decoding="async">
        <span class="part-category"><?= e($part['category']) ?></span>
    </a>
    <div class="card-body part-card-body">
        <div class="part-fitment"><span class="fitment-dot"></span><?= e($part['vehicle_brand'] . ' ' . $part['vehicle_model']) ?></div>
        <h2><a href="<?= e(url('part?id=' . (int)$part['id'])) ?>"><?= e($part['name']) ?></a></h2>
        <div class="part-sku">Mã phụ tùng: <?= e($part['sku']) ?></div>
        <div class="part-card-bottom"><strong class="part-price"><?= money($part['price']) ?></strong><span class="part-stock <?= (int)$part['stock'] > 0 ? 'in-stock' : 'out-stock' ?>"><?= (int)$part['stock'] > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?></span></div>
        <div class="part-actions">
            <a class="btn btn-outline-dark" href="<?= e(url('part?id=' . (int)$part['id'])) ?>">Chi tiết</a>
            <form method="post" action="<?= e(url('cart/add')) ?>" data-cart-add>
                <?= csrf_field() ?>
                <input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>">
                <input type="hidden" name="return_to" value="parts">
                <button class="btn btn-primary" type="submit" <?= (int)$part['stock'] < 1 ? 'disabled' : '' ?>>Thêm vào giỏ</button>
                <span class="cart-add-status visually-hidden" aria-live="polite"></span>
            </form>
        </div>
    </div>
</article>
