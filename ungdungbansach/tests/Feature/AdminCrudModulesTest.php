<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\Publisher;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCrudModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@bookstore.vn')->firstOrFail();
        $this->admin->update(['must_change_password' => false]);
        $this->actingAs($this->admin);
    }

    public function test_category_crud_and_delete_protection_when_books_exist(): void
    {
        $existingCategory = Category::has('books')->firstOrFail();

        // Cannot delete category with books
        $this->delete(route('admin.categories.destroy', $existingCategory))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $existingCategory->id]);

        // Create, update, delete empty category
        $this->post(route('admin.categories.store'), [
            'name' => 'Khoa học viễn tưởng',
            'description' => 'Sách Sci-Fi',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $created = Category::where('name', 'Khoa học viễn tưởng')->firstOrFail();

        $this->put(route('admin.categories.update', $created), [
            'name' => 'Khoa học viễn tưởng Updated',
            'description' => 'Mô tả mới',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $this->delete(route('admin.categories.destroy', $created))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $created->id]);
    }

    public function test_book_crud_with_cover_image_validation(): void
    {
        Storage::fake('public');

        $category = Category::firstOrFail();
        $author = Author::firstOrFail();
        $publisher = Publisher::firstOrFail();

        // Create minimal valid PNG binary without needing GD extension
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $validImage = UploadedFile::fake()->createWithContent('cover.png', $pngBinary);

        $this->post(route('admin.books.store'), [
            'code' => 'BK9999',
            'title' => 'Laravel Thực Chiến 2026',
            'cover_image' => $validImage,
            'category_id' => $category->id,
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
            'isbn' => '978-604-9-99999-1',
            'import_price' => 120000,
            'sale_price' => 220000,
            'stock_quantity' => 25,
            'published_year' => 2026,
            'pages' => 400,
            'language' => 'Tiếng Việt',
            'status' => Book::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.books.index'));

        $book = Book::where('code', 'BK9999')->firstOrFail();
        $this->assertNotNull($book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);

        // View detail & filter
        $this->get(route('admin.books.show', $book))->assertOk()->assertSee('Laravel Thực Chiến 2026');
        $this->get(route('admin.books.index', ['search' => 'BK9999']))->assertOk()->assertSee('Laravel Thực Chiến 2026');

        // Reject invalid file type
        $invalidFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');
        $this->put(route('admin.books.update', $book), [
            'code' => 'BK9999',
            'title' => 'Laravel Thực Chiến 2026',
            'cover_image' => $invalidFile,
            'category_id' => $category->id,
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
            'import_price' => 120000,
            'sale_price' => 220000,
            'stock_quantity' => 25,
            'language' => 'Tiếng Việt',
            'status' => Book::STATUS_ACTIVE,
        ])->assertSessionHasErrors('cover_image');

        // Delete unused book
        $this->delete(route('admin.books.destroy', $book))->assertRedirect(route('admin.books.index'));
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_authors_publishers_customers_promotions_reviews_reports_and_accounts(): void
    {
        // Authors & Publishers pages
        $this->get(route('admin.authors.index'))->assertOk();
        $this->get(route('admin.publishers.index'))->assertOk();

        // Customer detail & toggle status
        $customerRoleId = Role::where('name', Role::CUSTOMER)->value('id');
        $customer = User::where('role_id', $customerRoleId)->firstOrFail();
        $initialActive = $customer->is_active;

        $this->get(route('admin.customers.show', $customer))->assertOk();
        $this->patch(route('admin.customers.toggle-status', $customer))->assertRedirect();
        $this->assertSame(! $initialActive, $customer->fresh()->is_active);

        // Promotions CRUD
        $this->post(route('admin.promotions.store'), [
            'code' => 'TEST50K',
            'name' => 'Giảm 50K Test',
            'discount_type' => Promotion::TYPE_FIXED,
            'discount_value' => 50000,
            'min_order_amount' => 200000,
            'usage_limit' => 20,
            'start_date' => now()->toDateTimeString(),
            'end_date' => now()->addDays(15)->toDateTimeString(),
            'is_active' => 1,
        ])->assertRedirect(route('admin.promotions.index'));
        $this->assertDatabaseHas('promotions', ['code' => 'TEST50K']);

        // Reviews hide/show toggle
        $review = Review::firstOrFail();
        $wasVisible = $review->is_visible;
        $this->patch(route('admin.reviews.toggle-visibility', $review))->assertRedirect();
        $this->assertSame(! $wasVisible, $review->fresh()->is_visible);

        // Reports + CSV Export
        $this->get(route('admin.reports.index', ['filter_type' => 'year', 'year' => now()->year]))->assertOk();
        $csvResponse = $this->get(route('admin.reports.export-csv', ['filter_type' => 'year', 'year' => now()->year]));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        // Account creation & self-delete guard
        $this->delete(route('admin.accounts.destroy', $this->admin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_all_admin_views_render_without_errors(): void
    {
        $book = Book::firstOrFail();
        $category = Category::firstOrFail();
        $author = Author::firstOrFail();
        $publisher = Publisher::firstOrFail();
        $promotion = Promotion::firstOrFail();
        $order = \App\Models\Order::firstOrFail();
        $staff = User::where('email', 'staff@bookstore.vn')->firstOrFail();

        $urls = [
            route('admin.dashboard'),
            route('admin.profile.password'),
            route('admin.books.index'),
            route('admin.books.create'),
            route('admin.books.show', $book),
            route('admin.books.edit', $book),
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.categories.edit', $category),
            route('admin.authors.index'),
            route('admin.authors.create'),
            route('admin.authors.edit', $author),
            route('admin.publishers.index'),
            route('admin.publishers.create'),
            route('admin.publishers.edit', $publisher),
            route('admin.customers.index'),
            route('admin.orders.index'),
            route('admin.orders.show', $order),
            route('admin.orders.invoice', $order),
            route('admin.inventory.index'),
            route('admin.inventory.history'),
            route('admin.promotions.index'),
            route('admin.promotions.create'),
            route('admin.promotions.edit', $promotion),
            route('admin.reviews.index'),
            route('admin.reports.index'),
            route('admin.accounts.index'),
            route('admin.accounts.create'),
            route('admin.accounts.edit', $staff),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }
}
