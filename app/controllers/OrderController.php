<?php
final class OrderController
{
    public function checkout(): void
    {
        require_login();
        redirect('cart');
    }

    public function place(): void
    {
        $user = require_login();
        verify_csrf();
        $cart = array_filter($_SESSION['parts_cart'] ?? [], static fn($quantity) => (int)$quantity > 0);
        if (!$cart) { flash('Giỏ phụ tùng đang trống.', 'warning'); redirect('parts'); }
        $buyerName = trim((string)($_POST['buyer_name'] ?? $user['name']));
        $buyerPhone = trim((string)($_POST['buyer_phone'] ?? ''));
        if ($buyerName === '' || mb_strlen($buyerName) > 120 || !preg_match('/^0\d{9}$/', $buyerPhone)) {
            flash('Vui lòng nhập họ tên và số điện thoại đúng 10 chữ số.', 'danger');
            redirect('cart');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $total = 0;
            $rows = [];
            $select = $pdo->prepare('SELECT id,name,price,stock FROM parts WHERE id=? AND is_active=1 FOR UPDATE');
            foreach ($cart as $id => $quantity) {
                $quantity = min(10, (int)$quantity);
                $select->execute([(int)$id]);
                $part = $select->fetch();
                if (!$part || (int)$part['stock'] < $quantity) throw new RuntimeException('Một phụ tùng trong giỏ đã hết hoặc không đủ tồn kho.');
                $total += (int)$part['price'] * $quantity;
                $rows[] = [$part, $quantity];
            }

            $code = 'SP' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $requestedMethod = (string)($_POST['payment_method'] ?? '');
            $method = in_array($requestedMethod, ['BANK_TRANSFER', 'SEPAY'], true) ? $requestedMethod : 'SHOWROOM';
            $initial = in_array($method, ['BANK_TRANSFER', 'SEPAY'], true) ? 'PENDING_PAYMENT' : 'PENDING_CONFIRMATION';
            $bankTransferAmount = $total;
            if ($method === 'BANK_TRANSFER') {
                $qrSettings = $pdo->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('qr_fixed_amount_enabled','receive_qr_default_amount')")->fetchAll(PDO::FETCH_KEY_PAIR);
                $fixedAmount = (int)($qrSettings['receive_qr_default_amount'] ?? 50000);
                if (($qrSettings['qr_fixed_amount_enabled'] ?? '0') === '1' && in_array($fixedAmount, [50000, 100000, 200000], true)) {
                    // The configured QR amount is the payment target for this order.
                    $bankTransferAmount = min($total, $fixedAmount);
                }
            }
            $statement = $pdo->prepare("INSERT INTO orders(user_id,order_code,total_amount,order_status,payment_status,payment_method,buyer_name,buyer_phone) VALUES(?,?,?,?,'UNPAID',?,?,?)");
            $statement->execute([$user['id'], $code, $total, $initial, $method, $buyerName, $buyerPhone]);
            $orderId = (int)$pdo->lastInsertId();
            $insertItem = $pdo->prepare('INSERT INTO order_items(order_id,car_id,part_id,car_name,quantity,unit_price) VALUES(?,NULL,?,?,?,?)');
            $decreaseStock = $pdo->prepare('UPDATE parts SET stock=stock-? WHERE id=?');
            foreach ($rows as [$part, $quantity]) {
                $insertItem->execute([$orderId, $part['id'], $part['name'], $quantity, $part['price']]);
                $decreaseStock->execute([$quantity, $part['id']]);
            }
            $pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([$orderId, $initial, 'Khởi tạo đơn phụ tùng']);
            if ($method === 'BANK_TRANSFER') {
                $pdo->prepare("INSERT INTO payments(order_id,provider,transaction_code,amount,status) VALUES(?,'BANK_TRANSFER',?,?,'PENDING')")
                    ->execute([$orderId, 'BT' . strtoupper(bin2hex(random_bytes(5))), $bankTransferAmount]);
            } elseif ($method === 'SEPAY') {
                $pdo->prepare("INSERT INTO payments(order_id,provider,transaction_code,amount,status) VALUES(?,'SEPAY',?,?,'PENDING')")
                    ->execute([$orderId, $code, $total]);
            }
            $pdo->commit();
            $_SESSION['parts_cart'] = [];
            redirect($method === 'BANK_TRANSFER' ? 'bank-transfer?order=' . $orderId : ($method === 'SEPAY' ? 'sepay/checkout?order=' . $orderId : 'orders'));
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($error->getMessage(), 'danger');
            redirect('cart');
        }
    }

    public function mine(): void
    {
        $user = require_login();
        $statement = db()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');
        $statement->execute([$user['id']]);
        render('orders/index', ['orders' => $statement->fetchAll()]);
    }

    public function statusFeed(): void
    {
        $user = current_user();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Vui lòng đăng nhập lại.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $statement = db()->prepare("SELECT o.id,o.order_status,o.payment_status,
            (SELECT p.amount FROM payments p WHERE p.order_id=o.id AND p.provider='BANK_TRANSFER' ORDER BY p.id DESC LIMIT 1) AS bank_transfer_amount
            FROM orders o WHERE o.user_id=? ORDER BY o.created_at DESC");
        $statement->execute([$user['id']]);
        $orders = array_map(static fn(array $order): array => [
            'id' => (int)$order['id'],
            'order_status' => $order['order_status'],
            'order_status_label' => order_status_label((string)$order['order_status']),
            'payment_status' => $order['payment_status'],
            'payment_status_label' => payment_status_label((string)$order['payment_status']),
            'bank_transfer_amount' => $order['bank_transfer_amount'] === null ? null : (int)$order['bank_transfer_amount'],
        ], $statement->fetchAll());
        echo json_encode(['orders' => $orders], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
