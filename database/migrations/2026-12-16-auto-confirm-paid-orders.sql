-- Set already-paid SePay and bank-transfer orders to confirmed.
-- Run once on the production database to reconcile paid orders created before
-- the automatic confirmation behavior was added.
INSERT INTO order_status_history (order_id, status, note)
SELECT id, 'CONFIRMED', 'Tự động xác nhận đơn đã thanh toán qua SePay/chuyển khoản'
FROM orders
WHERE payment_status = 'PAID'
  AND payment_method IN ('SEPAY', 'BANK_TRANSFER')
  AND order_status = 'PENDING_CONFIRMATION';

UPDATE orders
SET order_status = 'CONFIRMED'
WHERE payment_status = 'PAID'
  AND payment_method IN ('SEPAY', 'BANK_TRANSFER')
  AND order_status = 'PENDING_CONFIRMATION';
