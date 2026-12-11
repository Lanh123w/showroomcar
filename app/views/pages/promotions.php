<section class="editorial-page" aria-labelledby="promotions-title">
    <header class="editorial-heading"><span class="site-kicker">Ưu đãi và hỗ trợ mua xe</span><h1 id="promotions-title">Chương trình tại showroom</h1><p>Khám phá các lựa chọn tư vấn mua xe, tài chính và dịch vụ. Điều kiện áp dụng được showroom xác nhận theo mẫu xe và thời điểm.</p></header>
    <?php if ($promotions): ?><div class="editorial-grid editorial-grid-promos">
        <?php foreach ($promotions as $item): ?><article class="editorial-card promotion-card" data-reveal data-scroll-zoom>
            <a class="editorial-image" href="<?= e(url('promotion?id='.$item['id'])) ?>"><img src="<?= e(media_url($item['image_url'] ?: '/assets/images/editorial/promo-finance.svg')) ?>" alt="Minh họa <?= e($item['title']) ?>" loading="lazy"><span>Đang diễn ra</span></a>
            <div class="editorial-card-body"><p class="editorial-date"><?= e(date('d/m/Y', strtotime($item['starts_at']))) ?> – <?= e(date('d/m/Y', strtotime($item['ends_at']))) ?></p><h2><?= e($item['title']) ?></h2><p><?= e($item['description']) ?></p><a class="editorial-link" href="<?= e(url('promotion?id='.$item['id'])) ?>">Xem thông tin <span aria-hidden="true">→</span></a></div>
        </article><?php endforeach ?>
    </div><?php else: ?><div class="editorial-empty"><h2>Đang cập nhật chương trình</h2><p>Liên hệ showroom để được tư vấn các chính sách áp dụng hiện tại.</p><a class="btn btn-primary" href="<?= e(url('contact')) ?>">Liên hệ showroom</a></div><?php endif ?>
</section>
