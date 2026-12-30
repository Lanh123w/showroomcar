<?php
$isEverestSport = strcasecmp((string)$car['brand'], 'Ford') === 0 && strcasecmp((string)$car['model'], 'Everest') === 0 && strcasecmp((string)$car['trim_name'], 'Sport') === 0;
if ($isEverestSport) {
    // Keep dealer photos and remove only the old seed URLs known to be unavailable or mislabeled.
    $oldHero = '/assets/images/ford-uploads/1758732759961_fordeverst.jpg';
    $car['images'] = array_values(array_filter($car['images'], static function ($image) use ($oldHero): bool {
        $source = (string)$image['image_url'];
        return !str_starts_with($source, 'https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/') && $source !== $oldHero;
    }));
    $photos = [
        ['EXTERIOR', 'everest-sport-exterior.webp', 'Ford Everest Sport màu trắng nhìn từ phía trước'],
        ['EXTERIOR', 'everest-sport-rear.webp', 'Ford Everest Sport nhìn từ phía sau'],
        ['EXTERIOR', 'everest-sport-front.webp', 'Ford Everest Sport nhìn nghiêng'],
        ['INTERIOR', 'everest-sport-interior.webp', 'Bảng điều khiển và khoang lái Ford Everest Sport'],
        ['INTERIOR', 'everest-sport-cabin.webp', 'Hàng ghế trước và khoang lái Ford Everest Sport'],
    ];
    $curated = array_map(static fn($photo) => ['image_type'=>$photo[0], 'image_url'=>'/assets/images/cars/gallery/ford/'.$photo[1], 'alt_text'=>$photo[2]], $photos);
    $curatedUrls = array_column($curated, 'image_url');
    $car['images'] = array_merge($curated, array_values(array_filter($car['images'], static fn($image) => !in_array($image['image_url'], $curatedUrls, true))));
    if (in_array((string)$car['description'], ['SUV gia đình 7 chỗ, cân bằng tiện nghi và khả năng đi đường dài.', ''], true)) $car['description'] = 'Ford Everest Sport là SUV 7 chỗ sử dụng động cơ Turbo Diesel 2.0L, hộp số tự động 10 cấp và dẫn động 4x2 theo cấu hình giới thiệu của Ford Việt Nam. Ba hàng ghế đáp ứng nhu cầu di chuyển gia đình; giá và trang bị thực tế cần showroom xác nhận.';
    if (in_array((string)$car['exterior_description'], ['Ngoại hình SUV cỡ lớn, phong cách thể thao.', ''], true)) $car['exterior_description'] = 'Phiên bản Sport có các chi tiết ngoại thất màu đen, lưới tản nhiệt nổi bật, đèn pha LED tự động và cửa hậu đóng mở điện. Ảnh minh họa xe Sport màu trắng; màu xe thực tế có thể khác.';
    if (in_array((string)$car['interior_description'], ['Ba hàng ghế rộng rãi cho gia đình.', ''], true)) $car['interior_description'] = 'Khoang lái gồm bảng đồng hồ 8 inch, màn hình cảm ứng trung tâm 12 inch, ghế da tổng hợp và ghế lái cùng ghế khách chỉnh điện 8 hướng. Xe có ba hàng ghế và nguồn điện 220V theo cấu hình hãng giới thiệu.';
    if (in_array((string)$car['safety_features'], ['Trang bị an toàn thay đổi theo phiên bản.', ''], true)) $car['safety_features'] = 'Ford công bố hệ thống hỗ trợ lái Co-Pilot360, camera lùi, cảm biến đỗ xe trước sau, cảnh báo va chạm và hỗ trợ phanh khẩn cấp cho Everest Sport. Các tính năng cần được xác nhận theo năm sản xuất và xe thực tế.';
}
$defaultsFile = ROOT . '/config/car-gallery-defaults.json';
$galleryDefaults = is_file($defaultsFile) ? json_decode((string)file_get_contents($defaultsFile), true) : [];
$defaultPhotos = is_array($galleryDefaults) ? ($galleryDefaults[$car['brand'].'|'.$car['model']] ?? []) : [];
$existingUrls = array_column($car['images'], 'image_url');
foreach ($defaultPhotos as $photo) {
    $path = (string)($photo['image_url'] ?? '');
    $kind = (string)($photo['image_type'] ?? '');
    if (!in_array($kind, ['EXTERIOR', 'INTERIOR'], true) || !str_starts_with($path, '/assets/images/cars/gallery/') || str_contains($path, '..') || !is_file(ROOT . $path) || in_array($path, $existingUrls, true)) continue;
    $car['images'][] = ['image_type'=>$kind, 'image_url'=>$path, 'alt_text'=>$car['brand'].' '.$car['model'].' — ảnh '.($kind === 'INTERIOR' ? 'nội thất' : 'ngoại thất').' dòng xe'];
    $existingUrls[] = $path;
}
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
        <p class="mt-2 mb-0"><a id="car-image-full" href="<?= e(media_url($heroImage)) ?>" target="_blank" rel="noopener noreferrer">Xem ảnh kích thước lớn ↗</a></p>
        <?php if ($gallery): ?>
            <div class="detail-gallery-heading"><strong>Thư viện ảnh</strong><span data-gallery-count><?= count($exteriors) ?> ngoại thất · <?= count($interiors) ?> nội thất · <?= count($details) ?> chi tiết</span></div>
            <div class="detail-gallery" id="car-gallery" aria-label="Thư viện ảnh xe">
                <?php foreach ($gallery as $index => $image): ?>
                    <button type="button" data-image="<?= e(media_url($image['image_url'])) ?>" data-alt="<?= e($image['alt_text']) ?>" data-kind="<?= e($image['image_type']) ?>" aria-label="Xem ảnh <?= e($image['alt_text']) ?>" <?= $image['image_type'] === 'EXTERIOR' && $image === $exteriors[0] ? 'aria-current="true"' : '' ?>>
                        <?php
                        $thumbUrl = $image['image_url'];
                        foreach (['-thumb.webp', '-480.webp'] as $suffix) {
                            $thumb = preg_replace('/\.(webp|jpe?g|png)$/i', $suffix, $image['image_url']);
                            $thumbPath = ltrim((string)$thumb, '/');
                            if ($thumb !== $image['image_url'] && str_starts_with($thumbPath, 'assets/images/') && is_file(ROOT . '/' . $thumbPath)) { $thumbUrl = $thumb; break; }
                        }
                        ?>
                        <img src="<?= e(media_url($thumbUrl)) ?>" alt="" loading="lazy">
                        <span class="gallery-kind"><?= $image['image_type'] === 'INTERIOR' ? 'Nội thất' : ($image['image_type'] === 'DETAIL' ? 'Chi tiết' : 'Ngoại thất') ?></span>
                    </button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?php if (!$gallery): ?><p class="detail-note">Showroom đang cập nhật thêm ảnh cho mẫu xe này.</p><?php endif ?>
        <?php if ($isEverestSport): ?><p class="detail-note mt-2">Ảnh minh họa: Ford Long Biên. Trang bị tham khảo <a href="https://www.ford.com.vn/suvs/ford-everest/models/sport/" target="_blank" rel="noopener noreferrer">Ford Việt Nam</a>.</p><?php endif ?>
        <?php if ($defaultPhotos): ?><p class="detail-note mt-2">Ảnh minh họa dòng xe; màu sắc và trang bị có thể khác theo phiên bản.</p><?php endif ?>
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
