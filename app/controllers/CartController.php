<?php
final class CartController
{
    public function index(): void
    {
        $items = [];
        $sum = 0;
        foreach ($_SESSION['parts_cart'] ?? [] as $id => $quantity) {
            $part = Part::find((int)$id);
            if (!$part) { unset($_SESSION['parts_cart'][$id]); continue; }
            $part['qty'] = min((int)$quantity, (int)$part['stock']);
            if ($part['qty'] < 1) { unset($_SESSION['parts_cart'][$id]); continue; }
            $_SESSION['parts_cart'][$id] = $part['qty'];
            $part['line'] = $part['qty'] * (int)$part['price'];
            $sum += $part['line'];
            $items[] = $part;
        }
        render('cart/index', ['items' => $items, 'sum' => $sum]);
    }

    public function add(): void
    {
        verify_csrf();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        $id = (int)($_POST['part_id'] ?? 0);
        $part = Part::find($id);
        if (!$part) {
            if ($wantsJson) { http_response_code(404); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error' => 'Không tìm thấy phụ tùng.'], JSON_UNESCAPED_UNICODE); return; }
            flash('Không tìm thấy phụ tùng.', 'danger');
            redirect('parts');
        }
        if ((int)$part['stock'] < 1) {
            if ($wantsJson) { http_response_code(409); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error' => 'Sản phẩm hiện đã hết hàng.'], JSON_UNESCAPED_UNICODE); return; }
            flash('Sản phẩm hiện đã hết hàng.', 'warning');
            redirect('part?id=' . $id);
        }
        $requested = max(1, min(10, (int)($_POST['quantity'] ?? 1)));
        $current = (int)($_SESSION['parts_cart'][$id] ?? 0);
        $_SESSION['parts_cart'][$id] = min(10, (int)$part['stock'], $current + $requested);
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Đã thêm phụ tùng vào giỏ hàng.',
                'quantity' => (int)$_SESSION['parts_cart'][$id],
                'added' => (int)$_SESSION['parts_cart'][$id] - $current,
                'cart_count' => array_sum(array_map('intval', $_SESSION['parts_cart'])),
                'part_name' => (string)$part['name'],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        flash('Đã thêm phụ tùng vào giỏ hàng.');
        $returnTo = (string)($_POST['return_to'] ?? 'parts');
        redirect(preg_match('/^part\?id=\d+$/', $returnTo) || $returnTo === 'parts' ? $returnTo : 'parts');
    }

    public function update(): void
    {
        verify_csrf();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        $id = (int)($_POST['part_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        if ($quantity < 1) {
            if ($wantsJson) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Số lượng phải lớn hơn 0.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            unset($_SESSION['parts_cart'][$id]);
            flash('Đã xóa phụ tùng khỏi giỏ hàng.');
            redirect('cart');
        }
        $part = Part::find($id);
        if (!$part || (int)$part['stock'] < 1) {
            if ($wantsJson) {
                http_response_code(404);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Phụ tùng không tồn tại hoặc đã hết hàng.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            unset($_SESSION['parts_cart'][$id]);
            flash('Phụ tùng đã hết hàng và được xóa khỏi giỏ.', 'warning');
            redirect('cart');
        }
        $quantity = min(10, (int)$part['stock'], $quantity);
        $_SESSION['parts_cart'][$id] = $quantity;
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'quantity' => $quantity,
                'max_quantity' => min(10, (int)$part['stock']),
                'unit_price' => (int)$part['price'],
                'line_total' => $quantity * (int)$part['price'],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        flash('Đã cập nhật số lượng.');
        redirect('cart');
    }

    public function remove(): void
    {
        verify_csrf();
        unset($_SESSION['parts_cart'][(int)($_POST['part_id'] ?? 0)]);
        flash('Đã xóa phụ tùng khỏi giỏ hàng.');
        redirect('cart');
    }
}
