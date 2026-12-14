-- Persistent bank QR image for serverless deployments such as Vercel.
CREATE TABLE IF NOT EXISTS payment_qr_images (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    mime_type VARCHAR(30) NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
