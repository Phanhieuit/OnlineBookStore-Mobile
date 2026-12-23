# OnlineBookStore Admin — Hệ Thống Quản Trị Bán Sách Trực Tuyến

Hệ thống quản trị cửa hàng bán sách trực tuyến xây dựng bằng **Laravel 12 + MySQL + Blade Template + Bootstrap 5 + Chart.js**, tích hợp sẵn kiến trúc **REST API (Laravel Sanctum)** để kết nối với ứng dụng di động **React Native** dùng chung cơ sở dữ liệu.

---

## 1. Công Nghệ Sử Dụng

- **Backend**: Laravel 12.x (PHP 8.2+), Eloquent ORM, Laravel Sanctum
- **Database**: MySQL / MariaDB (XAMPP)
- **Frontend Admin**: Blade Template, Bootstrap 5.3, Bootstrap Icons, Chart.js 4, Vanilla JavaScript
- **Quản lý mã nguồn**: Git

---

## 2. Yêu Cầu Môi Trường

- XAMPP (PHP >= 8.2, MySQL / MariaDB)
- Composer >= 2.x
- Git

---

## 3. Hướng Dẫn Cài Đặt & Chạy Dự Án

### Bước 1: Chuẩn bị cơ sở dữ liệu MySQL
Khởi động **MySQL** trong XAMPP Control Panel, sau đó tạo database `online_bookstore` (và `online_bookstore_test` nếu chạy kiểm thử):

```sql
CREATE DATABASE online_bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE online_bookstore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Bước 2: Cấu hình môi trường `.env`
Sao chép `.env.example` thành `.env` (nếu chưa có) và kiểm tra thông tin kết nối MySQL:

```env
APP_NAME="OnlineBookStore Admin"
APP_TIMEZONE=Asia/Ho_Chi_Minh
APP_LOCALE=vi

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=online_bookstore
DB_USERNAME=root
DB_PASSWORD=
DB_COLLATION=utf8mb4_unicode_ci
```

> **Lưu ý bảo mật**: Không bao giờ commit file `.env` lên GitHub (đã được loại trừ trong `.gitignore`).

### Bước 3: Cài đặt thư viện, tạo key, liên kết storage và khởi tạo dữ liệu

```bash
composer install
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
```

### Bước 4: Khởi chạy server local

```bash
php artisan serve
```

Truy cập trang quản trị tại: **http://127.0.0.1:8000/admin/login**

---

## 4. Tài Khoản Mặc Định (Từ Seeder)

| Vai trò | Email | Mật khẩu mặc định | Quyền hạn |
|---|---|---|---|
| **Admin** | `admin@bookstore.vn` | `Admin@123456` | Toàn quyền hệ thống (bao gồm Khuyến mãi, Báo cáo, Quản lý tài khoản) |
| **Staff** | `staff@bookstore.vn` | `Staff@123456` | Dashboard, Sách, Danh mục, Tác giả, NXB, Khách hàng, Đơn hàng, Kho, Đánh giá |
| **Khách hàng (API)** | `minhanh@gmail.com` | `Customer@123` | Chỉ dùng cho REST API / ứng dụng React Native (bị chặn truy cập `/admin`) |

> **Quan trọng**: Tài khoản Admin mặc định được đặt cờ `must_change_password = true`. Ngay sau lần đăng nhập đầu tiên, hệ thống sẽ điều hướng đến trang **Đổi mật khẩu** (`/admin/profile/password`) để đảm bảo an toàn.

---

## 5. Cấu Trúc Thư Mục & Nhiệm Vụ Từng Nhóm File

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── AuthController.php        # Đăng nhập / đăng xuất Admin & Staff
│   │   │   ├── ProfileController.php     # Đổi mật khẩu tài khoản quản trị
│   │   │   ├── DashboardController.php   # Trang tổng quan + lọc thời gian + biểu đồ
│   │   │   ├── BookController.php        # CRUD sách, upload ảnh bìa, lọc đa tiêu chí
│   │   │   ├── CategoryController.php    # CRUD danh mục, chặn xóa khi còn sách
│   │   │   ├── AuthorController.php      # CRUD tác giả, upload avatar
│   │   │   ├── PublisherController.php   # CRUD nhà xuất bản & thông tin liên hệ
│   │   │   ├── CustomerController.php    # Danh sách, chi tiết, lịch sử mua, khóa/mở tài khoản
│   │   │   ├── OrderController.php       # Quản lý đơn hàng, đổi trạng thái, hủy đơn, in hóa đơn
│   │   │   ├── InventoryController.php   # Tồn kho, nhập sách, điều chỉnh tồn, lịch sử nhập xuất
│   │   │   ├── PromotionController.php   # CRUD mã giảm giá (% hoặc số tiền cố định)
│   │   │   ├── ReviewController.php      # Quản lý, lọc và ẩn/hiện đánh giá sách
│   │   │   ├── ReportController.php      # Báo cáo thống kê ngày/tháng/năm, xuất CSV, in báo cáo
│   │   │   └── AccountController.php     # Quản lý tài khoản Admin/Staff (chỉ dành cho Admin)
│   │   └── Api/                          # REST API cho ứng dụng React Native
│   │       ├── AuthController.php        # POST /api/login, /api/register, /api/logout
│   │       ├── BookController.php        # GET /api/books, /api/books/{id}
│   │       ├── CategoryController.php    # GET /api/categories
│   │       ├── OrderController.php       # GET /api/orders, /api/orders/{id}, POST /api/orders
│   │       └── ProfileController.php     # GET/PUT /api/user/profile
│   ├── Middleware/
│   │   ├── AdminAccessMiddleware.php     # Chặn guest, tài khoản khóa, và khách hàng vào /admin
│   │   └── PermissionMiddleware.php      # Phân quyền backend theo từng module (403 Forbidden)
│   └── Resources/                        # Laravel API Resources chuẩn hóa JSON cho React Native
├── Models/                               # 17 Eloquent Models đầy đủ quan hệ & helper
└── Services/
    ├── OrderService.php                  # DB::transaction + lockForUpdate xử lý đơn hàng & tồn kho
    ├── InventoryService.php              # Nhập kho, điều chỉnh tồn kho không âm, ghi log
    ├── AnalyticsService.php              # Truy vấn MySQL thực tế cho Dashboard & Báo cáo
    └── ImageUploadService.php            # Upload và dọn dẹp ảnh an toàn trên disk public
database/
├── migrations/                           # 17 bảng nghiệp vụ + Sanctum + sessions/cache/jobs
└── seeders/                              # RoleSeeder & DatabaseSeeder (dữ liệu mẫu thực tế)
resources/views/
├── layouts/                              # Master layout (Sidebar navy, Header trắng, Footer, Alerts)
├── admin/                                # Giao diện Blade Bootstrap 5 cho toàn bộ 13 module
└── errors/403.blade.php                  # Trang thông báo không đủ quyền truy cập
routes/
├── web.php                               # Toàn bộ route quản trị được bảo vệ bởi Middleware
└── api.php                               # REST API cho React Native (Laravel Sanctum)
tests/Feature/                            # Bộ test tự động kiểm thử Auth, RBAC, CRUD, Transaction, API
```

---

## 6. Cơ Sở Dữ Liệu (17 Bảng Chính)

1. `roles` — Vai trò & danh sách quyền JSON (`admin`, `staff`, `customer`)
2. `users` — Tài khoản Admin, Staff và Khách hàng
3. `categories` — Danh mục sách
4. `authors` — Tác giả
5. `publishers` — Nhà xuất bản
6. `books` — Đầu sách, giá nhập/bán, tồn kho, ISBN, trạng thái
7. `addresses` — Sổ địa chỉ giao hàng của khách hàng
8. `promotions` — Chương trình & mã giảm giá
9. `orders` — Đơn hàng (có cờ `stock_deducted` chống trừ kho lặp)
10. `order_details` — Chi tiết sách trong đơn hàng
11. `payments` — Thông tin & trạng thái thanh toán
12. `inventory_transactions` — Nhật ký nhập, xuất, điều chỉnh và hoàn kho
13. `promotion_usages` — Lịch sử sử dụng mã giảm giá
14. `reviews` — Đánh giá sao & bình luận sách
15. `favorites` — Danh sách sách yêu thích
16. `carts` — Giỏ hàng của khách hàng
17. `cart_details` — Chi tiết giỏ hàng

---

## 7. Tài Liệu REST API (Cho React Native)

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Xác thực | Mô tả |
|---|---|---|---|
| `POST` | `/api/register` | Public | Đăng ký tài khoản khách hàng, trả về Sanctum Bearer Token |
| `POST` | `/api/login` | Public | Đăng nhập, trả về Bearer Token |
| `POST` | `/api/forgot-password` | Public | Gửi liên kết khôi phục mật khẩu qua email |
| `POST` | `/api/reset-password` | Public | Đặt lại mật khẩu bằng email, token và mật khẩu mới |
| `POST` | `/api/logout` | Bearer Token | Thu hồi token hiện tại |
| `POST` | `/api/change-password` | Bearer Token | Đổi mật khẩu khi biết mật khẩu hiện tại |
| `GET` | `/api/books` | Public | Danh sách sách (hỗ trợ `search`, `category_id`, `author_id`, `publisher_id`, `sort`, `per_page`) |
| `GET` | `/api/books/{id}` | Public | Chi tiết sách kèm tác giả, danh mục, NXB và đánh giá hiển thị |
| `GET` | `/api/categories` | Public | Danh sách danh mục đang hoạt động kèm số lượng sách |
| `GET` | `/api/promotions` | Public | Danh sách mã giảm giá còn hiệu lực |
| `POST` | `/api/promotions/validate` | Public | Kiểm tra mã giảm giá với `code` và `subtotal` |
| `GET` | `/api/user/profile` | Bearer Token | Thông tin hồ sơ và địa chỉ khách hàng |
| `PUT` | `/api/user/profile` | Bearer Token | Cập nhật tên và số điện thoại khách hàng |
| `POST` | `/api/user/addresses` | Bearer Token | Thêm địa chỉ giao hàng |
| `PATCH` | `/api/user/addresses/{id}/default` | Bearer Token | Chọn địa chỉ mặc định |
| `DELETE` | `/api/user/addresses/{id}` | Bearer Token | Xóa địa chỉ của tài khoản hiện tại |
| `GET` | `/api/orders` | Bearer Token | Lịch sử đơn hàng của khách hàng |
| `GET` | `/api/orders/{id}` | Bearer Token | Chi tiết một đơn hàng |
| `POST` | `/api/orders` | Bearer Token | Đặt đơn hàng mới (có DB Transaction, kiểm tra tồn kho, áp mã khuyến mãi) |
| `POST` | `/api/orders/{id}/cancel` | Bearer Token | Hủy đơn đang chờ/đã xác nhận, hoàn kho một lần |

Đặt hàng yêu cầu mỗi `items[].book_id` xuất hiện một lần. Trùng mã sách trả `422` và không thay đổi đơn hàng/tồn kho. `cancel_reason` phải là chuỗi tối đa 1.000 ký tự; tham số tìm kiếm/lọc sách sai kiểu cũng trả `422` kèm `errors`.

Luồng khôi phục mật khẩu:

1. Gửi `POST /api/forgot-password` với `email`. API trả cùng thông báo cho email tồn tại, email không tồn tại và yêu cầu gửi lại trong thời gian chờ.
2. Email chứa liên kết `/reset-password/{token}?email=...`, mở trang nhập mật khẩu mới do backend cung cấp.
3. Biểu mẫu gửi `POST /api/reset-password` với `email`, `token`, `password`, `password_confirmation`. Mật khẩu cần ít nhất 8 ký tự, gồm chữ và số. Sau khi thành công, token khôi phục bị xóa và toàn bộ Bearer token cũ bị thu hồi; người dùng đăng nhập lại bằng mật khẩu mới.

Token hết hạn sau 60 phút, mỗi tài khoản chờ 60 giây trước khi gửi lại email (cấu hình tại `config/auth.php`). Endpoint đặt lại mật khẩu giới hạn 6 yêu cầu/phút/IP.

**Gửi email:** mặc định `MAIL_MAILER=log`, thư được ghi vào `storage/logs/laravel.log`. Để gửi đến hộp thư thật, cấu hình `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` trong `.env`. Đặt `APP_URL` thành địa chỉ backend có thể truy cập; nếu đã cache cấu hình, chạy `php artisan config:clear` sau khi thay đổi.

---

## 8. Kiểm Thử Tự Động

Chạy toàn bộ bộ kiểm thử tự động trên MySQL:

```bash
php artisan test
```

Bộ test bao phủ:
- Xác thực đăng nhập, chặn truy cập chưa đăng nhập, chặn khách hàng vào `/admin`, đổi mật khẩu.
- Phân quyền Backend (`Admin` toàn quyền vs `Staff` nhận `403 Forbidden` khi truy cập module bị giới hạn).
- CRUD đầy đủ, kiểm tra ràng buộc xóa danh mục còn sách, kiểm tra upload ảnh hợp lệ/không hợp lệ.
- Transaction đơn hàng & tồn kho: đảm bảo chỉ trừ kho 1 lần qua mọi trạng thái `confirmed -> processing -> shipping -> completed`, hoàn kho khi hủy đơn, chống tồn kho âm.
- Xuất báo cáo CSV và toàn bộ luồng REST API Sanctum.
- Kiểm thử hồi quy API tại `tests/Feature/ApiRegressionTest.php`: chặn trùng mã sách và bảo toàn tồn kho, kiểm tra kiểu dữ liệu, phân quyền đơn/địa chỉ, email khôi phục, token hết hạn/dùng lại/sai tài khoản và thu hồi Bearer token sau khi đặt lại mật khẩu.

Kết quả sau sửa: **34 bài kiểm thử đạt, 398 assertions** trên database MySQL `online_bookstore_test`.
