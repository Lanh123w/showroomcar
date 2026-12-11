<?php
final class AccountController
{
    public function show(): void
    {
        $user = require_login();
        render('account/profile', ['user'=>$user, 'title'=>'Tài khoản của tôi']);
    }

    public function save(): void
    {
        $user = require_login();
        verify_csrf();
        $name = trim((string)($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || preg_match('/[<>\x00-\x1F]/u', $name)) {
            flash('Tên cần có từ 2 đến 120 ký tự và không chứa ký tự điều khiển.', 'danger');
            redirect('account');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET name=? WHERE id=?')->execute([$name, $user['id']]);
            $pdo->prepare('UPDATE orders SET buyer_name=? WHERE user_id=?')->execute([$name, $user['id']]);
            $pdo->prepare('UPDATE test_drive_requests SET name=? WHERE user_id=?')->execute([$name, $user['id']]);
            $pdo->prepare('UPDATE installment_requests SET customer_name=? WHERE user_id=?')->execute([$name, $user['id']]);
            $pdo->commit();
            $_SESSION['user']['name'] = $name;
            flash('Đã cập nhật tên và đồng bộ vào đơn hàng, lịch lái thử, hồ sơ trả góp.');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log((string)$error);
            flash('Chưa thể cập nhật tên. Vui lòng thử lại.', 'danger');
        }
        redirect('account');
    }

    public function savePassword(): void
    {
        $user = require_login();
        verify_csrf();
        $current = (string)($_POST['current_password'] ?? '');
        $next = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirm'] ?? '');
        $s = db()->prepare('SELECT password_hash FROM users WHERE id=?');
        $s->execute([$user['id']]);
        $hash = (string)$s->fetchColumn();
        if (!password_verify($current, $hash) || mb_strlen($next) < 12 || mb_strlen($next) > 1024 || !hash_equals($next, $confirm) || password_verify($next, $hash)) {
            flash('Mật khẩu hiện tại không đúng, mật khẩu mới phải từ 12 ký tự và hai ô xác nhận phải trùng nhau.', 'danger');
            redirect('account');
        }
        db()->prepare('UPDATE users SET password_hash=?,auth_version=auth_version+1,password_change_required=0 WHERE id=?')
            ->execute([password_hash($next, PASSWORD_DEFAULT), $user['id']]);
        db()->prepare('DELETE FROM password_reset_tokens WHERE user_id=?')->execute([$user['id']]);
        $_SESSION['user']['auth_version'] = (int)$_SESSION['user']['auth_version'] + 1;
        $_SESSION['user']['password_change_required'] = 0;
        session_regenerate_id(true);
        flash('Đã đổi mật khẩu. Các phiên đăng nhập khác đã bị thu hồi.');
        redirect('account');
    }
}
