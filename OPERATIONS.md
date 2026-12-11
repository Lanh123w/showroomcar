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

## Deploy Vercel với TiDB Cloud

Project này chạy PHP/Apache bằng `Dockerfile.vercel`; preset runtime PHP cộng đồng cũ không được dùng. Khi import repo vào Vercel, để **Root Directory** là `./`. Vercel nhận diện container từ file này. Nếu màn hình yêu cầu preset, chọn **Other**/Container theo lựa chọn hiện trên dashboard; không đặt lệnh build Node.

Tạo TiDB Cloud Starter/Essential cluster và database `showroomcar`. Kết nối/import ban đầu bằng `database/showroomcar_full.sql` trên database trống; file full cài đặt sẽ xóa bảng cùng tên trước khi dựng lại, nên không nhập vào database đang chứa dữ liệu cần giữ. Nếu dùng SQL Editor đã chọn database đích, bỏ dòng `CREATE DATABASE`/`USE` nếu giao diện không cho phép các lệnh đó. TiDB Cloud Starter/Essential yêu cầu TLS.

Trong Vercel → Project → Settings → Environment Variables, thêm các biến sau cho Production (và Preview nếu cần):

| Tên | Giá trị |
| --- | --- |
| `APP_URL` | URL HTTPS của website, ví dụ `https://showroomcar.vercel.app` |
| `APP_FORCE_HTTPS` | `1` |
| `DB_HOST` | Host từ màn hình Connect của TiDB Cloud |
| `DB_PORT` | `4000` |
| `DB_NAME` | `showroomcar` |
| `DB_USER` | Username đầy đủ do TiDB cung cấp, gồm prefix nếu có |
| `DB_PASSWORD` | Mật khẩu database TiDB |
| `DB_SSL_VERIFY` | `1` |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |

Nếu website bật các chức năng tương ứng, thêm `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GEMINI_API_KEY`, `PAYMENT_BANK_CODE`, `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NUMBER`, `PAYMENT_ACCOUNT_NAME` và `PAYMENT_FIXED_AMOUNT`. Callback OAuth production là `https://<domain>/auth/google/callback`; thêm đúng URI này trong Google Cloud. Tài khoản TiDB nên là user riêng, chỉ có quyền trên database ứng dụng, không dùng root.

Đặt secret OAuth, Gemini, mail và thanh toán trong Environment Variables tương ứng hoặc cấu hình riêng; không đưa file `*.local.php` hay `.env` vào Git. PHP session được lưu trong bảng `app_sessions` để dùng được qua các instance; SQL cài đặt đã tạo bảng này. Sau khi nhập biến môi trường, tạo deployment mới.

Vercel không giữ file ghi vào ổ đĩa ứng dụng giữa các instance/deploy. Vì vậy ảnh mới tải lên từ trang admin và cache ảnh từ xa cần chuyển sang object storage bền vững trước khi dựa vào chúng ở production; các ảnh tĩnh đã có trong Git vẫn được phục vụ bình thường.

## Email khôi phục mật khẩu

Trang quên mật khẩu trả lời giống nhau dù email có tồn tại hay không. Liên kết ngẫu nhiên chỉ dùng một lần, hết hạn sau 60 phút và mật khẩu đặt lại thu hồi các phiên đăng nhập cũ. Cần cấu hình mail transport của PHP (`mail()`) và biến `MAIL_FROM`; production cần đặt `APP_URL` HTTPS để liên kết trong email trỏ đúng tên miền. Nếu máy chủ mail chưa cấu hình, ứng dụng vẫn không tiết lộ tài khoản nhưng không thể gửi thư.

## Đăng nhập bằng Google

1. Tạo OAuth Client ID loại **Web application** trong Google Cloud Console và cấu hình màn hình đồng ý OAuth.
2. Thêm Authorized redirect URI chính xác: `http://localhost/Showroomcar/auth/google/callback` cho XAMPP local. Production cần dùng callback HTTPS theo đúng `APP_URL`; scheme, host, đường dẫn và dấu `/` cuối phải khớp chính xác.
3. Tạo `config/google.local.php` (file này bị Git bỏ qua) theo mẫu `config/google.example.php`, rồi điền `client_id` và `client_secret`. Không đặt secret trong JavaScript hoặc commit lên Git.
4. Bật PHP cURL và áp dụng `database/migrations_google_oauth_20261211.sql` một lần cho database đang chạy. Cài mới qua `database/build_setup.php` sẽ tự thêm migration vào `database/setup.sql` và `database/showroomcar_full.sql`.

Luồng đăng nhập dùng OAuth phía máy chủ với scope `openid email profile`, kiểm tra `state`, xác minh email qua endpoint userinfo của Google và lưu `sub` làm định danh Google bền vững. Tài khoản hiện có chỉ được liên kết khi email đã xác minh trùng khớp; quyền vai trò không thay đổi. Tài khoản bị khóa không thể đăng nhập.

## Triển khai migration bảo mật

Với database đang chạy, áp dụng một lần `database/migrations_account_security_20261210.sql` bằng tài khoản quản trị database. Database cài mới có migration này trong `database/setup.sql` sau khi chạy `E:\Dev\Xampp\php\php.exe database\build_setup.php`.

## Ảnh và API

Ảnh lỗi tải được thay bằng `assets/images/image-unavailable.svg`; URL ảnh từ xa được cache qua controller và chỉ chấp nhận host được phép. Gemini lỗi hoặc hết thời gian sẽ trả về kết quả lọc catalog cục bộ, không hiển thị API key hay chi tiết lỗi nội bộ. Xem `error_log` của PHP để tìm lỗi vận hành.
