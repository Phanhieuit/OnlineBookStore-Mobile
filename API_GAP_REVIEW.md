# Rà soát API và các phần còn thiếu

**Cập nhật sau triển khai:** các lỗi ưu tiên và nhóm chức năng nội bộ dưới đây đã được triển khai. Backend hiện có 47 route API. Xem [IMPLEMENTATION.md](IMPLEMENTATION.md) để biết chức năng đã nối frontend, cấu hình dịch vụ bên ngoài và giới hạn kiểm chứng. Nội dung bên dưới lưu lại kết quả khảo sát trước sửa.

Ngày kiểm tra: 17/12/2026. Phạm vi: backend `ungdungbansach` và chức năng hiện tại của frontend `frontendbansach`.

## Kết quả chính

Backend hiện có **20 route API**. Các luồng xem/tìm sách, danh mục, đăng ký/đăng nhập, khôi phục/đổi mật khẩu, hồ sơ, thêm/xóa/chọn địa chỉ mặc định, mã khuyến mãi và tạo/xem/hủy đơn đã có API.

Còn thiếu API cho một số tính năng của ứng dụng. Kiểm thử bổ sung cũng xác nhận các vấn đề về thanh toán, số điện thoại, tài khoản bị khóa và gửi lại yêu cầu tạo đơn. Những điểm này cần xử lý trước khi coi hệ thống là hoàn chỉnh.

Lần rà soát này bổ sung báo cáo và phép thử tại `.artifacts/api-audit/`; không thay đổi nghiệp vụ hoặc thêm endpoint vào mã ứng dụng.

## 1. Vấn đề cần ưu tiên

### P1 — Hoàn tất đơn tự ghi nhận đã thanh toán cho cả MoMo, VNPay và chuyển khoản

- Vị trí: [OrderService.php](ungdungbansach/app/Services/OrderService.php#L125).
- Điều kiện hiện tại chỉ kiểm tra đơn chuyển sang `completed` và `payment_status=unpaid`, không giới hạn phương thức COD.
- Đã thử lần lượt `momo`, `bank_transfer`, `vnpay`: đơn ban đầu `unpaid`; chuyển qua các trạng thái đến `completed` làm đơn thành `paid`, bản ghi thanh toán thành `completed`, tạo mã nội bộ tiền tố `PAY-`.
- Chưa có việc khởi tạo giao dịch hoặc xác nhận kết quả từ cổng thanh toán trong luồng này. Cũng chưa có API thực hiện hoàn tiền bên ngoài; việc hủy đơn đã thanh toán hiện đổi trạng thái nội bộ thành `refunded`.
- Đề xuất: chỉ tự ghi nhận thu tiền khi hoàn tất COD nếu đúng chính sách cửa hàng; thanh toán online cần kết quả đã xác minh, chuyển khoản cần bước xác nhận riêng. Tách trạng thái yêu cầu hoàn tiền và kết quả hoàn tiền thực tế.

### P1 — Khóa tài khoản nhân viên vẫn giữ hiệu lực token API cũ

- Vị trí: [AccountController.php](ungdungbansach/app/Http/Controllers/Admin/AccountController.php#L84), [api.php](ungdungbansach/routes/api.php#L24).
- Đã khóa một tài khoản nhân viên bằng biểu mẫu quản trị `admin.accounts.update`, không sửa trực tiếp trạng thái trong database.
- Sau khi khóa, `is_active=false`, token đã cấp vẫn còn; dùng chính token đó vào `GET /api/user/profile` trả **200**, tạo đơn qua `POST /api/orders` trả **201**.
- API bảo vệ bằng `auth:sanctum` nhưng không kiểm tra lại `is_active` trên mỗi yêu cầu. Luồng cập nhật tài khoản quản trị/nhân viên không thu hồi token khi khóa hoặc đổi mật khẩu tại biểu mẫu này.
- Đề xuất: bổ sung kiểm tra trạng thái hoạt động cho API; thu hồi token theo chính sách khi khóa tài khoản hoặc quản trị viên đặt lại mật khẩu.
- Phép thử đối chứng: khóa **khách hàng** bằng `admin.customers.toggle-status` đã thu hồi token đúng; API hồ sơ trả **401** và số token còn lại bằng 0. Không quy lỗi của luồng nhân viên cho luồng khóa khách hàng.

### P2 — Cho đăng ký trùng số điện thoại nhưng vẫn dùng số điện thoại làm tên đăng nhập

- Vị trí: [AuthController.php](ungdungbansach/app/Http/Controllers/Api/AuthController.php#L20), [migration users](ungdungbansach/database/migrations/0001_01_01_000000_create_users_table.php).
- `phone` chỉ có index, chưa có ràng buộc duy nhất; đăng ký chưa kiểm tra trùng số.
- Tạo tài khoản thứ hai với số điện thoại đã tồn tại trả **201**; database có hai tài khoản cùng số. Tài khoản thứ hai đăng nhập bằng email và mật khẩu đúng trả **200**, nhưng đăng nhập bằng số điện thoại và cùng mật khẩu trả **401** vì truy vấn lấy tài khoản đầu tiên.
- Đề xuất: chuẩn hóa số điện thoại, thống nhất chính sách một số/một tài khoản khi đăng nhập bằng số; xử lý dữ liệu trùng trước khi thêm ràng buộc duy nhất. Cập nhật hồ sơ cũng cần cùng quy tắc.

### P2 — Chưa có cơ chế chống tạo đơn trùng khi ứng dụng gửi lại yêu cầu

- Vị trí: [OrderController.php](ungdungbansach/app/Http/Controllers/Api/OrderController.php#L35), [OrderService.php](ungdungbansach/app/Services/OrderService.php#L181).
- Gửi hai lần cùng nội dung và cùng header `Idempotency-Key`: cả hai trả **201**, tạo **hai đơn khác nhau**.
- Fixture có 20 cuốn, mỗi yêu cầu mua 2 cuốn; tồn còn **16**, vì cả hai yêu cầu được coi là hai lần đặt hàng.
- Đây là phần bảo vệ còn thiếu khi kết nối gián đoạn và người dùng thử lại, không phải lỗi kiểm tra trùng dòng sách đã sửa trước đó.
- Đề xuất: lưu khóa chống lặp theo tài khoản và nội dung yêu cầu trong cùng giao dịch; yêu cầu lặp trả lại đơn đã tạo, nội dung khác dùng cùng khóa phải bị từ chối. Không tự gộp hai đơn mua hợp lệ khác nhau của người dùng.

### P2 — Thiếu giới hạn tần suất cho các API xác thực công khai

- Vị trí: [api.php](ungdungbansach/routes/api.php#L12), `bootstrap/app.php`.
- Route list và mã middleware hiện chỉ có `throttle:6,1` cho `/api/reset-password`; `/api/login`, `/api/register`, `/api/forgot-password` chưa gắn giới hạn theo IP/tài khoản ở cấp request.
- Bảy lần nhập sai mật khẩu liên tiếp trong phép thử đều trả **401**, không có **429**.
- Password broker đã có thời gian chờ 60 giây khi gửi lại liên kết cho một tài khoản; phần này khác với giới hạn tổng số request của endpoint.
- Đề xuất: bổ sung chính sách giới hạn phù hợp theo IP/tài khoản, thông báo 429 và thời gian thử lại. Chưa kiểm tra giới hạn có thể được cấu hình ở hạ tầng bên ngoài ứng dụng.

## 2. Các nhóm API còn thiếu

Tên endpoint dưới đây là đề xuất để thiết kế tiếp, không phải route đang hoạt động.

| Nhóm | Hiện trạng và ảnh hưởng | API nên bổ sung | Ưu tiên |
|---|---|---|---|
| Giỏ hàng và sách yêu thích | Có model/bảng `Cart`, `CartDetail`, `Favorite`, nhưng chưa có API. Frontend lưu trên thiết bị và xóa khi đăng xuất; không đồng bộ giữa điện thoại hoặc với dữ liệu giỏ/yêu thích trên backend. | Lấy giỏ, thêm/sửa/xóa dòng, đồng bộ giỏ khi đăng nhập; lấy/thêm/xóa yêu thích. Ví dụ `/api/cart`, `/api/cart/items`, `/api/favorites`. | P1 nếu cần lưu giỏ/yêu thích theo tài khoản |
| Thanh toán và giao dịch | Đặt đơn có lưu phương thức/trạng thái. Màn hình giao dịch dựng từ đơn hàng; chưa có phiên thanh toán, URL/QR thanh toán, xác thực callback/webhook hoặc hoàn tiền thực tế. | Tạo phiên thanh toán theo đơn, nhận callback/webhook đã xác minh, tra cứu giao dịch và hoàn tiền; ví dụ `/api/orders/{id}/payments`, `/api/payments/{provider}/webhook`. | P1 nếu bật thanh toán online |
| Thông báo và cài đặt | Thông báo đặt hàng được frontend tạo cục bộ. Chưa có thông báo từ server khi quản trị viên xác nhận/giao/hủy đơn. Công tắc thông báo/email chỉ lưu trên thiết bị. | Danh sách/đánh dấu đã đọc, đăng ký/hủy thiết bị nhận push, đọc/cập nhật tùy chọn thông báo. | P2 |
| Gửi đánh giá sách | API sách có trả đánh giá để đọc; chưa có API cho khách tạo/sửa/xóa đánh giá. Quản trị viên hiện chỉ có chức năng quản lý đánh giá đã tồn tại. | Gửi/sửa/xóa đánh giá của chính mình, kiểm tra quyền đánh giá theo đơn hoàn thành, giới hạn gửi trùng và phân trang đánh giá. Ví dụ `POST /api/books/{id}/reviews`. | P2 |
| Theo dõi giao hàng và lịch sử đơn | Có trạng thái hiện tại, nhưng chưa có mã vận đơn, đơn vị vận chuyển hoặc chuỗi sự kiện/thời điểm chuyển trạng thái. Frontend timeline hiện chỉ có sự kiện đặt hàng. | Lịch sử trạng thái, thông tin vận đơn và tích hợp hãng vận chuyển khi cần; ví dụ `/api/orders/{id}/tracking`. | P2 |
| Hồ sơ và sổ địa chỉ nâng cao | Đã có cập nhật thông tin chữ, thêm/xóa/chọn địa chỉ mặc định. Chưa có API sửa nội dung một địa chỉ và tải avatar từ app. | `PATCH /api/user/addresses/{id}`, `POST /api/user/avatar`; kiểm tra quyền sở hữu, kiểu/dung lượng ảnh. | P3 |

Các phép thử với những route chức năng chưa tồn tại trả 404; riêng `PATCH /api/user/addresses/{id}` trả 405 vì URI hiện chỉ hỗ trợ xóa. Không có dấu hiệu các tính năng này đã được triển khai dưới tên route khác trong toàn bộ danh sách 20 API.

## 3. Các điểm cần chốt chính sách hoặc cấu hình

- **Mã khuyến mãi sau khi hủy đơn:** một mã giới hạn 1 lượt vẫn có `used_count=1` sau khi đơn chờ xác nhận bị hủy; kiểm tra mã tiếp theo trả 422 dù tồn kho đã hoàn đúng. Cần quyết định có trả lại lượt dùng khi hủy hay không rồi mới thay đổi logic.
- **Phiên trên thiết bị khác khi đổi mật khẩu:** sau `POST /api/change-password`, token của thiết bị khác vẫn truy cập hồ sơ được (200); `sanctum.expiration=null`. Cần thống nhất thời hạn token và chức năng đăng xuất mọi thiết bị. Riêng đặt lại mật khẩu bằng token khôi phục đã thu hồi token cũ trong luồng hiện có.
- **Email khôi phục:** API và trang đặt lại mật khẩu đã tồn tại; `.env` hiện dùng `MAIL_MAILER=log`. Muốn thư tới hộp thư thật cần cấu hình SMTP, không phải thêm một API quên mật khẩu mới.
- **Banner riêng:** frontend hiện tạo banner từ danh sách khuyến mãi và ảnh cục bộ. Chỉ cần API banner riêng nếu cửa hàng muốn quản trị ảnh, nội dung, thứ tự và liên kết từng chiến dịch độc lập.
- **Bộ lọc tác giả/NXB, phí giao hàng:** hiện có lọc sách theo tác giả/NXB và chính sách phí cố định trong service. API danh sách tác giả/NXB hoặc báo phí theo địa chỉ là mở rộng sản phẩm, không mặc định coi chính sách hiện tại là lỗi.

## 4. Kiểm tra đã thực hiện

- Đối chiếu `route:list`, toàn bộ controller API, nghiệp vụ đặt/hủy đơn, model, resource, các service/store và màn hình liên quan của frontend.
- Bộ kiểm thử ứng dụng được chạy trên MySQL `online_bookstore_test`, không thực hiện phép thử ghi trên database ứng dụng.
- **12 bài kiểm thử tích hợp frontend đạt.**
- **9 phép thử khảo sát, 59 assertions** tái hiện hoặc đối chứng các hành vi ghi trong báo cáo. Những phép thử khảo sát này ghi nhận hành vi hiện tại; việc chúng đạt không có nghĩa các vấn đề đã được sửa. Chúng nằm ngoài bộ test mặc định tại `.artifacts/api-audit/ApiGapProbeTest.php`.
- Dữ liệu bằng chứng: `.artifacts/api-audit/observations.json`; route list: `.artifacts/api-audit/routes.json`; kết quả bộ test chuẩn: `.artifacts/api-audit/existing-tests.xml`.
- Catalog ứng dụng trả 15 sách; cả 15 URL ảnh bìa đều trả HTTP 200.
- Không thực hiện thanh toán/hoàn tiền thật, gửi push/email ra ngoài hoặc kiểm thử nhiều request đồng thời. Không khởi động lại Expo trong lần rà soát này.

## 5. Thứ tự triển khai đề xuất

1. Sửa ghi nhận thanh toán/hoàn tiền, việc thu hồi token khi khóa tài khoản và đăng nhập trùng số điện thoại.
2. Bổ sung chống lặp đơn và giới hạn tần suất API xác thực.
3. Hoàn thiện đồng bộ giỏ hàng/yêu thích; nếu dùng MoMo/VNPay, triển khai đầy đủ luồng thanh toán trước khi bật cho người dùng.
4. Làm thông báo, đánh giá, lịch sử giao hàng; sau đó bổ sung sửa địa chỉ/avatar và banner quản trị khi cần.
