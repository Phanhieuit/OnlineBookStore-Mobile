# BookStore frontend

Ứng dụng Expo / React Native kết nối trực tiếp với Laravel trong ../ungdungbansach.

Đã hoàn thiện API tài khoản, đồng bộ giỏ/yêu thích, đánh giá, thông báo, vận đơn, avatar và thanh toán. Hướng dẫn đầy đủ và cấu hình kích hoạt dịch vụ: [IMPLEMENTATION.md](../IMPLEMENTATION.md).

## Chạy với dữ liệu thật

1. Bật MySQL. Backend dùng database online_bookstore đã có dữ liệu.
2. Mở terminal tại ungdungbansach và chạy:

   php artisan serve --host=127.0.0.1 --port=8000

3. Mở terminal tại frontendbansach và chạy:

   npm install
   npm start

Mở web bằng phím w trong terminal Expo, hoặc quét mã QR bằng Expo Go. Điện thoại và máy tính cần cùng Wi-Fi, truy cập được cổng Expo (thường là 8081).

Khi phát triển, ứng dụng gọi API qua cùng địa chỉ/cổng Expo, ví dụ http://10.190.2.87:8081/api. Cấu hình metro.config.js chuyển tiếp /api và /storage tới Laravel tại http://127.0.0.1:8000. iPhone chỉ cần truy cập được Expo, không cần mở thêm cổng 8000 trên mạng. Nếu Laravel chạy ở cổng khác, đặt BOOKSTORE_BACKEND_URL trong .env.local rồi khởi động lại Expo.

Nếu cần gọi thẳng backend, sao chép .env.example thành .env.local rồi đặt:

   EXPO_PUBLIC_API_URL=http://<IP máy tính>:8000/api

URL phải kết thúc bằng /api. Tải lại hoàn toàn ứng dụng sau khi thay đổi. Với bản build phát hành, đặt EXPO_PUBLIC_API_URL thành URL HTTPS của backend trước khi build.

Nếu iPhone mở được ứng dụng nhưng báo không kết nối máy chủ, thử mở http://<IP máy tính>:8081/api/books bằng Safari. Trang phải trả JSON danh sách sách. Nếu hiện BACKEND_UNAVAILABLE, khởi động Laravel cổng 8000 trên máy tính. Sau khi thay đổi metro.config.js, cần dừng Expo và chạy lại npm start -- --clear --lan, sau đó Reload trong Expo Go. EXPO_PUBLIC_API_URL nếu đã đặt sẽ được ưu tiên hơn proxy; bỏ giá trị này để dùng chung cổng Expo.

Đăng ký tài khoản mới hoặc đăng nhập bằng tài khoản đang có trong database. Tài khoản/mật khẩu demo cũ của frontend đã bị loại bỏ.

## Các chức năng đã kết nối

- Sách, tìm kiếm, lọc, sắp xếp, danh mục, đánh giá, giá và tồn kho lấy từ backend; đọc đủ các trang kết quả.
- Đăng ký/đăng nhập với Sanctum Bearer token; khôi phục phiên, xử lý 401, đăng xuất, quên/đổi mật khẩu.
- Cập nhật hồ sơ và thêm/xóa/chọn địa chỉ mặc định trên backend.
- Mã ưu đãi và banner lấy từ promotions; kiểm tra mã và giới hạn giảm giá qua API.
- Đặt, xem và hủy đơn; giá cuối cùng và trạng thái thanh toán do backend quyết định. Tạo/hủy đơn làm mới dữ liệu tồn kho.
- Lịch sử giao dịch hiển thị trạng thái thanh toán của các đơn hàng thật.
- Mua lại đơn cũ lấy lại giá/tồn kho hiện tại trước khi thêm giỏ.

Giỏ hàng và yêu thích được lưu theo tài khoản trên backend, tải lại sau đăng nhập và đồng bộ từ ứng dụng. Thông báo và lịch sử đơn được lưu từ các sự kiện thật trên backend; app cập nhật mỗi 30 giây và khi quay lại màn hình hoạt động.

Dữ liệu demo đã lưu trước đây được loại bỏ khi chuyển sang phiên bản lưu trữ mới. Đổi tài khoản/đăng xuất xóa dữ liệu riêng và bộ nhớ đệm.

Backend có tích hợp tạo phiên thanh toán và kiểm tra callback MoMo/VNPay. Các phương thức chưa có cấu hình merchant/ngân hàng được ẩn; mặc định COD sẵn sàng. Hoàn tiền dùng quy trình yêu cầu rồi xác nhận chứng từ thực tế; không tự giả định đã trả tiền cho khách. Email cần SMTP; push cần dự án Expo/chứng chỉ và queue worker. Xem IMPLEMENTATION.md.

## Ảnh sách và danh mục

Toàn bộ 15 sách trong danh mục hiện có ảnh bìa. Backend ưu tiên ảnh quản trị viên tải lên, sau đó dùng ảnh bìa tương ứng trong public/images/book-covers; sách mới chưa có ảnh dùng hình cuốn sách mặc định. Cấu hình bìa theo mã sách nằm ở ../ungdungbansach/config/book_covers.php.

Frontend có ảnh dự phòng cục bộ theo tên sách tại src/constants/bookCovers.ts. Khi đường dẫn ảnh lỗi hoặc mất mạng, danh sách sách, chi tiết, yêu thích, giỏ hàng, thanh toán và đơn hàng vẫn hiển thị ảnh dự phòng. Danh mục và banner sử dụng ảnh sách có sẵn trong ứng dụng. Nguồn ảnh bổ sung được ghi trong assets/images/books/SOURCES.md.

Ảnh tải lên cần public/storage liên kết tới storage/app/public của backend (php artisan storage:link). Khi phát triển, Expo chuyển tiếp cả /storage và /images/book-covers để iPhone tải ảnh qua cùng cổng Expo.

## Kiểm tra

- npm run typecheck
- npm run lint
- npm run test:api
- npm run test:api:live (đọc dữ liệu từ backend đang chạy, mặc định cổng 8000)
- Tại backend: php artisan test

test:api chạy các service TypeScript thật qua Axios và một HTTP server kiểm thử độc lập, không ghi vào database ứng dụng.

Để kiểm tra cả thao tác ghi với Laravel thật, dùng database riêng online_bookstore_test. Khởi động một backend cổng 8001 với APP_ENV=testing, DB_DATABASE=online_bookstore_test, MAIL_MAILER=array, APP_URL=http://127.0.0.1:8001. Sau đó chạy test:api:live với EXPO_PUBLIC_API_URL=http://127.0.0.1:8001/api và BOOKSTORE_TEST_DATABASE=online_bookstore_test. Luồng này tạo tài khoản/địa chỉ/đơn thử, hủy đơn để hoàn tồn kho, đổi mật khẩu và kiểm tra token đăng xuất. Không trỏ backend kiểm thử tới database ứng dụng.
