<?php
final class AuthController
{
    public function login(): void { render('auth/login'); }

    public function googleStart(): void
    {
        $config = $this->googleConfig();
        if ($config['client_id'] === '' || $config['client_secret'] === '') {
            flash('Google Login chưa được cấu hình trên website này. Trên Vercel, thêm GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET và APP_URL trong Project Settings → Environment Variables, sau đó tạo deployment mới. Redirect URI trong Google Cloud phải là https://<domain>/auth/google/callback.', 'warning');
            redirect('login');
        }
        $state = bin2hex(random_bytes(32));
        $_SESSION['_google_oauth'] = ['state'=>$state, 'created'=>time()];
        $query = http_build_query([
            'client_id'=>$config['client_id'], 'redirect_uri'=>$config['redirect_uri'],
            'response_type'=>'code', 'scope'=>'openid email profile', 'state'=>$state,
            'prompt'=>'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query, true, 302);
        exit;
    }

    public function googleCallback(): void
    {
        $pending = $_SESSION['_google_oauth'] ?? null;
        unset($_SESSION['_google_oauth']);
        $state = (string)($_GET['state'] ?? '');
        if (!is_array($pending) || !isset($pending['state'], $pending['created']) || time() - (int)$pending['created'] > 600 || !hash_equals((string)$pending['state'], $state)) {
            flash('Phiên đăng nhập Google không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.', 'danger');
            redirect('login');
        }
        if (isset($_GET['error']) || empty($_GET['code'])) {
            flash('Bạn đã hủy đăng nhập Google hoặc Google không thể xác thực lúc này.', 'warning');
            redirect('login');
        }
        $config = $this->googleConfig();
        try {
            $token = $this->googleRequest('https://oauth2.googleapis.com/token', [
                'code'=>(string)$_GET['code'], 'client_id'=>$config['client_id'],
                'client_secret'=>$config['client_secret'], 'redirect_uri'=>$config['redirect_uri'],
                'grant_type'=>'authorization_code',
            ]);
            $accessToken = (string)($token['access_token'] ?? '');
            if ($accessToken === '') throw new RuntimeException('Google token missing');
            $profile = $this->googleRequest('https://openidconnect.googleapis.com/v1/userinfo', [], $accessToken);
            $subject = trim((string)($profile['sub'] ?? ''));
            $email = mb_strtolower(trim((string)($profile['email'] ?? '')));
            $name = trim((string)($profile['name'] ?? ''));
            if ($subject === '' || strlen($subject) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($profile['email_verified'] ?? false, [true, 1, 'true'], true)) {
                throw new RuntimeException('Google profile not verified');
            }
            if (mb_strlen($name) < 2) $name = strstr($email, '@', true) ?: 'Khách hàng';
            $name = mb_substr($name, 0, 120);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $find = $pdo->prepare('SELECT id,name,email,role,is_active,auth_version,password_change_required,google_subject FROM users WHERE google_subject=? LIMIT 1 FOR UPDATE');
                $find->execute([$subject]);
                $user = $find->fetch();
                if (!$user) {
                    $find = $pdo->prepare('SELECT id,name,email,role,is_active,auth_version,password_change_required,google_subject FROM users WHERE email=? LIMIT 1 FOR UPDATE');
                    $find->execute([$email]);
                    $user = $find->fetch();
                }
                if ($user) {
                    if (!(int)$user['is_active']) throw new RuntimeException('Account disabled');
                    if (!empty($user['google_subject']) && !hash_equals((string)$user['google_subject'], $subject)) throw new RuntimeException('Email already linked to another Google account');
                    $emailDomain = strtolower((string)substr(strrchr($email, '@') ?: '', 1));
                    $hostedDomain = strtolower(trim((string)($profile['hd'] ?? '')));
                    if (empty($user['google_subject']) && $emailDomain !== 'gmail.com' && ($hostedDomain === '' || !hash_equals($emailDomain, $hostedDomain))) {
                        throw new RuntimeException('Existing account requires a Google-controlled email domain');
                    }
                    $pdo->prepare('UPDATE users SET google_subject=COALESCE(google_subject,?) WHERE id=?')->execute([$subject, $user['id']]);
                } else {
                    $randomPassword = bin2hex(random_bytes(32));
                    $pdo->prepare('INSERT INTO users(name,email,password_hash,google_subject) VALUES(?,?,?,?)')->execute([$name, $email, password_hash($randomPassword, PASSWORD_DEFAULT), $subject]);
                    $find = $pdo->prepare('SELECT id,name,email,role,is_active,auth_version,password_change_required FROM users WHERE id=?');
                    $find->execute([(int)$pdo->lastInsertId()]);
                    $user = $find->fetch();
                }
                if (!empty($user['google_subject']) && (string)$user['google_subject'] !== $subject) throw new RuntimeException('Google account already linked');
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $error;
            }
            $this->claimGuestConversation((int)$user['id']);
            session_regenerate_id(true);
            unset($_SESSION['_csrf']);
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['user'] = [
                'id'=>(int)$user['id'], 'name'=>$user['name'], 'email'=>$user['email'],
                'role'=>$user['role'], 'is_active'=>(int)$user['is_active'],
                'auth_version'=>(int)$user['auth_version'],
                'password_change_required'=>(int)$user['password_change_required'],
            ];
            redirect('');
        } catch (Throwable $error) {
            error_log('Google OAuth sign-in failed: ' . $error->getMessage());
            flash('Không thể đăng nhập Google. Hãy thử lại hoặc dùng email và mật khẩu.', 'danger');
            redirect('login');
        }
    }

    private function googleConfig(): array
    {
        $path = ROOT . '/config/google.local.php';
        $config = is_file($path) ? require $path : require ROOT . '/config/google.example.php';
        $base = rtrim((string)(getenv('APP_URL') ?: 'http://localhost' . APP_BASE), '/');
        return [
            'client_id'=>trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ($config['client_id'] ?? ''))),
            'client_secret'=>trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: ($config['client_secret'] ?? ''))),
            'redirect_uri'=>rtrim($base, '/') . '/auth/google/callback',
        ];
    }

    private function googleRequest(string $url, array $form = [], string $accessToken = ''): array
    {
        if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL extension is required');
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($accessToken !== '') $headers[] = 'Authorization: Bearer ' . $accessToken;
        $options = [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>12, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_HTTPHEADER=>$headers];
        if ($form) { $options[CURLOPT_POST]=true; $options[CURLOPT_POSTFIELDS]=http_build_query($form); }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (!is_string($body) || $status < 200 || $status >= 300) throw new RuntimeException('Google endpoint returned HTTP ' . $status);
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) throw new RuntimeException('Invalid Google response');
        return $decoded;
    }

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
        $attempt = db()->prepare('SELECT attempts,locked_until,GREATEST(0,TIMESTAMPDIFF(SECOND,NOW(),locked_until)) remaining_seconds FROM auth_login_attempts WHERE email_hash=? AND ip_hash=?');
        $attempt->execute([$key, $ipKey]);
        $state = $attempt->fetch();
        if ($state && $state['locked_until'] && strtotime($state['locked_until']) > time()) {
            $seconds = max(1, (int)$state['remaining_seconds']);
            $wait = $seconds >= 60 ? ceil($seconds / 60) . ' phút' : $seconds . ' giây';
            flash('Đăng nhập tạm khóa do nhập sai quá nhiều lần. Vui lòng thử lại sau ' . $wait . '.', 'warning');
            redirect('login');
        }
        if ($state && $state['locked_until'] && strtotime($state['locked_until']) <= time()) {
            db()->prepare('DELETE FROM auth_login_attempts WHERE email_hash=? AND ip_hash=?')->execute([$key, $ipKey]);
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
                    try {
                        Mailer::send(
                            $email,
                            'Đặt lại mật khẩu Showroom Xe',
                            "Xin chào,\n\nBạn vừa yêu cầu đặt lại mật khẩu. Mở liên kết sau trong vòng 60 phút để tạo mật khẩu mới:\n\n{$link}\n\nNếu bạn không yêu cầu thao tác này, hãy bỏ qua email. Tài khoản của bạn vẫn an toàn."
                        );
                    } catch (Throwable $error) {
                        error_log('Password reset email could not be delivered: ' . $error->getMessage());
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
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_array($sessionUser) && in_array(($sessionUser['role'] ?? ''), ['staff','admin'], true)) {
            db()->prepare('UPDATE users SET staff_last_seen=NULL WHERE id=?')->execute([(int)$sessionUser['id']]);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login');
    }

    private function loginFailed(string $email, ?string $emailKey = null, ?string $ipKey = null): never
    {
        if ($emailKey === null) $emailKey = hash('sha256', $email);
        if ($ipKey === null) $ipKey = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        db()->prepare('INSERT INTO auth_login_attempts(email_hash,ip_hash,attempts,window_started,locked_until) VALUES(?,?,1,NOW(),NULL) ON DUPLICATE KEY UPDATE locked_until=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NULL,IF(attempts>=4,DATE_ADD(NOW(),INTERVAL 5 MINUTE),locked_until)),attempts=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,attempts+1),window_started=IF(window_started<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NOW(),window_started)')
            ->execute([$emailKey, $ipKey]);
        $state = db()->prepare('SELECT attempts FROM auth_login_attempts WHERE email_hash=? AND ip_hash=?');
        $state->execute([$emailKey, $ipKey]);
        $attempts = (int)$state->fetchColumn();
        if ($attempts >= 5) {
            flash('Bạn đã nhập sai 5 lần. Đăng nhập tạm khóa trong 5 phút.', 'danger');
        } else {
            flash('Email hoặc mật khẩu không đúng. Bạn còn ' . (5 - $attempts) . ' lần thử trước khi bị khóa 5 phút.', 'danger');
        }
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
        ChatConversation::ensureSchema();
        $guestKey = (string)($_SESSION['_chat_guest_key'] ?? '');
        if ($guestKey !== '' && preg_match('/^[a-f0-9]{64}$/', $guestKey)) {
            db()->prepare('UPDATE chat_conversations SET customer_id=? WHERE guest_key=? AND customer_id IS NULL')->execute([$userId, $guestKey]);
        }
        ChatConversation::rotateGuestKey();
    }
}
