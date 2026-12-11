-- Honda CR-V e:HEV RS, based on Honda Vietnam published specifications.
INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url,is_active)
SELECT cc.id,'Honda','SUV','Honda CR-V e:HEV RS','CR-V','e:HEV RS',2026,1250000000,0,5,'Hybrid','2.0L DOHC Atkinson + mô-tơ điện; công suất kết hợp 152 kW (204 HP); mô-men xoắn mô-tơ 335 Nm','E-CVT','Cầu trước','/assets/images/cars/gallery/honda/crv-exterior-1.jpg','/assets/images/cars/gallery/honda/crv-interior-1.jpg','SUV hybrid 5 chỗ. Thông số theo Honda Việt Nam: động cơ 2.0L kết hợp mô-tơ, công suất tổng hợp 204 HP, mô-men xoắn mô-tơ 335 Nm, hộp số E-CVT, dẫn động cầu trước và mức tiêu thụ nhiên liệu kết hợp công bố 5,2 lít/100 km. Kích thước 4.691 x 1.866 x 1.681 mm, chiều dài cơ sở 2.701 mm. Giá bán lẻ đề xuất Honda Việt Nam công bố tháng 02/2026 là 1,25 tỷ đồng; showroom cần xác nhận giá và ưu đãi hiện hành.','Ngoại thất CR-V thế hệ mới với đèn LED, mâm 18 inch và cửa sổ trời toàn cảnh theo trang bị e:HEV RS.','Khoang lái 5 chỗ, màn hình hiển thị trung tâm 10,2 inch, cửa sổ trời toàn cảnh và các tiện nghi theo cấu hình e:HEV RS.','Honda SENSING, 8 túi khí, camera 360 độ và các hệ thống hỗ trợ an toàn theo cấu hình Honda Việt Nam.','https://www.honda.com.vn/o-to/san-pham/honda-crv/',1
FROM car_categories cc WHERE cc.slug='suv' AND NOT EXISTS(SELECT 1 FROM cars WHERE brand='Honda' AND model='CR-V' AND trim_name='e:HEV RS');

UPDATE cars SET price=1250000000,description='SUV hybrid 5 chỗ. Thông số theo Honda Việt Nam: động cơ 2.0L kết hợp mô-tơ, công suất tổng hợp 204 HP, mô-men xoắn mô-tơ 335 Nm, hộp số E-CVT, dẫn động cầu trước và mức tiêu thụ nhiên liệu kết hợp công bố 5,2 lít/100 km. Kích thước 4.691 x 1.866 x 1.681 mm, chiều dài cơ sở 2.701 mm. Giá bán lẻ đề xuất Honda Việt Nam công bố tháng 02/2026 là 1,25 tỷ đồng; showroom cần xác nhận giá và ưu đãi hiện hành.' WHERE brand='Honda' AND model='CR-V' AND trim_name='e:HEV RS';

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/honda/crv-exterior-1.jpg' image_url,'Honda CR-V e:HEV RS ngoại thất góc trước' alt_text,1 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/honda/crv-exterior-2.jpg','Honda CR-V e:HEV RS ngoại thất góc sau',2 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/honda/crv-interior-1.jpg','Nội thất Honda CR-V e:HEV RS - hàng ghế và cửa sổ trời',3 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/honda/crv-interior-2.jpg','Khoang lái Honda CR-V e:HEV RS',4
) x ON 1=1
WHERE c.brand='Honda' AND c.model='CR-V' AND c.trim_name='e:HEV RS'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);

INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url,is_active)
SELECT cc.id,'Mazda','SUV','Mazda CX-5 2.0 Premium Sport','CX-5','2.0 Premium Sport',2026,849000000,0,5,'Xăng','SkyActiv-G 2.0L, 1.998 cc; 154 HP tại 6.000 rpm; 200 Nm tại 4.000 rpm','Tự động 6 cấp','Cầu trước','/assets/images/cars/gallery/mazda/cx5-exterior-1.jpg','/assets/images/cars/gallery/mazda/cx5-interior-1.jpg','SUV 5 chỗ Mazda CX-5 2.0 Premium Sport. Thông số Mazda Việt Nam: động cơ SkyActiv-G 2.0L, công suất 154 HP, mô-men xoắn 200 Nm, hộp số tự động 6 cấp, dẫn động cầu trước. Kích thước 4.590 x 1.845 x 1.680 mm, chiều dài cơ sở 2.700 mm, khoảng sáng gầm 200 mm, dung tích hành lý 442 lít. Giá tham khảo theo bảng phiên bản Mazda Việt Nam; cần xác nhận tại đại lý.','Thiết kế Kodo với đèn LED, mâm hợp kim 19 inch và các chi tiết ngoại thất theo phiên bản Premium Sport.','Khoang cabin 5 chỗ bọc da; màn hình giải trí 8 inch, cấu hình ghế và âm thanh theo phiên bản. Ảnh hãng thể hiện hàng ghế trước và sau.','Các hệ thống an toàn Mazda i-Activsense và trang bị hỗ trợ lái thay đổi theo phiên bản; vui lòng xác nhận cấu hình thực tế.','https://mazdamotors.vn/vehicles/mazda-cx-5/grades',1
FROM car_categories cc WHERE cc.slug='suv' AND NOT EXISTS(SELECT 1 FROM cars WHERE brand='Mazda' AND model='CX-5' AND trim_name='2.0 Premium Sport');

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,x.image_type,x.image_url,x.alt_text,x.sort_order
FROM cars c JOIN (
 SELECT 'EXTERIOR' image_type,'/assets/images/cars/gallery/mazda/cx5-exterior-1.jpg' image_url,'Mazda CX-5 ngoại thất màu đỏ - ảnh Mazda' alt_text,1 sort_order UNION ALL
 SELECT 'EXTERIOR','/assets/images/cars/gallery/mazda/cx5-exterior-2.jpg','Mazda CX-5 ngoại thất góc ngang - ảnh Mazda Việt Nam',2 UNION ALL
 SELECT 'INTERIOR','/assets/images/cars/gallery/mazda/cx5-interior-1.jpg','Nội thất Mazda CX-5 - hàng ghế trước và sau',3
) x ON 1=1
WHERE c.brand='Mazda' AND c.model='CX-5' AND c.trim_name='2.0 Premium Sport'
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_url=x.image_url);
