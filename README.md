# OnlineBookStore Mobile

Ứng dụng bán sách cho iOS, Android và web bằng Expo / React Native, kết nối API Laravel và trang quản trị cửa hàng.

## Cấu trúc

- `frontendbansach/`: ứng dụng Expo, giao diện khách hàng và tầng gọi API.
- `ungdungbansach/`: Laravel 12, Sanctum, MySQL/MariaDB và trang quản trị.
- [IMPLEMENTATION.md](IMPLEMENTATION.md): chức năng đã triển khai, danh sách API, cấu hình thanh toán/email/push và cách kiểm thử.
- [API_GAP_REVIEW.md](API_GAP_REVIEW.md): báo cáo khảo sát và các vấn đề đã xử lý.

## Chức năng

- Danh mục, tìm kiếm, lọc, chi tiết sách và ảnh bìa.
- Đăng ký, đăng nhập email/SĐT, khôi phục/đổi mật khẩu, avatar và sổ địa chỉ.
- Giỏ hàng và yêu thích lưu theo tài khoản, đồng bộ giữa các phiên đăng nhập.
- Đặt/hủy đơn, bảo toàn tồn kho, mã giảm giá và chống tạo đơn lặp khi gửi lại yêu cầu.
- Đánh giá sau mua, thông báo từ server, lịch sử trạng thái và mã vận đơn.
- COD, lịch sử thanh toán, tích hợp MoMo/VNPay và quy trình xác nhận hoàn tiền.
- Quản trị sách, tác giả, nhà xuất bản, khách hàng, đơn hàng, kho và báo cáo.

## Cài đặt trên máy mới

Cần PHP 8.2+, Composer, MySQL/MariaDB và Node.js phù hợp Expo SDK 58. Thư viện PHP và JavaScript được khóa phiên bản trong composer.lock và package-lock.json.

### 1. Lấy mã nguồn

```powershell
git clone https://github.com/Phanhieuit/OnlineBookStore-Mobile.git
cd OnlineBookStore-Mobile
```

### 2. Backend Laravel

Bật MySQL và tạo database `online_bookstore` (UTF-8, collation `utf8mb4_unicode_ci`). Trong thư mục backend:

```powershell
cd ungdungbansach
composer install
Copy-Item .env.example .env
```

Điền kết nối database trong `.env`, sau đó:

```powershell
php artisan key:generate
php artisan storage:link
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

Chỉ chạy seeder trên database phát triển mới: seeder tạo tài khoản/dữ liệu mẫu và cập nhật một số bản ghi theo mã có sẵn. Không chạy `migrate:fresh` trên database cần giữ dữ liệu. Nếu cập nhật dự án đã có dữ liệu, chỉ chạy các migration còn thiếu và kiểm tra chính sách seed trước khi dùng.

Trang quản trị: http://127.0.0.1:8000/admin/login. Hướng dẫn tài khoản mẫu nằm trong [README backend](ungdungbansach/README.md); đổi mật khẩu trước khi triển khai ra ngoài.

### 3. Frontend Expo

Mở terminal thứ hai từ thư mục repo:

```powershell
cd frontendbansach
npm ci
npx expo start --lan --port 8081
```

Mở web tại http://localhost:8081 hoặc quét QR bằng Expo Go. Máy tính và điện thoại cần cùng Wi-Fi. Khi phát triển, ứng dụng gọi API và tải ảnh qua cổng Expo 8081; Metro chuyển tiếp tới Laravel trên cổng 8000. Giữ cả MySQL, Laravel và Expo đang chạy.

Nếu backend chạy ở địa chỉ khác, xem [mẫu cấu hình frontend](frontendbansach/.env.example) và [hướng dẫn frontend](frontendbansach/README.md). Khi build phát hành, đặt `EXPO_PUBLIC_API_URL` thành URL HTTPS công khai của backend.

## Kiểm thử

Backend dùng database riêng `online_bookstore_test`; cần tạo database này trước khi chạy:

```powershell
cd ungdungbansach
php artisan test
```

Frontend:

```powershell
cd frontendbansach
npm run typecheck
npm run lint
npm run test:api
```

## Cấu hình dịch vụ

Mặc định COD sẵn sàng; MoMo/VNPay và chuyển khoản chỉ xuất hiện khi đã cấu hình. Gửi email thật cần SMTP; push cần EAS project/chứng chỉ và queue worker. Khóa merchant, mật khẩu SMTP và các bí mật chỉ lưu trong backend `.env`; không đưa vào biến `EXPO_PUBLIC_*` hoặc commit Git.

Xem [IMPLEMENTATION.md](IMPLEMENTATION.md) để kích hoạt từng dịch vụ. Repo không chứa database, tệp người dùng tải lên, `.env` thật, `vendor`, `node_modules` hoặc bản build.
