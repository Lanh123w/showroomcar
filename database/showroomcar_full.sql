-- Showroomcar full install SQL: current tables, demo catalog, and required seed data.
-- Import only into a new/empty database. This script DROPS and recreates app tables.
-- It does not contain live customer accounts, chats, carts, or orders.

CREATE DATABASE IF NOT EXISTS showroomcar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE showroomcar;
-- Keep SQL literals and derived string expressions on the same collation as the schema in TiDB.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS chat_messages,chat_conversations,sepay_bank_transactions,order_status_history,payments,order_items,orders,carts,comments,reviews,installment_requests,test_drive_requests,bookings,contacts,services,promotions,news,banners,car_images,car_colors,parts,cars,car_categories,payment_qr_images,settings,app_sessions,password_reset_tokens,auth_login_attempts,auth_reset_attempts,users;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE users(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,google_subject VARCHAR(255) NULL,role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',is_active TINYINT(1) NOT NULL DEFAULT 1,staff_last_seen DATETIME NULL DEFAULT NULL,auth_version INT UNSIGNED NOT NULL DEFAULT 0,password_change_required TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE app_sessions(session_id VARCHAR(128) PRIMARY KEY,session_data MEDIUMBLOB NOT NULL,expires_at DATETIME NOT NULL,INDEX idx_app_sessions_expiry(expires_at)) ENGINE=InnoDB;
CREATE TABLE chat_conversations(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,guest_key CHAR(64) NOT NULL,customer_id BIGINT UNSIGNED NULL,assigned_staff_id BIGINT UNSIGNED NULL,status ENUM('bot','waiting','active','closed') NOT NULL DEFAULT 'bot',customer_last_seen DATETIME NULL DEFAULT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_chat_guest(guest_key,updated_at),INDEX idx_chat_customer(customer_id,updated_at),INDEX idx_chat_staff(assigned_staff_id,status),FOREIGN KEY(customer_id) REFERENCES users(id) ON DELETE SET NULL,FOREIGN KEY(assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE chat_messages(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,conversation_id BIGINT UNSIGNED NOT NULL,sender_type ENUM('customer','bot','staff','system') NOT NULL,sender_id BIGINT UNSIGNED NULL,content TEXT NOT NULL,payload JSON NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_chat_messages(conversation_id,id),FOREIGN KEY(conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE car_categories(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL UNIQUE,slug VARCHAR(120) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE cars(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category_id INT UNSIGNED NULL,brand VARCHAR(80) NOT NULL DEFAULT 'Ford',body_type VARCHAR(30) NOT NULL DEFAULT 'SUV',name VARCHAR(150) NOT NULL,model VARCHAR(100) NOT NULL DEFAULT '',trim_name VARCHAR(100) NOT NULL DEFAULT '',year SMALLINT NOT NULL,price BIGINT UNSIGNED NOT NULL,stock INT UNSIGNED NOT NULL DEFAULT 0,seat_count TINYINT UNSIGNED NOT NULL DEFAULT 5,fuel_type VARCHAR(50) NOT NULL DEFAULT '',engine VARCHAR(100) NOT NULL DEFAULT '',transmission VARCHAR(100) NOT NULL DEFAULT '',drivetrain VARCHAR(50) NOT NULL DEFAULT '',image_url VARCHAR(500) NOT NULL DEFAULT '',interior_image_url VARCHAR(500) NOT NULL DEFAULT '',description MEDIUMTEXT,exterior_description TEXT,interior_description TEXT,safety_features TEXT,official_url VARCHAR(500) NOT NULL DEFAULT '',is_active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_cars_category(category_id),INDEX idx_cars_brand(brand),INDEX idx_cars_body(body_type),INDEX idx_cars_price(price),INDEX idx_cars_active(is_active),CONSTRAINT fk_car_category FOREIGN KEY(category_id) REFERENCES car_categories(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE parts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,sku VARCHAR(80) NOT NULL UNIQUE,category VARCHAR(100) NOT NULL,name VARCHAR(180) NOT NULL,brand VARCHAR(100) NOT NULL DEFAULT 'Aftermarket',vehicle_brand VARCHAR(80) NOT NULL,vehicle_model VARCHAR(100) NOT NULL,year_from SMALLINT NOT NULL DEFAULT 2020,year_to SMALLINT NOT NULL DEFAULT 2026,price BIGINT UNSIGNED NOT NULL,stock INT UNSIGNED NOT NULL DEFAULT 0,image_url VARCHAR(500) NOT NULL DEFAULT '',description TEXT NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_parts_brand(vehicle_brand),INDEX idx_parts_model(vehicle_model),INDEX idx_parts_category(category),INDEX idx_parts_price(price),INDEX idx_parts_active(is_active)) ENGINE=InnoDB;
CREATE TABLE car_colors(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,car_id BIGINT UNSIGNED NOT NULL,color_name VARCHAR(80) NOT NULL,hex_code CHAR(7) NOT NULL,price_delta BIGINT NOT NULL DEFAULT 0,image_url VARCHAR(500) NOT NULL DEFAULT '',UNIQUE KEY uq_car_color(car_id,color_name),FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE car_images(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,car_id BIGINT UNSIGNED NOT NULL,color_id BIGINT UNSIGNED NULL,image_type ENUM('EXTERIOR','INTERIOR','DETAIL') NOT NULL,image_url VARCHAR(500) NOT NULL,alt_text VARCHAR(220) NOT NULL DEFAULT '',sort_order SMALLINT NOT NULL DEFAULT 0,INDEX idx_car_images(car_id,image_type,sort_order),FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,FOREIGN KEY(color_id) REFERENCES car_colors(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE banners(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(180) NOT NULL,image_url VARCHAR(500) NOT NULL,link_url VARCHAR(500) NOT NULL DEFAULT '/',sort_order INT NOT NULL DEFAULT 0,is_active TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB;
CREATE TABLE settings(setting_key VARCHAR(100) PRIMARY KEY,setting_value TEXT NOT NULL) ENGINE=InnoDB;
CREATE TABLE payment_qr_images(id TINYINT UNSIGNED PRIMARY KEY,mime_type VARCHAR(30) NOT NULL,image_data MEDIUMBLOB NOT NULL,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE news(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(220) NOT NULL,slug VARCHAR(240) NOT NULL UNIQUE,content MEDIUMTEXT NOT NULL,image_url VARCHAR(500) NOT NULL DEFAULT '',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE promotions(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(220) NOT NULL,description TEXT NOT NULL,image_url VARCHAR(500) NOT NULL DEFAULT '',starts_at DATE NOT NULL,ends_at DATE NOT NULL,is_active TINYINT(1) DEFAULT 1,INDEX idx_promo_dates(starts_at,ends_at)) ENGINE=InnoDB;
CREATE TABLE services(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(180) NOT NULL,icon VARCHAR(100) NOT NULL DEFAULT 'bi-tools',description TEXT NOT NULL) ENGINE=InnoDB;
CREATE TABLE bookings(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,phone VARCHAR(30) NOT NULL,service_type VARCHAR(100) NOT NULL,booking_date DATE NOT NULL,note TEXT,status VARCHAR(30) NOT NULL DEFAULT 'PENDING',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_booking_date(booking_date),INDEX idx_booking_status(status)) ENGINE=InnoDB;
CREATE TABLE test_drive_requests(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NULL,car_id BIGINT UNSIGNED NULL,name VARCHAR(120) NOT NULL,phone VARCHAR(30) NOT NULL,note TEXT,status VARCHAR(30) NOT NULL DEFAULT 'NEW',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE contacts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,phone VARCHAR(30) NOT NULL,message TEXT NOT NULL,status VARCHAR(30) NOT NULL DEFAULT 'NEW',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_contact_status(status)) ENGINE=InnoDB;
CREATE TABLE installment_requests(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NULL,car_id BIGINT UNSIGNED NULL,customer_name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL,phone VARCHAR(30) NOT NULL,down_payment BIGINT UNSIGNED NOT NULL,months SMALLINT UNSIGNED NOT NULL,annual_rate DECIMAL(6,3) NOT NULL,monthly_payment BIGINT UNSIGNED NOT NULL,status VARCHAR(30) NOT NULL DEFAULT 'PENDING',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_installment_status(status),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE carts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL UNIQUE,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE orders(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,order_code VARCHAR(32) NOT NULL UNIQUE,total_amount BIGINT UNSIGNED NOT NULL,order_status VARCHAR(40) NOT NULL,payment_status VARCHAR(30) NOT NULL,payment_method VARCHAR(20) NOT NULL,buyer_name VARCHAR(120) NOT NULL,buyer_phone VARCHAR(30) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_order_status(order_status),INDEX idx_order_created(created_at),FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE order_items(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,car_id BIGINT UNSIGNED NULL,part_id BIGINT UNSIGNED NULL,car_name VARCHAR(150) NOT NULL,quantity SMALLINT UNSIGNED NOT NULL,unit_price BIGINT UNSIGNED NOT NULL,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE SET NULL,FOREIGN KEY(part_id) REFERENCES parts(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE payments(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,provider ENUM('CPAY','SHOWROOM','BANK_TRANSFER','SEPAY') NOT NULL,transaction_code VARCHAR(50) NOT NULL UNIQUE,amount BIGINT UNSIGNED NOT NULL,status ENUM('PENDING','SUCCESS','FAILED','CANCELLED') NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,processed_at DATETIME NULL,INDEX idx_payment_order(order_id),FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE order_status_history(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,status VARCHAR(40) NOT NULL,note VARCHAR(255),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE sepay_bank_transactions(transaction_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,order_id BIGINT UNSIGNED NULL,account_number VARCHAR(80) NOT NULL DEFAULT '',transfer_amount BIGINT UNSIGNED NOT NULL,reference_code VARCHAR(100) NOT NULL DEFAULT '',transaction_content VARCHAR(500) NOT NULL DEFAULT '',outcome ENUM('MATCHED','UNMATCHED','REJECTED') NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX idx_sepay_bank_order(order_id),FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE comments(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,car_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,content TEXT NOT NULL,status ENUM('PENDING','APPROVED','HIDDEN') DEFAULT 'PENDING',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(car_id) REFERENCES cars(id),FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE reviews(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,car_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,rating TINYINT UNSIGNED NOT NULL,content TEXT,approved TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_review_user_car(user_id,car_id),FOREIGN KEY(car_id) REFERENCES cars(id),FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;

USE showroomcar;
INSERT INTO users(name,email,password_hash,role,password_change_required) VALUES('Quản trị Ford','admin@ford.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',0);
INSERT INTO car_categories(name,slug) VALUES('SUV','suv'),('Bán tải','ban-tai'),('Sedan','sedan');
INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url) VALUES
(1,'Ford','SUV','Ford Territory Titanium','Territory','Titanium',2026,819000000,5,5,'Xăng','1.5L EcoBoost I4, 160 PS, 248 Nm','Tự động 7 cấp','Cầu trước','/assets/images/ford-uploads/1758744577462_fordteri.jpeg','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-3-768x768-territory-interior-dashboard-desktop.webp','SUV đô thị 5 chỗ, động cơ EcoBoost 1.5L và hộp số tự động 7 cấp.','Thiết kế ngoại thất đô thị, phù hợp di chuyển hằng ngày.','Táp-lô màn hình kép, không gian tiện nghi cho gia đình.','Các tính năng hỗ trợ lái thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-territory/'),
(2,'Ford','Bán tải','Ford Ranger Wildtrak','Ranger','Wildtrak',2026,979000000,4,5,'Diesel','2.0L Bi-Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','https://www.ford.com.vn/content/dam/ecomm/mvp_dummyassets/vn/nameplate/next-gen-ranger/overview/features/ranger-features-2.webp','Bán tải đa dụng hướng tới công việc và những chuyến đi xa.','Thùng hàng rộng, thiết kế mạnh mẽ.','Khoang lái hiện đại, tiện ích theo phiên bản.','Các tính năng an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/showroom/trucks/ford-ranger/'),
(1,'Ford','SUV','Ford Everest Titanium','Everest','Titanium',2026,1399000000,3,7,'Diesel','2.0L Bi-Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758732759961_fordeverst.jpg','https://www.ford.com.vn/content/dam/Ford/vn/nameplate/everest/overview/cards/heated-cooling-seats-with-arrows-card.webp','SUV gia đình 7 chỗ, phù hợp hành trình dài.','Thân xe lớn, thiết kế SUV đa dụng.','Không gian ba hàng ghế, tiện nghi theo phiên bản.','Các tính năng hỗ trợ lái thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-everest/'),
(1,'Ford','SUV','Ford Mustang Mach-E','Mustang Mach-E','Premium AWD',2026,1699000000,2,5,'Điện','395 PS, 676 Nm','Tự động','AWD','/assets/images/ford-uploads/1758744590509_mustangmatche.jpeg','https://www.ford.com.vn/content/dam/Ford/vn/nameplate/mustang-mach-e/overview/column-splitter/card-6.webp','SUV điện 5 chỗ, tầm hoạt động công bố tối đa 550 km tùy điều kiện.','SUV điện phong cách thể thao.','Khoang lái số hóa, tiện nghi theo phiên bản.','Trang bị hỗ trợ lái tùy cấu hình.','https://www.ford.com.vn/showroom/electric/ford-mustang-mach-e/'),
(3,'Toyota','Sedan','Toyota Vios 1.5G-CVT','Vios','1.5G-CVT',2026,545000000,5,5,'Xăng','1.5L','CVT','Cầu trước','/assets/images/cars/toyota-vios.png','https://www.toyota.com.vn/Resources/Images/EA8A4E51986F9C9FF23EB1A61DF3ACBD.png','Sedan 5 chỗ cho di chuyển hằng ngày, động cơ xăng 1.5L và hộp số CVT.','Kiểu dáng sedan gọn gàng.','Khoang lái tiện dụng, hình ảnh nội thất Toyota Việt Nam.','Hệ thống an toàn tùy phiên bản.','https://www.toyota.com.vn/vios'),
(1,'Toyota','SUV','Toyota Corolla Cross 1.8V','Corolla Cross','1.8V',2026,820000000,3,5,'Xăng','1.8L','CVT','Cầu trước','/assets/images/cars/toyota-corolla-cross.jpg','https://www.toyota.com.vn/Resources/Images/7054000DB27AE53A9F582470A6AEB19B.png','SUV 5 chỗ động cơ xăng 1.8L, phù hợp đi phố và đường dài.','Ngoại hình SUV đô thị.','Hình nội thất Corolla Cross; trang bị có thể khác theo phiên bản.','Toyota Safety Sense tùy cấu hình.','https://www.toyota.com.vn/corolla-cross?gradeId=1921'),
(1,'Toyota','SUV','Toyota Raize','Raize','1.0 Turbo CVT',2026,510000000,3,5,'Xăng','1.0L Turbo','CVT','Cầu trước','/assets/images/cars/toyota-raize.png','https://www.toyota.com.vn/Resources/Images/B68D7E4A7969C4C12139E65E7366365A.png','SUV đô thị 5 chỗ cỡ nhỏ với động cơ tăng áp 1.0L.','Thiết kế nhỏ gọn linh hoạt.','Khoang cabin và hộc chứa đồ tiện dụng.','Trang bị tùy phiên bản.','https://www.toyota.com.vn/raize'),
(2,'Toyota','Bán tải','Toyota Hilux Pro 2.8 4x2 AT','Hilux','Pro 2.8 4x2 AT',2026,706000000,3,5,'Diesel','2.8L','Tự động 6 cấp','4x2','/assets/images/cars/toyota-hilux.jpg','https://www.toyota.com.vn/media/0f5pg1yp/536a2c9b4789407a8b95ea99dd443714.png','Bán tải 5 chỗ động cơ diesel 2.8L, phục vụ công việc và đi lại.','Thùng hàng đa dụng.','Ảnh nội thất Hilux Pro 2026 từ Toyota Việt Nam.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/hilux?gradeId=540'),
(1,'Toyota','SUV','Toyota Fortuner 2.4 4x2 AT','Fortuner','2.4 4x2 AT',2026,1055000000,3,7,'Diesel','2.4L','Tự động 6 cấp','4x2','/assets/images/cars/toyota-fortuner.png','https://www.toyota.com.vn/media/w1hpv0fj/noi-that-fortuner-2.jpeg?height=415&mode=max&width=777','SUV 7 chỗ khung gầm cao, phù hợp gia đình và hành trình dài.','Thiết kế SUV cỡ trung.','Khoang lái và cabin Fortuner; trang bị có thể khác theo phiên bản.','Trang bị tùy phiên bản.','https://www.toyota.com.vn/fortuner');
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Trắng','#FFFFFF',0,image_url FROM cars WHERE model='Territory';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Đỏ','#C62828',0,'https://www.gpas-cache.ford.com/guid/d7862430-0950-329d-b507-a6071c001d5a.webp?catalogId=WSPA5-CF4-2024-TerritoryVNM202700%3Fimformat%3Dchrome&imwidth=600' FROM cars WHERE model='Territory';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Đen','#171717',0,image_url FROM cars WHERE model='Ranger';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Trắng','#FFFFFF',0,image_url FROM cars WHERE model='Everest';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Đen','#171717',0,'/assets/images/cars/toyota-fortuner.png' FROM cars WHERE model='Fortuner';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Trắng ngọc trai','#FFFFFF',8000000,'https://binhduong.toyota.com.vn/upload/filters/original/875-1-1657080043.png' FROM cars WHERE model='Fortuner';
INSERT INTO car_colors(car_id,color_name,hex_code,price_delta,image_url) SELECT id,'Đồng','#9B704A',0,'https://binhduong.toyota.com.vn/upload/filters/original/899-3-1657080043.png' FROM cars WHERE model='Fortuner';
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order) SELECT id,'EXTERIOR',image_url,CONCAT(name,' ngoại thất'),1 FROM cars WHERE image_url<>'';
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order) SELECT id,'INTERIOR',interior_image_url,CONCAT(name,' nội thất'),2 FROM cars WHERE interior_image_url<>'';
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order) SELECT id,'INTERIOR','https://www.toyota.com.vn/media/eaxfehxu/noi-that-fortuner-3.jpeg?height=412&mode=max&width=777',CONCAT(name,' hàng ghế nội thất'),3 FROM cars WHERE model='Fortuner';
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order) SELECT id,'INTERIOR','https://www.toyota.com.vn/media/bbhds2p5/noi-that-fortuner-7.jpeg?height=437&mode=max&width=778',CONCAT(name,' bảng đồng hồ nội thất'),4 FROM cars WHERE model='Fortuner';
INSERT INTO banners(title,image_url,link_url,sort_order) VALUES('Khám phá showroom','/assets/images/ford-uploads/banner1.jfif','/cars',1),('Đăng ký lái thử','/assets/images/ford-uploads/banner2.jfif','/booking',2);
INSERT INTO settings(setting_key,setting_value) VALUES('logo','/assets/images/ford-uploads/1758738115148_logoford.jpg'),('footer','Đồng hành cùng bạn trên mọi hành trình.'),('about','Tư vấn và giới thiệu các dòng xe.'),('hotline','1800 8888'),('email','hello@ford.local'),('address','TP. Hồ Chí Minh'),('zalo','https://zalo.me/'),('website','https://www.ford.com.vn/'),('facebook','https://facebook.com/');
INSERT INTO services(title,icon,description) VALUES('Bảo dưỡng định kỳ','bi-tools','Chăm sóc xe theo lịch bảo dưỡng.'),('Sửa chữa xe','bi-wrench','Đội ngũ kỹ thuật hỗ trợ kiểm tra và sửa chữa.'),('Lái thử','bi-car-front','Đăng ký trải nghiệm xe tại showroom.');
INSERT INTO news(title,slug,content,image_url) VALUES('Chào mừng đến Ford Showroom','chao-mung-ford-showroom','Khám phá các mẫu xe và đặt lịch tư vấn tại showroom.','/assets/images/ford-uploads/1758732792812_khaitruong.png');
INSERT INTO promotions(title,description,image_url,starts_at,ends_at,is_active) VALUES('Ưu đãi tư vấn xe','Liên hệ showroom để nhận thông tin chương trình áp dụng cho từng dòng xe.','/assets/images/ford-uploads/promo1.jpg','2026-01-01','2027-12-31',1);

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

-- Catalog expansion and complete model specific image galleries.
INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url)
SELECT x.category_id,x.brand,x.body_type,x.name,x.model,x.trim_name,2026,x.price,x.stock,x.seat_count,x.fuel_type,x.engine,x.transmission,x.drivetrain,x.image_url,x.interior_image_url,x.description,x.exterior_description,x.interior_description,x.safety_features,x.official_url
FROM (
 SELECT 1 category_id,'Ford' brand,'SUV' body_type,'Ford Territory Platinum' name,'Territory' model,'Platinum 1.5L AT' trim_name,916000000 price,3 stock,5 seat_count,'Xăng' fuel_type,'1.5L EcoBoost' engine,'Tự động 7 cấp' transmission,'Cầu trước' drivetrain,'/assets/images/ford-uploads/1758744577462_fordteri.jpeg' image_url,'https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-3-768x768-territory-interior-dashboard-desktop.webp' interior_image_url,'SUV đô thị 5 chỗ với động cơ EcoBoost 1.5L. Giá và trang bị tham khảo theo cấu hình mẫu.' description,'Ngoại thất Territory Platinum theo hình ảnh Ford Việt Nam.' exterior_description,'Khoang lái hiển thị theo ảnh nội thất cùng dòng Territory.' interior_description,'Trang bị an toàn thay đổi theo phiên bản.' safety_features,'https://www.ford.com.vn/suvs/ford-territory/' official_url UNION ALL
 SELECT 1,'Ford','SUV','Ford Territory Titanium X','Territory','Titanium X 1.5L AT',875000000,3,5,'Xăng','1.5L EcoBoost','Tự động 7 cấp','Cầu trước','/assets/images/ford-uploads/1758744577462_fordteri.jpeg','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-3-768x768-territory-interior-dashboard-desktop.webp','SUV đô thị 5 chỗ, phiên bản Titanium X. Giá và trang bị tham khảo theo cấu hình mẫu.','Ngoại thất Territory cùng dòng xe.','Khoang lái Territory theo ảnh Ford Việt Nam.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-territory/' UNION ALL
 SELECT 2,'Ford','Bán tải','Ford Ranger Stormtrak','Ranger','Stormtrak 2.0L Bi-Turbo',1209000000,2,5,'Diesel','2.0L Bi-Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','https://www.ford.com.vn/content/dam/ecomm/mvp_dummyassets/vn/nameplate/next-gen-ranger/overview/features/ranger-features-2.webp','Bán tải cabin kép 5 chỗ cho nhu cầu công việc và hành trình dài.','Ngoại thất Ranger theo ảnh dòng xe Ford.','Khoang lái Ranger theo ảnh Ford Việt Nam.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/showroom/trucks/ford-ranger/' UNION ALL
 SELECT 2,'Ford','Bán tải','Ford Ranger XLS 4x4 AT','Ranger','XLS 4x4 AT',800000000,3,5,'Diesel','2.0L Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758815534998_fordraptop.jpeg','https://www.ford.com.vn/content/dam/ecomm/mvp_dummyassets/vn/nameplate/next-gen-ranger/overview/features/ranger-features-2.webp','Bán tải cabin kép 5 chỗ. Giá và thông số phiên bản cần showroom xác nhận.','Ngoại thất Ranger theo ảnh dòng xe Ford.','Khoang lái Ranger theo ảnh Ford Việt Nam.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/showroom/trucks/ford-ranger/' UNION ALL
 SELECT 1,'Ford','SUV','Ford Everest Platinum 4x4','Everest','Platinum 4x4',1799000000,2,7,'Diesel','2.0L Bi-Turbo','Tự động 10 cấp','4x4','/assets/images/ford-uploads/1758732759961_fordeverst.jpg','https://www.ford.com.vn/content/dam/Ford/vn/nameplate/everest/overview/cards/heated-cooling-seats-with-arrows-card.webp','SUV 7 chỗ cho gia đình và hành trình dài. Giá và trang bị tham khảo theo cấu hình mẫu.','Ngoại thất Everest theo ảnh dòng xe Ford.','Ghế và tiện nghi trong cabin Ford Everest.','Trang bị an toàn thay đổi theo phiên bản.','https://www.ford.com.vn/suvs/ford-everest/' UNION ALL
 SELECT 1,'Toyota','SUV','Toyota Yaris Cross 1.5V','Yaris Cross','1.5V',789000000,3,5,'Xăng','1.5L','CVT','Cầu trước','/assets/images/cars/toyota-yaris-cross.png','https://www.toyota.com.vn/Resources/Images/B68D7E4A7969C4C12139E65E7366365A.png','SUV đô thị 5 chỗ. Hình ảnh minh họa theo dòng Yaris Cross.','Ngoại thất Toyota Yaris Cross.','Nội thất cùng dòng Yaris Cross.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/yaris-cross' UNION ALL
 SELECT 1,'Toyota','SUV','Toyota Corolla Cross 1.8G','Corolla Cross','1.8G',820000000,3,5,'Xăng','1.8L','CVT','Cầu trước','/assets/images/cars/toyota-corolla-cross.jpg','https://www.toyota.com.vn/Resources/Images/7054000DB27AE53A9F582470A6AEB19B.png','SUV đô thị 5 chỗ, phiên bản 1.8G. Giá và trang bị tham khảo theo cấu hình mẫu.','Ngoại thất Toyota Corolla Cross.','Nội thất cùng dòng Corolla Cross.','Toyota Safety Sense tùy cấu hình.','https://www.toyota.com.vn/corolla-cross' UNION ALL
 SELECT 3,'Toyota','Sedan','Toyota Vios 1.5E-MT','Vios','1.5E-MT',458000000,4,5,'Xăng','1.5L','Số sàn 5 cấp','Cầu trước','/assets/images/cars/toyota-vios.png','https://www.toyota.com.vn/Resources/Images/EA8A4E51986F9C9FF23EB1A61DF3ACBD.png','Sedan 5 chỗ gọn gàng cho di chuyển hằng ngày.','Ngoại thất Toyota Vios.','Nội thất cùng dòng Toyota Vios.','Trang bị an toàn tùy phiên bản.','https://www.toyota.com.vn/vios'
) x
WHERE NOT EXISTS (
    SELECT 1 FROM cars existing
    WHERE CAST(existing.name AS BINARY) = CAST(x.name AS BINARY)
);

-- Fill gallery entries for every active car from OEM images of its exact model line.
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,'EXTERIOR',c.image_url,CONCAT(c.name,' ngoại thất'),1 FROM cars c
WHERE c.is_active=1 AND c.image_url<>'' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_type='EXTERIOR');
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,'INTERIOR',COALESCE(NULLIF(c.interior_image_url,''),peer.interior_image_url),CONCAT(c.brand,' ',c.model,' nội thất'),2
FROM cars c JOIN (SELECT brand,model,MAX(NULLIF(interior_image_url,'')) interior_image_url FROM cars WHERE is_active=1 GROUP BY brand,model) peer ON peer.brand=c.brand AND peer.model=c.model
WHERE c.is_active=1 AND (c.interior_image_url<>'' OR peer.interior_image_url IS NOT NULL)
AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.image_type='INTERIOR');

-- Add model matched Ford gallery angles from Ford Vietnam's image galleries.
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,'DETAIL','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/territory/2027/overview/gallery-2/ford-nameplate-vn-gallery-2-996x498-territory-territory-pm25-air-purifier.webp',CONCAT(c.name,' chi tiết tiện nghi'),3 FROM cars c WHERE c.brand='Ford' AND c.model='Territory' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.sort_order=3);
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,'DETAIL','https://www.ford.com.vn/content/dam/na/ford/vi_vn/nameplate/everest/2027/overview/gallery/ford-everest-in-acacia-green-view-from-hood-996x498-desktop.webp',CONCAT(c.name,' góc nhìn ngoại thất'),3 FROM cars c WHERE c.brand='Ford' AND c.model='Everest' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.sort_order=3);
INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,'INTERIOR','https://www.ford.com.vn/content/dam/ecomm/VN/namepate/transit/overview/transit-interior-desktop.webp',CONCAT(c.name,' nội thất khoang hành khách'),3 FROM cars c WHERE c.brand='Ford' AND c.model='Transit' AND NOT EXISTS(SELECT 1 FROM car_images i WHERE i.car_id=c.id AND i.sort_order=3);

-- Expand the 10 existing model lines with six additional product groups.
INSERT IGNORE INTO parts(sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description)
SELECT CONCAT(LOWER(REPLACE(v.vehicle_brand,' ','')),'-',LOWER(REPLACE(v.vehicle_model,' ','-')),'-',t.code),t.category,t.name,'Phụ tùng tương thích',v.vehicle_brand,v.vehicle_model,2020,2026,t.price,8,t.image_url,CONCAT(t.description,' Ảnh minh họa; vui lòng đối chiếu đời xe và mã VIN trước khi đặt.')
FROM (SELECT DISTINCT brand vehicle_brand,model vehicle_model FROM cars WHERE is_active=1 AND model<>'') v
CROSS JOIN (
 SELECT 'CARGO' code,'Nội thất và tiện ích' category,'Khay lót khoang hành lý' name,990000 price,'/assets/images/parts/toyota-cargo-tray.jpg' image_url,'Khay bảo vệ khoang hành lý, hình minh họa.' description UNION ALL
 SELECT 'MUDGUARD','Ngoại thất và bảo vệ','Bộ chắn bùn theo xe',780000,'/assets/images/parts/toyota-mudguards.jpg','Bộ chắn bùn, cần xác nhận đời xe và vị trí lắp.' UNION ALL
 SELECT 'BRAKEDISC','Phanh và an toàn','Đĩa phanh trước',1850000,'/assets/images/parts/brake-disc.jpg','Đĩa phanh thay thế, cần kiểm tra hệ thống phanh theo phiên bản.' UNION ALL
 SELECT 'BATTERYPLUS','Điện và khởi động','Bộ kiểm tra và sạc ắc quy',1250000,'/assets/images/parts/battery-charger.jpg','Thiết bị chăm sóc ắc quy 12V.' UNION ALL
 SELECT 'SHOCKREAR','Gầm và hệ thống treo','Cặp giảm xóc sau',2450000,'/assets/images/parts/shock-absorber.jpg','Cặp giảm xóc sau, xác nhận cấu hình gầm trước khi đặt.' UNION ALL
 SELECT 'LIGHTBULB','Thân vỏ và chiếu sáng','Bộ bóng đèn chiếu sáng',490000,'/assets/images/parts/headlight-bulb.jpg','Bộ bóng đèn thay thế, kiểm tra đúng chân đèn và công suất.'
) t;

-- Refresh line-level exterior/interior galleries using Toyota dealer editorial photos
-- and Ford Vietnam product-gallery assets. Existing hero images stay in place.
DROP TEMPORARY TABLE IF EXISTS car_gallery_import;
CREATE TEMPORARY TABLE car_gallery_import (
    brand VARCHAR(80) NOT NULL,
    model VARCHAR(100) NOT NULL,
    image_type ENUM('EXTERIOR','INTERIOR') NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    alt_text VARCHAR(220) NOT NULL,
    sort_order SMALLINT NOT NULL,
    INDEX idx_gallery_import (brand,model,image_type,sort_order)
) ENGINE=Memory DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Add distinct EV and hybrid model lines with model-specific local galleries.
INSERT IGNORE INTO car_categories(name,slug) VALUES ('Hatchback','hatchback');

DROP TEMPORARY TABLE IF EXISTS electrified_catalog_import;
CREATE TEMPORARY TABLE electrified_catalog_import (
  brand VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  body_type VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  name VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  model VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  trim_name VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL,
  seat_count TINYINT UNSIGNED NOT NULL,
  fuel_type VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  engine VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  transmission VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  drivetrain VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  exterior_a VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  exterior_b VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  interior_a VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  interior_b VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  official_url VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO electrified_catalog_import VALUES
('VinFast','SUV','VinFast VF 3 Eco','VF 3','Eco',285000000,3,4,'Điện','Mô-tơ điện 30 kW','Tự động','Cầu sau','/assets/images/cars/gallery/electrified/vf3-ext-front.webp','/assets/images/cars/gallery/electrified/vf3-ext-rear.webp','/assets/images/cars/gallery/electrified/vf3-int-cockpit.webp','/assets/images/cars/gallery/electrified/vf3-int-cockpit.webp','https://vinfastauto.com/vn_vi/dat-coc-xe-dien-vf3'),
('VinFast','SUV','VinFast VF 5 Plus','VF 5','Plus',496000000,3,5,'Điện','Mô-tơ điện','Tự động','Cầu trước','/assets/images/cars/gallery/electrified/vf5-ext-a.webp','/assets/images/cars/gallery/electrified/vf5-ext-b.webp','/assets/images/cars/gallery/electrified/vf5-int-a.webp','/assets/images/cars/gallery/electrified/vf5-int-b.webp','https://vinfastauto.com/vn_vi/dat-coc-xe-dien-vf5'),
('VinFast','SUV','VinFast VF 6 Plus','VF 6','Plus',715000000,2,5,'Điện','Mô-tơ điện 130 kW','Tự động','Cầu trước','/assets/images/cars/gallery/electrified/vf6-ext-a.webp','/assets/images/cars/gallery/electrified/vf6-ext-b.webp','/assets/images/cars/gallery/electrified/vf6-int-a.webp','/assets/images/cars/gallery/electrified/vf6-int-b.webp','https://vinfastauto.com/vn_vi/dat-coc-xe-vf6-moi'),
('VinFast','SUV','VinFast VF 7 Eco','VF 7','Eco',740000000,2,5,'Điện','Mô-tơ điện','Tự động','Cầu trước','/assets/images/cars/gallery/electrified/vf7-ext-a.webp','/assets/images/cars/gallery/electrified/vf7-ext-b.webp','/assets/images/cars/gallery/electrified/vf7-int-a.webp','/assets/images/cars/gallery/electrified/vf7-int-b.webp','https://vinfastauto.com/vn_vi/dat-coc-xe-dien-vf7'),
('VinFast','SUV','VinFast VF 8 Eco','VF 8','Eco',898000000,2,5,'Điện','Mô-tơ điện','Tự động','AWD','/assets/images/cars/gallery/electrified/vf8-ext-a.webp','/assets/images/cars/gallery/electrified/vf8-ext-b.webp','/assets/images/cars/gallery/electrified/vf8-int-a.webp','/assets/images/cars/gallery/electrified/vf8-int-b.webp','https://vinfastauto.com/vn_vi/dat-coc-xe-vf8'),
('BYD','Hatchback','BYD Dolphin','Dolphin','GLX',659000000,2,5,'Điện','Mô-tơ điện','Tự động','Cầu trước','/assets/images/cars/gallery/electrified/dolphin-ext-a.jpg','/assets/images/cars/gallery/electrified/dolphin-ext-b.jpg','/assets/images/cars/gallery/electrified/dolphin-int-a.jpg','/assets/images/cars/gallery/electrified/dolphin-int-b.jpg','https://www.byd.com/vn/car/dolphin.html'),
('BYD','SUV','BYD Atto 3 Standard Range','Atto 3','Standard Range',766000000,2,5,'Điện','Mô-tơ điện 150 kW','Tự động','Cầu trước','/assets/images/cars/gallery/electrified/atto3-ext-a.jpg','/assets/images/cars/gallery/electrified/atto3-ext-b.jpg','/assets/images/cars/gallery/electrified/atto3-int-a.jpg','/assets/images/cars/gallery/electrified/atto3-int-b.jpg','https://www.byd.com/vn/car/atto3'),
('BYD','SUV','BYD Sealion 6 Premium DM-i','Sealion 6','Premium DM-i',936000000,2,5,'Hybrid','1.5L DM-i hybrid sạc ngoài','E-CVT','Cầu trước','/assets/images/cars/gallery/electrified/sealion6-ext-a.jpg','/assets/images/cars/gallery/electrified/sealion6-ext-b.jpg','/assets/images/cars/gallery/electrified/sealion6-int-a.jpg','/assets/images/cars/gallery/electrified/sealion6-int-b.jpg','https://www.byd.com/vn/car/sealion6'),
('Hyundai','SUV','Hyundai IONIQ 5 Exclusive','IONIQ 5','Exclusive',1500000000,1,5,'Điện','Mô-tơ điện','Tự động','Cầu sau','/assets/images/cars/gallery/electrified/ioniq5-ext-a.jpg','/assets/images/cars/gallery/electrified/ioniq5-ext-b.jpg','/assets/images/cars/gallery/electrified/ioniq5-int-a.jpg','/assets/images/cars/gallery/electrified/ioniq5-int-b.jpg','https://hyundai-tcmotor.vn/ioniq-5'),
('Kia','SUV','Kia Sorento HEV Signature AWD','Sorento','HEV Signature AWD',1399000000,1,7,'Hybrid','1.6L Turbo Hybrid','Tự động 6 cấp','AWD','/assets/images/cars/gallery/electrified/sorento-ext-a.webp','/assets/images/cars/gallery/electrified/sorento-ext-b.webp','/assets/images/cars/gallery/electrified/sorento-int-a.webp','/assets/images/cars/gallery/electrified/sorento-int-b.webp','https://kiakontum.vn/chi-tiet-san-pham/new-sorento-hybrid');

INSERT INTO cars(category_id,brand,body_type,name,model,trim_name,year,price,stock,seat_count,fuel_type,engine,transmission,drivetrain,image_url,interior_image_url,description,exterior_description,interior_description,safety_features,official_url,is_active)
SELECT cc.id,x.brand,x.body_type,x.name,x.model,x.trim_name,2026,x.price,x.stock,x.seat_count,x.fuel_type,x.engine,x.transmission,x.drivetrain,x.exterior_a,x.interior_a,
 CONCAT(x.name,' phiên bản ',x.trim_name,'. Giá tham khảo, vui lòng xác nhận phiên bản và giá bán với showroom.'),
 CONCAT('Ảnh ngoại thất ',x.name,' lấy từ thư viện hình ảnh của hãng.'),
 CONCAT('Ảnh nội thất ',x.name,' lấy từ thư viện hình ảnh của hãng.'),
 'Trang bị an toàn tùy phiên bản và thị trường.',x.official_url,1
FROM electrified_catalog_import x JOIN car_categories cc
  ON CAST(cc.name AS BINARY) = CAST(x.body_type AS BINARY)
WHERE NOT EXISTS (
  SELECT 1 FROM cars c
  WHERE CAST(c.name AS BINARY) = CAST(x.name AS BINARY)
);

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,g.image_type,g.image_url,g.alt_text,g.sort_order
FROM electrified_catalog_import x JOIN cars c
  ON CAST(c.name AS BINARY) = CAST(x.name AS BINARY)
 AND CAST(c.brand AS BINARY) = CAST(x.brand AS BINARY)
CROSS JOIN (
 SELECT 'VinFast VF 3 Eco' name,'EXTERIOR' image_type,'/assets/images/cars/gallery/electrified/vf3-ext-front.webp' image_url,'VinFast VF 3 ngoại thất phía trước' alt_text,1 sort_order UNION ALL
 SELECT 'VinFast VF 3 Eco','EXTERIOR','/assets/images/cars/gallery/electrified/vf3-ext-rear.webp','VinFast VF 3 ngoại thất phía sau',2 UNION ALL
 SELECT 'VinFast VF 3 Eco','INTERIOR','/assets/images/cars/gallery/electrified/vf3-int-cockpit.webp','Khoang lái VinFast VF 3',3 UNION ALL
 SELECT 'VinFast VF 5 Plus','EXTERIOR','/assets/images/cars/gallery/electrified/vf5-ext-a.webp','VinFast VF 5 ngoại thất',1 UNION ALL SELECT 'VinFast VF 5 Plus','EXTERIOR','/assets/images/cars/gallery/electrified/vf5-ext-b.webp','VinFast VF 5 góc ngoại thất khác',2 UNION ALL SELECT 'VinFast VF 5 Plus','INTERIOR','/assets/images/cars/gallery/electrified/vf5-int-a.webp','Khoang lái VinFast VF 5',3 UNION ALL SELECT 'VinFast VF 5 Plus','INTERIOR','/assets/images/cars/gallery/electrified/vf5-int-b.webp','Ghế trước VinFast VF 5',4 UNION ALL
 SELECT 'VinFast VF 6 Plus','EXTERIOR','/assets/images/cars/gallery/electrified/vf6-ext-a.webp','VinFast VF 6 ngoại thất',1 UNION ALL SELECT 'VinFast VF 6 Plus','EXTERIOR','/assets/images/cars/gallery/electrified/vf6-ext-b.webp','VinFast VF 6 góc ngoại thất khác',2 UNION ALL SELECT 'VinFast VF 6 Plus','INTERIOR','/assets/images/cars/gallery/electrified/vf6-int-a.webp','Khoang lái VinFast VF 6',3 UNION ALL SELECT 'VinFast VF 6 Plus','INTERIOR','/assets/images/cars/gallery/electrified/vf6-int-b.webp','Chi tiết nội thất VinFast VF 6',4 UNION ALL
 SELECT 'VinFast VF 7 Eco','EXTERIOR','/assets/images/cars/gallery/electrified/vf7-ext-a.webp','VinFast VF 7 ngoại thất',1 UNION ALL SELECT 'VinFast VF 7 Eco','EXTERIOR','/assets/images/cars/gallery/electrified/vf7-ext-b.webp','VinFast VF 7 góc ngoại thất khác',2 UNION ALL SELECT 'VinFast VF 7 Eco','INTERIOR','/assets/images/cars/gallery/electrified/vf7-int-a.webp','Khoang lái VinFast VF 7',3 UNION ALL SELECT 'VinFast VF 7 Eco','INTERIOR','/assets/images/cars/gallery/electrified/vf7-int-b.webp','Chi tiết nội thất VinFast VF 7',4 UNION ALL
 SELECT 'VinFast VF 8 Eco','EXTERIOR','/assets/images/cars/gallery/electrified/vf8-ext-a.webp','VinFast VF 8 ngoại thất',1 UNION ALL SELECT 'VinFast VF 8 Eco','EXTERIOR','/assets/images/cars/gallery/electrified/vf8-ext-b.webp','VinFast VF 8 góc ngoại thất khác',2 UNION ALL SELECT 'VinFast VF 8 Eco','INTERIOR','/assets/images/cars/gallery/electrified/vf8-int-a.webp','Khoang lái VinFast VF 8',3 UNION ALL SELECT 'VinFast VF 8 Eco','INTERIOR','/assets/images/cars/gallery/electrified/vf8-int-b.webp','Chi tiết nội thất VinFast VF 8',4 UNION ALL
 SELECT 'BYD Dolphin','EXTERIOR','/assets/images/cars/gallery/electrified/dolphin-ext-a.jpg','BYD Dolphin ngoại thất',1 UNION ALL SELECT 'BYD Dolphin','EXTERIOR','/assets/images/cars/gallery/electrified/dolphin-ext-b.jpg','BYD Dolphin góc ngoại thất khác',2 UNION ALL SELECT 'BYD Dolphin','INTERIOR','/assets/images/cars/gallery/electrified/dolphin-int-a.jpg','Khoang lái BYD Dolphin',3 UNION ALL SELECT 'BYD Dolphin','INTERIOR','/assets/images/cars/gallery/electrified/dolphin-int-b.jpg','Hàng ghế sau BYD Dolphin',4 UNION ALL
 SELECT 'BYD Atto 3 Standard Range','EXTERIOR','/assets/images/cars/gallery/electrified/atto3-ext-a.jpg','BYD Atto 3 ngoại thất',1 UNION ALL SELECT 'BYD Atto 3 Standard Range','EXTERIOR','/assets/images/cars/gallery/electrified/atto3-ext-b.jpg','BYD Atto 3 góc ngoại thất khác',2 UNION ALL SELECT 'BYD Atto 3 Standard Range','INTERIOR','/assets/images/cars/gallery/electrified/atto3-int-a.jpg','Khoang lái BYD Atto 3',3 UNION ALL SELECT 'BYD Atto 3 Standard Range','INTERIOR','/assets/images/cars/gallery/electrified/atto3-int-b.jpg','Chi tiết nội thất BYD Atto 3',4 UNION ALL
 SELECT 'BYD Sealion 6 Premium DM-i','EXTERIOR','/assets/images/cars/gallery/electrified/sealion6-ext-a.jpg','BYD Sealion 6 ngoại thất',1) g
WHERE CAST(g.name AS BINARY) = CAST(c.name AS BINARY)
  AND NOT EXISTS (SELECT 1 FROM car_images ci WHERE ci.car_id=c.id AND ci.image_url=g.image_url);

INSERT INTO car_images(car_id,image_type,image_url,alt_text,sort_order)
SELECT c.id,g.image_type,g.image_url,g.alt_text,g.sort_order
FROM electrified_catalog_import x JOIN cars c
  ON CAST(c.name AS BINARY) = CAST(x.name AS BINARY)
 AND CAST(c.brand AS BINARY) = CAST(x.brand AS BINARY)
CROSS JOIN (
 SELECT 'BYD Sealion 6 Premium DM-i' name,'EXTERIOR' image_type,'/assets/images/cars/gallery/electrified/sealion6-ext-b.jpg' image_url,'BYD Sealion 6 phía sau' alt_text,2 sort_order UNION ALL SELECT 'BYD Sealion 6 Premium DM-i','INTERIOR','/assets/images/cars/gallery/electrified/sealion6-int-a.jpg','Khoang lái BYD Sealion 6',3 UNION ALL SELECT 'BYD Sealion 6 Premium DM-i','INTERIOR','/assets/images/cars/gallery/electrified/sealion6-int-b.jpg','Chi tiết nội thất BYD Sealion 6',4 UNION ALL
 SELECT 'Hyundai IONIQ 5 Exclusive','EXTERIOR','/assets/images/cars/gallery/electrified/ioniq5-ext-a.jpg','Hyundai IONIQ 5 ngoại thất',1 UNION ALL SELECT 'Hyundai IONIQ 5 Exclusive','EXTERIOR','/assets/images/cars/gallery/electrified/ioniq5-ext-b.jpg','Hyundai IONIQ 5 góc ngoại thất khác',2 UNION ALL SELECT 'Hyundai IONIQ 5 Exclusive','INTERIOR','/assets/images/cars/gallery/electrified/ioniq5-int-a.jpg','Khoang nội thất Hyundai IONIQ 5',3 UNION ALL SELECT 'Hyundai IONIQ 5 Exclusive','INTERIOR','/assets/images/cars/gallery/electrified/ioniq5-int-b.jpg','Không gian nội thất Hyundai IONIQ 5',4 UNION ALL
 SELECT 'Kia Sorento HEV Signature AWD','EXTERIOR','/assets/images/cars/gallery/electrified/sorento-ext-a.webp','Kia Sorento HEV ngoại thất',1 UNION ALL SELECT 'Kia Sorento HEV Signature AWD','EXTERIOR','/assets/images/cars/gallery/electrified/sorento-ext-b.webp','Kia Sorento HEV góc ngoại thất khác',2 UNION ALL SELECT 'Kia Sorento HEV Signature AWD','INTERIOR','/assets/images/cars/gallery/electrified/sorento-int-a.webp','Khoang nội thất Kia Sorento HEV',3 UNION ALL SELECT 'Kia Sorento HEV Signature AWD','INTERIOR','/assets/images/cars/gallery/electrified/sorento-int-b.webp','Màn hình nội thất Kia Sorento HEV',4
) g ON CAST(g.name AS BINARY) = CAST(c.name AS BINARY)
WHERE NOT EXISTS (SELECT 1 FROM car_images ci WHERE ci.car_id=c.id AND ci.image_url=g.image_url);

UPDATE cars c JOIN electrified_catalog_import x
  ON CAST(x.name AS BINARY) = CAST(c.name AS BINARY)
 AND CAST(x.brand AS BINARY) = CAST(c.brand AS BINARY)
SET c.image_url=x.exterior_a,c.interior_image_url=x.interior_a;
DROP TEMPORARY TABLE electrified_catalog_import;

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

ALTER TABLE payments MODIFY provider ENUM('CPAY','SHOWROOM','BANK_TRANSFER','SEPAY') NOT NULL;

-- Evergreen showroom guides and campaign cards with bundled local illustrations.
INSERT IGNORE INTO news(title,slug,content,image_url) VALUES
('Cẩm nang chọn xe theo nhu cầu gia đình','cam-nang-chon-xe-gia-dinh','Khi chọn xe gia đình, hãy cân nhắc số chỗ ngồi, hành lý thường mang theo, quãng đường di chuyển và nơi đỗ xe. Hãy trải nghiệm hàng ghế, tầm nhìn và các tính năng an toàn tại showroom. Giá và trang bị thay đổi theo phiên bản; vui lòng xác nhận thông tin trước khi đặt mua.','/assets/images/editorial/news-guide.svg'),
('Xe điện và xe hybrid khác nhau thế nào?','xe-dien-va-hybrid-khac-nhau','Xe điện sử dụng mô-tơ điện và pin để vận hành. Xe hybrid kết hợp động cơ xăng với mô-tơ điện; cách sạc và vận hành phụ thuộc cấu hình từng mẫu. Khi lựa chọn, hãy đối chiếu thói quen đi lại, điều kiện sạc và chính sách bảo hành theo thông tin của hãng.','/assets/images/editorial/news-electric.svg'),
('Các hạng mục nên kiểm tra định kỳ','hang-muc-kiem-tra-bao-duong-dinh-ky','Lịch kiểm tra tham khảo gồm dầu động cơ, lọc gió, lốp, phanh, ắc quy và nước làm mát. Chu kỳ thực tế phụ thuộc mẫu xe, điều kiện vận hành và sổ hướng dẫn của nhà sản xuất. Nếu xe có đèn cảnh báo hoặc tiếng động bất thường, hãy liên hệ kỹ thuật viên để kiểm tra.','/assets/images/editorial/news-care.svg'),
('Chuẩn bị gì trước buổi lái thử?','chuan-bi-truoc-buoi-lai-thu','Bạn có thể chuẩn bị giấy phép lái xe hợp lệ, chọn trước mẫu xe quan tâm và ghi lại những nhu cầu muốn trải nghiệm như tầm nhìn, độ thoải mái, khoang hành lý hoặc khả năng tăng tốc. Đặt lịch trước giúp showroom sắp xếp xe phù hợp hơn.','/assets/images/editorial/news-guide.svg');

INSERT INTO promotions(title,description,image_url,starts_at,ends_at,is_active)
SELECT 'Tư vấn xe điện và hybrid','Khám phá các mẫu xe điện, hybrid và nhận tư vấn về nhu cầu sử dụng, điều kiện sạc, trang bị và chính sách hiện hành. Ưu đãi (nếu có) tùy mẫu xe, phiên bản và thời điểm; vui lòng xác nhận với showroom.','/assets/images/editorial/promo-ev.svg','2026-12-10','2027-12-31',1
WHERE NOT EXISTS (SELECT 1 FROM promotions WHERE title='Tư vấn xe điện và hybrid');
INSERT INTO promotions(title,description,image_url,starts_at,ends_at,is_active)
SELECT 'Tư vấn phương án tài chính','Nhận tư vấn khoản trả trước, thời hạn vay và khoản thanh toán dự kiến theo mẫu xe bạn quan tâm. Điều kiện tín dụng và lãi suất do đơn vị tài chính xác nhận; nội dung tư vấn không phải cam kết phê duyệt.','/assets/images/editorial/promo-finance.svg','2026-12-10','2027-12-31',1
WHERE NOT EXISTS (SELECT 1 FROM promotions WHERE title='Tư vấn phương án tài chính');
INSERT INTO promotions(title,description,image_url,starts_at,ends_at,is_active)
SELECT 'Đặt lịch dịch vụ và kiểm tra xe','Đặt lịch để showroom tiếp nhận nhu cầu bảo dưỡng hoặc kiểm tra xe. Hạng mục, chi phí và thời gian thực hiện sẽ được xác nhận sau khi kiểm tra tình trạng xe.','/assets/images/editorial/promo-service.svg','2026-12-10','2027-12-31',1
WHERE NOT EXISTS (SELECT 1 FROM promotions WHERE title='Đặt lịch dịch vụ và kiểm tra xe');

INSERT INTO settings(setting_key,setting_value) VALUES('qr_fixed_amount_enabled','0')
ON DUPLICATE KEY UPDATE setting_value=setting_value;

INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'SUV cho hành trình gia đình','/assets/images/banners/journey-suv.jpg','/cars?body_type=SUV',3,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='SUV cho hành trình gia đình');
INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'Khám phá xe điện và hybrid','/assets/images/banners/electric-future.jpg','/cars?fuel_type=Điện',4,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='Khám phá xe điện và hybrid');
INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'Trải nghiệm tại showroom','/assets/images/banners/showroom-experience.jpg','/test-drive',5,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='Trải nghiệm tại showroom');

-- Replace the original illustrated sample slides with the real photographs stored locally.
UPDATE banners SET image_url='/assets/images/banners/journey-suv.jpg'
WHERE image_url='/assets/images/banners/journey-suv.svg';
UPDATE banners SET image_url='/assets/images/banners/electric-future.jpg'
WHERE image_url='/assets/images/banners/electric-future.svg';
UPDATE banners SET image_url='/assets/images/banners/showroom-experience.jpg'
WHERE image_url='/assets/images/banners/showroom-experience.svg';
UPDATE banners SET image_url='/assets/images/banners/showroom-lineup.jpg'
WHERE image_url='/assets/images/ford-uploads/banner1.jfif';
UPDATE banners SET image_url='/assets/images/banners/ford-pickup.jpg'
WHERE image_url='/assets/images/ford-uploads/banner2.jfif';

ALTER TABLE users ADD COLUMN IF NOT EXISTS auth_version INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_change_required TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE chat_conversations ADD COLUMN IF NOT EXISTS customer_last_seen DATETIME NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_password_reset_user (user_id, expires_at),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    email_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started DATETIME NOT NULL,
    locked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (email_hash, ip_hash),
    INDEX idx_auth_attempts_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_reset_attempts (
    email_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started DATETIME NOT NULL,
    PRIMARY KEY (email_hash, ip_hash),
    INDEX idx_auth_reset_window (window_started)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Google OAuth identity mapping. Apply once to an existing installation.
ALTER TABLE users ADD COLUMN IF NOT EXISTS google_subject VARCHAR(255) NULL DEFAULT NULL;
CREATE UNIQUE INDEX uq_users_google_subject ON users (google_subject);

-- Shared PHP session storage for horizontally scaled/ephemeral app instances.
CREATE TABLE IF NOT EXISTS app_sessions(
    session_id VARCHAR(128) PRIMARY KEY,
    session_data MEDIUMBLOB NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_app_sessions_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
