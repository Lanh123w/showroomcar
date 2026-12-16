<?php
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
$cartCount = array_sum(array_map('intval', $_SESSION['parts_cart'] ?? []));
$isAdminPage = str_contains(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/admin');
$clearChatStorage = !empty($_SESSION['_clear_chat_storage']);
unset($_SESSION['_clear_chat_storage']);
$hasCarFilters = isset($fuelTypes) || isset($selectedBody) || isset($selectedCategory) || !empty($isHomePage);
$navCarCategories = $hasCarFilters && isset($categories) ? $categories : (class_exists('Car') ? Car::categories() : []);
$navCarEnergies = isset($navCarEnergies) ? $navCarEnergies : (isset($fuelTypes) ? $fuelTypes : (class_exists('Car') ? Car::fuelTypes() : []));
$adminNotificationAfterId = null;
if ($isAdminPage && (current_user()['role'] ?? '') === 'admin') {
    $adminNotificationAfterId = (int)db()->query('SELECT COALESCE(MAX(id),0) FROM order_status_history')->fetchColumn();
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= e(APP_BASE) ?>">
    <meta name="theme-color" content="#f8f7ef">
    <title><?= e($title ?? 'Showroom Xe | Chọn xe cho hành trình xanh') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Noto+Serif:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Noto+Serif:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <link href="<?= e(url('assets/vendor/bootstrap.min.css?v=' . filemtime(ROOT . '/assets/vendor/bootstrap.min.css'))) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css?v=' . filemtime(ROOT . '/assets/css/style.css'))) ?>" rel="stylesheet">
</head>
<body class="<?= $isAdminPage ? 'admin-page' : 'site-page' ?>" <?php if ($adminNotificationAfterId !== null): ?>data-admin-order-notifications-url="<?= e(url('admin/order-notifications')) ?>" data-admin-order-notification-after="<?= $adminNotificationAfterId ?>"<?php endif ?>>
    <div class="announcement-bar">
        <div class="container announcement-inner">
            <span>Chọn hành trình xanh, sống trọn từng khoảnh khắc</span>
            <a href="<?= e(url('promotions')) ?>">Ưu đãi và hỗ trợ mua xe <span aria-hidden="true">→</span></a>
        </div>
    </div>

    <header class="site-header">
        <nav class="navbar navbar-expand-xxl" aria-label="Điều hướng chính">
            <div class="container">
                <a class="navbar-brand brand-lockup" href="<?= e(url()) ?>" aria-label="Showroom Xe, trang chủ">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 100 100" role="img"><path class="mark-orbit" d="M79 49A35 35 0 1 0 78 59"/><path class="mark-car" d="M19 48c8-1 15-8 26-8 13 0 20 10 29 11 6 1 10 4 12 9-9-6-17-8-29-7-13 1-24 7-35 5-5-1-7-4-7-7 0-2 2-3 4-3Z"/><path class="mark-swoosh" d="M12 72c15 7 30 8 43 2 10-5 17-14 27-19 3-2 6-2 9-1-6 3-12 9-17 17-10 15-25 22-43 18-9-2-16-8-19-17Z"/></svg>
                    </span>
                    <span class="brand-name">showroom<span>xe</span><small>CHỌN XE · CHỌN HÀNH TRÌNH</small></span>
                </a>

                <div class="header-actions order-lg-3">
                    <a class="header-account" href="<?= e(url(current_user() ? 'account' : 'login')) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                        <span><?= current_user() ? 'Tài khoản' : 'Đăng nhập' ?></span>
                    </a>
                    <?php if (current_user()): ?>
                        <?php if (current_user()['role'] === 'admin'): ?>
                            <a class="header-account desktop-account-link" href="<?= e(url('admin')) ?>">Quản trị</a>
                        <?php endif ?>
                        <?php if (in_array(current_user()['role'], ['staff','admin'], true)): ?>
                            <a class="header-account desktop-account-link" href="<?= e(url('staff/chats')) ?>">Tư vấn trực tiếp</a>
                        <?php endif ?>
                        <form method="post" action="<?= e(url('logout')) ?>" class="desktop-logout">
                            <?= csrf_field() ?>
                            <button type="submit">Đăng xuất</button>
                        </form>
                    <?php endif ?>
                    <a class="header-cart" href="<?= e(url('cart')) ?>" aria-label="Giỏ hàng, <?= (int)$cartCount ?> sản phẩm">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.5L22 8H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/></svg>
                        <span class="cart-label">Giỏ hàng</span>
                        <span class="cart-count" data-cart-count><?= (int)$cartCount ?></span>
                    </a>
                </div>

                <button class="navbar-toggler order-lg-2" type="button" data-bs-toggle="collapse" data-bs-target="#site-navigation" aria-controls="site-navigation" aria-expanded="false" aria-label="Mở menu">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse order-lg-2" id="site-navigation">
                    <div class="navbar-nav site-nav ms-auto">
                        <a class="nav-link" href="<?= e(url()) ?>">Trang chủ</a>
                        <details class="nav-category-menu">
                            <summary class="nav-link">Danh mục xe</summary>
                            <div class="nav-category-panel">
                                <a href="<?= e(url('cars')) ?>"><strong>Tất cả xe</strong><small>Xem toàn bộ bộ sưu tập</small></a>
                                <?php foreach ($navCarCategories as $navCategory): ?>
                                    <?php if (trim((string)($navCategory['name'] ?? '')) !== ''): ?>
                                        <a href="<?= e(url('cars?body_type=' . rawurlencode($navCategory['name']))) ?>"><strong><?= e($navCategory['name']) ?></strong><small>Khám phá các mẫu xe</small></a>
                                    <?php endif ?>
                                <?php endforeach ?>
                                <?php foreach ($navCarEnergies as $navCarEnergy): ?>
                                    <?php if (in_array($navCarEnergy['name'] ?? '', ['Điện', 'Hybrid'], true)): ?>
                                        <a href="<?= e(url('cars?fuel_type=' . rawurlencode($navCarEnergy['name']))) ?>"><strong><?= e($navCarEnergy['name'] === 'Điện' ? 'Xe điện' : 'Xe hybrid') ?></strong><small>Khám phá xe <?= e(mb_strtolower($navCarEnergy['name'])) ?></small></a>
                                    <?php endif ?>
                                <?php endforeach ?>
                            </div>
                        </details>
                        <a class="nav-link" href="<?= e(url('parts')) ?>">Phụ tùng</a>
                        <a class="nav-link" href="<?= e(url('compare')) ?>">So sánh</a>
                        <a class="nav-link" href="<?= e(url('test-drive')) ?>">Lái thử</a>
                        <a class="nav-link" href="<?= e(url('installment')) ?>">Trả góp</a>
                        <a class="nav-link" href="<?= e(url('promotions')) ?>">Ưu đãi</a>
                        <a class="nav-link" href="<?= e(url('services')) ?>">Dịch vụ</a>
                        <a class="nav-link" href="<?= e(url('contact')) ?>">Liên hệ</a>
                        <?php if (current_user()): ?>
                            <a class="nav-link mobile-only-link" href="<?= e(url('orders')) ?>">Đơn hàng</a>
                            <?php if (in_array(current_user()['role'], ['staff','admin'], true)): ?>
                                <a class="nav-link mobile-only-link" href="<?= e(url('staff/chats')) ?>">Tư vấn trực tiếp</a>
                            <?php endif ?>
                            <?php if (current_user()['role'] === 'admin'): ?>
                                <a class="nav-link mobile-only-link" href="<?= e(url('admin')) ?>">Quản trị</a>
                            <?php endif ?>
                            <form method="post" action="<?= e(url('logout')) ?>" class="mobile-only-link">
                                <?= csrf_field() ?>
                                <button class="nav-link nav-logout">Đăng xuất</button>
                            </form>
                        <?php else: ?>
                            <a class="nav-link mobile-only-link" href="<?= e(url('register')) ?>">Tạo tài khoản</a>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="container site-main <?= !empty($isHomePage) ? 'home-main' : '' ?>">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash[1]) ?> alert-dismissible fade show site-alert" role="alert" data-auto-dismiss="3000">
                <?= e($flash[0]) ?>
                <button class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        <?php endif ?>
        <?php require $viewFile ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <a class="brand-lockup footer-brand" href="<?= e(url()) ?>">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 100 100"><path class="mark-orbit" d="M79 49A35 35 0 1 0 78 59"/><path class="mark-car" d="M19 48c8-1 15-8 26-8 13 0 20 10 29 11 6 1 10 4 12 9-9-6-17-8-29-7-13 1-24 7-35 5-5-1-7-4-7-7 0-2 2-3 4-3Z"/><path class="mark-swoosh" d="M12 72c15 7 30 8 43 2 10-5 17-14 27-19 3-2 6-2 9-1-6 3-12 9-17 17-10 15-25 22-43 18-9-2-16-8-19-17Z"/></svg>
                    </span>
                    <span class="brand-name">showroom<span>xe</span><small>CHỌN XE · CHỌN HÀNH TRÌNH</small></span>
                </a>
                <p class="footer-copy">Tư vấn chọn xe, đặt lịch trải nghiệm và đồng hành cùng bạn trên mọi cung đường.</p>
            </div>
            <div class="footer-links">
                <span class="footer-title">Khám phá</span>
                <a href="<?= e(url('cars')) ?>">Danh mục xe</a>
                <a href="<?= e(url('parts')) ?>">Phụ tùng & phụ kiện</a>
                <a href="<?= e(url('promotions')) ?>">Ưu đãi</a>
                <a href="<?= e(url('test-drive')) ?>">Đặt lịch lái thử</a>
            </div>
            <div class="footer-links">
                <span class="footer-title">Hỗ trợ</span>
                <a href="<?= e(url('contact')) ?>">Liên hệ tư vấn</a>
                <a href="<?= e(url('services')) ?>">Dịch vụ showroom</a>
                <a href="<?= e(url('orders')) ?>">Theo dõi đơn hàng</a>
            </div>
            <div class="footer-contact">
                <span class="footer-title">Ghé showroom</span>
                <p>TP. Hồ Chí Minh</p>
                <a href="tel:18008888">1800 8888</a>
                <a href="mailto:hello@ford.local">hello@ford.local</a>
            </div>
        </div>
        <div class="container footer-bottom"><span>© <?= date('Y') ?> Showroom Xe</span><span>Thông tin giá và phiên bản mang tính tham khảo.</span></div>
    </footer>

    <div class="scroll-progress" aria-hidden="true"><span></span></div>

    <button class="back-to-top" type="button" aria-label="Lên đầu trang" title="Lên đầu trang" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14 6-6 6 6"/></svg>
    </button>

    <div id="chat" class="chat" data-chat-url="<?= e(url('chat')) ?>" data-chat-history-url="<?= e(url('chat/history')) ?>" data-chat-poll-url="<?= e(url('chat/poll')) ?>" data-chat-connect-url="<?= e(url('chat/connect-staff')) ?>">
        <div class="chat-head">
            <span class="chat-title">Tư vấn xe &amp; phụ tùng <select id="pixel-pet-switcher" aria-label="Chọn linh vật tư vấn"><option value="panda">Gấu trúc</option><option value="mushroom">Bé nấm</option><option value="chick">Gà con</option><option value="fox">Cáo</option><option value="bunny">Thỏ kem</option></select></span>
            <button type="button" id="chat-toggle" aria-label="Ẩn chat" title="Ẩn chat"><span id="pixel-pet-sprite" aria-hidden="true"></span><span class="chat-toggle-label">Ẩn</span></button>
        </div>
        <div class="chat-human-tools"><button type="button" id="chat-human-connect">Chat với nhân viên</button><span id="chat-human-status" aria-live="polite">Đang tư vấn tự động</span></div>
        <div id="chatlog" class="chat-log" aria-live="polite">
            <div class="chat-message assistant">Xin chào! Bạn đang tìm xe hoặc phụ tùng nào? Mình chỉ tư vấn theo dữ liệu đang có trên website.</div>
        </div>
        <form id="chatform" class="chat-form">
            <input name="message" class="form-control" placeholder="Hỏi về xe, phụ tùng, giá..." maxlength="600" required autocomplete="off">
            <?= csrf_field() ?>
            <button class="btn btn-primary" type="submit" aria-label="Gửi tin nhắn">Gửi</button>
        </form>
        <p class="chat-privacy-note">Chỉ gửi câu hỏi về xe, phụ tùng và dịch vụ. Không nhập mật khẩu, OTP, mã xác thực hoặc thông tin tài khoản.</p>
    </div>

    <script src="<?= e(url('assets/vendor/bootstrap.bundle.min.js?v=' . filemtime(ROOT . '/assets/vendor/bootstrap.bundle.min.js'))) ?>" defer></script>
    <script src="<?= e(url('assets/js/pixel-pet-sprites.js?v=' . filemtime(ROOT . '/assets/js/pixel-pet-sprites.js'))) ?>" defer></script>
    <script src="<?= e(url('assets/js/app.js?v=' . filemtime(ROOT . '/assets/js/app.js'))) ?>" defer></script>
</body>
</html>
