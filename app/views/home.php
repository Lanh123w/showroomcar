<?php $heroCar = $cars[0] ?? null; $bannerSlides = $banners ?: [['id'=>0,'title'=>'Khám phá showroom','image_url'=>$heroCar['image_url']??'assets/images/ford-original/banner.png','link_url'=>'/cars']]; ?>
<section class="hero dealer-hero" aria-labelledby="home-title">
    <div class="dealer-hero-copy">
        <span class="site-kicker">Showroom chính hãng · Tư vấn tận tâm</span>
        <h1 id="home-title">Chiếc xe phù hợp.<br><em>Hành trình xứng tầm.</em></h1>
        <p>Khám phá các dòng xe Ford và Toyota, nhận tư vấn phiên bản, chi phí lăn bánh và phương án tài chính phù hợp.</p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="<?= e(url('cars')) ?>">Khám phá xe <span aria-hidden="true">→</span></a>
            <a class="btn btn-outline-light btn-lg" href="<?= e(url('test-drive')) ?>">Đăng ký lái thử</a>
        </div>
        <div class="hero-trust"><span><b>✓</b> Xe chính hãng</span><span><b>✓</b> Hỗ trợ trả góp</span><span><b>✓</b> Chăm sóc sau bán</span></div>
    </div>
    <div class="dealer-hero-visual" data-banner-carousel data-interval="3000" aria-roledescription="carousel" aria-label="Banner showroom">
        <?php foreach($bannerSlides as $index=>$slide): $bannerHref=preg_match('~^https?://~i',(string)$slide['link_url'])?$slide['link_url']:url(ltrim((string)($slide['link_url']?:'cars'),'/')); ?>
        <article class="hero-banner-slide <?= $index===0?'is-active':'' ?>" data-banner-slide aria-hidden="<?= $index===0?'false':'true' ?>">
            <a class="hero-banner-link" href="<?= e($bannerHref) ?>" tabindex="<?= $index===0?'0':'-1' ?>" aria-label="<?= e('Mở banner '.$slide['title']) ?>"><img src="<?= e(media_url($slide['image_url'])) ?>" srcset="<?= e(media_srcset($slide['image_url'])) ?>" sizes="(max-width: 768px) 100vw, 50vw" alt="<?= e($slide['title']) ?>" decoding="async" <?= $index===0?'fetchpriority="high"':'loading="lazy"' ?>></a>
            <div class="hero-image-overlay"></div><div class="hero-vehicle-label"><span>Khám phá showroom</span><strong><?= e($slide['title']) ?></strong><a href="<?= e($bannerHref) ?>" tabindex="<?= $index===0?'0':'-1' ?>">Xem chi tiết <span aria-hidden="true">↗</span></a></div>
        </article>
        <?php endforeach ?>
        <?php if(count($bannerSlides)>1): ?><button class="hero-banner-arrow is-prev" type="button" data-banner-prev aria-label="Banner trước">‹</button><button class="hero-banner-arrow is-next" type="button" data-banner-next aria-label="Banner tiếp theo">›</button><div class="hero-banner-dots" role="group" aria-label="Chọn banner"><?php foreach($bannerSlides as $index=>$slide): ?><button type="button" data-banner-dot="<?= $index ?>" class="<?= $index===0?'is-active':'' ?>" aria-label="Banner <?= $index+1 ?>" aria-current="<?= $index===0?'true':'false' ?>"></button><?php endforeach ?></div><?php endif ?>
        <span class="hero-index" data-banner-index>01 / <?= str_pad((string)count($bannerSlides),2,'0',STR_PAD_LEFT) ?></span>
    </div>
</section>

<section class="value-strip dealer-benefits" aria-label="Dịch vụ showroom">
    <a class="value-item" href="<?= e(url('services')) ?>"><span class="value-icon">01</span><span><b>Tư vấn chọn xe</b><small>Đúng nhu cầu, đúng ngân sách</small></span></a>
    <a class="value-item" href="<?= e(url('installment')) ?>"><span class="value-icon">02</span><span><b>Giải pháp tài chính</b><small>Ước tính khoản trả hàng tháng</small></span></a>
    <a class="value-item" href="<?= e(url('test-drive')) ?>"><span class="value-icon">03</span><span><b>Trải nghiệm thực tế</b><small>Đặt lịch lái thử thuận tiện</small></span></a>
</section>

<section class="home-products" aria-labelledby="featured-title">
    <div class="section-head-row">
        <div><span class="site-kicker">Danh mục xe</span><h2 class="section-heading" id="featured-title">Chọn xe theo nhu cầu</h2><p class="section-copy">Tìm nhanh mẫu xe, thương hiệu và phân khúc bạn đang quan tâm.</p></div>
        <a class="text-link d-none d-sm-inline" href="<?= e(url('cars')) ?>">Xem tất cả xe <span aria-hidden="true">→</span></a>
    </div>
    <form class="home-filter dealer-filter" method="get" action="<?= e(url('cars')) ?>" role="search">
        <label class="visually-hidden" for="home-car-search">Tìm tên xe hoặc phiên bản</label><input id="home-car-search" class="form-control search-field" name="q" placeholder="Bạn đang tìm mẫu xe nào?">
        <select class="form-select" name="body_type" aria-label="Lọc theo phân khúc"><option value="">Tất cả phân khúc</option><?php foreach ($categories as $category): ?><option value="<?= e($category['name']) ?>"><?= e($category['name']) ?></option><?php endforeach ?></select>
        <select class="form-select" name="brand" aria-label="Lọc theo thương hiệu"><option value="">Tất cả thương hiệu</option><?php foreach ($brands as $brand): ?><option value="<?= e($brand['name']) ?>"><?= e($brand['name']) ?></option><?php endforeach ?></select>
        <button class="btn btn-primary" type="submit">Tìm xe <span aria-hidden="true">→</span></button>
    </form>
    <div class="row car-grid"><?php foreach ($cars as $car): ?><div class="col-6 col-lg-4" data-reveal><?php require ROOT . '/app/views/cars/card.php'; ?></div><?php endforeach ?></div>
    <?= pagination_html('', $totalCars ?? count($cars), $currentPage ?? 1) ?>
</section>

<section class="dealer-tools" aria-label="Công cụ và dịch vụ mua xe">
    <a class="dealer-tool-card" href="<?= e(url('compare')) ?>"><span class="tool-number">01</span><span class="site-kicker">Ra quyết định</span><h3>So sánh các mẫu xe</h3><p>Đặt thông số, trang bị và giá cạnh nhau để tìm mẫu phù hợp.</p><span class="tool-link">Bắt đầu so sánh <b>→</b></span></a>
    <a class="dealer-tool-card" href="<?= e(url('installment')) ?>"><span class="tool-number">02</span><span class="site-kicker">Lên kế hoạch</span><h3>Tính khoản trả góp</h3><p>Ước tính khoản vay theo giá xe, tiền trả trước và thời hạn.</p><span class="tool-link">Tính khoản trả <b>→</b></span></a>
    <a class="dealer-tool-card" href="<?= e(url('booking')) ?>"><span class="tool-number">03</span><span class="site-kicker">Kết nối showroom</span><h3>Đặt lịch tư vấn</h3><p>Chọn thời gian để đội ngũ showroom hỗ trợ trực tiếp.</p><span class="tool-link">Đặt lịch ngay <b>→</b></span></a>
    <a class="dealer-tool-card" href="<?= e(url('parts')) ?>"><span class="tool-number">04</span><span class="site-kicker">Chăm sóc xe</span><h3>Tìm phụ tùng theo xe</h3><p>Lọc linh kiện bảo dưỡng và phụ kiện theo hãng, dòng xe.</p><span class="tool-link">Mở danh mục phụ tùng <b>→</b></span></a>
</section>
<section class="dealer-promo"><div><span class="site-kicker">Luôn có người đồng hành</span><h2>Đang cân nhắc chiếc xe tiếp theo?</h2><p>Để lại thông tin, chúng tôi sẽ giúp bạn tìm hiểu lựa chọn phù hợp.</p></div><a class="btn btn-light btn-lg" href="<?= e(url('contact')) ?>">Kết nối tư vấn <span aria-hidden="true">→</span></a></section>
