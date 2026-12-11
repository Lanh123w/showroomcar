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
