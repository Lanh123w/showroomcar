<section class="editorial-page" aria-labelledby="news-title">
    <header class="editorial-heading"><span class="site-kicker">Góc thông tin showroom</span><h1 id="news-title">Tin tức và cẩm nang</h1><p>Kinh nghiệm chọn xe, tìm hiểu công nghệ và chăm sóc xe từ những thông tin tham khảo hữu ích.</p></header>
    <?php if ($news): ?><div class="editorial-grid editorial-grid-news">
        <?php foreach ($news as $item): ?><article class="editorial-card news-card" data-reveal data-scroll-zoom>
            <a class="editorial-image" href="<?= e(url('news/item?id='.$item['id'])) ?>"><img src="<?= e(media_url($item['image_url'] ?: '/assets/images/editorial/news-guide.svg')) ?>" alt="Minh họa <?= e($item['title']) ?>" loading="lazy"><span>Cẩm nang</span></a>
            <div class="editorial-card-body"><p class="editorial-date"><?= e(date('d/m/Y', strtotime($item['created_at']))) ?></p><h2><?= e($item['title']) ?></h2><p><?= e(mb_strimwidth(strip_tags($item['content']), 0, 180, '…', 'UTF-8')) ?></p><a class="editorial-link" href="<?= e(url('news/item?id='.$item['id'])) ?>">Đọc bài viết <span aria-hidden="true">→</span></a></div>
        </article><?php endforeach ?>
    </div><?php else: ?><div class="editorial-empty"><h2>Nội dung mới sẽ sớm được cập nhật</h2><p>Trong lúc chờ, bạn có thể khám phá bộ sưu tập xe và phụ tùng.</p><a class="btn btn-primary" href="<?= e(url('cars')) ?>">Khám phá xe</a></div><?php endif ?>
</section>
