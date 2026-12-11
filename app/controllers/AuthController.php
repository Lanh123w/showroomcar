<?php
final class AuthController
{
    public function login(): void { render('auth/login'); }

    public function loginPost(): void
    {
        verify_csrf();
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) > 1024) {
            $this->loginFailed($email);
        }
        $key = hash('sha256', $email);
        $ipKey = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $attempt = db()->prepare('SELECT attempts,locked_until FROM auth_login_attempts WHERE email_hash=? AND ip_hash=?');
        $attempt->execute([$key, $ipKey]);
        $state = $attempt->fetch();
        if ($state && $state['locked_until'] && strtotime($state['locked_until']) > time()) {
            flash('Đăng nhập tạm khóa do thử sai nhiều lần. Hãy thử lại sau 15 phút.', 'warning');
            redirect('login');
        }

        $s = db()->prepare('SELECT id,name,email,password_hash,role,is_active,auth_version,password_change_required FROM users WHERE email=?');
        $s->execute([$email]);
        $user = $s->fetch();
        if (!$user || !(int)$user['is_active'] || !password_verify($password, $user['password_hash'])) {
            $this->loginFailed($email, $key, $ipKey);
        }
        db()->prepare('DELETE FROM auth_login_attempts WHERE email_hash=? AND ip_hash=?')->execute([$key, $ipKey]);
        $this->claimGuestConversation((int)$user['id']);
        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['user'] = [
            'id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],
            'role'=>$user['role'],'is_active'=>(int)$user['is_active'],'auth_version'=>(int)$user['auth_version'],
            'password_change_required'=>(int)$user['password_change_required'],
        ];
        redirect('');
    }

    public function register(): void { render('auth/register'); }

    public function registerPost(): void
    {
        verify_csrf();
        $name = trim((string)($_POST['name'] ?? ''));
        $email = filter_var(mb_strtolower(trim((string)($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);
        $password = (string)($_POST['password'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !$email || mb_strlen($password) < 12 || mb_strlen($password) > 1024) {
            flash('Nhập tên hợp lệ, email đúng định dạng và mật khẩu từ 12 ký tự.', 'danger');
            redirect('register');
        }
        try {
            $s = db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');
            $s->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Tạo tài khoản thành công. Hãy đăng nhập.');
            redirect('login');
        } catch (PDOException $error) {
            if ($error->getCode() !== '23000') throw $error;
            flash('Email này đã được sử dụng.', 'danger');
            redirect('register');
        }
    }

    public function forgotPassword(): void { render('auth/forgot-password'); }

    public function forgotPasswordPost(): void
    {
        verify_csrf();
        $now = time();
        $history = array_values(array_filter((array)($_SESSION['_password_reset_requests'] ?? []), static fn($stamp) => (int)$stamp > $now - 3600));
        if (count($history) >= 5) {
            flash('Nếu email tồn tại e-mail hướng dẫn sẽ được gửi. Bạn hãy chờ trước khi yêu cầu lại.', 'success');
            redirect('forgot-password');
        }
        $history[] = $now;
        $_SESSION['_password_reset_requests'] = $history;
        $email = filter_var(mb_strtolower(trim((string)($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);
        if ($email) {
            $emailKey = hash('sha256', $email);
            $ipKey = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            db()->prepare('INSERT INTO auth_reset_attempts(email_hash,ip_hash,attempts,window_started) VALUES(?,?,1,NOW()) ON DUPLICATE KEY UPDATE attempts=IF(window_started<DATE_SUB(NOW(),INTERVAL 1 HOUR),1,attempts+1),window_started=IF(window_started<DATE_SUB(NOW(),INTERVAL 1 HOUR),NOW(),window_started)')->execute([$emailKey, $ipKey]);
            $limit = db()->prepare('SELECT attempts FROM auth_reset_attempts WHERE email_hash=? AND ip_hash=?');
            $limit->execute([$emailKey, $ipKey]);
            $withinLimit = (int)$limit->fetchColumn() <= 5;
            $s = db()->prepare('SELECT id FROM users WHERE email=? AND is_active=1');
            $s->execute([$email]);
            $userId = (int)$s->fetchColumn();
            if ($userId && $withinLimit) {
                $token = bin2hex(random_bytes(32));
                db()->beginTransaction();
                try {
                    db()->prepare('DELETE FROM password_reset_tokens WHERE user_id=?')->execute([$userId]);
                    db()->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 60 MINUTE))')
                        ->execute([$userId, hash('sha256', $token)]);
                    db()->commit();
                } catch (Throwable $error) {
                    if (db()->inTransaction()) db()->rollBack();
                    throw $error;
                }
                $baseUrl = rtrim((string)(getenv('APP_URL') ?: 'http://localhost' . APP_BASE), '/');
                $baseParts = parse_url($baseUrl);
                if ($baseParts && in_array(strtolower((string)($baseParts['scheme'] ?? '')), ['http','https'], true) && !empty($baseParts['host']) && !isset($baseParts['user']) && !isset($baseParts['pass'])) {
                    $link = $baseUrl . '/reset-password?token=' . rawurlencode($token);
                    $from = filter_var((string)getenv('MAIL_FROM'), FILTER_VALIDATE_EMAIL) ?: 'no-reply@showroomxe.local';
                    $headers = "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                    if (!@mail($email, 'Đặt lại mật khẩu Showroom Xe', "Mở liên kết sau để đặt mật khẩu mới (có hiệu lực 60 phút):\n\n{$link}\n\nNếu bạn không yêu cầu, hãy bỏ qua email này.", $headers)) {
                        error_log('Password reset email could not be delivered; configure PHP mail transport.');
                    }
                }
            }
        }
        flash('Nếu email tồn tại và đang hoạt động, hướng dẫn đặt lại mật khẩu sẽ được gửi đến hộp thư.', 'success');
        redirect('forgot-password');
    }

    public function resetPassword(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $valid = preg_match('/^[a-f0-9]{64}$/', $token) && $this->resetTokenExists($token);
        render('auth/reset-password', ['token'=>$valid ? $token : '', 'valid'=>$valid]);
    }

    public function resetPasswordPost(): void
    {
        verify_csrf();
        $token = trim((string)($_POST['token'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || mb_strlen($password) < 12 || mb_strlen($password) > 1024 || !hash_equals($password, $confirm)) {
            flash('Liên kết không hợp lệ hoặc mật khẩu chưa đạt yêu cầu.', 'danger');
            redirect('reset-password?token=' . rawurlencode($token));
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare('SELECT id,user_id FROM password_reset_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() FOR UPDATE');
            $s->execute([hash('sha256', $token)]);
            $reset = $s->fetch();
            if (!$reset) throw new RuntimeException('Liên kết đặt lại mật khẩu đã hết hạn hoặc đã được sử dụng.');
            $pdo->prepare('UPDATE users SET password_hash=?,auth_version=auth_version+1,password_change_required=0 WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
            $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE id=?')->execute([$reset['id']]);
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=?')->execute([$reset['user_id']]);
            $pdo->commit();
            $_SESSION = [];
            session_regenerate_id(true);
            unset($_SESSION['_csrf']);
            flash('Đã đổi mật khẩu. Đăng nhập lại bằng mật khẩu mới.');
            redirect('login');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($error->getMessage(), 'danger');
            redirect('reset-password?token=' . rawurlencode($token));
        }
    }

    public function logout(): void
    {
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('');
    }

    private function loginFailed(string $email, ?string $emailKey = null, ?string $ipKey = null): never
    {
        if ($emailKey === null) $emailKey = hash('sha256', $email);
        if ($ipKey === null) $ipKey = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        db()->prepare('INSERT INTO auth_login_attempts(email_hash,ip_hash,attempts,window_started,locked_until) VALUES(?,?,1,NOW(),NULL) ON DUPLICATE KEY UPDATE attempts=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,attempts+1),locked_until=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NULL,IF(attempts>=5,DATE_ADD(NOW(),INTERVAL 15 MINUTE),locked_until)),window_started=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NOW(),window_started)')
            ->execute([$emailKey, $ipKey]);
        flash('Email hoặc mật khẩu không đúng. Nếu thử sai 5 lần, đăng nhập sẽ tạm khóa 15 phút.', 'danger');
        redirect('login');
    }

    private function resetTokenExists(string $token): bool
    {
        $s = db()->prepare('SELECT 1 FROM password_reset_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW()');
        $s->execute([hash('sha256', $token)]);
        return (bool)$s->fetchColumn();
    }

    private function claimGuestConversation(int $userId): void
    {
        $guestKey = (string)($_SESSION['_chat_guest_key'] ?? '');
        if ($guestKey !== '' && preg_match('/^[a-f0-9]{64}$/', $guestKey)) {
            db()->prepare('UPDATE chat_conversations SET customer_id=? WHERE guest_key=? AND customer_id IS NULL')->execute([$userId, $guestKey]);
        }
        $_SESSION['_chat_guest_key'] = bin2hex(random_bytes(32));
    }
}
