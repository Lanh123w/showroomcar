INSERT IGNORE INTO parts(sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description)
SELECT CONCAT(LOWER(REPLACE(v.vehicle_brand,' ','')),'-',LOWER(REPLACE(v.vehicle_model,' ','-')),'-',t.code),t.category,t.name,'Phụ tùng tương thích',v.vehicle_brand,v.vehicle_model,2020,2026,t.price,12,CASE WHEN t.code='FLOOR' AND v.vehicle_model='Ranger' THEN '/assets/images/parts/ford-ranger-mats.jpg' WHEN t.code='FLOOR' AND v.vehicle_model='Corolla Cross' THEN '/assets/images/parts/toyota-floor-mats.jpg' ELSE t.image_url END,CONCAT(t.description,' Dòng xe tương thích: ',v.vehicle_brand,' ',v.vehicle_model,'. Dữ liệu mẫu; vui lòng xác nhận mã phụ tùng theo số VIN trước khi đặt hàng.')
FROM (SELECT DISTINCT brand vehicle_brand,model vehicle_model FROM cars WHERE is_active=1 AND model<>'') v
CROSS JOIN (
 SELECT 'OILFILTER' code,'Bảo dưỡng' category,'Lọc dầu động cơ' name,155000 price,'/assets/images/parts/oil-filter.jpg' image_url,'Lọc dầu thay thế, hỗ trợ giữ cặn bẩn trong chu kỳ bảo dưỡng.' description UNION ALL
 SELECT 'AIRFILTER','Bảo dưỡng','Lọc gió động cơ',245000,'/assets/images/parts/toyota-air-filter.png','Lọc bụi đầu vào động cơ; thay theo lịch sử dụng và điều kiện đường.' UNION ALL
 SELECT 'CABINFILTER','Bảo dưỡng','Lọc gió điều hòa cabin',185000,'/assets/images/parts/cabin-filter.jpg','Lọc bụi cho hệ thống điều hòa, giúp cabin sạch thoáng hơn.' UNION ALL
 SELECT 'WIPER','Điện và tầm nhìn','Bộ gạt mưa trước',320000,'/assets/images/parts/wiper-set.png','Cặp lưỡi gạt mưa thay thế; chọn đúng chiều dài và đầu nối của xe.' UNION ALL
 SELECT 'BRAKEPAD','Phanh và an toàn','Bộ má phanh trước',890000,'/assets/images/parts/brake-pads.jpg','Bộ má phanh trước; cần kiểm tra mã theo phiên bản và hệ thống phanh.' UNION ALL
 SELECT 'SPARKPLUG','Động cơ','Bộ bugi động cơ',480000,'/assets/images/parts/spark-plug.jpg','Bugi thay thế theo cấu hình động cơ xăng; không áp dụng cho bản diesel hoặc xe điện.' UNION ALL
 SELECT 'HEADLAMP','Thân vỏ và chiếu sáng','Cụm đèn pha',2850000,'/assets/images/parts/headlamp.jpg','Cụm đèn thay thế; hình ảnh minh họa, vị trí trái/phải và chân giắc tùy phiên bản.' UNION ALL
 SELECT 'FLOOR','Nội thất và tiện ích','Bộ thảm lót sàn theo xe',1250000,'/assets/images/parts/floor-mats-real.jpg','Bộ thảm lót sàn; ảnh mẫu minh họa chủng loại.' UNION ALL
 SELECT 'BATTERY','Điện và khởi động','Ắc quy 12V',1850000,'/assets/images/parts/battery-12v.jpg','Ắc quy theo thông số điện áp, kích thước và dung lượng phù hợp từng phiên bản.' UNION ALL
 SELECT 'SHOCK','Gầm và hệ thống treo','Cặp giảm xóc trước',2350000,'/assets/images/parts/shock-absorber.jpg','Cặp giảm xóc thay thế; cần xác nhận đời xe và cấu hình hệ thống treo.'
) t;

-- Vehicle-specific accessory photos are only attached to the matching model line.
INSERT IGNORE INTO parts(sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description)
SELECT CONCAT(LOWER(REPLACE(brand,' ','')),'-',LOWER(REPLACE(model,' ','-')),'-CARGO'), 'Nội thất và tiện ích','Khay lót khoang hành lý','Toyota chính hãng',brand,model,2022,2026,990000,6,'/assets/images/parts/toyota-cargo-tray.jpg','Khay khoang hành lý Toyota Corolla Cross. Xác nhận phiên bản và năm xe trước khi đặt.' FROM cars WHERE brand='Toyota' AND model='Corolla Cross' AND is_active=1 LIMIT 1;
INSERT IGNORE INTO parts(sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description)
SELECT CONCAT(LOWER(REPLACE(brand,' ','')),'-',LOWER(REPLACE(model,' ','-')),'-MUD'), 'Ngoại thất và bảo vệ','Bộ chắn bùn','Toyota chính hãng',brand,model,2022,2026,780000,6,'/assets/images/parts/toyota-mudguards.jpg','Bộ chắn bùn Toyota Corolla Cross. Xác nhận phiên bản và năm xe trước khi đặt.' FROM cars WHERE brand='Toyota' AND model='Corolla Cross' AND is_active=1 LIMIT 1;
