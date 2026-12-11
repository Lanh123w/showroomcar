-- Ensure every active model line has a useful parts catalog, including vehicles
-- added by later catalog migrations. INSERT IGNORE keeps this migration repeatable.
DELETE p FROM parts p
INNER JOIN cars c ON c.brand=p.vehicle_brand AND c.model=p.vehicle_model
WHERE c.is_active=1 AND c.fuel_type='Điện'
  AND p.sku REGEXP '-(OILFILTER|AIRFILTER|SPARKPLUG)$';

INSERT IGNORE INTO parts(sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description)
SELECT CONCAT(LOWER(REPLACE(v.vehicle_brand,' ','')),'-',LOWER(REPLACE(v.vehicle_model,' ','-')),'-',t.code),
       t.category,t.name,'Phụ tùng tương thích',v.vehicle_brand,v.vehicle_model,
       GREATEST(v.year-5,2020),v.year,t.price,8,t.image_url,
       CONCAT(t.description,' Phù hợp tham khảo cho ',v.vehicle_brand,' ',v.vehicle_model,
              '. Danh mục tương thích mẫu; vui lòng đối chiếu đời xe, phiên bản và mã VIN trước khi đặt.')
FROM (
    SELECT brand vehicle_brand,model vehicle_model,MAX(year) year,MAX(fuel_type='Điện') is_electric
    FROM cars WHERE is_active=1 AND model<>'' GROUP BY brand,model
) v
CROSS JOIN (
    SELECT 'OILFILTER' code,'Bảo dưỡng' category,'Lọc dầu động cơ' name,155000 price,'/assets/images/parts/oil-filter.jpg' image_url,'Lọc dầu thay thế, hỗ trợ giữ cặn bẩn trong chu kỳ bảo dưỡng.' description UNION ALL
    SELECT 'AIRFILTER','Bảo dưỡng','Lọc gió động cơ',245000,'/assets/images/parts/toyota-air-filter.png','Lọc bụi đầu vào động cơ; thay theo lịch sử dụng và điều kiện đường.' UNION ALL
    SELECT 'CABINFILTER','Bảo dưỡng','Lọc gió điều hòa cabin',185000,'/assets/images/parts/cabin-filter.jpg','Lọc bụi cho hệ thống điều hòa cabin.' UNION ALL
    SELECT 'WIPER','Điện và tầm nhìn','Bộ gạt mưa trước',320000,'/assets/images/parts/wiper-set.png','Cặp lưỡi gạt mưa thay thế; cần đối chiếu chiều dài và đầu nối.' UNION ALL
    SELECT 'BRAKEPAD','Phanh và an toàn','Bộ má phanh trước',890000,'/assets/images/parts/brake-pads.jpg','Bộ má phanh trước; cần kiểm tra mã theo phiên bản và hệ thống phanh.' UNION ALL
    SELECT 'SPARKPLUG','Động cơ','Bộ bugi động cơ',480000,'/assets/images/parts/spark-plug.jpg','Bugi thay thế cho động cơ xăng; không dùng cho xe thuần điện.' UNION ALL
    SELECT 'HEADLAMP','Thân vỏ và chiếu sáng','Cụm đèn pha',2850000,'/assets/images/parts/headlamp.jpg','Cụm đèn thay thế; vị trí trái/phải và chân giắc tùy phiên bản.' UNION ALL
    SELECT 'FLOOR','Nội thất và tiện ích','Bộ thảm lót sàn theo xe',1250000,'/assets/images/parts/floor-mats-real.jpg','Bộ thảm lót sàn; xác nhận kiểu dáng theo đời xe.' UNION ALL
    SELECT 'BATTERY','Điện và khởi động','Ắc quy 12V',1850000,'/assets/images/parts/battery-12v.jpg','Ắc quy 12V; cần đối chiếu thông số và kích thước theo xe.' UNION ALL
    SELECT 'SHOCK','Gầm và hệ thống treo','Cặp giảm xóc trước',2350000,'/assets/images/parts/shock-absorber.jpg','Cặp giảm xóc thay thế; xác nhận đời xe và cấu hình hệ thống treo.'
) t
WHERE v.is_electric=0 OR t.code NOT IN ('OILFILTER','AIRFILTER','SPARKPLUG');
