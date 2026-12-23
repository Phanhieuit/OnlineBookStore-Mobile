<?php

namespace Tests\Feature;

use App\Models\Book;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_catalog_endpoints_return_expected_resources(): void
    {
        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'books_count']]]);

        $booksRes = $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'code', 'title', 'sale_price', 'stock_quantity', 'category', 'author', 'publisher']]]);

        $firstBookId = $booksRes->json('data.0.id');

        $this->getJson("/api/books/{$firstBookId}")
            ->assertOk()
            ->assertJsonPath('data.id', $firstBookId);
    }

    public function test_mobile_customer_register_login_profile_and_order_flow(): void
    {
        // Unauthenticated profile returns 401
        $this->getJson('/api/user/profile')->assertUnauthorized();

        // Register
        $regRes = $this->postJson('/api/register', [
            'name' => 'Mobile User',
            'email' => 'mobile@test.vn',
            'phone' => '0988777666',
            'password' => 'Mobile1234',
            'password_confirmation' => 'Mobile1234',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $token = $regRes->json('token');

        // Profile with Sanctum Bearer token
        $this->withToken($token)
            ->getJson('/api/user/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'mobile@test.vn');

        // Login
        $loginRes = $this->postJson('/api/login', [
            'email' => 'mobile@test.vn',
            'password' => 'Mobile1234',
        ])->assertOk()
            ->assertJsonStructure(['token', 'user']);

        $loginToken = $loginRes->json('token');

        // Create order via API with promotion BOOK10
        $book = Book::where('status', Book::STATUS_ACTIVE)
            ->where('stock_quantity', '>=', 10)
            ->where('sale_price', '>=', 100000)
            ->firstOrFail();
        $stockBefore = $book->stock_quantity;

        $orderRes = $this->withToken($loginToken)
            ->postJson('/api/orders', [
                'shipping_name' => 'Mobile User',
                'shipping_phone' => '0988777666',
                'shipping_address' => '123 Nguyễn Huệ, Quận 1, TP.HCM',
                'payment_method' => 'cod',
                'promotion_code' => 'BOOK10',
                'items' => [
                    ['book_id' => $book->id, 'quantity' => 3],
                ],
            ])->assertCreated()
            ->assertJsonPath('data.order_status', 'pending');

        $this->assertSame($stockBefore - 3, $book->fresh()->stock_quantity);
        $this->assertGreaterThan(0, (float) $orderRes->json('data.discount_amount'));

        // Fetch customer's orders
        $this->withToken($loginToken)
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $orderId = $orderRes->json('data.id');

        // Promotions list & validation
        $this->getJson('/api/promotions')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'discount_type', 'discount_value']]]);

        $this->postJson('/api/promotions/validate', [
            'code' => 'BOOK10',
            'subtotal' => 300000,
        ])->assertOk()->assertJsonPath('valid', true);

        // Cancel order & restore stock
        $this->withToken($loginToken)
            ->postJson("/api/orders/{$orderId}/cancel", ['cancel_reason' => 'Đổi ý'])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'cancelled');

        $this->assertSame($stockBefore, $book->fresh()->stock_quantity);

        // Change password
        $this->withToken($loginToken)
            ->postJson('/api/change-password', [
                'current_password' => 'Mobile1234',
                'password' => 'Mobile5678',
                'password_confirmation' => 'Mobile5678',
            ])->assertOk();
    }
}
