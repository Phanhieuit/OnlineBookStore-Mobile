# Hoàn thiện API BookStore

Triển khai ngày 17/12/2026 cho ungdungbansach và frontendbansach. Backend hiện có **47 route API**. Migration mới đã được áp dụng lên database ứng dụng hiện tại. Các kiểm thử ghi dữ liệu chạy trên online_bookstore_test.

## Chức năng đã triển khai

| Nhóm | Hành vi hiện tại |
|---|---|
| Bảo vệ tài khoản | Kiểm tra is_active trên mỗi request; khóa tài khoản thu hồi token; đổi mật khẩu thu hồi token ở thiết bị khác; token hết hạn mặc định 30 ngày; đăng xuất tất cả thiết bị. |
| Đăng nhập bằng SĐT | Chuẩn hóa +84/84 về 0, loại khoảng trắng/dấu phân cách; kiểm tra duy nhất tại API và database bằng phone_normalized. Migration dừng trước khi thay đổi nếu dữ liệu cũ trùng số; không tự xóa tài khoản. |
| Giới hạn tần suất | Đăng nhập 6 lần/phút theo IP + định danh, tối đa 30 request/phút/IP; đăng ký và quên mật khẩu 5 request/phút/IP; reset mật khẩu 6/phút. |
| Tạo đơn | Hỗ trợ Idempotency-Key, khóa theo tài khoản trong transaction, so sánh nội dung. Retry trả lại đơn đã tạo và không trừ kho thêm. Frontend lưu khóa của yêu cầu chưa nhận kết quả để dùng lại cả sau khi khởi động lại. |
| Giỏ/yêu thích | Lưu trên backend theo tài khoản; tải lại sau đăng nhập; đồng bộ thay đổi từ frontend; làm sạch dữ liệu riêng khi đăng xuất nhưng giữ dữ liệu đã lưu trên server. |
| Đánh giá | Danh sách phân trang, tạo/cập nhật theo tài khoản và sách, xóa đánh giá của mình. Chỉ tài khoản có đơn hoàn thành chứa sách mới được đánh giá; không được sửa đánh giá đang ẩn kiểm duyệt. Có biểu mẫu gửi và nút xóa trong chi tiết sách. |
| Thông báo | Lưu sự kiện đặt/xác nhận/xử lý/giao/hoàn tất/hủy/thanh toán trên server; danh sách, đọc từng thông báo/đọc hết; app tự cập nhật khi mở lại và mỗi 30 giây. |
| Tùy chọn thông báo | Lưu theo tài khoản trên backend. Tắt thông báo đơn sẽ ngừng tạo thông báo đơn mới; tùy chọn khuyến mãi được lưu để các chiến dịch sử dụng. |
| Push | Có API đăng ký/hủy Expo push token, job gửi thông báo đơn sau commit; bỏ token DeviceNotRegistered; không gửi cho tài khoản bị khóa. Đăng xuất gỡ thiết bị hiện tại, logout-all gỡ toàn bộ thiết bị. |
| Theo dõi đơn | Ghi lịch sử trạng thái từ thời điểm triển khai; quản trị viên/nhân viên có quyền orders cập nhật đơn vị vận chuyển và mã vận đơn. App hiển thị lịch sử và vận đơn thật. Không tự bịa thời điểm thay đổi của các đơn cũ. |
| Hồ sơ | Sửa địa chỉ đã lưu, giữ đúng một địa chỉ mặc định với transaction/khóa tài khoản; chọn avatar từ thư viện và tải lên backend, xác thực loại ảnh và giới hạn 4 MB. |
| Banner | API banner riêng, quản trị viên tạo banner có upload ảnh, sửa nội dung/thứ tự/trạng thái và ẩn banner. Frontend ưu tiên banner được quản trị; khi chưa tạo banner thì dùng khuyến mãi hiện có. |
| Thanh toán | COD chỉ được tự ghi nhận thu tiền khi hoàn tất. MoMo/VNPay tạo URL thanh toán và xác minh callback có chữ ký, merchant, số tiền, mã tham chiếu; callback lặp không ghi nhận tiền thêm. Chuyển khoản có hướng dẫn từ cấu hình tài khoản ngân hàng. |
| Hoàn tiền | Hủy đơn đã trả tiền tạo refund_requests và refund_status=requested, giữ nguyên trạng thái paid. Chỉ khi quản trị viên nhập chứng từ xác nhận hoàn tiền mới đổi thành refunded/completed. Có xử lý callback thanh toán thành công tới sau khi đơn đã hủy. |
| Mã ưu đãi | Hủy đơn hoàn lại lượt sử dụng mã đúng một lần cùng transaction hoàn kho. |
| Lịch sử giao dịch | Lấy từ bảng payments thay vì suy diễn từ danh sách đơn. |

## API mới và mở rộng

Các API riêng tư đều yêu cầu Bearer token Sanctum và tài khoản đang hoạt động. Endpoint admin kiểm tra quyền tại controller.

| Phương thức | Đường dẫn | Mục đích |
|---|---|---|
| POST | /api/logout-all | Thu hồi tất cả token và push device |
| GET / PUT | /api/cart | Lấy giỏ / cập nhật danh sách items: [{book_id, quantity}] |
| GET | /api/favorites | Sách yêu thích |
| PUT / DELETE | /api/favorites/{book} | Lưu / bỏ yêu thích |
| GET / POST | /api/books/{book}/reviews | Đọc / gửi hoặc cập nhật đánh giá |
| DELETE | /api/reviews/{review} | Xóa đánh giá của mình |
| GET | /api/notifications | Tối đa 200 thông báo mới nhất của tài khoản |
| PATCH | /api/notifications/{id}/read | Đánh dấu đã đọc |
| POST | /api/notifications/read-all | Đọc tất cả |
| GET / PUT | /api/user/preferences | Đọc/cập nhật order_notifications, promotion_notifications |
| POST / DELETE | /api/user/push-devices | Đăng ký/hủy Expo token |
| PATCH | /api/user/addresses/{id} | Sửa địa chỉ |
| POST | /api/user/avatar | Multipart avatar |
| GET | /api/payment-methods | Danh sách phương thức và trạng thái available |
| GET | /api/payments | Lịch sử payments phân trang, theo chủ đơn |
| POST | /api/orders/{id}/payments | Tạo/reuse phiên thanh toán hoặc hướng dẫn chuyển khoản |
| GET | /api/payments/vnpay/ipn | Callback VNPay có chữ ký |
| POST | /api/payments/momo/ipn | Callback MoMo có chữ ký |
| GET | /api/orders/{id}/tracking | Trạng thái, vận đơn và lịch sử |
| PATCH | /api/admin/orders/{id}/tracking | Cập nhật vận đơn; quyền orders |
| GET | /api/banners | Banner hoạt động |
| POST | /api/admin/banners | Tạo banner, ảnh multipart image; admin |
| PATCH / DELETE | /api/admin/banners/{id} | Sửa/ẩn banner; admin |

POST /api/orders nhận thêm header Idempotency-Key dài tối đa 100 ký tự, gồm chữ/số/._-. Cùng khóa và cùng tài khoản nhưng nội dung khác trả 422. Không có khóa thì mỗi request vẫn là một lần đặt hàng riêng.

POST /api/orders từ chối phương thức chưa cấu hình. Mặc định chỉ COD sẵn sàng, frontend tự ẩn phương thức chưa sẵn sàng.

## Chạy ứng dụng

1. Bật MySQL.
2. Trong ungdungbansach: php artisan migrate --force, sau đó php artisan serve --host=127.0.0.1 --port=8000.
3. Trong frontendbansach: npm install, sau đó npx expo start --lan --clear --port 8081.
4. iPhone và máy tính cùng Wi-Fi, mở Expo Go. API và ảnh đi qua cổng Expo, không cần công khai cổng 8000.

Expo chạy nền đã được giữ nguyên trạng thái dừng theo yêu cầu trước đó. Các lệnh export dùng trong kiểm thử chỉ tạo bundle và kết thúc, không chạy Expo server.

## Kích hoạt dịch vụ bên ngoài

Mã tích hợp đã có; không có giao dịch tiền thật, email thật hoặc push thật được thực hiện trong các kiểm thử.

### MoMo

Điền các biến trong ungdungbansach/.env theo tài khoản merchant của cửa hàng:

- MOMO_ENABLED=true
- MOMO_PARTNER_CODE, MOMO_ACCESS_KEY, MOMO_SECRET_KEY
- MOMO_ENDPOINT: dùng môi trường thử nghiệm trước, sau đó đổi endpoint chính thức theo merchant
- MOMO_IPN_URL=https://<backend-public>/api/payments/momo/ipn
- MOMO_REDIRECT_URL=https://<backend-public>/payment/return

Không đặt khóa bí mật trong EXPO_PUBLIC_* hoặc frontend. Callback cần backend có URL HTTPS công khai mà MoMo truy cập được; địa chỉ Wi-Fi nội bộ không dùng được cho IPN bên ngoài.

Tham khảo: https://github.com/momo-wallet/payment/blob/master/nodejs/MoMo.js

### VNPay

Điền VNPAY_ENABLED=true, VNPAY_TMN_CODE, VNPAY_HASH_SECRET, VNPAY_ENDPOINT và VNPAY_RETURN_URL=https://<backend-public>/payment/return. Đăng ký IPN URL https://<backend-public>/api/payments/vnpay/ipn với VNPay theo cấu hình merchant.

Return URL chỉ là trang hướng dẫn quay lại ứng dụng, không tự tin dữ liệu trên trình duyệt để đánh dấu đã thanh toán.

Tham khảo: https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html

### Chuyển khoản

Điền BANK_TRANSFER_ENABLED=true, BANK_NAME, BANK_ACCOUNT_NUMBER, BANK_ACCOUNT_NAME. App hiển thị số tài khoản, tên ngân hàng, chủ tài khoản, nội dung chuyển khoản theo mã đơn. Quản trị viên đối soát rồi nhập mã giao dịch trong trang chi tiết đơn.

### Hoàn tiền

Hiện có quy trình yêu cầu và xác nhận hoàn tiền thủ công, không tự gọi API chuyển tiền. Sau khi hoàn tiền qua ngân hàng/cổng thanh toán, quản trị viên chọn “Đã hoàn tiền” và nhập mã chứng từ tại trang đơn hàng. Chưa có khóa merchant để triển khai và xác nhận hoàn tiền tự động ngoài hệ thống.

### Email

Cấu hình MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM_ADDRESS và APP_URL là URL backend truy cập được. Mặc định MAIL_MAILER=log để phát triển; thư vẫn được ghi vào storage/logs/laravel.log.

### Expo push

Đặt EXPO_PUSH_ENABLED=true, EXPO_ACCESS_TOKEN nếu dự án Expo yêu cầu; chạy php artisan queue:work. Cấu hình EAS projectId và chứng chỉ push, tạo development build hoặc bản phát hành; không coi việc gửi thông báo trong Expo Go là kiểm chứng push cho bản phát hành. Nút đăng ký thông báo thiết bị xuất hiện khi app có projectId và môi trường native phù hợp.

Thông báo trong ứng dụng vẫn hoạt động bằng API và polling trong Expo Go mà không cần cấu hình push.

Sau khi chỉnh backend .env: php artisan config:clear. Khi phát hành frontend: đặt EXPO_PUBLIC_API_URL=https://<backend-public>/api trước khi build.

## Kiểm thử và giới hạn bằng chứng

Kết quả cuối: **54/54 test backend, 531 assertions; 17/17 test frontend; typecheck, ESLint và Laravel Pint đạt.** Luồng service frontend qua Laravel thật trên database kiểm thử đã đạt đăng ký/đăng nhập, hồ sơ/địa chỉ, lưu giỏ và yêu thích qua nhiều phiên, tùy chọn và trạng thái đọc thông báo, đặt/hủy đơn, hoàn kho, tracking, lịch sử thanh toán và thu hồi token. Bundle iOS, Android và web đã export thành công.

Kết quả PHPUnit lưu tại `.artifacts/api-audit/completed-tests.xml`. Trường hợp MoMo timeout giữ nguyên mã tham chiếu để retry/callback vẫn gắn đúng khoản thanh toán; callback thanh toán sau khi hủy đơn tạo yêu cầu hoàn tiền và không mở lại đơn. Bản kiểm tra merchant dùng HTTP giả lập và chữ ký thử, chưa phải giao dịch trên tài khoản merchant thật.

- Backend: php -d sys_temp_dir=D:/onlineBookStore/.artifacts/php-tmp vendor/phpunit/phpunit/phpunit --colors=never.
- Frontend: npm run typecheck, npm run lint, npm run test:api.
- Smoke với Laravel thật: dùng database riêng online_bookstore_test, server cổng 8001 với APP_ENV=testing, MAIL_MAILER=array; chạy test:api:live với BOOKSTORE_TEST_DATABASE=online_bookstore_test và EXPO_PUBLIC_API_URL=http://127.0.0.1:8001/api.
- Đã kiểm tra chữ ký sai, sai số tiền, callback lặp, phân quyền dữ liệu, retry đơn, SĐT trùng, token tài khoản khóa, giỏ/yêu thích khác tài khoản, đánh giá sau mua, thông báo/tracking, địa chỉ và avatar.
- Đã export thành công bundle web và iOS. Export iOS không đồng nghĩa đã ký bản cài đặt hoặc kiểm tra thao tác trên iPhone thật.
- Dịch vụ giao hàng được lưu mã vận đơn thủ công, chưa kết nối API hãng vận chuyển cụ thể.
- Tùy chọn khuyến mãi được lưu; chưa có tác vụ gửi chiến dịch marketing hàng loạt. API banner không tự gửi email hàng loạt.
- Các phép thử khảo sát ở .artifacts/api-audit/ApiGapProbeTest.php ghi nhận lỗi trước sửa, không thuộc bộ test mặc định và không dùng để kết luận trạng thái sau triển khai.
