<?php
final class ChatConversation
{
    private static bool $ready = false;

    public static function ensureSchema(): void
    {
        if (self::$ready) return;
        db()->exec("CREATE TABLE IF NOT EXISTS chat_conversations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            guest_key CHAR(64) NOT NULL,
            customer_id BIGINT UNSIGNED NULL,
            assigned_staff_id BIGINT UNSIGNED NULL,
            status ENUM('bot','waiting','active','closed') NOT NULL DEFAULT 'bot',
            customer_last_seen DATETIME NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_chat_guest (guest_key, updated_at),
            INDEX idx_chat_customer (customer_id, updated_at),
            INDEX idx_chat_staff (assigned_staff_id, status),
            FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS chat_messages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            conversation_id BIGINT UNSIGNED NOT NULL,
            sender_type ENUM('customer','bot','staff','system') NOT NULL,
            sender_id BIGINT UNSIGNED NULL,
            content TEXT NOT NULL,
            payload JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_chat_messages (conversation_id, id),
            FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $roleType = db()->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role'")->fetchColumn();
        if (is_string($roleType) && !str_contains($roleType, 'staff')) {
            db()->exec("ALTER TABLE users MODIFY role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer'");
        }
        $presenceColumn = db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='staff_last_seen'")->fetchColumn();
        if (!(int)$presenceColumn) db()->exec('ALTER TABLE users ADD staff_last_seen DATETIME NULL DEFAULT NULL');
        $customerPresence = db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chat_conversations' AND COLUMN_NAME='customer_last_seen'")->fetchColumn();
        if (!(int)$customerPresence) db()->exec('ALTER TABLE chat_conversations ADD customer_last_seen DATETIME NULL DEFAULT NULL');
        $cookieKey = (string)($_COOKIE['showroom_chat_key'] ?? '');
        $sessionKey = (string)($_SESSION['_chat_guest_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $cookieKey)) {
            $cookieKey = preg_match('/^[a-f0-9]{64}$/', $sessionKey) ? $sessionKey : bin2hex(random_bytes(32));
        }
        $_SESSION['_chat_guest_key'] = $cookieKey;
        self::writeGuestCookie($cookieKey);
        self::$ready = true;
    }

    private static function writeGuestCookie(string $key): void
    {
        if ((string)($_COOKIE['showroom_chat_key'] ?? '') === $key) return;
        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
        $path = defined('APP_BASE') && APP_BASE !== '' ? APP_BASE : '/';
        setcookie('showroom_chat_key', $key, [
            'expires' => time() + 31536000,
            'path' => $path,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['showroom_chat_key'] = $key;
    }

    public static function rotateGuestKey(): void
    {
        self::ensureSchema();
        $key = bin2hex(random_bytes(32));
        $_SESSION['_chat_guest_key'] = $key;
        self::writeGuestCookie($key);
    }

    public static function current(): array
    {
        self::ensureSchema();
        $userId = (int)(current_user()['id'] ?? 0);
        $guest = (string)$_SESSION['_chat_guest_key'];
        if ($userId) {
            $s = db()->prepare('SELECT * FROM chat_conversations WHERE customer_id=? ORDER BY updated_at DESC,id DESC LIMIT 1');
            $s->execute([$userId]);
        } else {
            $s = db()->prepare('SELECT * FROM chat_conversations WHERE guest_key=? AND customer_id IS NULL ORDER BY updated_at DESC,id DESC LIMIT 1');
            $s->execute([$guest]);
        }
        $conversation = $s->fetch();
        if (!$conversation) {
            db()->prepare('INSERT INTO chat_conversations(guest_key,customer_id,customer_last_seen) VALUES(?,?,NOW())')->execute([$guest, $userId ?: null]);
            $id = (int)db()->lastInsertId();
            $conversation = db()->query('SELECT * FROM chat_conversations WHERE id=' . $id)->fetch();
        }
        db()->prepare('UPDATE chat_conversations SET customer_last_seen=NOW() WHERE id=?')->execute([$conversation['id']]);
        return $conversation;
    }

    public static function add(int $conversationId, string $sender, ?int $senderId, string $content, ?array $payload = null): void
    {
        db()->prepare('INSERT INTO chat_messages(conversation_id,sender_type,sender_id,content,payload) VALUES(?,?,?,?,?)')
            ->execute([$conversationId, $sender, $senderId, $content, $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        db()->prepare('UPDATE chat_conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$conversationId]);
    }

    public static function history(array $conversation): array
    {
        $s = db()->prepare('SELECT m.id,m.sender_type,m.sender_id,m.content,m.payload,m.created_at,u.name sender_name FROM chat_messages m LEFT JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? ORDER BY m.id DESC LIMIT 200');
        $s->execute([$conversation['id']]);
        $rows = array_reverse($s->fetchAll());
        foreach ($rows as &$row) $row['payload'] = $row['payload'] ? json_decode($row['payload'], true) : null;
        return $rows;
    }

    public static function status(array $conversation): array
    {
        $staff = null;
        if ($conversation['assigned_staff_id']) {
            $s = db()->prepare('SELECT name FROM users WHERE id=?');
            $s->execute([$conversation['assigned_staff_id']]);
            $staff = $s->fetchColumn() ?: null;
        }
        return ['status'=>$conversation['status'], 'staff_name'=>$staff];
    }
}
