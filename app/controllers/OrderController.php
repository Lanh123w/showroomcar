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
                $paymentConfig = payment_config();
                $qrMode = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key='qr_fixed_amount_enabled'");
                $qrMode->execute();
                $fixedAmountEnabled = $qrMode->fetchColumn();
                if ($fixedAmountEnabled === false) $fixedAmountEnabled = '1';
                $qrAmount = $fixedAmountEnabled === '1' ? max(1, (int)($paymentConfig['fixed_amount'] ?? 2000)) : $total;
                $pdo->prepare("INSERT INTO payments(order_id,provider,transaction_code,amount,status) VALUES(?,'BANK_TRANSFER',?,?,'PENDING')")
                    ->execute([$orderId, 'BT' . strtoupper(bin2hex(random_bytes(5))), $qrAmount]);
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
}
