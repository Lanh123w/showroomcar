<?php
final class StaffController
{
    public function chats(): void
    {
        require_staff();
        ChatConversation::ensureSchema();
        render('staff/chats');
    }

    public function poll(): void
    {
        $user = require_staff();
        ChatConversation::ensureSchema();
        header('Content-Type: application/json; charset=utf-8');
        $pdo = db();
        $pdo->prepare('UPDATE users SET staff_last_seen=NOW() WHERE id=?')->execute([$user['id']]);
        $pdo->exec("UPDATE chat_conversations c LEFT JOIN users u ON u.id=c.assigned_staff_id SET c.assigned_staff_id=NULL,c.status='waiting' WHERE c.status='active' AND (u.id IS NULL OR u.is_active=0 OR u.role NOT IN ('staff','admin') OR u.staff_last_seen IS NULL OR u.staff_last_seen<DATE_SUB(NOW(),INTERVAL 45 SECOND) OR c.customer_last_seen IS NULL OR c.customer_last_seen<DATE_SUB(NOW(),INTERVAL 120 SECOND))");
        $pdo->beginTransaction();
        try {
            // Serialize polling/claim actions for each advisor so one person cannot be assigned two active chats.
            $lock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $lock->execute([$user['id']]);
            $busy = $pdo->prepare("SELECT COUNT(*) FROM chat_conversations WHERE assigned_staff_id=? AND status='active'");
            $busy->execute([$user['id']]);
            if (!(int)$busy->fetchColumn()) {
                $next = $pdo->query("SELECT id FROM chat_conversations WHERE status='waiting' ORDER BY created_at,id LIMIT 1 FOR UPDATE")->fetchColumn();
                if ($next) {
                    $assign = $pdo->prepare("UPDATE chat_conversations SET assigned_staff_id=?,status='active' WHERE id=? AND status='waiting'");
                    $assign->execute([$user['id'], $next]);
                    if ($assign->rowCount()) ChatConversation::add((int)$next, 'system', null, 'Cuộc trò chuyện đã được kết nối với nhân viên.');
                }
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        $sql = "SELECT c.id,c.status,c.updated_at,COALESCE(u.name,'Khách chưa đăng nhập') customer FROM chat_conversations c LEFT JOIN users u ON u.id=c.customer_id WHERE c.status IN ('waiting','active')";
        if ($user['role'] !== 'admin') $sql .= ' AND (c.assigned_staff_id=' . (int)$user['id'] . " OR c.status='waiting')";
        $sql .= ' ORDER BY (c.status="active") DESC,c.updated_at ASC';
        echo json_encode(['conversations'=>$pdo->query($sql)->fetchAll()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function messages(): void
    {
        $user = require_staff();
        ChatConversation::ensureSchema();
        header('Content-Type: application/json; charset=utf-8');
        $conversation = $this->accessible((int)($_GET['id'] ?? 0), $user);
        if (!$conversation) {
            http_response_code(404);
            echo json_encode(['error'=>'Không tìm thấy cuộc trò chuyện.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $customer = 'Khách chưa đăng nhập';
        if ($conversation['customer_id']) {
            $s = db()->prepare('SELECT name FROM users WHERE id=?');
            $s->execute([$conversation['customer_id']]);
            $customer = (string)($s->fetchColumn() ?: $customer);
        }
        echo json_encode(['conversation'=>$conversation,'customer'=>$customer,'messages'=>ChatConversation::history($conversation)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function claim(): void
    {
        $user = require_staff();
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $lock->execute([$user['id']]);
            $busy = $pdo->prepare("SELECT COUNT(*) FROM chat_conversations WHERE assigned_staff_id=? AND status='active'");
            $busy->execute([$user['id']]);
            if ((int)$busy->fetchColumn()) {
                $pdo->rollBack();
                flash('Bạn đang phụ trách một khách hàng. Hãy kết thúc cuộc trò chuyện hiện tại trước.', 'warning');
                redirect('staff/chats');
            }
            $claim = $pdo->prepare("UPDATE chat_conversations SET assigned_staff_id=?,status='active' WHERE id=? AND status='waiting'");
            $claim->execute([$user['id'], $id]);
            $claimed = $claim->rowCount() === 1;
            if ($claimed) ChatConversation::add($id, 'system', null, 'Nhân viên đã tham gia tư vấn.');
            $pdo->commit();
            flash($claimed ? 'Đã kết nối với khách hàng.' : 'Cuộc trò chuyện đã được nhận bởi nhân viên khác.', $claimed ? 'success' : 'warning');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        redirect('staff/chats');
    }

    public function reply(): void
    {
        $user = require_staff();
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $message = trim((string)($_POST['message'] ?? ''));
        $conversation = $this->accessible($id, $user);
        if (!$conversation || $conversation['status'] !== 'active' || ($user['role'] !== 'admin' && (int)$conversation['assigned_staff_id'] !== (int)$user['id'])) {
            http_response_code(403);
            exit('Không được phép trả lời cuộc trò chuyện này.');
        }
        if ($message === '' || mb_strlen($message) > 2000) {
            http_response_code(422);
            exit('Tin nhắn phải có từ 1 đến 2000 ký tự.');
        }
        ChatConversation::add($id, 'staff', (int)$user['id'], $message);
        flash('Đã gửi phản hồi.');
        redirect('staff/chats?id=' . $id);
    }

    public function close(): void
    {
        $user = require_staff();
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $conversation = $this->accessible($id, $user);
        if (!$conversation || ($user['role'] !== 'admin' && (int)$conversation['assigned_staff_id'] !== (int)$user['id'])) {
            http_response_code(403);
            exit('Không được phép kết thúc cuộc trò chuyện này.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE chat_conversations SET status='closed',assigned_staff_id=NULL WHERE id=? AND status='active'")->execute([$id]);
            ChatConversation::add($id, 'system', null, 'Nhân viên đã kết thúc buổi tư vấn.');
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        flash('Đã kết thúc cuộc trò chuyện.');
        redirect('staff/chats');
    }

    private function accessible(int $id, array $user): ?array
    {
        $s = db()->prepare('SELECT * FROM chat_conversations WHERE id=?');
        $s->execute([$id]);
        $conversation = $s->fetch();
        if (!$conversation || ($user['role'] !== 'admin' && (int)$conversation['assigned_staff_id'] !== (int)$user['id'] && $conversation['status'] !== 'waiting')) return null;
        return $conversation;
    }
}
