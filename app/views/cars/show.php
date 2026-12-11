<?php
$exteriors = array_values(array_filter($car['images'], static fn($image) => $image['image_type'] === 'EXTERIOR'));
$interiors = array_values(array_filter($car['images'], static fn($image) => $image['image_type'] === 'INTERIOR'));
$details = array_values(array_filter($car['images'], static fn($image) => $image['image_type'] === 'DETAIL'));
if (!$exteriors && !empty($car['image_url'])) $exteriors[] = ['image_url'=>$car['image_url'],'alt_text'=>$car['name'].' ngoại thất','image_type'=>'EXTERIOR'];
if (!$interiors && !empty($car['interior_image_url'])) $interiors[] = ['image_url'=>$car['interior_image_url'],'alt_text'=>$car['name'].' nội thất','image_type'=>'INTERIOR'];
$gallery = array_merge($exteriors, $interiors, $details);
$heroImage = $exteriors[0]['image_url'] ?? $car['image_url'];
?>
<section class="detail-layout" aria-labelledby="car-title">
    <div class="detail-visual" data-reveal>
        <img id="car-main-image" class="detail-main-image" src="<?= e(media_url($heroImage)) ?>" alt="<?= e($car['name']) ?> — ngoại thất" loading="eager">
        <?php if ($gallery): ?>
            <div class="detail-gallery-heading"><strong>Thư viện ảnh</strong><span><?= count($exteriors) ?> ngoại thất · <?= count($interiors) ?> nội thất · <?= count($details) ?> chi tiết</span></div>
            <div class="detail-gallery" id="car-gallery" aria-label="Thư viện ảnh xe">
                <?php foreach ($gallery as $index => $image): ?>
                    <button type="button" data-image="<?= e(media_url($image['image_url'])) ?>" data-alt="<?= e($image['alt_text']) ?>" aria-label="Xem ảnh <?= e($image['alt_text']) ?>" <?= $image['image_type'] === 'EXTERIOR' && $image === $exteriors[0] ? 'aria-current="true"' : '' ?>>
                        <img src="<?= e(media_url($image['image_url'])) ?>" alt="" loading="lazy">
                        <span class="gallery-kind"><?= $image['image_type'] === 'INTERIOR' ? 'Nội thất' : ($image['image_type'] === 'DETAIL' ? 'Chi tiết' : 'Ngoại thất') ?></span>
                    </button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?php if (!$gallery): ?><p class="detail-note">Showroom đang cập nhật thêm ảnh cho mẫu xe này.</p><?php endif ?>
    </div>

    <div class="detail-info" data-reveal>
        <span class="site-kicker"><?= e($car['brand']) ?> · <?= e($car['body_type']) ?> · <?= e($car['year']) ?></span>
        <h1 id="car-title"><?= e($car['name']) ?></h1>
        <p class="detail-trim">Phiên bản <?= e($car['trim_name'] ?: $car['model']) ?></p>
        <div class="price detail-price" data-base-price="<?= (int)$car['price'] ?>"><?= money($car['price']) ?></div>
        <p class="stock-status <?= (int)$car['stock'] > 0 ? 'is-available' : 'is-unavailable' ?>">
            <span aria-hidden="true"></span>
            <?= (int)$car['stock'] > 0 ? 'Sẵn sàng tại showroom' : 'Tạm hết hàng' ?>
        </p>
        <p class="detail-description"><?= nl2br(e($car['description'])) ?></p>

        <div class="detail-specs">
            <table class="table table-sm">
                <tbody>
                    <?php foreach (['Số chỗ' => 'seat_count', 'Nhiên liệu' => 'fuel_type', 'Động cơ' => 'engine', 'Hộp số' => 'transmission', 'Dẫn động' => 'drivetrain'] as $label => $field): ?>
                        <?php if (!empty($car[$field])): ?>
                            <tr><th><?= e($label) ?></th><td><?= e($car[$field]) ?></td></tr>
                        <?php endif ?>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <?php if ($car['colors']): ?>
            <fieldset class="mb-3">
                <legend class="form-label fw-semibold small">Chọn màu xe</legend>
                <div class="d-flex gap-2 flex-wrap">
                    <?php foreach ($car['colors'] as $index => $color): ?>
                        <button type="button" class="btn btn-sm btn-outline-dark color-choice" data-image="<?= e($color['image_url'] ? media_url($color['image_url']) : media_url($car['image_url'])) ?>" data-price="<?= (int)$color['price_delta'] ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                            <i class="dot" style="background:<?= e($color['hex_code']) ?>"></i>
                            <?= e($color['color_name']) ?>
                            <?= $color['price_delta'] ? ' +' . money($color['price_delta']) : '' ?>
                        </button>
                    <?php endforeach ?>
                </div>
            </fieldset>
        <?php endif ?>

        <?php if ($car['exterior_description']): ?>
            <h2 class="h5">Ngoại thất</h2>
            <p class="detail-description"><?= nl2br(e($car['exterior_description'])) ?></p>
        <?php endif ?>
        <?php if ($car['interior_description']): ?>
            <h2 class="h5">Nội thất</h2>
            <p class="detail-description"><?= nl2br(e($car['interior_description'])) ?></p>
        <?php endif ?>
        <?php if ($car['safety_features']): ?>
            <h2 class="h5">An toàn và hỗ trợ lái</h2>
            <p class="detail-description"><?= nl2br(e($car['safety_features'])) ?></p>
        <?php endif ?>        <div class="detail-actions">
            <a class="btn btn-primary btn-lg" href="<?= e(url('test-drive?car=' . (int)$car['id'])) ?>">Đăng ký lái thử</a>
            <a class="btn btn-outline-dark btn-lg" href="<?= e(url('parts?brand=' . rawurlencode($car['brand']) . '&model=' . rawurlencode($car['model']))) ?>">Xem phụ tùng cho xe này</a>
        </div>
        <p class="detail-note">Giá và trang bị có thể thay đổi theo phiên bản. Liên hệ showroom để xác nhận trước khi đặt mua.</p>
    </div>
</section>
