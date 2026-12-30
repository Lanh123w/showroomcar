-- Add catalog photographs for known model lines without deleting existing gallery entries.
-- Run after the matching code and assets are deployed. Select the showroomcar database first.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO car_images (car_id, image_type, image_url, alt_text, sort_order)
SELECT c.id, g.image_type, g.image_url, g.alt_text, g.sort_order
FROM cars c
JOIN (
  SELECT 'Toyota' brand, 'Hilux' model, 'EXTERIOR' image_type, '/assets/images/cars/gallery/toyota-hilux-exterior-oem-1.jpg' image_url, 'Toyota Hilux — ảnh ngoại thất dòng xe' alt_text, 20 sort_order
  UNION ALL SELECT 'Toyota', 'Hilux', 'EXTERIOR', '/assets/images/cars/gallery/toyota-hilux-exterior-oem-2.jpg', 'Toyota Hilux — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Hilux', 'INTERIOR', '/assets/images/cars/gallery/toyota-hilux-interior-oem-2026.png', 'Toyota Hilux — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Hilux', 'INTERIOR', '/assets/images/cars/gallery/toyota-hilux-interior-2.webp', 'Toyota Hilux — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Toyota', 'Fortuner', 'EXTERIOR', '/assets/images/cars/gallery/toyota-fortuner-exterior-1.webp', 'Toyota Fortuner — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Toyota', 'Fortuner', 'EXTERIOR', '/assets/images/cars/gallery/toyota-fortuner-exterior-2.webp', 'Toyota Fortuner — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Fortuner', 'INTERIOR', '/assets/images/cars/gallery/toyota-fortuner-interior-1.webp', 'Toyota Fortuner — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Fortuner', 'INTERIOR', '/assets/images/cars/gallery/toyota-fortuner-interior-2.webp', 'Toyota Fortuner — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Toyota', 'Vios', 'EXTERIOR', '/assets/images/cars/gallery/toyota-vios-exterior-1.webp', 'Toyota Vios — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Toyota', 'Vios', 'EXTERIOR', '/assets/images/cars/gallery/toyota-vios-exterior-2.webp', 'Toyota Vios — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Vios', 'INTERIOR', '/assets/images/cars/gallery/toyota-vios-interior-1.webp', 'Toyota Vios — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Vios', 'INTERIOR', '/assets/images/cars/gallery/toyota-vios-interior-2.webp', 'Toyota Vios — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Toyota', 'Raize', 'EXTERIOR', '/assets/images/cars/gallery/toyota-raize-exterior-1.webp', 'Toyota Raize — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Toyota', 'Raize', 'EXTERIOR', '/assets/images/cars/gallery/toyota-raize-exterior-2.webp', 'Toyota Raize — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Raize', 'INTERIOR', '/assets/images/cars/gallery/toyota-raize-interior-1.webp', 'Toyota Raize — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Raize', 'INTERIOR', '/assets/images/cars/gallery/toyota-raize-interior-2.webp', 'Toyota Raize — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Toyota', 'Yaris Cross', 'EXTERIOR', '/assets/images/cars/gallery/toyota-yaris-cross-exterior-1.webp', 'Toyota Yaris Cross — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Toyota', 'Yaris Cross', 'EXTERIOR', '/assets/images/cars/gallery/toyota-yaris-cross-exterior-2.webp', 'Toyota Yaris Cross — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Yaris Cross', 'INTERIOR', '/assets/images/cars/gallery/toyota-yaris-cross-interior-1.webp', 'Toyota Yaris Cross — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Yaris Cross', 'INTERIOR', '/assets/images/cars/gallery/toyota-yaris-cross-interior-2.webp', 'Toyota Yaris Cross — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Toyota', 'Corolla Cross', 'EXTERIOR', '/assets/images/cars/gallery/toyota-corolla-cross-exterior-1.webp', 'Toyota Corolla Cross — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Toyota', 'Corolla Cross', 'EXTERIOR', '/assets/images/cars/gallery/toyota-corolla-cross-exterior-2.webp', 'Toyota Corolla Cross — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Toyota', 'Corolla Cross', 'INTERIOR', '/assets/images/cars/gallery/toyota-corolla-cross-interior-1.webp', 'Toyota Corolla Cross — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Toyota', 'Corolla Cross', 'INTERIOR', '/assets/images/cars/gallery/toyota-corolla-cross-interior-2.webp', 'Toyota Corolla Cross — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'VinFast', 'VF 3', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf3-ext-front.webp', 'VinFast VF 3 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'VinFast', 'VF 3', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf3-ext-rear.webp', 'VinFast VF 3 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'VinFast', 'VF 3', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf3-int-cockpit.webp', 'VinFast VF 3 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'VinFast', 'VF 5', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf5-ext-a.webp', 'VinFast VF 5 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'VinFast', 'VF 5', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf5-ext-b.webp', 'VinFast VF 5 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'VinFast', 'VF 5', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf5-int-a.webp', 'VinFast VF 5 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'VinFast', 'VF 5', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf5-int-b.webp', 'VinFast VF 5 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'VinFast', 'VF 6', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf6-ext-a.webp', 'VinFast VF 6 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'VinFast', 'VF 6', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf6-ext-b.webp', 'VinFast VF 6 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'VinFast', 'VF 6', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf6-int-a.webp', 'VinFast VF 6 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'VinFast', 'VF 6', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf6-int-b.webp', 'VinFast VF 6 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'VinFast', 'VF 7', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf7-ext-a.webp', 'VinFast VF 7 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'VinFast', 'VF 7', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf7-ext-b.webp', 'VinFast VF 7 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'VinFast', 'VF 7', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf7-int-a.webp', 'VinFast VF 7 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'VinFast', 'VF 7', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf7-int-b.webp', 'VinFast VF 7 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'VinFast', 'VF 8', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf8-ext-a.webp', 'VinFast VF 8 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'VinFast', 'VF 8', 'EXTERIOR', '/assets/images/cars/gallery/electrified/vf8-ext-b.webp', 'VinFast VF 8 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'VinFast', 'VF 8', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf8-int-a.webp', 'VinFast VF 8 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'VinFast', 'VF 8', 'INTERIOR', '/assets/images/cars/gallery/electrified/vf8-int-b.webp', 'VinFast VF 8 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'BYD', 'Dolphin', 'EXTERIOR', '/assets/images/cars/gallery/electrified/dolphin-ext-a.jpg', 'BYD Dolphin — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'BYD', 'Dolphin', 'EXTERIOR', '/assets/images/cars/gallery/electrified/dolphin-ext-b.jpg', 'BYD Dolphin — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'BYD', 'Dolphin', 'INTERIOR', '/assets/images/cars/gallery/electrified/dolphin-int-a.jpg', 'BYD Dolphin — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'BYD', 'Dolphin', 'INTERIOR', '/assets/images/cars/gallery/electrified/dolphin-int-b.jpg', 'BYD Dolphin — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'BYD', 'Atto 3', 'EXTERIOR', '/assets/images/cars/gallery/electrified/atto3-ext-a.jpg', 'BYD Atto 3 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'BYD', 'Atto 3', 'EXTERIOR', '/assets/images/cars/gallery/electrified/atto3-ext-b.jpg', 'BYD Atto 3 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'BYD', 'Atto 3', 'INTERIOR', '/assets/images/cars/gallery/electrified/atto3-int-a.jpg', 'BYD Atto 3 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'BYD', 'Atto 3', 'INTERIOR', '/assets/images/cars/gallery/electrified/atto3-int-b.jpg', 'BYD Atto 3 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'BYD', 'Sealion 6', 'EXTERIOR', '/assets/images/cars/gallery/electrified/sealion6-ext-a.jpg', 'BYD Sealion 6 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'BYD', 'Sealion 6', 'EXTERIOR', '/assets/images/cars/gallery/electrified/sealion6-ext-b.jpg', 'BYD Sealion 6 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'BYD', 'Sealion 6', 'INTERIOR', '/assets/images/cars/gallery/electrified/sealion6-int-a.jpg', 'BYD Sealion 6 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'BYD', 'Sealion 6', 'INTERIOR', '/assets/images/cars/gallery/electrified/sealion6-int-b.jpg', 'BYD Sealion 6 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Hyundai', 'IONIQ 5', 'EXTERIOR', '/assets/images/cars/gallery/electrified/ioniq5-ext-a.jpg', 'Hyundai IONIQ 5 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Hyundai', 'IONIQ 5', 'EXTERIOR', '/assets/images/cars/gallery/electrified/ioniq5-ext-b.jpg', 'Hyundai IONIQ 5 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Hyundai', 'IONIQ 5', 'INTERIOR', '/assets/images/cars/gallery/electrified/ioniq5-int-a.jpg', 'Hyundai IONIQ 5 — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Hyundai', 'IONIQ 5', 'INTERIOR', '/assets/images/cars/gallery/electrified/ioniq5-int-b.jpg', 'Hyundai IONIQ 5 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Kia', 'Sorento', 'EXTERIOR', '/assets/images/cars/gallery/electrified/sorento-ext-a.webp', 'Kia Sorento — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Kia', 'Sorento', 'EXTERIOR', '/assets/images/cars/gallery/electrified/sorento-ext-b.webp', 'Kia Sorento — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Kia', 'Sorento', 'INTERIOR', '/assets/images/cars/gallery/electrified/sorento-int-a.webp', 'Kia Sorento — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Kia', 'Sorento', 'INTERIOR', '/assets/images/cars/gallery/electrified/sorento-int-b.webp', 'Kia Sorento — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Xiaomi', 'YU7', 'EXTERIOR', '/assets/images/cars/gallery/xiaomi/yu7-exterior-1.jpg', 'Xiaomi YU7 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Xiaomi', 'YU7', 'EXTERIOR', '/assets/images/cars/gallery/xiaomi/yu7-exterior-2.jpg', 'Xiaomi YU7 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Xiaomi', 'YU7', 'EXTERIOR', '/assets/images/cars/gallery/xiaomi/yu7-exterior-3.jpg', 'Xiaomi YU7 — ảnh ngoại thất dòng xe', 22
  UNION ALL SELECT 'Xiaomi', 'YU7', 'INTERIOR', '/assets/images/cars/gallery/xiaomi/yu7-interior-1.jpg', 'Xiaomi YU7 — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Xiaomi', 'YU7', 'INTERIOR', '/assets/images/cars/gallery/xiaomi/yu7-interior-2.jpg', 'Xiaomi YU7 — ảnh nội thất dòng xe', 24
  UNION ALL SELECT 'Xiaomi', 'SU7 Ultra', 'EXTERIOR', '/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-1.jpg', 'Xiaomi SU7 Ultra — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Xiaomi', 'SU7 Ultra', 'EXTERIOR', '/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-2.jpg', 'Xiaomi SU7 Ultra — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Xiaomi', 'SU7 Ultra', 'INTERIOR', '/assets/images/cars/gallery/xiaomi/su7-ultra-interior-1.jpg', 'Xiaomi SU7 Ultra — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Xiaomi', 'SU7 Ultra', 'INTERIOR', '/assets/images/cars/gallery/xiaomi/su7-ultra-interior-2.jpg', 'Xiaomi SU7 Ultra — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Honda', 'CR-V', 'EXTERIOR', '/assets/images/cars/gallery/honda/crv-exterior-1.jpg', 'Honda CR-V — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Honda', 'CR-V', 'EXTERIOR', '/assets/images/cars/gallery/honda/crv-exterior-2.jpg', 'Honda CR-V — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Honda', 'CR-V', 'INTERIOR', '/assets/images/cars/gallery/honda/crv-interior-1.jpg', 'Honda CR-V — ảnh nội thất dòng xe', 22
  UNION ALL SELECT 'Honda', 'CR-V', 'INTERIOR', '/assets/images/cars/gallery/honda/crv-interior-2.jpg', 'Honda CR-V — ảnh nội thất dòng xe', 23
  UNION ALL SELECT 'Mazda', 'CX-5', 'EXTERIOR', '/assets/images/cars/gallery/mazda/cx5-exterior-1.jpg', 'Mazda CX-5 — ảnh ngoại thất dòng xe', 20
  UNION ALL SELECT 'Mazda', 'CX-5', 'EXTERIOR', '/assets/images/cars/gallery/mazda/cx5-exterior-2.jpg', 'Mazda CX-5 — ảnh ngoại thất dòng xe', 21
  UNION ALL SELECT 'Mazda', 'CX-5', 'INTERIOR', '/assets/images/cars/gallery/mazda/cx5-interior-1.jpg', 'Mazda CX-5 — ảnh nội thất dòng xe', 22
) g ON c.brand = g.brand AND c.model = g.model
WHERE c.is_active = 1
  AND NOT EXISTS (SELECT 1 FROM car_images i WHERE i.car_id = c.id AND i.image_url = g.image_url);
