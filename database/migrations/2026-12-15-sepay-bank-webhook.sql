-- Idempotency and audit records for incoming SePay bank-transfer webhooks.
CREATE TABLE IF NOT EXISTS sepay_bank_transactions (
    transaction_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    order_id BIGINT UNSIGNED NULL,
    account_number VARCHAR(80) NOT NULL DEFAULT '',
    transfer_amount BIGINT UNSIGNED NOT NULL,
    reference_code VARCHAR(100) NOT NULL DEFAULT '',
    transaction_content VARCHAR(500) NOT NULL DEFAULT '',
    outcome ENUM('MATCHED','UNMATCHED','REJECTED') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sepay_bank_order (order_id),
    CONSTRAINT fk_sepay_bank_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Normalize existing pending bank-transfer QR amounts to the full order total.
UPDATE payments p
JOIN orders o ON o.id = p.order_id
SET p.amount = o.total_amount
WHERE p.provider = 'BANK_TRANSFER'
  AND p.status = 'PENDING'
  AND o.payment_status IN ('UNPAID','PENDING')
  AND o.order_status IN ('PENDING_PAYMENT','PENDING_CONFIRMATION');
