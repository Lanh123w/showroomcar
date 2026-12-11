-- Refresh line-level exterior/interior galleries using Toyota dealer editorial photos
-- and Ford Vietnam product-gallery assets. Existing hero images stay in place.
CREATE TEMPORARY TABLE car_gallery_import (
    brand VARCHAR(80) NOT NULL,
    model VARCHAR(100) NOT NULL,
    image_type ENUM('EXTERIOR','INTERIOR') NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    alt_text VARCHAR(220) NOT NULL,
    sort_order SMALLINT NOT NULL,
    INDEX idx_gallery_import (brand,model,image_type,sort_order)
) ENGINE=Memory;

INSERT INTO car_gallery_import(brand,model,image_type,image_url,alt_text,sort_order) VALUES
('Toyota','Hilux','EXTERIOR','/assets/images/cars/gallery/toyota-hilux-exterior-oem-1.jpg','Hilux thế hệ mới góc trước',10),
('Toyota','Hilux','EXTERIOR','/assets/images/cars/gallery/toyota-hilux-exterior-oem-2.jpg','Hilux thế hệ mới góc trước và sau',11),
('Toyota','Hilux','INTERIOR','/assets/images/cars/gallery/toyota-hilux-interior-oem-2026.png','Khoang lái Toyota Hilux 2026',10),
('Toyota','Hilux','INTERIOR','/assets/images/cars/gallery/toyota-hilux-interior-2.webp','Bảng điều khiển và tiện nghi Hilux',11),
('Toyota','Fortuner','EXTERIOR','/assets/images/cars/gallery/toyota-fortuner-exterior-1.webp','Góc ngoại thất Fortuner',10),
('Toyota','Fortuner','EXTERIOR','/assets/images/cars/gallery/toyota-fortuner-exterior-2.webp','Góc ngoại thất Fortuner',11),
('Toyota','Fortuner','INTERIOR','/assets/images/cars/gallery/toyota-fortuner-interior-1.webp','Khoang lái Fortuner',10),
('Toyota','Fortuner','INTERIOR','/assets/images/cars/gallery/toyota-fortuner-interior-2.webp','Hàng ghế và tiện nghi Fortuner',11),
('Toyota','Vios','EXTERIOR','/assets/images/cars/gallery/toyota-vios-exterior-1.webp','Góc ngoại thất Vios',10),
('Toyota','Vios','EXTERIOR','/assets/images/cars/gallery/toyota-vios-exterior-2.webp','Góc ngoại thất Vios',11),
('Toyota','Vios','INTERIOR','/assets/images/cars/gallery/toyota-vios-interior-1.webp','Khoang lái Vios',10),
('Toyota','Vios','INTERIOR','/assets/images/cars/gallery/toyota-vios-interior-2.webp','Bảng điều khiển và hàng ghế Vios',11),
('Toyota','Raize','EXTERIOR','/assets/images/cars/gallery/toyota-raize-exterior-1.webp','Góc ngoại thất Raize',10),
('Toyota','Raize','EXTERIOR','/assets/images/cars/gallery/toyota-raize-exterior-2.webp','Góc ngoại thất Raize',11),
('Toyota','Raize','INTERIOR','/assets/images/cars/gallery/toyota-raize-interior-1.webp','Khoang lái Raize',10),
('Toyota','Raize','INTERIOR','/assets/images/cars/gallery/toyota-raize-interior-2.webp','Hàng ghế và tiện nghi Raize',11),
('Toyota','Yaris Cross','EXTERIOR','/assets/images/cars/gallery/toyota-yaris-cross-exterior-1.webp','Góc ngoại thất Yaris Cross',10),
('Toyota','Yaris Cross','EXTERIOR','/assets/images/cars/gallery/toyota-yaris-cross-exterior-2.webp','Góc ngoại thất Yaris Cross',11),
('Toyota','Yaris Cross','INTERIOR','/assets/images/cars/gallery/toyota-yaris-cross-interior-1.webp','Khoang lái Yaris Cross',10),
('Toyota','Yaris Cross','INTERIOR','/assets/images/cars/gallery/toyota-yaris-cross-interior-2.webp','Hàng ghế và tiện nghi Yaris Cross',11),
('Toyota','Corolla Cross','EXTERIOR','/assets/images/cars/gallery/toyota-corolla-cross-exterior-1.webp','Góc ngoại thất Corolla Cross',10),
('Toyota','Corolla Cross','EXTERIOR','/assets/images/cars/gallery/toyota-corolla-cross-exterior-2.webp','Góc ngoại thất Corolla Cross',11),
('Toyota','Corolla Cross','INTERIOR','/assets/images/cars/gallery/toyota-corolla-cross-interior-1.webp','Khoang lái Corolla Cross',10),
('Toyota','Corolla Cross','INTERIOR','/assets/images/cars/gallery/toyota-corolla-cross-interior-2.webp','Hàng ghế và tiện nghi Corolla Cross',11),
('Ford','Everest','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/overview/gallery/ford-everest-in-acacia-green-996x996-desktop.webp','Everest màu xanh Acacia góc trước',10),
('Ford','Everest','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/overview/gallery/ford-everest-in-acacia-green-view-from-hood-996x498-desktop.webp','Everest góc nhìn từ nắp ca-pô',11),
('Ford','Everest','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/overview/tabbed-carousel/ford-everest-console-screen-1400x600-desktop.webp','Màn hình và bảng điều khiển Everest',10),
('Ford','Everest','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/overview/tabbed-carousel/ford-everest-console-screen-for-camera-view-1400x600-desktop.webp','Giao diện camera trong khoang lái Everest',11),
('Ford','Ranger','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/ranger/2026/overview/mossaic/ford-overview-vn-gallery-996x996-orange-raptor-in-water-desktop.webp','Ranger Raptor vượt địa hình nước',10),
('Ford','Ranger','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/ranger/2026/overview/mossaic/ford-overview-vn-gallery-996x498-orange-raptor-in-sand-desktop.webp','Ranger Raptor trên địa hình cát',11),
('Ford','Ranger','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/ranger/2026/overview/mossaic/ford-overview-vn-gallery-768x768-interior-stearing-wheel-and-display-screen-desktop.webp','Vô lăng và màn hình Ranger',10),
('Ford','Ranger','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/ranger/2026/overview/mossaic/ford-overview-vn-gallery-768x768-interior-black-seats-desktop.webp','Ghế ngồi Ranger',11),
('Ford','Territory','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/exterior/ford-nameplate-vn-exterior-teaser-1-1400x600-territory-driving-front-view-desktop.webp','Territory góc trước khi di chuyển',10),
('Ford','Territory','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-1-966x966-territory-frozen-white-front-view-desktop.webp','Territory Frozen White góc trước',11),
('Ford','Territory','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-3-768x768-territory-interior-dashboard-desktop.webp','Khoang lái và bảng điều khiển Territory',10),
('Ford','Territory','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/models/platinum/teaser/ford-vn-modelpage-teaser-462x308-interior-view-upgraded-seating-desktop.webp','Ghế ngồi nâng cấp Territory',11),
('Ford','Mustang Mach-E','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/mustang-mach-e/2025/overview/nameplate-gallery/ford-overview-vn-gallery-996x996-ford-mustang-mach-e-side-view-desktop.webp','Mustang Mach-E nhìn ngang',10),
('Ford','Mustang Mach-E','EXTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/mustang-mach-e/2025/overview/nameplate-gallery/ford-overview-vn-gallery-996x498-ford-mustang-mach-e-in-white-back-view-desktop.webp','Mustang Mach-E góc sau',11),
('Ford','Mustang Mach-E','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/mustang-mach-e/2025/overview/interior/ford-overview-vn-interior-1400x600-ford-mustang-mach-e-interior-view-desktop.webp','Khoang lái Mustang Mach-E',10),
('Ford','Mustang Mach-E','INTERIOR','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/mustang-mach-e/2025/overview/rsf-gallery/ford-overview-vn-gallery-996x996-ford-mustang-mach-e-seats-desktop.webp','Ghế ngồi Mustang Mach-E',11);

-- Replace stale, mismatched or broken interior URLs for the covered model lines.
DELETE i FROM car_images i
JOIN cars c ON c.id=i.car_id
JOIN car_gallery_import g ON g.brand=c.brand AND g.model=c.model AND g.image_type='INTERIOR'
WHERE i.image_type='INTERIOR';

DELETE i FROM car_images i
JOIN cars c ON c.id=i.car_id
WHERE c.brand='Toyota' AND c.model='Hilux' AND i.image_type='EXTERIOR'
AND i.image_url IN ('/assets/images/cars/gallery/toyota-hilux-exterior-1.webp','/assets/images/cars/gallery/toyota-hilux-exterior-2.webp');

UPDATE cars c
JOIN car_gallery_import g ON g.brand=c.brand AND g.model=c.model AND g.image_type='INTERIOR' AND g.sort_order=10
SET c.interior_image_url=g.image_url;

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,g.image_type,g.image_url,CONCAT(c.name,' ',g.alt_text),g.sort_order
FROM cars c
JOIN car_gallery_import g ON g.brand=c.brand AND g.model=c.model
WHERE NOT EXISTS (SELECT 1 FROM car_images existing WHERE existing.car_id=c.id AND existing.image_type=g.image_type AND existing.image_url=g.image_url);

DROP TEMPORARY TABLE car_gallery_import;
