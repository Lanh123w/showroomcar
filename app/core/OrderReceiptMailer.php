<?php
declare(strict_types=1);

final class OrderReceiptMailer
{
    public static function sendPaidOrder(int $orderId): void
    {
        $pdo = db();
        $statement = $pdo->prepare(
            'SELECT o.*, u.email, u.name customer_name,
                    (SELECT p.processed_at FROM payments p WHERE p.order_id=o.id AND p.status=\'SUCCESS\' ORDER BY p.id DESC LIMIT 1) paid_at,
                    (SELECT p.amount FROM payments p WHERE p.order_id=o.id AND p.status=\'SUCCESS\' ORDER BY p.id DESC LIMIT 1) paid_amount
             FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=? AND o.payment_status=\'PAID\' LIMIT 1'
        );
        $statement->execute([$orderId]);
        $order = $statement->fetch();
        if (!$order || !filter_var($order['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Không tìm thấy email hợp lệ của khách hàng cho đơn hàng đã thanh toán.');
        }

        $itemsStatement = $pdo->prepare(
            'SELECT oi.car_name, oi.quantity, oi.unit_price, p.sku, p.image_url, p.description
             FROM order_items oi LEFT JOIN parts p ON p.id=oi.part_id
             WHERE oi.order_id=? AND oi.part_id IS NOT NULL ORDER BY oi.id'
        );
        $itemsStatement->execute([$orderId]);
        $items = $itemsStatement->fetchAll();
        if (!$items) return;

        $paidAt = $order['paid_at'] ?: $order['created_at'];
        $paidAtLabel = date('d/m/Y H:i', strtotime((string)$paidAt));
        $method = payment_method_label((string)$order['payment_method']);
        $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lines = [
            'Xin chào ' . $order['buyer_name'] . ',', '',
            'Showroom XE xác nhận đã nhận thanh toán cho đơn phụ kiện ' . $order['order_code'] . '.',
            'Thời gian thanh toán: ' . $paidAtLabel,
            'Hình thức thanh toán: ' . $method, '', 'PHỤ KIỆN ĐÃ MUA',
        ];
        $embeddedImages = [];
        $itemHtml = '';
        foreach ($items as $index => $item) {
            $quantity = (int)$item['quantity'];
            $unitPrice = (int)$item['unit_price'];
            $lineTotal = $unitPrice * $quantity;
            $sku = (string)($item['sku'] ?? '');
            $title = (string)$item['car_name'];
            $lines[] = '- ' . $title . ($sku !== '' ? ' (Mã: ' . $sku . ')' : '');
            $lines[] = '  Số lượng: ' . $quantity . ' | Đơn giá: ' . number_format($unitPrice, 0, ',', '.') . ' đ | Thành tiền: ' . number_format($lineTotal, 0, ',', '.') . ' đ';

            $imageHtml = '';
            $imageUrl = trim((string)($item['image_url'] ?? ''));
            if ($imageUrl !== '' && preg_match('~^https?://~i', $imageUrl)) {
                $imageHtml = '<img src="' . $escape($imageUrl) . '" alt="' . $escape($title) . '" width="96" style="display:block;width:96px;height:76px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">';
            } elseif ($imageUrl !== '' && str_starts_with($imageUrl, '/')) {
                $localPath = realpath(ROOT . '/' . ltrim($imageUrl, '/'));
                $rootPath = realpath(ROOT);
                if ($localPath && $rootPath && str_starts_with($localPath, $rootPath . DIRECTORY_SEPARATOR) && is_file($localPath)) {
                    $cid = 'part-' . $orderId . '-' . $index . '@showroomxe';
                    $embeddedImages[] = ['path' => $localPath, 'cid' => $cid, 'name' => basename($localPath)];
                    $imageHtml = '<img src="cid:' . $escape($cid) . '" alt="' . $escape($title) . '" width="96" style="display:block;width:96px;height:76px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">';
                }
            }
            $itemHtml .= '<tr><td style="padding:14px 10px;border-bottom:1px solid #e5e7eb;vertical-align:middle;width:112px">' . ($imageHtml ?: '<div style="width:96px;height:76px;background:#f1f5f9;border-radius:8px"></div>') . '</td><td style="padding:14px 10px;border-bottom:1px solid #e5e7eb"><strong>' . $escape($title) . '</strong>' . ($sku !== '' ? '<br><span style="color:#64748b;font-size:13px">Mã: ' . $escape($sku) . '</span>' : '') . '<br><span style="color:#475569;font-size:14px">Số lượng: ' . $quantity . ' · Đơn giá: ' . number_format($unitPrice, 0, ',', '.') . ' đ</span></td><td style="padding:14px 10px;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap"><strong>' . number_format($lineTotal, 0, ',', '.') . ' đ</strong></td></tr>';
        }

        $total = number_format((int)$order['total_amount'], 0, ',', '.') . ' đ';
        $paidAmount = number_format((int)($order['paid_amount'] ?? $order['total_amount']), 0, ',', '.') . ' đ';
        $warranty = 'Thời hạn và điều kiện bảo hành phụ thuộc chính sách của nhà sản xuất/nhà cung cấp cho từng phụ kiện. Vui lòng giữ email này và liên hệ showroom để xác nhận thời hạn áp dụng theo mã sản phẩm; không áp dụng thời hạn bảo hành chung nếu sản phẩm không được nhà cung cấp bảo hành.';
        $lines[] = '';
        $lines[] = 'Giá trị đơn hàng: ' . $total;
        $lines[] = 'Số tiền đã nhận: ' . $paidAmount;
        $lines[] = '';
        $lines[] = 'BẢO HÀNH';
        $lines[] = $warranty;
        $lines[] = '';
        $lines[] = 'Cảm ơn bạn đã mua hàng tại Showroom XE.';

        $html = '<!doctype html><html lang="vi"><body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#102a3a"><div style="max-width:680px;margin:24px auto;padding:28px;background:#fff;border-radius:14px"><h2 style="margin:0 0 18px;color:#102a3a">Xác nhận thanh toán</h2><p>Xin chào <strong>' . $escape($order['buyer_name']) . '</strong>,</p><p>Showroom XE đã nhận thanh toán cho đơn phụ kiện <strong>' . $escape($order['order_code']) . '</strong>.</p><p style="line-height:1.8;color:#475569;margin-bottom:24px">Thời gian thanh toán: ' . $escape($paidAtLabel) . '<br>Hình thức thanh toán: ' . $escape($method) . '</p><h3 style="font-size:17px">Phụ kiện đã mua</h3><table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse">' . $itemHtml . '</table><p style="text-align:right;font-size:16px;margin:22px 0;line-height:1.8"><strong>Giá trị đơn hàng: ' . $escape($total) . '</strong><br><strong>Số tiền đã nhận: ' . $escape($paidAmount) . '</strong></p><div style="padding:16px;background:#f8fafc;border-radius:10px"><strong>Bảo hành</strong><p style="margin:8px 0 0;line-height:1.6;color:#475569">' . $escape($warranty) . '</p></div><p style="margin-top:24px">Cảm ơn bạn đã mua hàng tại Showroom XE.</p></div></body></html>';
        Mailer::send((string)$order['email'], 'Xác nhận thanh toán đơn phụ kiện ' . $order['order_code'], implode("\n", $lines), $html, $embeddedImages);
    }
}
