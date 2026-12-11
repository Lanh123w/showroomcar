# Showroom xe

Ứng dụng showroom PHP MVC chạy trên PHP 8.2+, Apache và MySQL/MariaDB. Catalog mẫu gồm 18 xe Ford và Toyota; ảnh ngoại thất chính được lưu cục bộ trong `assets/images` để trang vẫn hiển thị khi website hãng thay đổi đường dẫn.

## Chạy mới trên XAMPP

1. Đặt dự án tại `htdocs/Showroomcar`, bật Apache và MySQL.
2. Mở phpMyAdmin (`http://localhost/phpmyadmin`), chọn **Import**, rồi nhập `database/setup.sql`.
3. Mở `http://localhost/Showroomcar/`.

`database/setup.sql` tạo database `showroomcar`, các bảng chức năng và dữ liệu demo. File này dành cho cài đặt mới; chạy lại sẽ tạo lại các bảng và xóa dữ liệu bên trong database `showroomcar`. Kết nối mặc định trong `config/database.php` là `127.0.0.1`, user `root`, mật khẩu trống theo XAMPP cục bộ. Nếu máy dùng thông tin khác, sửa file cấu hình này.

Tài khoản quản trị demo: `admin@ford.local` / `password`. Đây là tài khoản mẫu với mật khẩu công khai, chỉ dùng trên máy local; hãy đổi mật khẩu trước khi đưa website lên môi trường có người truy cập.

## Tạo lại file SQL tổng hợp

Sau khi chỉnh schema, dữ liệu mẫu hoặc catalog bổ sung, chạy lệnh dưới đây để tạo lại cả `database/setup.sql` và `database/showroomcar_full.sql`:

```powershell
E:\Dev\Xampp\php\php.exe database\build_setup.php
```

Thao tác này tạo lại `database/setup.sql` từ `schema.sql`, `seed.sql` và danh sách xe bổ sung. Ảnh xe được lưu trong `assets/images/cars` và `assets/images/ford-uploads`.

## Chức năng

- Danh mục xe, tìm kiếm, lọc theo hãng/phân khúc, trang chi tiết, màu xe và so sánh tối đa ba xe.
- Đăng ký/đăng nhập, giỏ hàng, đặt hàng, lịch sử đơn và thanh toán CPay mô phỏng.
- Đặt lịch showroom, lái thử, liên hệ, đăng ký trả góp và chat tư vấn xe.
- Quản trị xe, đơn hàng, khách hàng, nội dung, cài đặt showroom và yêu cầu tư vấn.
- Giao diện xanh responsive, thẻ xe phóng nhẹ khi rê chuột; hỗ trợ giảm chuyển động theo cài đặt thiết bị.

Giá trong dữ liệu demo chỉ mang tính tham khảo. Giá bán và trang bị thực tế phụ thuộc phiên bản và thời điểm; xác nhận với đại lý trước khi giao dịch.

## Danh mục phụ tùng

- Danh mục tại `/parts` có lọc từ khóa, hãng xe, dòng xe, nhóm linh kiện, khoảng giá, tình trạng kho và sắp xếp.
- Chạy một lần `E:\Dev\Xampp\php\php.exe database\migrate_parts.php` để thêm bảng phụ tùng vào database đang dùng. Lệnh này thêm dữ liệu mẫu cho các dòng xe đã có.
- Khi cài database mới, chạy `database\build_setup.php` trước rồi import `database\setup.sql` như hướng dẫn cài đặt.
- Xe chỉ dùng để xem thông tin; giỏ hàng và checkout xử lý phụ tùng. Ảnh sản phẩm minh họa theo nhóm linh kiện; cần xác nhận đúng mã theo số VIN/phiên bản trước khi giao.
## Quản trị phụ tùng

- Mở `/admin/parts` sau khi đăng nhập bằng tài khoản quản trị để tìm, lọc, thêm, sửa, ẩn/hiện sản phẩm và cập nhật tồn kho.
- Có thể tải ảnh JPG, PNG hoặc WEBP tối đa 5 MB; ảnh được lưu tại `assets/images/parts/uploads`. Cũng có thể dùng đường dẫn ảnh trong thư viện hiện có.
- Thao tác xóa sẽ ẩn sản phẩm khỏi cửa hàng và giữ lại lịch sử đơn hàng.

## Banner trang chủ

- Vào `/admin/banners` để thêm nhiều banner, thay ảnh, sắp xếp thứ tự, bật/tắt hoặc xóa từng banner.
- Có thể tải ảnh JPG/PNG/WEBP lên hoặc dùng ảnh trong thư viện. Tất cả banner đang bật được hiển thị trên trang chủ.
- Carousel tự chuyển sau mỗi 3 giây; khách có thể bấm mũi tên/chấm hoặc vuốt ngang trên điện thoại.

## Chatbot tư vấn Gemini

- Tạo API key trong Google AI Studio, sau đó dán vào `api_key` trong `config/gemini.local.php`. Có thể đổi model trong cùng file; mặc định `gemini-flash-latest`. Hoặc đặt biến môi trường `GEMINI_API_KEY` trên máy chủ.
- API key chỉ được PHP đọc và gửi trong header tới Gemini; không đưa vào HTML/JavaScript. `config/gemini.local.php` đã được thêm vào `.gitignore`, và thư mục `config` bị chặn truy cập trực tiếp qua Apache.
- Chat chỉ nhận catalog công khai gồm xe, phụ tùng, khuyến mãi đang hiệu lực, dịch vụ và thông tin liên hệ công khai. Không truy cập bảng người dùng, hồ sơ, đơn hàng hay dữ liệu admin; chatbot không có công cụ gọi chức năng quản trị. Website không ghi nội dung chat vào database hoặc lưu lịch sử trên trình duyệt; chỉ lượt hiện tại được gửi tới Gemini với `store=false`. Không nhập thông tin nhạy cảm vào khung chat.
- Mỗi phiên giới hạn 12 câu/phút và chặn yêu cầu hỏi thông tin đăng nhập/tài khoản. Không có API key thì bot trả kết quả lọc trực tiếp từ catalog cho tới khi cấu hình Gemini.
