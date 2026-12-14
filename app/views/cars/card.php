<article class="card car-card">
    <a class="product-image-wrap" href="<?= e(url('car?id=' . $car['id'])) ?>" aria-label="Xem <?= e($car['name']) ?>">
        <?php $carImage = $car['image_url'] ?: 'assets/images/ford-original/banner.png'; ?>
        <img src="<?= e(media_url($carImage)) ?>" srcset="<?= e(media_srcset($carImage)) ?>" sizes="(max-width: 576px) 50vw, (max-width: 992px) 50vw, 33vw" alt="<?= e($car['name'] . ' ' . $car['year']) ?>" loading="lazy" decoding="async">
        <span class="product-brand-tag"><?= e($car['brand'] ?? 'Showroom') ?></span>
    </a>
    <div class="card-body">
        <div class="product-meta"><span><?= e($car['category'] ?? $car['body_type'] ?? 'Ô tô') ?></span><span class="meta-dot" aria-hidden="true"></span><span><?= e($car['year']) ?></span></div>
        <h3><a class="text-decoration-none" href="<?= e(url('car?id=' . $car['id'])) ?>"><?= e($car['name']) ?></a></h3>
        <p class="product-trim"><?= e($car['trim_name'] ?: $car['model']) ?></p>
        <div class="price"><?= money($car['price']) ?></div>
        <div class="product-actions">
            <a class="btn btn-primary" href="<?= e(url('car?id=' . (int)$car['id'])) ?>">Xem xe</a>
            <form class="compare-form" method="post" action="<?= e(url('compare/add')) ?>"><?= csrf_field() ?><input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>"><button class="btn btn-outline-dark" type="submit" aria-label="So sánh <?= e($car['name']) ?>">So sánh</button></form>
        </div>
    </div>
</article>
