<?php
declare(strict_types=1);

$config = require dirname(__DIR__) . '/config/database.php';
$pdo = new PDO(
    'mysql:host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8mb4',
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->exec("CREATE TABLE IF NOT EXISTS parts(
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
) ENGINE=InnoDB");

$column = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='part_id'")->fetchColumn();
if (!(int)$column) $pdo->exec('ALTER TABLE order_items ADD COLUMN part_id BIGINT UNSIGNED NULL AFTER car_id');
$constraint = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND CONSTRAINT_NAME='fk_order_item_part'")->fetchColumn();
if (!(int)$constraint) $pdo->exec('ALTER TABLE order_items ADD CONSTRAINT fk_order_item_part FOREIGN KEY (part_id) REFERENCES parts(id) ON DELETE SET NULL');

$seed = file_get_contents(__DIR__ . '/parts_seed.sql');
if ($seed === false) throw new RuntimeException('Could not read parts_seed.sql');
foreach (preg_split('/;\s*\R/', $seed) ?: [] as $statement) {
    if (trim($statement) !== '') $pdo->exec($statement);
}

echo 'Parts catalog is ready. Seeded ' . (int)$pdo->query('SELECT COUNT(*) FROM parts')->fetchColumn() . " sample parts.\n";
