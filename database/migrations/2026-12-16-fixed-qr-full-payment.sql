-- A successful transfer for the configured QR amount completes the payment,
-- including orders recorded as PARTIAL by the earlier deposit behavior.
START TRANSACTION;

INSERT INTO order_status_history (order_id, status, note)
SELECT o.id, 'CONFIRMED', 'Cập nhật quy tắc QR cố định: khoản đã nhận được tính là thanh toán hoàn tất'
FROM orders o
WHERE o.payment_method = 'BANK_TRANSFER'
  AND o.payment_status = 'PARTIAL'
  AND o.order_status = 'PENDING_CONFIRMATION'
  AND EXISTS (
      SELECT 1
      FROM payments p
      WHERE p.order_id = o.id
        AND p.provider = 'BANK_TRANSFER'
        AND p.status = 'SUCCESS'
  )
  AND NOT EXISTS (
      SELECT 1
      FROM order_status_history h
      WHERE h.order_id = o.id
        AND h.status = 'CONFIRMED'
        AND h.note = 'Cập nhật quy tắc QR cố định: khoản đã nhận được tính là thanh toán hoàn tất'
  );

UPDATE orders o
SET o.payment_status = 'PAID',
    o.order_status = 'CONFIRMED'
WHERE o.payment_method = 'BANK_TRANSFER'
  AND o.payment_status = 'PARTIAL'
  AND o.order_status = 'PENDING_CONFIRMATION'
  AND EXISTS (
      SELECT 1
      FROM payments p
      WHERE p.order_id = o.id
        AND p.provider = 'BANK_TRANSFER'
        AND p.status = 'SUCCESS'
  );

COMMIT;
