<?php
function require_staff(): array { $u=require_login(); if (!in_array(($u['role']??''),['staff','admin'],true)) { http_response_code(403); exit('Bạn không có quyền truy cập.'); } return $u; }
function db(): PDO { return Database::connection(); }
function payment_config(): array {
    $local = ROOT . '/config/payment.local.php';
    $config = require (is_file($local) ? $local : ROOT . '/config/payment.example.php');
    foreach (['bank_code'=>'PAYMENT_BANK_CODE','bank_name'=>'PAYMENT_BANK_NAME','account_number'=>'PAYMENT_ACCOUNT_NUMBER','account_name'=>'PAYMENT_ACCOUNT_NAME'] as $key=>$env) {
        $value = getenv($env);
        if ($value !== false && $value !== '') $config[$key] = $value;
    }
    return $config;
}
function sepay_config(): array {
    $local = ROOT . '/config/sepay.local.php';
    $config = require (is_file($local) ? $local : ROOT . '/config/sepay.example.php');
    foreach ([
        'merchant_id'=>'SEPAY_MERCHANT_ID',
        'merchant_secret_key'=>'SEPAY_MERCHANT_SECRET_KEY',
        'environment'=>'SEPAY_ENVIRONMENT',
        'ipn_secret_key'=>'SEPAY_IPN_SECRET_KEY',
        'bank_webhook_key'=>'SEPAY_BANK_WEBHOOK_KEY',
    ] as $key=>$env) {
        $value = getenv($env);
        if ($value !== false && $value !== '') $config[$key] = $value;
    }
    return $config;
}
function e(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function money(int|float|string $v): string { return number_format((float)$v,0,',','.').' ₫'; }
function order_status_label(string $status): string { return match ($status) { 'PENDING_PAYMENT'=>'Chờ thanh toán','PENDING_CONFIRMATION'=>'Chờ xác nhận','CONFIRMED'=>'Đã xác nhận','PROCESSING'=>'Đang xử lý','COMPLETED'=>'Hoàn tất','CANCELLED'=>'Đã hủy', default=>$status }; }
function payment_status_label(string $status): string { return match ($status) { 'UNPAID'=>'Chưa thanh toán','PENDING'=>'Đang chờ xác nhận','PARTIAL'=>'Đã nhận một phần','PAID','SUCCESS'=>'Đã thanh toán','FAILED'=>'Thanh toán thất bại','CANCELLED'=>'Đã hủy thanh toán', default=>$status }; }
function payment_method_label(string $method): string { return match ($method) { 'SHOWROOM'=>'Thanh toán tiền mặt tại showroom','BANK_TRANSFER'=>'Chuyển khoản ngân hàng','SEPAY'=>'Thanh toán qua SePay','CPAY'=>'Thanh toán trực tuyến (mô phỏng)', default=>$method }; }
function admin_status_label(string $status): string { return match ($status) { 'NEW'=>'Mới tiếp nhận','PENDING'=>'Đang chờ xử lý','CONTACTED'=>'Đã liên hệ','SCHEDULED'=>'Đã lên lịch','CONFIRMED'=>'Đã xác nhận','PROCESSING'=>'Đang xử lý','COMPLETED'=>'Hoàn tất','RESOLVED'=>'Đã giải quyết','APPROVED'=>'Đã duyệt','REJECTED'=>'Đã từ chối','CLOSED'=>'Đã đóng','CANCELLED'=>'Đã hủy', default=>order_status_label($status) }; }
function url(string $path=''): string { return APP_BASE.'/'.ltrim($path,'/'); }
function pagination_html(string $path, int $total, int $current, array $params=[]): string {
    $pages = max(1, (int)ceil($total / 12));
    if ($pages < 2) return '';
    $current = min(max(1, $current), $pages);
    $start = max(1, min($current - 3, $pages - 7));
    $end = min($pages, $start + 7);
    $link = static function(int $page) use ($path, $params): string {
        $query = http_build_query($params + ['page' => $page]);
        return url($path . ($query !== '' ? '?' . $query : ''));
    };
    ob_start(); ?>
    <nav class="catalog-pagination" aria-label="Phân trang sản phẩm">
        <?php if ($current > 1): ?><a class="pagination-next" href="<?= e($link($current - 1)) ?>" aria-label="Trang trước">‹ Trước</a><?php endif ?>
        <?php for ($page = $start; $page <= $end; $page++): ?><a href="<?= e($link($page)) ?>" class="<?= $page === $current ? 'active' : '' ?>" <?= $page === $current ? 'aria-current="page"' : '' ?>><?= $page ?></a><?php endfor ?>
        <?php if ($current < $pages): ?><a class="pagination-next" href="<?= e($link($current + 1)) ?>">Sau ›</a><?php endif ?>
    </nav>
    <?php return (string)ob_get_clean();
}
function media_url(string $path): string {
    if (preg_match('~^https?://~i', $path)) return url('media/image?src=' . rawurlencode($path));
    $relative = ltrim(str_replace('\\', '/', $path), '/');
    if (!str_contains($relative, '..') && str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'image/webp') && preg_match('~^assets/images/[a-zA-Z0-9_./-]+\.(?:jpe?g|png)$~i', $relative)) {
        $webp = preg_replace('~\.(?:jpe?g|png)$~i', '.webp', $relative);
        if (is_string($webp) && is_file(ROOT . '/' . $webp)) $relative = $webp;
    }
    return url($relative);
}
function media_srcset(string $path): string {
    $relative = ltrim(str_replace('\\', '/', $path), '/');
    if (str_contains($relative, '..') || !str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'image/webp') || !preg_match('~^assets/images/[a-zA-Z0-9_./-]+\.(?:jpe?g|png)$~i', $relative)) return '';
    $stem = preg_replace('~\.(?:jpe?g|png)$~i', '', $relative);
    if (!is_string($stem)) return '';
    $variants = [];
    foreach ([480, 960, 1600] as $width) {
        $variant = $stem . '-' . $width . '.webp';
        if (is_file(ROOT . '/' . $variant)) $variants[] = url($variant) . ' ' . $width . 'w';
    }
    return implode(', ', $variants);
}
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { if (!hash_equals(csrf_token(),(string)($_POST['_csrf']??''))) { http_response_code(419); exit('Phiên làm việc hết hạn. Vui lòng tải lại trang.'); } }
function flash(string $message, string $type='success'): void { $_SESSION['_flash']=[$message,$type]; }
function current_user(): ?array { static $loaded=false,$user=null; if($loaded)return $user; $loaded=true; $session=$_SESSION['user']??null; if(!is_array($session)||empty($session['id']))return null; $s=db()->prepare('SELECT id,name,email,role,is_active,auth_version,password_change_required FROM users WHERE id=?');$s->execute([(int)$session['id']]);$fresh=$s->fetch();if(!$fresh||!(int)$fresh['is_active']||(int)($session['auth_version']??-1)!==(int)$fresh['auth_version']){unset($_SESSION['user']);session_regenerate_id(true);return null;}$_SESSION['user']=$fresh;$user=$fresh;return $user; }
function require_login(): array { if (!current_user()) { flash('Vui lòng đăng nhập để tiếp tục.','warning'); redirect('login'); } return current_user(); }
function require_admin(): array { $u=require_login(); if (($u['role']??'')!=='admin') { http_response_code(403); exit('Bạn không có quyền truy cập.'); } return $u; }
function render(string $view,array $data=[]): void { extract($data); $viewFile=ROOT.'/app/views/'.$view.'.php'; if (!is_file($viewFile)) { http_response_code(404); echo 'Không tìm thấy trang.'; return; } require ROOT.'/app/views/layout.php'; }
