<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$schema = file_get_contents(__DIR__ . '/schema.sql');
$seed = file_get_contents(__DIR__ . '/seed.sql');
$partsSeed = file_get_contents(__DIR__ . '/parts_seed.sql');
 $catalogExpansion = file_get_contents(__DIR__ . '/catalog_expansion_20261210.sql');
$carGallery = file_get_contents(__DIR__ . '/migrations_car_gallery_20261210.sql');
$electrifiedCatalog = file_get_contents(__DIR__ . '/migrations_electrified_catalog_20261210.sql');
$xiaomiCatalog = file_get_contents(__DIR__ . '/migrations_xiaomi_catalog_20261210.sql');
$otherBrandsCatalog = file_get_contents(__DIR__ . '/migrations_other_brands_catalog_20261210.sql');
$bankTransfer = file_get_contents(__DIR__ . '/migrations_bank_transfer_20261210.sql');
$editorialContent = file_get_contents(__DIR__ . '/migrations_editorial_content_20261210.sql');
$qrAmountMode = file_get_contents(__DIR__ . '/migrations_qr_amount_mode_20261210.sql');
$sampleBanners = file_get_contents(__DIR__ . '/migrations_sample_banners_20261210.sql');
$newCarParts = file_get_contents(__DIR__ . '/migrations_parts_for_new_cars_20261210.sql');
$accountSecurity = file_get_contents(__DIR__ . '/migrations_account_security_20261210.sql');
$googleOAuth = file_get_contents(__DIR__ . '/migrations_google_oauth_20261211.sql');
$vercelSessions = file_get_contents(__DIR__ . '/migrations_vercel_sessions_20261211.sql');
if ($schema === false || $seed === false || $partsSeed === false || $catalogExpansion === false || $carGallery === false || $electrifiedCatalog === false || $xiaomiCatalog === false || $otherBrandsCatalog === false || $bankTransfer === false || $editorialContent === false || $qrAmountMode === false || $sampleBanners === false || $newCarParts === false || $accountSecurity === false || $googleOAuth === false || $vercelSessions === false) {
    throw new RuntimeException('Could not read schema and seed files.');
}

$schema = str_replace('ford_showroom', 'showroomcar', $schema);
$seed = str_replace('ford_showroom', 'showroomcar', $seed);
$localImages = [
    'https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-1-966x966-territory-frozen-white-front-view-desktop.webp' => '/assets/images/ford-uploads/1758744577462_fordteri.jpeg',
    'https://www.ford.com.vn/content/dam/Ford/vn/nameplate/ranger/model-walk/wildtrak/vn-wildtrak-absolute-black-model-walk.webp' => '/assets/images/ford-uploads/1758815534998_fordraptop.jpeg',
    'https://www.ford.com.vn/content/dam/Ford/vn/nameplate/everest/overview/billboard/gallery-exterior-desktop.webp' => '/assets/images/ford-uploads/1758732759961_fordeverst.jpg',
    'https://www.ford.com.vn/content/dam/Ford/vn/nameplate/mustang-mach-e/overview/billboards/gallery-desktop-1.webp' => '/assets/images/ford-uploads/1758744590509_mustangmatche.jpeg',
    'https://www.toyota.com.vn/Resources/Vehicles/318/532/operation/1cff3764a4f896de2103f66e10dd8a13-b5198b2757.png?v=3155cdcb69' => '/assets/images/cars/toyota-vios.png',
    'https://www.toyota.com.vn/Resources/Images/4554AFDE18255162F8148FF73E006D61.jpg' => '/assets/images/cars/toyota-corolla-cross.jpg',
    'https://www.toyota.com.vn/Resources/Vehicles/497/1901/operation/169a5809201d829336f96d3a1c069783-c26aaec787.png?v=9754891432' => '/assets/images/cars/toyota-raize.png',
    'https://www.toyota.com.vn/Resources/Vehicles/322/1482/operation/14439932b0766d1473cdbfb7e5a9204d-df88dd922a.jpg?v=1ba7443a09' => '/assets/images/cars/toyota-hilux.jpg',
    'https://binhduong.toyota.com.vn/upload/filters/original/878-4-1650248164.png' => '/assets/images/cars/toyota-fortuner.png',
];
$seed = str_replace(array_keys($localImages), array_values($localImages), $seed);

$extra = <<<'SQL'

-- Additional local catalog vehicles. Images are stored in assets/images/cars or assets/images/ford-uploads.
INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url) VALUES
(2,'Ford','Bán tải','Ford Ranger Raptor','Ranger','Raptor 2.0L Bi-Turbo',2026,1299000000,2,5,'Diesel','2.0L Bi-Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','Bán tải hiệu năng cao cho cung đường địa hình, cabin kép 5 chỗ.','Thiết kế Raptor mạnh mẽ với khoảng sáng gầm cao.','Khoang lái tiện nghi, phù hợp cả công việc và hành trình xa.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/showroom/trucks/ford-ranger-raptor/'),
(2,'Ford','Bán tải','Ford Ranger XLS 4x2 AT','Ranger','XLS 4x2 AT',2026,760000000,3,5,'Diesel','2.0L Turbo','Tự động 6 cấp','4x2','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','Phiên bản bán tải linh hoạt, đáp ứng nhu cầu gia đình và công việc.','Dáng bán tải cabin kép đa dụng.','Không gian 5 chỗ với các tiện nghi theo phiên bản.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/showroom/trucks/ford-ranger/'),
(1,'Ford','SUV','Ford Everest Sport','Everest','Sport',2026,1199000000,3,7,'Diesel','2.0L Turbo','Tự động 10 cấp','4x2','/assets/images/ford-uploads/1758732759961_fordeverst.jpg','/assets/images/ford-uploads/1758732759961_fordeverst.jpg','SUV gia đình 7 chỗ, cân bằng tiện nghi và khả năng đi đường dài.','Ngoại hình SUV cỡ lớn, phong cách thể thao.','Ba hàng ghế rộng rãi cho gia đình.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-everest/'),
(1,'Ford','SUV','Ford Territory Trend','Territory','Trend',2026,759000000,4,5,'Xăng','1.5L EcoBoost','Tự động 7 cấp','Cầu trước','/assets/images/ford-uploads/1758744577462_fordteri.jpeg','','SUV đô thị 5 chỗ với động cơ tăng áp 1.5L.','Kiểu dáng gọn hiện đại, phù hợp di chuyển trong phố.','Khoang cabin tiện dụng cho nhu cầu hàng ngày.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-territory/'),
(1,'Toyota','SUV','Toyota Yaris Cross HEV','Yaris Cross','HEV',2026,865000000,3,5,'Hybrid','1.5L Hybrid','CVT','Cầu trước','/assets/images/cars/toyota-yaris-cross.png','','SUV đô thị hybrid 5 chỗ, kết hợp động cơ xăng và mô-tơ điện.','Thiết kế crossover nhỏ gọn, linh hoạt trong đô thị.','Khoang cabin 5 chỗ thiết kế thực dụng.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/yaris-cross'),
(1,'Toyota','SUV','Toyota Corolla Cross HEV','Corolla Cross','1.8HEV',2026,905000000,2,5,'Hybrid','1.8L Hybrid','E-CVT','Cầu trước','/assets/images/cars/toyota-corolla-cross.jpg','','SUV hybrid 5 chỗ phục vụ nhu cầu di chuyển hàng ngày và đường dài.','Ngoại hình crossover hiện đại.','Khoang lái thoáng, trang bị thay đổi theo phiên bản.','Toyota Safety Sense tùy cấu hình.','https://www.toyota.com.vn/corolla-cross'),
(3,'Toyota','Sedan','Toyota Vios 1.5E-CVT','Vios','1.5E-CVT',2026,488000000,4,5,'Xăng','1.5L','CVT','Cầu trước','/assets/images/cars/toyota-vios.png','','Sedan 5 chỗ tiết kiệm, dễ sử dụng trong đô thị.','Dáng sedan gọn gàng.','Cabin tiện dụng cho gia đình nhỏ.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/vios'),
(1,'Toyota','SUV','Toyota Fortuner Legender','Fortuner','Legender 2.4 4x2 AT',2026,1230000000,2,7,'Diesel','2.4L','Tự động 6 cấp','4x2','/assets/images/cars/toyota-fortuner.png','','SUV 7 chỗ khung gầm cao cho gia đình và hành trình dài.','Thiết kế SUV cỡ trung, gầm cao.','Ba hàng ghế đáp ứng nhu cầu gia đình.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/fortuner'),
(2,'Toyota','Bán tải','Toyota Hilux Adventure 4x4 AT','Hilux','Adventure 4x4 AT',2026,903000000,2,5,'Diesel','2.8L','Tự động 6 cấp','4x4','/assets/images/cars/toyota-hilux.jpg','','Bán tải 5 chỗ động cơ diesel, sẵn sàng cho công việc và đường trường.','Kiểu dáng bán tải cabin kép.','Khoang lái tiện nghi theo phiên bản.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/hilux');

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
 SELECT id,'EXTERIOR',image_url,CONCAT(name,' ngoại thất'),1 FROM cars WHERE id > 9;
SQL;
$contents = $schema . "\n" . $seed . $extra . "\n" . $partsSeed . "\n" . $catalogExpansion . "\n" . $carGallery . "\n" . $electrifiedCatalog . "\n" . $xiaomiCatalog . "\n" . $otherBrandsCatalog . "\n" . $newCarParts . "\n" . $bankTransfer . "\n" . $editorialContent . "\n" . $qrAmountMode . "\n" . $sampleBanners . "\n" . $accountSecurity . "\n" . $googleOAuth . "\n" . $vercelSessions . "\n";
$header = "-- Showroomcar full install SQL generated from schema, seeds, and migrations.\n"
    . "-- Import into a local/empty install only: schema.sql recreates application tables.\n"
    . "-- This is a project seed, not a backup of live customer accounts, chats, or orders.\n\n";
foreach (['setup.sql', 'showroomcar_full.sql'] as $filename) {
    if (file_put_contents(__DIR__ . '/' . $filename, $header . $contents) === false) {
        throw new RuntimeException('Could not write database/' . $filename . '.');
    }
}
echo "Created database/setup.sql and database/showroomcar_full.sql\n";
