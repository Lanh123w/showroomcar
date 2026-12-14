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

Để bật chatbot AI như trên local, thêm `GEMINI_API_KEY` với API key lấy từ Google AI Studio. Có thể đặt thêm `GEMINI_MODEL` để dùng cùng model đã khai báo trong `config/gemini.local.php`; nếu bỏ qua, ứng dụng dùng model mặc định trong `config/gemini.example.php`. Chỉ lưu key trong Environment Variables trên Vercel, không commit file `gemini.local.php`.

Nếu website bật các chức năng tương ứng, thêm `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GEMINI_API_KEY`, `PAYMENT_BANK_CODE`, `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NUMBER` và `PAYMENT_ACCOUNT_NAME`. Callback OAuth production là `https://<domain>/auth/google/callback`; thêm đúng URI này trong Google Cloud. Tài khoản TiDB nên là user riêng, chỉ có quyền trên database ứng dụng, không dùng root.

Đặt secret OAuth, Gemini, mail và thanh toán trong Environment Variables tương ứng hoặc cấu hình riêng; không đưa file `*.local.php` hay `.env` vào Git. PHP session được lưu trong bảng `app_sessions` để dùng được qua các instance; SQL cài đặt đã tạo bảng này. Sau khi nhập biến môi trường, tạo deployment mới.

Vercel không giữ file ghi vào ổ đĩa ứng dụng giữa các instance/deploy. Vì vậy ảnh mới tải lên từ trang admin và cache ảnh từ xa cần chuyển sang object storage bền vững trước khi dựa vào chúng ở production; các ảnh tĩnh đã có trong Git vẫn được phục vụ bình thường.

## Email khôi phục mật khẩu

Trang quên mật khẩu trả lời giống nhau dù email có tồn tại hay không. Liên kết ngẫu nhiên chỉ dùng một lần, hết hạn sau 60 phút và mật khẩu đặt lại thu hồi các phiên đăng nhập cũ. Email được gửi qua SMTP bằng PHPMailer; XAMPP không cần cài mail server cục bộ.

### XAMPP local với Gmail

1. Chạy `composer install` ở thư mục dự án để cài PHPMailer (nếu chưa có thư mục `vendor`).
2. Mở `config/mail.local.php` và điền `username` là địa chỉ Gmail gửi thư, `password` là App Password, và `from_email` là địa chỉ Gmail đó. Không dùng mật khẩu đăng nhập Google. Mã tự bỏ khoảng trắng được Google chèn vào App Password.
3. Giữ `host=smtp.gmail.com`, `port=587`, `encryption=tls`; đặt `APP_URL=http://localhost/Showroomcar` nếu môi trường PHP có biến này. Khi không đặt `APP_URL`, luồng khôi phục tự tạo URL local.
4. Thử chức năng **Quên mật khẩu** bằng một hộp thư mà bạn có thể kiểm tra. Nếu gửi thất bại, xem PHP/Apache error log; ứng dụng vẫn trả lời chung để không tiết lộ email đăng ký.

`config/mail.local.php` bị Git bỏ qua và chỉ dành cho máy local. Không commit App Password hoặc đăng nó vào chat. Nếu đã lộ, xóa App Password đó trong Google Account và tạo một cái mới.

### Môi trường triển khai

Trên Vercel, thêm các biến sau vào Project Settings → Environment Variables (Production, Preview nếu cần), rồi chạy Redeploy:

| Biến | Giá trị Gmail SMTP |
| --- | --- |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_ENCRYPTION` | `tls` |
| `MAIL_USERNAME` | Địa chỉ Gmail gửi thư |
| `MAIL_PASSWORD` | Google App Password 16 ký tự (không phải mật khẩu đăng nhập) |
| `MAIL_FROM` | Địa chỉ Gmail gửi thư; thường trùng `MAIL_USERNAME` |
| `MAIL_FROM_NAME` | `Showroom XE` |
| `MAIL_TIMEOUT` | `15` |
| `APP_URL` | URL HTTPS chính thức của website, không có dấu `/` cuối |

Ứng dụng đọc các biến `MAIL_*` này trực tiếp; chỉ khai báo biến trên Vercel chưa đủ nếu quên Redeploy. Với nhà cung cấp SMTP khác, thay host, port, encryption, username và password theo thông tin của nhà cung cấp. Tài khoản Gmail cần bật xác minh 2 bước và tạo App Password. Không dùng Google OAuth Client Secret để gửi SMTP.

### Ảnh QR chuyển khoản trên Vercel

Các file cấu hình `payment.local.php` chỉ dùng trên máy local và bị Git bỏ qua. Trên Vercel đặt `PAYMENT_BANK_CODE`, `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NUMBER` và `PAYMENT_ACCOUNT_NAME` trong Environment Variables. Mã QR đơn hàng luôn lấy đúng tổng tiền. Nếu muốn dùng ảnh QR ngân hàng có sẵn, chạy `database/migrations/2026-12-14-payment-qr-image.sql` trên TiDB, deploy code mới, rồi vào Quản trị → Cấu hình → tải ảnh PNG, JPG hoặc WEBP (tối đa 2 MB). Ảnh được lưu trong TiDB để không mất sau khi Vercel deploy lại. Khi có ảnh tải lên, trang thanh toán dùng ảnh đó; nếu chưa có ảnh, ứng dụng tạo QR từ các biến tài khoản ngân hàng.

## Đăng nhập bằng Google

1. Tạo OAuth Client ID loại **Web application** trong Google Cloud Console và cấu hình màn hình đồng ý OAuth.
2. Thêm Authorized redirect URI chính xác: `http://localhost/Showroomcar/auth/google/callback` cho XAMPP local. Production cần dùng callback HTTPS theo đúng `APP_URL`; scheme, host, đường dẫn và dấu `/` cuối phải khớp chính xác.
3. Tạo `config/google.local.php` (file này bị Git bỏ qua) theo mẫu `config/google.example.php`, rồi điền `client_id` và `client_secret`. Không đặt secret trong JavaScript hoặc commit lên Git.
4. Bật PHP cURL. File `database/showroomcar_full.sql` đã gồm schema OAuth cho cài đặt mới. Không nhập file cài mới lên database đang có dữ liệu; nếu database cũ chưa có OAuth, nâng cấp schema theo phiên bản ứng dụng trước đó hoặc sao lưu rồi lập kế hoạch migration riêng.

Luồng đăng nhập dùng OAuth phía máy chủ với scope `openid email profile`, kiểm tra `state`, xác minh email qua endpoint userinfo của Google và lưu `sub` làm định danh Google bền vững. Tài khoản hiện có chỉ được liên kết khi email đã xác minh trùng khớp; quyền vai trò không thay đổi. Tài khoản bị khóa không thể đăng nhập.

## Triển khai migration bảo mật

File `database/showroomcar_full.sql` đã gồm schema bảo mật hiện tại cho cài đặt mới. Với database đang chạy, không dùng file cài mới để nâng cấp vì nó xóa các bảng ứng dụng.

Giới hạn đăng nhập lưu số lần nhập sai theo email và địa chỉ IP. Sau 5 lần sai trong 15 phút, đăng nhập bị khóa 5 phút; sau khi hết khóa, bộ đếm được làm mới. Với database đang chạy, áp dụng `database/migrations_login_rate_limit_20261214.sql` nếu chưa có bảng `auth_login_attempts`.

## SePay IPN

Tạo `config/sepay.local.php` theo `config/sepay.example.php`, điền Merchant ID và Merchant Secret Key của Sandbox cùng **IPN Secret Key** đã đặt trong cấu hình IPN SePay; đây là hai loại khóa riêng. Đặt `app_url` thành URL HTTPS công khai của tunnel kèm `/Showroomcar` khi thử local. Form đặt hàng có lựa chọn SePay Sandbox, còn QR chuyển khoản ngân hàng cũ vẫn hoạt động độc lập. SePay checkout/IPN yêu cầu ứng dụng chạy Composer dependencies (`composer install`).

Endpoint IPN là `POST /Showroomcar/sepay/ipn`. Để SePay gọi máy local, mở tunnel HTTPS tới XAMPP rồi nhập URL công khai kết thúc bằng `/Showroomcar/sepay/ipn` vào SePay, chọn xác thực Secret Key và dùng cùng IPN Secret Key với file cấu hình local. Endpoint chỉ đánh dấu PAID khi mã hóa đơn khớp `orders.order_code`, trạng thái giao dịch thành công và số tiền bằng tổng đơn. URL tunnel cũng phải được đặt trong `app_url` để URL checkout/return trỏ về đúng ứng dụng. Với database hiện có, chạy `database/migrations_sepay_gateway_20261214.sql` một lần.

## SePay tự xác nhận QR chuyển khoản ngân hàng

Đây là webhook giao dịch ngân hàng riêng, không thay thế endpoint SePay Checkout/IPN ở trên. Trên Vercel, thêm biến môi trường `SEPAY_BANK_WEBHOOK_KEY` bằng một chuỗi ngẫu nhiên dài rồi redeploy; khi chạy local, đặt `bank_webhook_key` trong file `config/sepay.local.php`. Trong SePay, tạo webhook giao dịch ngân hàng với URL `https://<domain>/sepay/bank-webhook`, chỉ gửi giao dịch tiền vào, chọn xác thực API Key và nhập cùng khóa. SePay gửi khóa theo header `Authorization: Apikey <key>`. Với XAMPP, dùng URL HTTPS tunnel kết thúc bằng `/Showroomcar/sepay/bank-webhook`.

Chạy `database/migrations/2026-12-15-sepay-bank-webhook.sql` trên database đang hoạt động trước khi bật webhook. Tài khoản nhận tiền trong `PAYMENT_ACCOUNT_NUMBER` phải trùng tài khoản đã liên kết webhook với SePay. QR của đơn chuyển khoản mới đặt đúng tổng tiền đơn; webhook chỉ đánh dấu thanh toán khi giao dịch tiền vào có nội dung chứa mã đơn, đúng số tài khoản và số tiền bằng toàn bộ tổng tiền. Đơn sau đó chuyển sang `PENDING_CONFIRMATION` để showroom tiếp tục xử lý. Giao dịch thiếu tiền, sai tài khoản hoặc không có mã đơn không được tự xác nhận; mã giao dịch SePay được lưu để chống xử lý lặp và tra soát. Giao dịch bank webhook không cần Merchant ID/Secret Key; các thông tin đó chỉ dùng cho luồng SePay Checkout/IPN.

## Ảnh và API

Ảnh lỗi tải được thay bằng `assets/images/image-unavailable.svg`; URL ảnh từ xa được cache qua controller và chỉ chấp nhận host được phép. Gemini lỗi hoặc hết thời gian sẽ trả về kết quả lọc catalog cục bộ, không hiển thị API key hay chi tiết lỗi nội bộ. Xem `error_log` của PHP để tìm lỗi vận hành.
