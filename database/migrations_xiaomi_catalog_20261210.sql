-- Xiaomi YU7 Max. Xiaomi publishes this model for mainland China; the VND price below is a showroom demo estimate, not an official Vietnam price.
INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url,is_active)
SELECT cc.id,'Xiaomi','SUV','Xiaomi YU7 Max','YU7','Max AWD 101.7 kWh',2026,899000000,0,5,'Điện','Pin 101,7 kWh; mô-tơ điện; tầm hoạt động CLTC công bố 760 km','Hộp số tự động một cấp','AWD','/assets/images/cars/gallery/xiaomi/yu7-exterior-1.jpg','/assets/images/cars/gallery/xiaomi/yu7-interior-1.jpg','SUV điện 5 chỗ Xiaomi YU7 Max. Theo thông tin Xiaomi, bản Max có pin 101,7 kWh và tầm hoạt động CLTC công bố 760 km. Màn hình trưng bày là giá tham khảo nội bộ, không phải giá bán chính thức tại Việt Nam; xe hiện chỉ được Xiaomi giới thiệu cho thị trường Trung Quốc.','Thân SUV điện dáng khí động học, mui kính toàn cảnh và thiết kế đầu xe liền mạch. Ảnh ngoại thất chính thức Xiaomi.','Khoang lái hai khu vực với màn hình giải trí trung tâm và không gian ghế sau rộng. Trang bị, màu sắc và chất liệu có thể thay đổi theo cấu hình.','Cấu trúc thân xe, hỗ trợ lái và trang bị an toàn theo cấu hình Xiaomi tại Trung Quốc; cần xác nhận theo xe thực tế.','https://www.mi.com/global/event/human-car-home-launch-event/',1
FROM car_categories cc WHERE cc.slug='suv' AND NOT EXISTS(SELECT 1 FROM cars WHERE brand='Xiaomi' AND model='YU7' AND trim_name='Max AWD 101.7 kWh');

INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url,is_active)
SELECT cc.id,'Xiaomi','Sedan','Xiaomi SU7 Ultra','SU7 Ultra','Tri-motor AWD',2025,2390000000,0,5,'Điện','3 mô-tơ điện; tổng công suất tối đa 1.548 PS; 0–100 km/h khoảng 1,98 giây','Hộp số tự động một cấp','AWD','/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-1.jpg','/assets/images/cars/gallery/xiaomi/su7-ultra-interior-1.jpg','Sedan điện hiệu năng cao Xiaomi SU7 Ultra, ra mắt tại Trung Quốc năm 2025. Xiaomi công bố cấu hình ba mô-tơ, công suất tối đa 1.548 PS, tốc độ tối đa thiết kế 350 km/h và khả năng tăng tốc 0–100 km/h trong 1,98 giây (theo điều kiện đo của hãng). Giá trên trang là giá tham khảo mẫu, không phải giá bán chính thức tại Việt Nam.','Bộ khí động học chuyên dụng với cánh gió sợi carbon, bộ khuếch tán chủ động và thiết kế tối ưu lực ép; Xiaomi công bố lực ép tối đa 285 kg ở 350 km/h.','Khoang lái thể thao dùng vô-lăng sợi carbon bọc Alcantara, ghế thể thao và chi tiết carbon; trang bị thực tế tùy cấu hình đặt xe.','Phanh gốm carbon, hệ thống kiểm soát ổn định và các tính năng hỗ trợ lái tùy cấu hình; hỗ trợ lái không thay thế sự chú ý của người điều khiển.','https://www.xiaomiev.com/ultra',1
FROM car_categories cc WHERE cc.slug='sedan' AND NOT EXISTS(SELECT 1 FROM cars WHERE brand='Xiaomi' AND model='SU7 Ultra' AND trim_name='Tri-motor AWD');

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c
JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/xiaomi/yu7-exterior-1.jpg' image_url,'Xiaomi YU7 Max ngoại thất - ảnh hãng Xiaomi' alt_text,1 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/xiaomi/yu7-exterior-2.jpg','Xiaomi YU7 Max ngoại thất góc ngang - ảnh Xiaomi Auto',2 UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/xiaomi/yu7-exterior-3.jpg','Xiaomi YU7 Max chi tiết đầu xe - ảnh Xiaomi Auto',3 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/yu7-interior-1.jpg','Khoang lái Xiaomi YU7 - ảnh hãng Xiaomi',4 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/yu7-interior-2.jpg','Nội thất Xiaomi YU7 - góc chụp chi tiết từ hãng',5
) x ON 1=1
WHERE c.brand='Xiaomi' AND c.model='YU7' AND c.trim_name='Max AWD 101.7 kWh'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/xiaomi/yu7-exterior-2.jpg' image_url,'Xiaomi YU7 Max góc ngang - ảnh Xiaomi Auto' alt_text,2 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/xiaomi/yu7-exterior-3.jpg','Chi tiết đầu xe Xiaomi YU7 Max - ảnh Xiaomi Auto',3 sort_order
) x ON 1=1
WHERE c.brand='Xiaomi' AND c.model='YU7' AND c.trim_name='Max AWD 101.7 kWh'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c
JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-1.jpg' image_url,'Xiaomi SU7 Ultra ngoại thất - ảnh hãng Xiaomi' alt_text,1 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-2.jpg','Xiaomi SU7 Ultra góc ngoại thất - ảnh hãng Xiaomi',2 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-interior-1.jpg','Khoang lái Xiaomi SU7 Ultra - vô-lăng thể thao',3 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-interior-2.jpg','Nội thất Xiaomi SU7 Ultra - góc nhìn cabin',4
) x ON 1=1
WHERE c.brand='Xiaomi' AND c.model='SU7 Ultra' AND c.trim_name='Tri-motor AWD'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c
JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-1.jpg' image_url,'Xiaomi SU7 Ultra ngoại thất phía trước - ảnh hãng' alt_text,1 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-exterior-2.jpg','Xiaomi SU7 Ultra ngoại thất góc sau - ảnh hãng',2 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-interior-1.jpg','Khoang lái Xiaomi SU7 Ultra - vô-lăng thể thao',3 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/xiaomi/su7-ultra-interior-2.jpg','Khoang cabin Xiaomi SU7 Ultra - góc nhìn tổng thể',4
) x ON 1=1
WHERE c.brand='Xiaomi' AND c.model='SU7 Ultra' AND c.trim_name='Tri-motor AWD'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);
