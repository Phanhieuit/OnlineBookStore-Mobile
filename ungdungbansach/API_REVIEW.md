# Kết quả kiểm tra và sửa API backend ungdungbansach

**Cập nhật 17/12/2026:** hệ thống đã mở rộng lên 47 route API, bổ sung các nhóm chức năng theo báo cáo API_GAP_REVIEW.md và sửa các vấn đề xác thực/thanh toán/chống lặp đơn. Trạng thái triển khai và các dịch vụ cần kích hoạt được ghi tại [IMPLEMENTATION.md](../IMPLEMENTATION.md). Các số liệu bên dưới là kết quả của giai đoạn kiểm tra trước đó.

Ngày kiểm tra: 10/12/2026.

## Trạng thái sau khi sửa

Đã sửa cả bốn lỗi được xác nhận trong báo cáo ban đầu:

| Vấn đề | Hành vi sau sửa |
|---|---|
| Trùng mã sách làm sai tồn kho | API trả 422; service cũng từ chối mã trùng trước khi chuẩn bị đơn. Tồn kho và đơn hàng không đổi. |
| Quên mật khẩu chỉ trả thông báo | Tạo token được băm, gửi email chứa liên kết, có trang nhập mật khẩu và API hoàn tất khôi phục. |
| Lý do hủy đơn sai kiểu gây 500 | Trả JSON 422 với lỗi `cancel_reason`; đơn và tồn kho không đổi. |
| Tham số tìm kiếm sai kiểu gây 500 | Validate tham số tìm kiếm/lọc/sắp xếp/phân trang, trả JSON 422 với tên trường lỗi. |

- Toàn bộ bộ test: **34/34 đạt, 398 assertions** trên MySQL `online_bookstore_test`.
- Trong đó **18 bài hồi quy API đạt, 205 assertions**, được tích hợp tại `tests/Feature/ApiRegressionTest.php`.
- Laravel Pint đạt trên toàn bộ file PHP được sửa.
- Có **20 route API**, gồm `POST /api/reset-password` mới; thêm trang web `GET /reset-password/{token}`.
- Email thực tế được dựng thành công bằng mailer `array` trong test; liên kết và biểu mẫu được kiểm tra qua HTTP. Không kiểm tra tương tác JavaScript trong trình duyệt vì công cụ trình duyệt không khả dụng trong chat này.
- `.env` hiện dùng `MAIL_MAILER=log`; cần cấu hình SMTP để gửi đến hộp thư thật. Không gửi email ra ngoài trong quá trình kiểm thử.
- Frontend đã được nối với API thật; tình trạng tích hợp được cập nhật tại mục 5.

## Phạm vi và kết quả kiểm tra ban đầu

- Laravel 12, PHP 8.2.12, xác thực Bearer token bằng Laravel Sanctum.
- Đọc toàn bộ 19 route API, controller, resource và nghiệp vụ đặt/hủy đơn.
- Chạy kiểm thử qua HTTP kernel của Laravel trên MySQL `online_bookstore_test`; không ghi dữ liệu vào database ứng dụng.
- Bộ kiểm thử hiện có: **16/16 bài đạt, 193 assertions**.
- Kiểm thử bổ sung: **5 bài đạt, 4 bài thất bại, 87 assertions**. Bốn bài thất bại xác nhận bốn vấn đề bên dưới.
- Các phép thử ban đầu đã được chuyển vào `tests/Feature/ApiRegressionTest.php` và mở rộng thành kiểm thử hồi quy thường xuyên.

## 1. Nghiêm trọng: trùng book_id làm sai tồn kho và cho phép mua vượt kho

Vị trí: `app/Services/OrderService.php:188`, `app/Services/OrderService.php:248`; đầu vào tại `app/Http/Controllers/Api/OrderController.php:48`.

`POST /api/orders` kiểm tra tồn kho riêng cho từng dòng trước khi trừ kho. Nếu nhiều dòng cùng `book_id`, mỗi dòng giữ một đối tượng Book với số lượng tồn ban đầu. Khi lưu, các dòng ghi đè tồn kho của nhau. Hủy đơn lại cộng đủ số lượng của tất cả các dòng.

Cách tái hiện trên fixture tồn kho 5 cuốn:

```json
{
  "shipping_name": "Audit Customer",
  "shipping_phone": "0900000001",
  "shipping_address": "123 Test Street",
  "payment_method": "cod",
  "items": [
    { "book_id": 1, "quantity": 4 },
    { "book_id": 1, "quantity": 4 }
  ]
}
```

Thay `book_id` bằng mã sách fixture đang kiểm tra.

| Kết quả | Mong đợi | Thực tế |
|---|---|---|
| HTTP tạo đơn | 422 vì yêu cầu 8 > tồn 5 | 201, tạo đơn thành công |
| Tồn sau yêu cầu đặt đơn | 5, không tạo đơn | 1 |
| Tồn sau khi hủy đơn vừa tạo | 5 | 9 |

Đã sửa: từ chối `items.*.book_id` trùng bằng `distinct`; service cũng kiểm tra trùng mã để bảo vệ các lời gọi ngoài controller. Giữ transaction và khóa bản ghi khi cập nhật. Test xác nhận đơn nhiều mã sách khác nhau vẫn trừ/hoàn kho đúng một lần.

## 2. Quên mật khẩu chưa có chức năng khôi phục

Vị trí: `app/Http/Controllers/Api/AuthController.php:95`.

`POST /api/forgot-password` chỉ kiểm tra định dạng email rồi trả HTTP 200 với thông báo. Không tra cứu tài khoản, tạo reset token hoặc gửi thông báo khôi phục. Với tài khoản thử nghiệm có thật, bảng `password_reset_tokens` vẫn rỗng. Danh sách route cũng chưa có endpoint nhận token để đặt lại mật khẩu.

Đã sửa: dùng password broker của Laravel, email có liên kết đến trang khôi phục, thêm `POST /api/reset-password`. Token hết hạn sau 60 phút và chỉ dùng một lần; reset thành công thu hồi Bearer token cũ. Test xác nhận token sai, hết hạn, sai tài khoản và mật khẩu không đạt yêu cầu đều bị từ chối. Thông báo yêu cầu khôi phục không tiết lộ email có tồn tại hay không.

## 3. Lý do hủy đơn sai kiểu gây lỗi 500

Vị trí: `app/Http/Controllers/Api/OrderController.php:68`, `app/Http/Controllers/Api/OrderController.php:82`.

Gửi `POST /api/orders/{id}/cancel` cho đơn thuộc tài khoản đăng nhập, đang chờ xác nhận:

```json
{ "cancel_reason": ["invalid"] }
```

Thực tế: **500**. Controller truyền trực tiếp mảng vào tham số `?string $cancelReason` của `OrderService::updateStatus`; chỉ bắt `DomainException` nên lỗi kiểu dữ liệu không được xử lý thành lỗi đầu vào.

Đã sửa: validate `cancel_reason` với `nullable`, `string`, `max:1000` trước khi gọi service; trả 422 khi sai kiểu.

## 4. Tìm kiếm sách sai kiểu gây lỗi 500

Vị trí: `app/Http/Controllers/Api/BookController.php:27`.

Gửi `GET /api/books?search[]=invalid`.

Thực tế: **500** vì ép mảng thành chuỗi. Đây là đầu vào công khai nên có thể tái hiện khi chưa đăng nhập.

Đã sửa: validate `search`/`query` là chuỗi và bổ sung quy tắc cho tham số lọc/sắp xếp/phân trang. Test xác nhận 13 tham số dạng mảng đều trả 422 thay vì 500.

## 5. Frontend đã kết nối dữ liệu thật

- Các service tại `../frontendbansach/src/services/` gọi đúng route `/api`, ánh xạ tên trường và bóc lớp `data`, đọc đủ kết quả phân trang.
- Đăng ký/đăng nhập/đổi và quên mật khẩu, hồ sơ, địa chỉ, sách/danh mục/tìm kiếm/đánh giá, mã khuyến mãi, đặt/xem/hủy đơn đã kết nối. Banner lấy từ danh sách khuyến mãi thật; giao dịch lấy từ trạng thái thanh toán đơn hàng.
- Token Sanctum được gắn vào request; 401 và đăng xuất xóa phiên và dữ liệu riêng. Dữ liệu demo cũ được loại bỏ khi nâng phiên bản lưu trữ.
- Giỏ hàng và ID yêu thích vẫn lưu trên thiết bị, thông tin sách được cập nhật từ API. Thông báo cục bộ chỉ sinh sau khi đặt đơn thật thành công. Backend chưa có endpoint đồng bộ giỏ hàng/yêu thích/thông báo.
- `EXPO_PUBLIC_API_URL` cho phép đặt URL backend; hướng dẫn chạy trên web, emulator và điện thoại trong README frontend.
- Frontend lint, typecheck, 6 bài kiểm thử service qua HTTP và build web đã đạt. Kiểm tra service với Laravel thật trên database `online_bookstore_test` cũng đạt các luồng đăng ký/đăng nhập, hồ sơ/địa chỉ, mã ưu đãi, đặt/hủy đơn và bảo toàn tồn kho, đổi mật khẩu/đăng xuất. Không ghi dữ liệu thử vào database ứng dụng.
- Chưa kiểm tra thao tác trực quan trên trình duyệt hoặc điện thoại; công cụ điều khiển trình duyệt gặp lỗi trong phiên làm việc. Web hiện trả HTTP 200 và backend ứng dụng trả 15 sách, 8 danh mục.

## Quan sát bổ sung về đăng nhập

`routes/api.php` và nhóm middleware API chưa cấu hình giới hạn tần suất cho `/login`, `/register`, `/forgot-password`. Nên bổ sung giới hạn theo IP/tài khoản trước khi công khai dịch vụ. Đây là quan sát từ mã nguồn và danh sách middleware; chưa chạy kiểm thử tải hoặc dò mật khẩu.

## Những luồng đã đạt

- Danh sách/chi tiết sách, danh mục; lọc giá/đánh giá và ẩn sách ngừng kinh doanh.
- Đăng ký, đăng nhập email/SĐT, kiểm tra sai mật khẩu, đổi mật khẩu và đăng xuất. Phép thử bổ sung làm mới guard giữa các yêu cầu để xác nhận token đăng xuất thực sự bị từ chối.
- Cả 11 endpoint được bảo vệ đều trả JSON 401 khi khách chưa đăng nhập, kể cả không gửi header Accept.
- Cập nhật hồ sơ; thêm, đổi, xóa địa chỉ mặc định; chặn sửa/xóa địa chỉ người khác.
- Đặt đơn với các dòng sách hợp lệ, tính phí/giảm giá; xem danh sách đơn; hủy đơn và hoàn kho một lần.
- Chặn xem/hủy đơn của tài khoản khác; chặn hủy lặp.
- Danh sách mã giảm giá và xác thực mã hợp lệ trong bộ test hiện có.

## Chạy lại kiểm thử

Chạy lần lượt từ thư mục `ungdungbansach` bằng PowerShell, trên database kiểm thử riêng:

```powershell
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'online_bookstore_test'
$env:DB_URL = ''
php artisan test --compact
php artisan test --compact --filter=ApiRegressionTest
```

Các test dùng `RefreshDatabase`, có thể dựng lại bảng trong database kiểm thử.

Các kiểm tra trên chạy trong tiến trình Laravel, chưa kiểm tra kết nối từ thiết bị di động, gửi email thật, cổng thanh toán bên ngoài hoặc nhiều yêu cầu đồng thời.
