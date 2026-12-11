USE ford_showroom;

UPDATE cars SET
 image_url='https://binhduong.toyota.com.vn/upload/filters/original/878-4-1650248164.png',
 interior_image_url='https://www.toyota.com.vn/media/w1hpv0fj/noi-that-fortuner-2.jpeg?height=415&mode=max&width=777',
 exterior_description='SUV 7 chỗ máy dầu 2.4L, dẫn động 4x2; ảnh ngoại thất màu đen theo phiên bản tham khảo.',
 interior_description='Khoang lái và không gian cabin Fortuner; trang bị có thể thay đổi theo phiên bản.',
 official_url='https://www.toyota.com.vn/fortuner'
WHERE model='Fortuner';

UPDATE cars SET
 interior_image_url='https://www.toyota.com.vn/media/0f5pg1yp/536a2c9b4789407a8b95ea99dd443714.png',
 interior_description='Ảnh nội thất Hilux Pro 2026 từ trang Toyota Việt Nam.',
 official_url='https://www.toyota.com.vn/hilux?gradeId=1595'
WHERE model='Hilux';

UPDATE car_images i JOIN cars c ON c.id=i.car_id
SET i.image_url=c.image_url,i.alt_text=CONCAT(c.name,' ngoại thất')
WHERE c.model='Fortuner' AND i.image_type='EXTERIOR';
UPDATE car_images i JOIN cars c ON c.id=i.car_id
SET i.image_url=c.interior_image_url,i.alt_text=CONCAT(c.name,' nội thất')
WHERE c.model IN ('Fortuner','Hilux') AND i.image_type='INTERIOR';
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT id,'INTERIOR',interior_image_url,CONCAT(name,' nội thất'),2 FROM cars c
WHERE model IN ('Fortuner','Hilux') AND interior_image_url<>''
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_type='INTERIOR');

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT id,'INTERIOR','https://www.toyota.com.vn/media/eaxfehxu/noi-that-fortuner-3.jpeg?height=412&mode=max&width=777',CONCAT(name,' hàng ghế nội thất'),3 FROM cars c
WHERE model='Fortuner' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url LIKE '%noi-that-fortuner-3%');
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT id,'INTERIOR','https://www.toyota.com.vn/media/bbhds2p5/noi-that-fortuner-7.jpeg?height=437&mode=max&width=778',CONCAT(name,' bảng đồng hồ nội thất'),4 FROM cars c
WHERE model='Fortuner' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url LIKE '%noi-that-fortuner-7%');

INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url)
SELECT id,'Đen','#171717',0,'https://binhduong.toyota.com.vn/upload/filters/original/878-4-1650248164.png' FROM cars c
WHERE model='Fortuner' AND NOT EXISTS(SELECT 1 FROM car_colors cc WHERE cc.car_id=c.id AND cc.color_name='Đen');
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url)
SELECT id,'Trắng ngọc trai','#FFFFFF',8000000,'https://binhduong.toyota.com.vn/upload/filters/original/875-1-1657080043.png' FROM cars c
WHERE model='Fortuner' AND NOT EXISTS(SELECT 1 FROM car_colors cc WHERE cc.car_id=c.id AND cc.color_name='Trắng ngọc trai');
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url)
SELECT id,'Đồng','#9B704A',0,'https://binhduong.toyota.com.vn/upload/filters/original/899-3-1657080043.png' FROM cars c
WHERE model='Fortuner' AND NOT EXISTS(SELECT 1 FROM car_colors cc WHERE cc.car_id=c.id AND cc.color_name='Đồng');

UPDATE car_colors SET image_url='https://binhduong.toyota.com.vn/upload/filters/original/878-4-1650248164.png'
WHERE car_id IN (SELECT id FROM cars WHERE model='Fortuner') AND color_name='Đen';
