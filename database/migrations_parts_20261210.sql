CREATE TABLE IF NOT EXISTS parts(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sku VARCHAR(80) NOT NULL UNIQUE,
 category VARCHAR(100) NOT NULL,
 name VARCHAR(180) NOT NULL,
 brand VARCHAR(100) NOT NULL DEFAULT 'Aftermarket',
 vehicle_brand VARCHAR(80) NOT NULL,
 vehicle_model VARCHAR(100) NOT NULL,
 year_from SMALLINT NOT NULL DEFAULT 2020,
 year_to SMALLINT NOT NULL DEFAULT 2026,
 price BIGINT UNSIGNED NOT NULL,
 stock INT UNSIGNED NOT NULL DEFAULT 0,
 image_url VARCHAR(500) NOT NULL DEFAULT '',
 description TEXT NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_parts_brand(vehicle_brand),
 INDEX idx_parts_model(vehicle_model),
 INDEX idx_parts_category(category),
 INDEX idx_parts_price(price),
 INDEX idx_parts_active(is_active)
) ENGINE=InnoDB;

ALTER TABLE order_items
 ADD COLUMN part_id BIGINT UNSIGNED NULL AFTER car_id,
 ADD CONSTRAINT fk_order_item_part FOREIGN KEY (part_id) REFERENCES parts(id) ON DELETE SET NULL;
