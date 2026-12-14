<?php
$serviceDetails = [
    'bi-tools' => [
        'eyebrow' => 'Chăm sóc xe',
        'summary' => 'Theo dõi các hạng mục bảo dưỡng định kỳ và đặt lịch để đội ngũ showroom tiếp nhận xe đúng nhu cầu.',
        'items' => ['Kiểm tra các hạng mục cơ bản', 'Tư vấn lịch bảo dưỡng theo xe', 'Thông tin chi phí trước khi thực hiện'],
    ],
    'bi-wrench' => [
        'eyebrow' => 'Hỗ trợ kỹ thuật',
        'summary' => 'Mô tả tình trạng xe khi đặt lịch để kỹ thuật viên chuẩn bị bước kiểm tra phù hợp.',
        'items' => ['Tiếp nhận yêu cầu kiểm tra', 'Trao đổi phương án xử lý', 'Xác nhận chi phí và thời gian dự kiến'],
    ],
    'bi-car-front' => [
        'eyebrow' => 'Trải nghiệm xe',
        'summary' => 'Chọn mẫu xe quan tâm và đặt lịch lái thử để cảm nhận không gian, tầm nhìn và khả năng vận hành.',
        'items' => ['Chọn mẫu xe muốn trải nghiệm', 'Đăng ký thời gian thuận tiện', 'Showroom xác nhận lịch hẹn'],
    ],
];
?>
<main class="services-page">
    <section class="services-intro" aria-labelledby="services-title">
        <div>
            <span class="services-kicker">Đồng hành cùng chiếc xe của bạn</span>
            <h1 id="services-title">Dịch vụ showroom</h1>
            <p>Đặt lịch chăm sóc, kiểm tra hoặc trải nghiệm xe. Gửi yêu cầu trực tuyến, showroom sẽ liên hệ xác nhận thông tin và thời gian phù hợp.</p>
        </div>
        <a class="btn btn-primary services-intro-action" href="<?= e(url('booking')) ?>">Đặt lịch ngay <span aria-hidden="true">→</span></a>
    </section>

    <section class="services-list" aria-label="Các dịch vụ hiện có">
        <?php foreach($services as $service): ?>
        <?php
            $iconKey = (string)($service['icon'] ?? '');
            $serviceIcon = match ($iconKey) {
                'bi-tools' => '<path d="M12 2a2 2 0 0 1 2 2v1.1a7.1 7.1 0 0 1 1.7.7l.8-.8a2 2 0 0 1 2.8 2.8l-.8.8c.3.5.6 1.1.7 1.7H20a2 2 0 1 1 0 4h-1.1a7.1 7.1 0 0 1-.7 1.7l.8.8a2 2 0 0 1-2.8 2.8l-.8-.8c-.5.3-1.1.6-1.7.7V20a2 2 0 1 1-4 0v-1.1a7.1 7.1 0 0 1-1.7-.7l-.8.8a2 2 0 0 1-2.8-2.8l.8-.8a7.1 7.1 0 0 1-.7-1.7H4a2 2 0 1 1 0-4h1.1a7.1 7.1 0 0 1 .7-1.7l-.8-.8a2 2 0 0 1 2.8-2.8l.8.8c.5-.3 1.1-.6 1.7-.7V4a2 2 0 0 1 2-2Zm0 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/>',
                'bi-wrench' => '<path d="M21.7 13.35 18.65 10.3a6 6 0 0 1-7.95-7.95l3.53 3.53 2.12-2.12L12.82.23a6 6 0 0 1 7.95 7.95l3.05 3.05a1.5 1.5 0 0 1-2.12 2.12ZM2.2 19.68l8.13-8.13 2.12 2.12-8.13 8.13a1.5 1.5 0 0 1-2.12-2.12Z"/>',
                default => '<path d="M5.3 6.4A3 3 0 0 1 8.14 4.5h7.72a3 3 0 0 1 2.84 1.9L20 11h1a2 2 0 0 1 2 2v5h-2v2h-2v-2H5v2H3v-2H1v-5a2 2 0 0 1 2-2h1l1.3-4.6ZM6.1 11h11.8l-1.1-3.9a1 1 0 0 0-.96-.6H8.16a1 1 0 0 0-.96.6L6.1 11ZM5 15a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm14 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z"/>',
            };
            $details = $serviceDetails[$iconKey] ?? ['eyebrow'=>'Dịch vụ showroom','summary'=>$service['description'],'items'=>['Gửi yêu cầu trực tuyến','Showroom liên hệ xác nhận','Thống nhất thời gian phù hợp']];
        ?>
        <article class="service-detail-card">
            <div class="service-detail-top">
                <span class="service-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><?= $serviceIcon ?></svg></span>
                <span class="service-detail-label"><?= e($details['eyebrow']) ?></span>
            </div>
            <h2><?= e($service['title']) ?></h2>
            <p class="service-detail-summary"><?= e($details['summary']) ?></p>
            <ul class="service-detail-points">
                <?php foreach($details['items'] as $item): ?><li><span aria-hidden="true">✓</span><?= e($item) ?></li><?php endforeach ?>
            </ul>
            <a class="service-card-link" href="<?= e(url($iconKey === 'bi-car-front' ? 'test-drive' : 'booking')) ?>">
                <?= $iconKey === 'bi-car-front' ? 'Đăng ký lái thử' : 'Đặt lịch dịch vụ' ?> <span aria-hidden="true">→</span>
            </a>
        </article>
        <?php endforeach ?>
    </section>

    <section class="service-process" aria-labelledby="service-process-title">
        <div class="service-process-heading">
            <span class="services-kicker">Nhanh chóng và thuận tiện</span>
            <h2 id="service-process-title">Đặt lịch trong 3 bước</h2>
            <p>Để lại thông tin cơ bản, đội ngũ showroom sẽ liên hệ trao đổi trước khi chốt lịch.</p>
        </div>
        <ol class="service-steps">
            <li><span>01</span><div><h3>Chọn dịch vụ</h3><p>Chọn bảo dưỡng, kiểm tra xe hoặc lái thử.</p></div></li>
            <li><span>02</span><div><h3>Gửi thông tin</h3><p>Cho showroom biết cách liên hệ và thời gian mong muốn.</p></div></li>
            <li><span>03</span><div><h3>Nhận xác nhận</h3><p>Showroom trao đổi lại để thống nhất lịch hẹn.</p></div></li>
        </ol>
    </section>

    <section class="services-cta">
        <div><span class="services-kicker">Cần hỗ trợ thêm?</span><h2>Showroom sẵn sàng tư vấn</h2><p>Gửi yêu cầu đặt lịch hoặc liên hệ để trao đổi nhu cầu của bạn.</p></div>
        <div class="services-cta-actions"><a class="btn btn-light" href="<?= e(url('booking')) ?>">Đặt lịch dịch vụ</a><a class="services-contact-link" href="<?= e(url('contact')) ?>">Liên hệ showroom <span aria-hidden="true">→</span></a></div>
    </section>
</main>
