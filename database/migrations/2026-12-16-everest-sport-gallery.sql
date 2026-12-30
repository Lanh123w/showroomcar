-- Incremental update for the original Ford Everest Sport demo record.
-- Existing custom descriptions and images are preserved.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE cars SET
  image_url = CASE WHEN image_url = '/assets/images/ford-uploads/1758732759961_fordeverst.jpg' OR image_url = '' THEN '/assets/images/cars/gallery/ford/everest-sport-exterior.webp' ELSE image_url END,
  interior_image_url = CASE WHEN interior_image_url = '/assets/images/ford-uploads/1758732759961_fordeverst.jpg' OR interior_image_url = '' THEN '/assets/images/cars/gallery/ford/everest-sport-interior.webp' ELSE interior_image_url END,
  description = CASE WHEN description = 'SUV gia đình 7 chỗ, cân bằng tiện nghi và khả năng đi đường dài.' OR description IS NULL OR description = '' THEN 'Ford Everest Sport là SUV 7 chỗ sử dụng động cơ Turbo Diesel 2.0L, hộp số tự động 10 cấp và dẫn động 4x2 theo cấu hình giới thiệu của Ford Việt Nam. Ba hàng ghế đáp ứng nhu cầu di chuyển gia đình; giá và trang bị thực tế cần showroom xác nhận.' ELSE description END,
  exterior_description = CASE WHEN exterior_description = 'Ngoại hình SUV cỡ lớn, phong cách thể thao.' OR exterior_description IS NULL OR exterior_description = '' THEN 'Phiên bản Sport có các chi tiết ngoại thất màu đen, lưới tản nhiệt nổi bật, đèn pha LED tự động và cửa hậu đóng mở điện. Ảnh minh họa xe Sport màu trắng; màu xe thực tế có thể khác.' ELSE exterior_description END,
  interior_description = CASE WHEN interior_description = 'Ba hàng ghế rộng rãi cho gia đình.' OR interior_description IS NULL OR interior_description = '' THEN 'Khoang lái gồm bảng đồng hồ 8 inch, màn hình cảm ứng trung tâm 12 inch, ghế da tổng hợp và ghế lái cùng ghế khách chỉnh điện 8 hướng. Xe có ba hàng ghế và nguồn điện 220V theo cấu hình hãng giới thiệu.' ELSE interior_description END,
  safety_features = CASE WHEN safety_features = 'Trang bị an toàn thay đổi theo phiên bản.' OR safety_features IS NULL OR safety_features = '' THEN 'Ford công bố hệ thống hỗ trợ lái Co-Pilot360, camera lùi, cảm biến đỗ xe trước sau, cảnh báo va chạm và hỗ trợ phanh khẩn cấp cho Everest Sport. Các tính năng cần được xác nhận theo năm sản xuất và xe thực tế.' ELSE safety_features END
WHERE brand = 'Ford' AND model = 'Everest' AND trim_name = 'Sport';

INSERT INTO car_images (car_id, image_type, image_url, alt_text, sort_order)
SELECT c.id, g.image_type, g.image_url, g.alt_text, g.sort_order
FROM cars c
JOIN (
  SELECT 'EXTERIOR' image_type, '/assets/images/cars/gallery/ford/everest-sport-exterior.webp' image_url, 'Ford Everest Sport màu trắng nhìn từ phía trước' alt_text, 1 sort_order
  UNION ALL SELECT 'EXTERIOR', '/assets/images/cars/gallery/ford/everest-sport-rear.webp', 'Ford Everest Sport nhìn từ phía sau', 2
  UNION ALL SELECT 'EXTERIOR', '/assets/images/cars/gallery/ford/everest-sport-front.webp', 'Ford Everest Sport nhìn nghiêng', 3
  UNION ALL SELECT 'INTERIOR', '/assets/images/cars/gallery/ford/everest-sport-interior.webp', 'Bảng điều khiển và khoang lái Ford Everest Sport', 4
  UNION ALL SELECT 'INTERIOR', '/assets/images/cars/gallery/ford/everest-sport-cabin.webp', 'Hàng ghế trước và khoang lái Ford Everest Sport', 5
) g
WHERE c.brand = 'Ford' AND c.model = 'Everest' AND c.trim_name = 'Sport'
  AND NOT EXISTS (SELECT 1 FROM car_images i WHERE i.car_id = c.id AND i.image_url = g.image_url);
