<?php
final class DatabaseSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $query = db()->prepare('SELECT session_data FROM app_sessions WHERE session_id=? AND expires_at>NOW()');
        $query->execute([$id]);
        $data = $query->fetchColumn();
        return is_string($data) ? $data : '';
    }

    public function write(string $id, string $data): bool
    {
        $ttl = max(60, (int)ini_get('session.gc_maxlifetime'));
        $query = db()->prepare("INSERT INTO app_sessions(session_id,session_data,expires_at) VALUES(?,?,DATE_ADD(NOW(), INTERVAL {$ttl} SECOND)) ON DUPLICATE KEY UPDATE session_data=VALUES(session_data),expires_at=VALUES(expires_at)");
        return $query->execute([$id, $data]);
    }

    public function destroy(string $id): bool
    {
        return db()->prepare('DELETE FROM app_sessions WHERE session_id=?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = db()->prepare('DELETE FROM app_sessions WHERE expires_at<=NOW()');
        return $query->execute() ? $query->rowCount() : false;
    }
}
