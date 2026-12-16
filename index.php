<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($base && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$routes = [
    'GET /media/image' => ['MediaController','image'],
    'GET /' => ['HomeController','index'], 'GET /cars' => ['CarController','index'], 'GET /cars/search' => ['CarController','search'], 'GET /cars/category' => ['CarController','category'], 'GET /references' => ['CarController','reference'],
    'GET /car' => ['CarController','show'], 'GET /compare' => ['CarController','compare'],
    'GET /parts' => ['PartController','index'], 'GET /parts/search' => ['PartController','search'], 'GET /part' => ['PartController','show'],
    'POST /compare/add' => ['CarController','compareAdd'], 'POST /compare/remove' => ['CarController','compareRemove'],
    'GET /contact' => ['PageController','contact'], 'POST /contact' => ['PageController','contactSave'],
    'GET /about' => ['PageController','about'], 'GET /news' => ['PageController','news'], 'GET /news/item' => ['PageController','newsItem'],
    'GET /promotions' => ['PageController','promotions'], 'GET /promotion' => ['PageController','promotion'], 'GET /services' => ['PageController','services'],
    'GET /booking' => ['PageController','booking'], 'POST /booking' => ['PageController','bookingSave'],
    'GET /test-drive' => ['PageController','testDrive'], 'POST /test-drive' => ['PageController','testDriveSave'],
    'GET /installment' => ['PageController','installment'], 'POST /installment' => ['PageController','installmentSave'],
    'GET /login' => ['AuthController','login'], 'POST /login' => ['AuthController','loginPost'],
    'GET /auth/google' => ['AuthController','googleStart'], 'GET /auth/google/callback' => ['AuthController','googleCallback'],
    'GET /register' => ['AuthController','register'], 'POST /register' => ['AuthController','registerPost'],
    'GET /forgot-password' => ['AuthController','forgotPassword'], 'POST /forgot-password' => ['AuthController','forgotPasswordPost'],
    'GET /reset-password' => ['AuthController','resetPassword'], 'POST /reset-password' => ['AuthController','resetPasswordPost'],
    'POST /logout' => ['AuthController','logout'], 'GET /cart' => ['CartController','index'],
    'POST /cart/add' => ['CartController','add'], 'POST /cart/update' => ['CartController','update'], 'POST /cart/remove' => ['CartController','remove'],
    'GET /checkout' => ['OrderController','checkout'], 'POST /checkout' => ['OrderController','place'],
    'GET /cpay' => ['PaymentController','show'], 'GET /bank-transfer' => ['PaymentController','transfer'], 'GET /payment/receive' => ['PaymentController','receiveQr'], 'GET /payment/qr-image' => ['PaymentController','qrImage'], 'POST /bank-transfer/confirm' => ['PaymentController','confirmBankTransfer'], 'POST /cpay/result' => ['PaymentController','result'],
    'POST /sepay/ipn' => ['PaymentController','sepayIpn'], 'POST /sepay/bank-webhook' => ['PaymentController','sepayBankWebhook'], 'GET /sepay/checkout' => ['PaymentController','sepayCheckout'], 'GET /sepay/return' => ['PaymentController','sepayReturn'],
    'GET /orders' => ['OrderController','mine'], 'GET /orders/status' => ['OrderController','statusFeed'], 'POST /chat' => ['ChatController','ask'], 'GET /chat/history' => ['ChatController','history'], 'GET /chat/poll' => ['ChatController','poll'], 'POST /chat/connect-staff' => ['ChatController','connectStaff'],
    'GET /account' => ['AccountController','show'], 'POST /account/save' => ['AccountController','save'], 'POST /account/password' => ['AccountController','savePassword'],
    'GET /staff/chats' => ['StaffController','chats'], 'GET /staff/chats/poll' => ['StaffController','poll'], 'GET /staff/chat/messages' => ['StaffController','messages'], 'POST /staff/chat/claim' => ['StaffController','claim'], 'POST /staff/chat/reply' => ['StaffController','reply'], 'POST /staff/chat/close' => ['StaffController','close'], 'POST /staff/chat/reopen' => ['StaffController','reopen'],
    'GET /admin' => ['AdminController','dashboard'], 'GET /admin/cars' => ['AdminController','cars'],
    'GET /admin/banners' => ['AdminController','banners'], 'POST /admin/banners/save' => ['AdminController','bannerSave'], 'POST /admin/banners/toggle' => ['AdminController','bannerToggle'], 'POST /admin/banners/delete' => ['AdminController','bannerDelete'], 'POST /admin/banners/reorder' => ['AdminController','bannerReorder'],
    'GET /admin/parts' => ['AdminController','parts'], 'GET /admin/parts/edit' => ['AdminController','partEdit'], 'POST /admin/parts/save' => ['AdminController','partSave'], 'POST /admin/parts/toggle' => ['AdminController','partToggle'], 'POST /admin/parts/delete' => ['AdminController','partDelete'],
    'GET /admin/cars/edit' => ['AdminController','carEdit'], 'POST /admin/cars/save' => ['AdminController','carSave'], 'POST /admin/cars/delete' => ['AdminController','carDelete'], 'POST /admin/cars/toggle' => ['AdminController','carToggle'],
    'POST /admin/cars/images/add' => ['AdminController','imageSave'], 'POST /admin/cars/images/delete' => ['AdminController','imageDelete'], 'POST /admin/cars/colors/add' => ['AdminController','colorSave'], 'POST /admin/cars/colors/delete' => ['AdminController','colorDelete'],
    'GET /admin/orders' => ['AdminController','orders'], 'GET /admin/orders/feed' => ['AdminController','ordersFeed'], 'GET /admin/order-notifications' => ['AdminController','orderNotifications'], 'GET /admin/order' => ['AdminController','orderShow'], 'POST /admin/orders/status' => ['AdminController','orderStatusWithReceipt'],
    'GET /admin/leads' => ['AdminController','leads'], 'POST /admin/leads/status' => ['AdminController','leadStatus'],
    'GET /admin/content' => ['AdminController','content'], 'POST /admin/content/save' => ['AdminController','contentSave'], 'POST /admin/content/delete' => ['AdminController','contentDelete'],
    'GET /admin/settings' => ['AdminController','settings'], 'POST /admin/settings/save' => ['AdminController','settingsSave'], 'POST /admin/settings/qr-image' => ['AdminController','qrImageSave'],
    'GET /admin/users' => ['AdminController','accountsManage'], 'POST /admin/users/toggle' => ['AdminController','accountToggle'], 'POST /admin/users/role' => ['AdminController','accountRole'], 'POST /admin/users/delete' => ['AdminController','accountDelete'],
    'GET /admin/feedback' => ['AdminController','feedback'], 'POST /admin/feedback/save' => ['AdminController','feedbackSave'],
];
if (!isset($routes["$method $path"])) { http_response_code(404); render('errors/404'); exit; }
[$class,$action] = $routes["$method $path"];
try { (new $class())->$action(); }
catch (Throwable $e) { error_log((string)$e); http_response_code(500); render('errors/500'); }
