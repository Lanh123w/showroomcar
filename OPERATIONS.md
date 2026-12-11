# Vận hành an toàn

## Cơ sở dữ liệu và sao lưu

`scripts/backup-database.ps1` tạo file SQL có thời gian trong tên và mặc định lưu ở `Showroomcar-backups`, nằm ngoài `htdocs`. XAMPP local mặc định dùng database `showroomcar`, tài khoản `root` không mật khẩu. Có thể đặt `SHOWROOM_DB_HOST`, `SHOWROOM_DB_NAME`, `SHOWROOM_DB_USER`, `SHOWROOM_DB_PASSWORD` và `SHOWROOM_MYSQLDUMP` trong môi trường PowerShell trước khi chạy. Với máy chủ, dùng tài khoản backup chỉ có quyền đọc cần thiết và giữ bản sao mã hóa ngoài máy chủ web.

Chạy thủ công:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\backup-database.ps1
```

Lập lịch Windows Task Scheduler chạy lệnh trên mỗi ngày; chọn **Run whether user is logged on or not** và tài khoản Windows có quyền chạy `mysqldump`. Thư mục backup được giới hạn cho tài khoản chạy script, Administrators và SYSTEM. Kiểm tra định kỳ khả năng khôi phục trên database thử nghiệm. Không đặt bản sao lưu trong thư mục web.

## HTTPS và cấu hình máy chủ

Trên môi trường triển khai, cài chứng chỉ TLS hợp lệ ở Apache hoặc reverse proxy, đặt `APP_URL=https://ten-mien-cua-ban` (thêm đường dẫn con nếu ứng dụng không nằm ở gốc) và `APP_FORCE_HTTPS=1`. Chỉ bật chuyển hướng HTTPS sau khi chứng chỉ đã hoạt động. HSTS, chống nhúng iframe, `nosniff`, chính sách referrer và quyền trình duyệt được bật trong `.htaccess`/PHP. Localhost tiếp tục chạy HTTP khi không đặt biến `APP_FORCE_HTTPS`.

Không dùng `root` hoặc mật khẩu trống cho database production. Giữ cấu hình bí mật ngoài Git và giới hạn quyền đọc file cấu hình cho tài khoản máy chủ.

## Email khôi phục mật khẩu

Trang quên mật khẩu trả lời giống nhau dù email có tồn tại hay không. Liên kết ngẫu nhiên chỉ dùng một lần, hết hạn sau 60 phút và mật khẩu đặt lại thu hồi các phiên đăng nhập cũ. Cần cấu hình mail transport của PHP (`mail()`) và biến `MAIL_FROM`; production cần đặt `APP_URL` HTTPS để liên kết trong email trỏ đúng tên miền. Nếu máy chủ mail chưa cấu hình, ứng dụng vẫn không tiết lộ tài khoản nhưng không thể gửi thư.

## Triển khai migration bảo mật

Với database đang chạy, áp dụng một lần `database/migrations_account_security_20261210.sql` bằng tài khoản quản trị database. Database cài mới có migration này trong `database/setup.sql` sau khi chạy `E:\Dev\Xampp\php\php.exe database\build_setup.php`.

## Ảnh và API

Ảnh lỗi tải được thay bằng `assets/images/image-unavailable.svg`; URL ảnh từ xa được cache qua controller và chỉ chấp nhận host được phép. Gemini lỗi hoặc hết thời gian sẽ trả về kết quả lọc catalog cục bộ, không hiển thị API key hay chi tiết lỗi nội bộ. Xem `error_log` của PHP để tìm lỗi vận hành.
