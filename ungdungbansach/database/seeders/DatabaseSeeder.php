<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Author;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartDetail;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Publisher;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $adminRole = Role::where('name', Role::ADMIN)->firstOrFail();
        $staffRole = Role::where('name', Role::STAFF)->firstOrFail();
        $customerRole = Role::where('name', Role::CUSTOMER)->firstOrFail();

        // 1. Admin & Staff accounts
        $admin = User::updateOrCreate(
            ['email' => 'admin@bookstore.vn'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Nguyễn Quản Trị',
                'password' => Hash::make('Admin@123456'),
                'phone' => '0901000001',
                'is_active' => true,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@bookstore.vn'],
            [
                'role_id' => $staffRole->id,
                'name' => 'Trần Nhân Viên',
                'password' => Hash::make('Staff@123456'),
                'phone' => '0901000002',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]
        );

        // 2. Customers
        $customerData = [
            ['name' => 'Lê Minh Anh', 'email' => 'minhanh@gmail.com', 'phone' => '0912345601', 'province' => 'TP. Hồ Chí Minh', 'district' => 'Quận 1', 'ward' => 'Phường Bến Nghé', 'street' => '45 Lê Lợi'],
            ['name' => 'Phạm Quốc Bảo', 'email' => 'quocbao@gmail.com', 'phone' => '0912345602', 'province' => 'Hà Nội', 'district' => 'Quận Cầu Giấy', 'ward' => 'Phường Dịch Vọng', 'street' => '128 Xuân Thủy'],
            ['name' => 'Võ Thị Thu Hà', 'email' => 'thuha@gmail.com', 'phone' => '0912345603', 'province' => 'Đà Nẵng', 'district' => 'Quận Hải Châu', 'ward' => 'Phường Thạch Thang', 'street' => '22 Bạch Đằng'],
            ['name' => 'Đặng Hoàng Nam', 'email' => 'hoangnam@gmail.com', 'phone' => '0912345604', 'province' => 'TP. Hồ Chí Minh', 'district' => 'Quận 7', 'ward' => 'Phường Tân Phong', 'street' => '88 Nguyễn Văn Linh'],
            ['name' => 'Huỳnh Ngọc Mai', 'email' => 'ngocmai@gmail.com', 'phone' => '0912345605', 'province' => 'Cần Thơ', 'district' => 'Quận Ninh Kiều', 'ward' => 'Phường Tân An', 'street' => '15 Hai Bà Trưng'],
            ['name' => 'Bùi Đức Thắng', 'email' => 'ducthang@gmail.com', 'phone' => '0912345606', 'province' => 'Hà Nội', 'district' => 'Quận Đống Đa', 'ward' => 'Phường Láng Hạ', 'street' => '64 Thái Hà'],
            ['name' => 'Trương Gia Hân', 'email' => 'giahan@gmail.com', 'phone' => '0912345607', 'province' => 'TP. Hồ Chí Minh', 'district' => 'TP. Thủ Đức', 'ward' => 'Phường Linh Trung', 'street' => '102 Võ Văn Ngân'],
            ['name' => 'Ngô Thanh Tùng', 'email' => 'thanhtung@gmail.com', 'phone' => '0912345608', 'province' => 'Hải Phòng', 'district' => 'Quận Ngô Quyền', 'ward' => 'Phường Máy Tơ', 'street' => '31 Lê Hồng Phong', 'is_active' => false],
        ];

        $customers = [];
        foreach ($customerData as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'role_id' => $customerRole->id,
                    'name' => $item['name'],
                    'password' => Hash::make('Customer@123'),
                    'phone' => $item['phone'],
                    'is_active' => $item['is_active'] ?? true,
                    'email_verified_at' => now(),
                ]
            );

            Address::updateOrCreate(
                ['user_id' => $user->id, 'is_default' => true],
                [
                    'recipient_name' => $item['name'],
                    'phone' => $item['phone'],
                    'province' => $item['province'],
                    'district' => $item['district'],
                    'ward' => $item['ward'],
                    'street_address' => $item['street'],
                ]
            );

            $customers[] = $user;
        }

        // 3. Categories
        $categoryNames = [
            ['name' => 'Văn học', 'description' => 'Tiểu thuyết, truyện ngắn, thơ ca trong nước và quốc tế.'],
            ['name' => 'Kinh tế - Quản trị', 'description' => 'Sách quản trị kinh doanh, tài chính, đầu tư và khởi nghiệp.'],
            ['name' => 'Kỹ năng sống', 'description' => 'Phát triển bản thân, giao tiếp, quản lý thời gian và tư duy.'],
            ['name' => 'Công nghệ thông tin', 'description' => 'Lập trình, kiến trúc phần mềm, dữ liệu và trí tuệ nhân tạo.'],
            ['name' => 'Thiếu nhi', 'description' => 'Truyện tranh, truyện cổ tích và sách giáo dục cho trẻ em.'],
            ['name' => 'Tâm lý học', 'description' => 'Nghiên cứu hành vi, tâm lý ứng dụng và thấu hiểu con người.'],
            ['name' => 'Lịch sử - Xã hội', 'description' => 'Lịch sử thế giới, lịch sử Việt Nam và văn hóa xã hội.'],
            ['name' => 'Ngoại ngữ', 'description' => 'Sách học tiếng Anh, tiếng Nhật và luyện thi chứng chỉ.'],
        ];

        $categories = [];
        foreach ($categoryNames as $cat) {
            $categories[$cat['name']] = Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Authors
        $authorData = [
            ['name' => 'Nguyễn Nhật Ánh', 'biography' => 'Nhà văn Việt Nam nổi tiếng với hàng loạt tác phẩm dành cho tuổi mới lớn như Mắt Biếc, Cho Tôi Xin Một Vé Đi Tuổi Thơ.'],
            ['name' => 'Haruki Murakami', 'biography' => 'Tiểu thuyết gia đương đại hàng đầu Nhật Bản với phong cách hiện thực huyền ảo sâu lắng.'],
            ['name' => 'Yuval Noah Harari', 'biography' => 'Nhà sử học và giáo sư tại Đại học Hebrew Jerusalem, tác giả bộ sách Sapiens và Homo Deus.'],
            ['name' => 'Dale Carnegie', 'biography' => 'Nhà văn và nhà diễn thuyết người Mỹ, tác giả cuốn sách kinh điển Đắc Nhân Tâm.'],
            ['name' => 'Robert C. Martin', 'biography' => 'Kỹ sư phần mềm kỳ cựu (Uncle Bob), tác giả Clean Code và Clean Architecture.'],
            ['name' => 'Paulo Coelho', 'biography' => 'Nhà văn Brazil nổi tiếng toàn cầu với kiệt tác Nhà Giả Kim.'],
            ['name' => 'James Clear', 'biography' => 'Chuyên gia về hình thành thói quen và cải thiện hiệu suất, tác giả Atomic Habits.'],
            ['name' => 'Tô Hoài', 'biography' => 'Nhà văn lớn của nền văn học hiện đại Việt Nam với tác phẩm Dế Mèn Phiêu Lưu Ký.'],
            ['name' => 'Daniel Kahneman', 'biography' => 'Nhà tâm lý học đoạt giải Nobel Kinh tế, tác giả Tư Duy Nhanh Và Chậm.'],
            ['name' => 'Nguyễn Ngọc Tư', 'biography' => 'Nhà văn nữ miền Tây Nam Bộ với giọng văn mộc mạc, sâu sắc qua Cánh Đồng Bất Tận.'],
        ];

        $authors = [];
        foreach ($authorData as $a) {
            $authors[$a['name']] = Author::updateOrCreate(
                ['slug' => Str::slug($a['name'])],
                [
                    'name' => $a['name'],
                    'biography' => $a['biography'],
                ]
            );
        }

        // 5. Publishers
        $publisherData = [
            ['name' => 'NXB Trẻ', 'email' => 'contact@nxbtre.com.vn', 'phone' => '02839316289', 'address' => '161B Lý Chính Thắng, Quận 3, TP.HCM', 'website' => 'https://nxbtre.com.vn'],
            ['name' => 'NXB Kim Đồng', 'email' => 'info@nxbkimdong.com.vn', 'phone' => '02439434730', 'address' => '55 Quang Trung, Hai Bà Trưng, Hà Nội', 'website' => 'https://nxbkimdong.com.vn'],
            ['name' => 'Nhã Nam', 'email' => 'info@nhanam.vn', 'phone' => '02435146876', 'address' => '59 Đỗ Quang, Cầu Giấy, Hà Nội', 'website' => 'https://nhanam.vn'],
            ['name' => 'NXB Tổng Hợp TP.HCM', 'email' => 'tonghop@nxbhcm.com.vn', 'phone' => '02838225340', 'address' => '62 Nguyễn Thị Minh Khai, Quận 1, TP.HCM', 'website' => 'https://nxbhcm.com.vn'],
            ['name' => 'NXB Thế Giới', 'email' => 'info@thegioipublishers.vn', 'phone' => '02438253841', 'address' => '46 Trần Hưng Đạo, Hoàn Kiếm, Hà Nội', 'website' => 'https://thegioipublishers.vn'],
            ['name' => 'NXB Lao Động', 'email' => 'nxblaodong@gmail.com', 'phone' => '02438515380', 'address' => '175 Giảng Võ, Đống Đa, Hà Nội', 'website' => 'https://nxblaodong.com.vn'],
        ];

        $publishers = [];
        foreach ($publisherData as $p) {
            $publishers[$p['name']] = Publisher::updateOrCreate(
                ['slug' => Str::slug($p['name'])],
                $p + ['description' => 'Đối tác xuất bản uy tín cung cấp đầu sách chính hãng cho OnlineBookStore.']
            );
        }

        // 6. Books (16 books with varied stock levels)
        $booksData = [
            ['code' => 'BK0001', 'title' => 'Mắt Biếc', 'cat' => 'Văn học', 'author' => 'Nguyễn Nhật Ánh', 'pub' => 'NXB Trẻ', 'isbn' => '978-604-1-00001-1', 'import' => 65000, 'sale' => 110000, 'stock' => 45, 'year' => 2022, 'pages' => 300, 'status' => 'active'],
            ['code' => 'BK0002', 'title' => 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', 'cat' => 'Văn học', 'author' => 'Nguyễn Nhật Ánh', 'pub' => 'NXB Trẻ', 'isbn' => '978-604-1-00002-8', 'import' => 55000, 'sale' => 95000, 'stock' => 38, 'year' => 2023, 'pages' => 216, 'status' => 'active'],
            ['code' => 'BK0003', 'title' => 'Rừng Na Uy', 'cat' => 'Văn học', 'author' => 'Haruki Murakami', 'pub' => 'Nhã Nam', 'isbn' => '978-604-1-00003-5', 'import' => 92000, 'sale' => 149000, 'stock' => 8, 'year' => 2021, 'pages' => 552, 'status' => 'active'],
            ['code' => 'BK0004', 'title' => 'Kafka Bên Bờ Biển', 'cat' => 'Văn học', 'author' => 'Haruki Murakami', 'pub' => 'Nhã Nam', 'isbn' => '978-604-1-00004-2', 'import' => 110000, 'sale' => 178000, 'stock' => 22, 'year' => 2022, 'pages' => 620, 'status' => 'active'],
            ['code' => 'BK0005', 'title' => 'Sapiens: Lược Sử Loài Người', 'cat' => 'Lịch sử - Xã hội', 'author' => 'Yuval Noah Harari', 'pub' => 'NXB Thế Giới', 'isbn' => '978-604-1-00005-9', 'import' => 135000, 'sale' => 209000, 'stock' => 52, 'year' => 2024, 'pages' => 560, 'status' => 'active'],
            ['code' => 'BK0006', 'title' => 'Homo Deus: Lược Sử Tương Lai', 'cat' => 'Lịch sử - Xã hội', 'author' => 'Yuval Noah Harari', 'pub' => 'NXB Thế Giới', 'isbn' => '978-604-1-00006-6', 'import' => 140000, 'sale' => 219000, 'stock' => 5, 'year' => 2024, 'pages' => 512, 'status' => 'active'],
            ['code' => 'BK0007', 'title' => 'Đắc Nhân Tâm', 'cat' => 'Kỹ năng sống', 'author' => 'Dale Carnegie', 'pub' => 'NXB Tổng Hợp TP.HCM', 'isbn' => '978-604-1-00007-3', 'import' => 48000, 'sale' => 86000, 'stock' => 90, 'year' => 2023, 'pages' => 320, 'status' => 'active'],
            ['code' => 'BK0008', 'title' => 'Clean Code - Mã Sạch Và Con Đường Trở Thành Lập Trình Viên Giỏi', 'cat' => 'Công nghệ thông tin', 'author' => 'Robert C. Martin', 'pub' => 'NXB Lao Động', 'isbn' => '978-604-1-00008-0', 'import' => 210000, 'sale' => 345000, 'stock' => 34, 'year' => 2023, 'pages' => 464, 'status' => 'active'],
            ['code' => 'BK0009', 'title' => 'Clean Architecture - Kiến Trúc Sạch', 'cat' => 'Công nghệ thông tin', 'author' => 'Robert C. Martin', 'pub' => 'NXB Lao Động', 'isbn' => '978-604-1-00009-7', 'import' => 195000, 'sale' => 320000, 'stock' => 0, 'year' => 2023, 'pages' => 432, 'status' => 'out_of_stock'],
            ['code' => 'BK0010', 'title' => 'Nhà Giả Kim', 'cat' => 'Văn học', 'author' => 'Paulo Coelho', 'pub' => 'Nhã Nam', 'isbn' => '978-604-1-00010-3', 'import' => 45000, 'sale' => 79000, 'stock' => 64, 'year' => 2024, 'pages' => 228, 'status' => 'active'],
            ['code' => 'BK0011', 'title' => 'Thói Quen Nguyên Tử (Atomic Habits)', 'cat' => 'Kỹ năng sống', 'author' => 'James Clear', 'pub' => 'NXB Thế Giới', 'isbn' => '978-604-1-00011-0', 'import' => 115000, 'sale' => 189000, 'stock' => 41, 'year' => 2024, 'pages' => 388, 'status' => 'active'],
            ['code' => 'BK0012', 'title' => 'Dế Mèn Phiêu Lưu Ký', 'cat' => 'Thiếu nhi', 'author' => 'Tô Hoài', 'pub' => 'NXB Kim Đồng', 'isbn' => '978-604-1-00012-7', 'import' => 32000, 'sale' => 58000, 'stock' => 75, 'year' => 2022, 'pages' => 168, 'status' => 'active'],
            ['code' => 'BK0013', 'title' => 'Tư Duy Nhanh Và Chậm', 'cat' => 'Tâm lý học', 'author' => 'Daniel Kahneman', 'pub' => 'NXB Thế Giới', 'isbn' => '978-604-1-00013-4', 'import' => 145000, 'sale' => 239000, 'stock' => 7, 'year' => 2023, 'pages' => 612, 'status' => 'active'],
            ['code' => 'BK0014', 'title' => 'Cánh Đồng Bất Tận', 'cat' => 'Văn học', 'author' => 'Nguyễn Ngọc Tư', 'pub' => 'NXB Trẻ', 'isbn' => '978-604-1-00014-1', 'import' => 52000, 'sale' => 90000, 'stock' => 29, 'year' => 2022, 'pages' => 212, 'status' => 'active'],
            ['code' => 'BK0015', 'title' => 'Quẳng Gánh Lo Đi Và Vui Sống', 'cat' => 'Kỹ năng sống', 'author' => 'Dale Carnegie', 'pub' => 'NXB Tổng Hợp TP.HCM', 'isbn' => '978-604-1-00015-8', 'import' => 54000, 'sale' => 98000, 'stock' => 0, 'year' => 2023, 'pages' => 312, 'status' => 'out_of_stock'],
            ['code' => 'BK0016', 'title' => 'Kinh Tế Học Hành Vi Ứng Dụng', 'cat' => 'Kinh tế - Quản trị', 'author' => 'Daniel Kahneman', 'pub' => 'NXB Lao Động', 'isbn' => '978-604-1-00016-5', 'import' => 125000, 'sale' => 195000, 'stock' => 18, 'year' => 2025, 'pages' => 410, 'status' => 'inactive'],
        ];

        $books = [];
        foreach ($booksData as $b) {
            $book = Book::updateOrCreate(
                ['code' => $b['code']],
                [
                    'title' => $b['title'],
                    'slug' => Str::slug($b['title']) . '-' . strtolower($b['code']),
                    'category_id' => $categories[$b['cat']]->id,
                    'author_id' => $authors[$b['author']]->id,
                    'publisher_id' => $publishers[$b['pub']]->id,
                    'isbn' => $b['isbn'],
                    'import_price' => $b['import'],
                    'sale_price' => $b['sale'],
                    'stock_quantity' => $b['stock'],
                    'description' => "Ấn bản chính hãng của tác phẩm \"{$b['title']}\" do {$b['pub']} phát hành. Nội dung hấp dẫn, giấy in chất lượng cao, phù hợp cho độc giả yêu thích thể loại {$b['cat']}.",
                    'published_year' => $b['year'],
                    'pages' => $b['pages'],
                    'language' => 'Tiếng Việt',
                    'status' => $b['status'],
                ]
            );
            $books[] = $book;
        }

        // 7. Promotions
        $promo1 = Promotion::updateOrCreate(
            ['code' => 'BOOK10'],
            [
                'name' => 'Giảm 10% mừng hội sách',
                'description' => 'Áp dụng giảm 10% cho đơn hàng từ 200.000đ, giảm tối đa 50.000đ.',
                'discount_type' => Promotion::TYPE_PERCENT,
                'discount_value' => 10,
                'min_order_amount' => 200000,
                'max_discount_amount' => 50000,
                'usage_limit' => 200,
                'used_count' => 0,
                'start_date' => now()->subMonths(3),
                'end_date' => now()->addMonths(3),
                'is_active' => true,
            ]
        );

        $promo2 = Promotion::updateOrCreate(
            ['code' => 'GIAM30K'],
            [
                'name' => 'Giảm trực tiếp 30.000đ',
                'description' => 'Giảm ngay 30.000đ cho đơn hàng từ 300.000đ.',
                'discount_type' => Promotion::TYPE_FIXED,
                'discount_value' => 30000,
                'min_order_amount' => 300000,
                'max_discount_amount' => null,
                'usage_limit' => 100,
                'used_count' => 0,
                'start_date' => now()->subMonths(2),
                'end_date' => now()->addMonths(2),
                'is_active' => true,
            ]
        );

        Promotion::updateOrCreate(
            ['code' => 'VIP20'],
            [
                'name' => 'Ưu đãi thành viên VIP 20%',
                'description' => 'Dành cho đơn hàng từ 500.000đ, tối đa 120.000đ.',
                'discount_type' => Promotion::TYPE_PERCENT,
                'discount_value' => 20,
                'min_order_amount' => 500000,
                'max_discount_amount' => 120000,
                'usage_limit' => 50,
                'used_count' => 0,
                'start_date' => now()->subDays(15),
                'end_date' => now()->addDays(45),
                'is_active' => true,
            ]
        );

        Promotion::updateOrCreate(
            ['code' => 'SUMMER2026'],
            [
                'name' => 'Khuyến mãi hè 2026 (Đã kết thúc)',
                'description' => 'Chương trình khuyến mãi mùa hè đã kết thúc.',
                'discount_type' => Promotion::TYPE_FIXED,
                'discount_value' => 25000,
                'min_order_amount' => 150000,
                'max_discount_amount' => null,
                'usage_limit' => 50,
                'used_count' => 50,
                'start_date' => now()->subMonths(5),
                'end_date' => now()->subMonths(2),
                'is_active' => false,
            ]
        );

        // Only seed orders/inventory/reviews if empty (idempotent seeder!)
        if (Order::count() === 0) {
            // Initial import transactions for each book
            foreach ($books as $book) {
                $initialImport = max($book->stock_quantity + 15, 20);
                InventoryTransaction::create([
                    'book_id' => $book->id,
                    'user_id' => $admin->id,
                    'type' => InventoryTransaction::TYPE_IMPORT,
                    'quantity_change' => $initialImport,
                    'stock_before' => 0,
                    'stock_after' => $initialImport,
                    'unit_cost' => $book->import_price,
                    'note' => 'Nhập kho đầu kỳ từ nhà cung cấp',
                    'created_at' => now()->subMonths(6),
                    'updated_at' => now()->subMonths(6),
                ]);
            }

            // Create 26 realistic orders across the last 6 months
            $orderSpecs = [
                // monthsAgo, dayOffset, status, paymentMethod, paymentStatus, customerIdx, bookItems[[idx, qty]], promo
                [5, 5, Order::STATUS_COMPLETED, Order::METHOD_BANK_TRANSFER, Order::PAYMENT_PAID, 0, [[0, 2], [6, 3]], $promo1],
                [5, 14, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 1, [[4, 2], [7, 1]], null],
                [5, 22, Order::STATUS_COMPLETED, Order::METHOD_MOMO, Order::PAYMENT_PAID, 2, [[9, 3], [10, 2]], $promo2],
                [4, 3, Order::STATUS_COMPLETED, Order::METHOD_VNPAY, Order::PAYMENT_PAID, 3, [[7, 2], [4, 1]], $promo2],
                [4, 11, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 4, [[1, 2], [11, 3]], null],
                [4, 19, Order::STATUS_CANCELLED, Order::METHOD_COD, Order::PAYMENT_UNPAID, 5, [[2, 1], [3, 1]], null],
                [4, 26, Order::STATUS_COMPLETED, Order::METHOD_BANK_TRANSFER, Order::PAYMENT_PAID, 0, [[10, 3], [6, 2]], $promo1],
                [3, 4, Order::STATUS_COMPLETED, Order::METHOD_MOMO, Order::PAYMENT_PAID, 6, [[4, 2], [5, 1]], $promo2],
                [3, 10, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 1, [[9, 4], [0, 2]], $promo1],
                [3, 18, Order::STATUS_COMPLETED, Order::METHOD_VNPAY, Order::PAYMENT_PAID, 2, [[7, 2], [12, 1]], $promo2],
                [3, 25, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 3, [[6, 5], [11, 2]], $promo1],
                [2, 2, Order::STATUS_COMPLETED, Order::METHOD_BANK_TRANSFER, Order::PAYMENT_PAID, 4, [[10, 2], [13, 2]], $promo1],
                [2, 9, Order::STATUS_COMPLETED, Order::METHOD_MOMO, Order::PAYMENT_PAID, 5, [[4, 3], [7, 1]], $promo2],
                [2, 16, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 0, [[0, 3], [9, 2]], $promo1],
                [2, 23, Order::STATUS_CANCELLED, Order::METHOD_MOMO, Order::PAYMENT_REFUNDED, 6, [[12, 1]], null],
                [1, 3, Order::STATUS_COMPLETED, Order::METHOD_VNPAY, Order::PAYMENT_PAID, 1, [[7, 3], [10, 2]], $promo2],
                [1, 8, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 2, [[6, 4], [9, 3]], $promo1],
                [1, 15, Order::STATUS_COMPLETED, Order::METHOD_BANK_TRANSFER, Order::PAYMENT_PAID, 3, [[4, 2], [12, 2]], $promo2],
                [1, 22, Order::STATUS_COMPLETED, Order::METHOD_COD, Order::PAYMENT_PAID, 4, [[0, 2], [1, 2], [13, 1]], $promo1],
                [1, 27, Order::STATUS_COMPLETED, Order::METHOD_MOMO, Order::PAYMENT_PAID, 0, [[10, 4], [5, 1]], $promo2],
                [0, 1, Order::STATUS_COMPLETED, Order::METHOD_VNPAY, Order::PAYMENT_PAID, 5, [[7, 2], [4, 2]], $promo2],
                [0, 3, Order::STATUS_SHIPPING, Order::METHOD_COD, Order::PAYMENT_UNPAID, 6, [[9, 2], [10, 1]], $promo1],
                [0, 6, Order::STATUS_PROCESSING, Order::METHOD_BANK_TRANSFER, Order::PAYMENT_PAID, 1, [[6, 3], [11, 2]], $promo1],
                [0, 9, Order::STATUS_CONFIRMED, Order::METHOD_MOMO, Order::PAYMENT_PAID, 2, [[0, 2], [3, 1]], null],
                [0, 12, Order::STATUS_PENDING, Order::METHOD_COD, Order::PAYMENT_UNPAID, 3, [[4, 1], [12, 1]], null],
                [0, 15, Order::STATUS_PENDING, Order::METHOD_COD, Order::PAYMENT_UNPAID, 4, [[7, 1], [10, 2]], $promo1],
            ];

            $seq = 1;
            foreach ($orderSpecs as $spec) {
                [$monthsAgo, $dayOffset, $status, $payMethod, $payStatus, $custIdx, $items, $promo] = $spec;
                $customer = $customers[$custIdx];
                $address = $customer->addresses()->first();

                $orderedAt = Carbon::now()->subMonths($monthsAgo)->startOfMonth()->addDays(min($dayOffset, 27))->setHour(rand(8, 20))->setMinute(rand(0, 59));
                if ($orderedAt->gt(now())) {
                    $orderedAt = now()->subHours(rand(2, 48));
                }

                $subtotal = 0;
                foreach ($items as [$bookIdx, $qty]) {
                    $subtotal += (float) $books[$bookIdx]->sale_price * $qty;
                }

                $shippingFee = $subtotal >= 300000 ? 0 : 25000;
                $discount = $promo ? $promo->calculateDiscount($subtotal) : 0;
                $total = max(0, $subtotal + $shippingFee - $discount);

                $isDeducted = in_array($status, [
                    Order::STATUS_CONFIRMED,
                    Order::STATUS_PROCESSING,
                    Order::STATUS_SHIPPING,
                    Order::STATUS_COMPLETED,
                ], true);

                $order = Order::create([
                    'order_code' => 'ORD-' . $orderedAt->format('Ymd') . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                    'user_id' => $customer->id,
                    'promotion_id' => $discount > 0 ? $promo?->id : null,
                    'shipping_name' => $address?->recipient_name ?? $customer->name,
                    'shipping_phone' => $address?->phone ?? $customer->phone,
                    'shipping_address' => $address?->full_address ?? 'TP. Hồ Chí Minh',
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'discount_amount' => $discount,
                    'total_amount' => $total,
                    'payment_method' => $payMethod,
                    'payment_status' => $payStatus,
                    'order_status' => $status,
                    'stock_deducted' => $isDeducted,
                    'note' => 'Giao hàng giờ hành chính, gọi trước khi giao.',
                    'cancel_reason' => $status === Order::STATUS_CANCELLED ? 'Khách hàng thay đổi địa chỉ nhận hàng.' : null,
                    'ordered_at' => $orderedAt,
                    'created_at' => $orderedAt,
                    'updated_at' => $orderedAt,
                ]);

                foreach ($items as [$bookIdx, $qty]) {
                    $book = $books[$bookIdx];
                    OrderDetail::create([
                        'order_id' => $order->id,
                        'book_id' => $book->id,
                        'book_title' => $book->title,
                        'quantity' => $qty,
                        'unit_price' => $book->sale_price,
                        'line_total' => (float) $book->sale_price * $qty,
                        'created_at' => $orderedAt,
                        'updated_at' => $orderedAt,
                    ]);

                    if ($isDeducted) {
                        InventoryTransaction::create([
                            'book_id' => $book->id,
                            'user_id' => $staff->id,
                            'order_id' => $order->id,
                            'type' => InventoryTransaction::TYPE_EXPORT,
                            'quantity_change' => -$qty,
                            'stock_before' => $book->stock_quantity + $qty,
                            'stock_after' => $book->stock_quantity,
                            'note' => "Xuất kho cho đơn hàng {$order->order_code}",
                            'created_at' => $orderedAt,
                            'updated_at' => $orderedAt,
                        ]);
                    }
                }

                Payment::create([
                    'order_id' => $order->id,
                    'transaction_code' => $payStatus === Order::PAYMENT_PAID ? 'PAY-' . strtoupper(Str::random(10)) : null,
                    'payment_method' => $payMethod,
                    'amount' => $total,
                    'status' => match ($payStatus) {
                        Order::PAYMENT_PAID => Payment::STATUS_COMPLETED,
                        Order::PAYMENT_REFUNDED => Payment::STATUS_REFUNDED,
                        default => Payment::STATUS_PENDING,
                    },
                    'paid_at' => $payStatus === Order::PAYMENT_PAID ? $orderedAt->copy()->addMinutes(5) : null,
                    'created_at' => $orderedAt,
                    'updated_at' => $orderedAt,
                ]);

                if ($discount > 0 && $promo) {
                    PromotionUsage::create([
                        'promotion_id' => $promo->id,
                        'user_id' => $customer->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discount,
                        'used_at' => $orderedAt,
                    ]);
                    $promo->increment('used_count');
                }
            }

            // 8. Reviews
            $reviewsData = [
                [0, 0, 5, 'Sách in rất đẹp, đóng gói cẩn thận, đọc lại vẫn thấy xúc động như lần đầu!', true],
                [1, 4, 5, 'Cuốn Sapiens cực kỳ cuốn hút, kiến thức sâu rộng và dễ hiểu.', true],
                [2, 7, 5, 'Bất kỳ lập trình viên nào cũng nên đọc Clean Code ít nhất một lần.', true],
                [3, 10, 5, 'Thói quen nguyên tử giúp mình thay đổi lịch sinh hoạt rõ rệt.', true],
                [4, 6, 4, 'Nội dung kinh điển, giao hàng hơi chậm 1 ngày nhưng sách nguyên vẹn.', true],
                [5, 9, 5, 'Nhà Giả Kim ngắn gọn nhưng đầy triết lý sâu sắc. Giao siêu nhanh.', true],
                [6, 12, 4, 'Sách hơi dày và nhiều thuật ngữ nhưng rất đáng tiền.', true],
                [0, 10, 5, 'Mua tặng bạn bè, ai cũng thích chất lượng giấy của NXB Thế Giới.', true],
                [1, 2, 3, 'Nội dung khá trầm buồn, không hợp gu mình lắm nhưng dịch thuật ổn.', true],
                [2, 11, 5, 'Mua cho bé ở nhà đọc, tranh minh họa màu cực kỳ sinh động.', true],
                [3, 0, 2, 'Bình luận spam quảng cáo link không hợp lệ - cần ẩn.', false],
                [4, 4, 5, 'Đọc hết trong 4 ngày, quá xuất sắc!', true],
            ];

            foreach ($reviewsData as $idx => [$custIdx, $bookIdx, $rating, $comment, $visible]) {
                Review::create([
                    'user_id' => $customers[$custIdx]->id,
                    'book_id' => $books[$bookIdx]->id,
                    'rating' => $rating,
                    'comment' => $comment,
                    'is_visible' => $visible,
                    'created_at' => now()->subDays(40 - $idx * 3),
                    'updated_at' => now()->subDays(40 - $idx * 3),
                ]);
            }

            // 9. Favorites & Carts sample for React Native API testing
            Favorite::firstOrCreate(['user_id' => $customers[0]->id, 'book_id' => $books[0]->id]);
            Favorite::firstOrCreate(['user_id' => $customers[0]->id, 'book_id' => $books[7]->id]);
            Favorite::firstOrCreate(['user_id' => $customers[1]->id, 'book_id' => $books[4]->id]);

            $cart = Cart::firstOrCreate(['user_id' => $customers[0]->id]);
            CartDetail::firstOrCreate(['cart_id' => $cart->id, 'book_id' => $books[10]->id], ['quantity' => 1]);
            CartDetail::firstOrCreate(['cart_id' => $cart->id, 'book_id' => $books[7]->id], ['quantity' => 2]);
        }
    }
}
