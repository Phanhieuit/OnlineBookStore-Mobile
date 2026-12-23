<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Publisher;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Tests\TestCase;

class ApiRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Book $book;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
        $this->seed(RoleSeeder::class);
        $this->customer = $this->customer('audit@example.test');
        $this->token = $this->customer->createToken('audit')->plainTextToken;
        $category = Category::create(['name' => 'Audit', 'slug' => 'audit', 'is_active' => true]);
        $author = Author::create(['name' => 'Audit Author', 'slug' => 'audit-author']);
        $publisher = Publisher::create(['name' => 'Audit Publisher', 'slug' => 'audit-publisher']);
        $this->book = Book::create([
            'code' => 'AUDIT-001', 'title' => 'Audit Book', 'slug' => 'audit-book',
            'category_id' => $category->id, 'author_id' => $author->id,
            'publisher_id' => $publisher->id, 'sale_price' => 100000,
            'stock_quantity' => 5, 'status' => Book::STATUS_ACTIVE,
        ]);
    }

    private function customer(string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', Role::CUSTOMER)->value('id'),
            'name' => 'Audit Customer', 'email' => $email,
            'phone' => $email === 'audit@example.test' ? '0900000001' : '0900000002',
            'password' => 'AuditPass123', 'is_active' => true,
        ]);
    }

    private function orderPayload(array $items): array
    {
        return [
            'shipping_name' => 'Audit Customer', 'shipping_phone' => '0900000001',
            'shipping_address' => '123 Test Street', 'payment_method' => 'cod', 'items' => $items,
        ];
    }

    private function addressPayload(): array
    {
        return [
            'recipient_name' => 'Audit Customer', 'phone' => '0900000001',
            'province' => 'Test Province', 'district' => 'Test District',
            'ward' => 'Test Ward', 'street_address' => '123 Test Street',
        ];
    }

    public function test_all_protected_endpoints_reject_guests_without_accept_header(): void
    {
        foreach ([
            ['POST', '/api/logout'], ['POST', '/api/change-password'],
            ['GET', '/api/user/profile'], ['PUT', '/api/user/profile'],
            ['POST', '/api/user/addresses'], ['PATCH', '/api/user/addresses/1/default'],
            ['DELETE', '/api/user/addresses/1'], ['GET', '/api/orders'],
            ['GET', '/api/orders/1'], ['POST', '/api/orders'], ['POST', '/api/orders/1/cancel'],
        ] as [$method, $url]) {
            $this->call($method, $url)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
        }
    }

    public function test_catalog_filters_and_inactive_visibility(): void
    {
        Review::create([
            'user_id' => $this->customer->id, 'book_id' => $this->book->id,
            'rating' => 5, 'comment' => 'Audit review', 'is_visible' => true,
        ]);
        $this->getJson('/api/books?min_rating=4&min_price=90000&max_price=110000&sort=rating_desc&per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->book->id);
        $this->getJson('/api/books?min_rating=5.1')->assertOk()->assertJsonCount(0, 'data');
        $this->book->update(['status' => Book::STATUS_INACTIVE]);
        $this->getJson('/api/books')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/books/'.$this->book->id)->assertNotFound();
    }

    public function test_address_defaults_and_cross_user_ownership(): void
    {
        $first = $this->withToken($this->token)->postJson('/api/user/addresses', $this->addressPayload())
            ->assertCreated()->assertJsonPath('data.is_default', true)->json('data.id');
        $second = $this->postJson('/api/user/addresses', $this->addressPayload())
            ->assertCreated()->assertJsonPath('data.is_default', false)->json('data.id');
        $this->patchJson('/api/user/addresses/'.$second.'/default')->assertOk();
        $this->assertFalse(Address::findOrFail($first)->is_default);
        $this->deleteJson('/api/user/addresses/'.$second)->assertOk();
        $this->assertTrue(Address::findOrFail($first)->is_default);
        $other = $this->customer('other@example.test');
        $otherAddress = $other->addresses()->create($this->addressPayload());
        $this->deleteJson('/api/user/addresses/'.$otherAddress->id)->assertNotFound();
        $this->patchJson('/api/user/addresses/'.$otherAddress->id.'/default')->assertNotFound();
        $this->assertDatabaseHas('addresses', ['id' => $otherAddress->id]);
        $this->putJson('/api/user/profile', ['name' => 'Updated Audit', 'phone' => '0900000003'])
            ->assertOk()->assertJsonPath('data.name', 'Updated Audit');
    }

    public function test_order_ownership_and_normal_stock_rollback(): void
    {
        $id = $this->withToken($this->token)->postJson('/api/orders', $this->orderPayload([
            ['book_id' => $this->book->id, 'quantity' => 2],
        ]))->assertCreated()->assertJsonPath('data.total_amount', 225000)->json('data.id');
        $this->assertSame(3, $this->book->fresh()->stock_quantity);
        $other = $this->customer('other@example.test');
        $otherToken = $other->createToken('audit-other')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/orders/'.$id)->assertNotFound();
        $this->postJson('/api/orders/'.$id.'/cancel')->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->postJson('/api/orders/'.$id.'/cancel')->assertOk();
        $this->assertSame(5, $this->book->fresh()->stock_quantity);
        $this->postJson('/api/orders/'.$id.'/cancel')->assertUnprocessable();
        $this->assertSame(5, $this->book->fresh()->stock_quantity);
    }

    public function test_duplicate_book_lines_cannot_oversell_or_inflate_stock_on_cancel(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/orders', $this->orderPayload([
            ['book_id' => $this->book->id, 'quantity' => 4],
            ['book_id' => $this->book->id, 'quantity' => 4],
        ]));
        $afterOrder = $this->book->fresh()->stock_quantity;
        if ($response->status() === 201) {
            $this->postJson('/api/orders/'.$response->json('data.id').'/cancel')->assertOk();
        }
        $this->assertSame([
            'status' => 422, 'stock_after_order' => 5, 'stock_after_cancel' => 5,
        ], [
            'status' => $response->status(), 'stock_after_order' => $afterOrder,
            'stock_after_cancel' => $this->book->fresh()->stock_quantity,
        ]);
        $response->assertJsonValidationErrors(['items.0.book_id', 'items.1.book_id']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_order_service_rejects_duplicate_ids_even_without_controller_validation(): void
    {
        try {
            app(OrderService::class)->createCustomerOrder($this->customer, $this->orderPayload([
                ['book_id' => $this->book->id, 'quantity' => 2],
                ['book_id' => (string) $this->book->id, 'quantity' => 2],
            ]));
            $this->fail('Duplicate book IDs must be rejected by the service.');
        } catch (DomainException $exception) {
            $this->assertSame('Mỗi sách chỉ được xuất hiện một lần trong đơn hàng.', $exception->getMessage());
        }
        $this->assertSame(5, $this->book->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_multiple_distinct_books_deduct_and_restore_stock_exactly_once(): void
    {
        $second = $this->book->replicate();
        $second->fill(['code' => 'AUDIT-002', 'slug' => 'audit-book-2'])->save();
        $id = $this->withToken($this->token)->postJson('/api/orders', $this->orderPayload([
            ['book_id' => $this->book->id, 'quantity' => 2],
            ['book_id' => $second->id, 'quantity' => 5],
        ]))->assertCreated()->assertJsonPath('data.total_amount', 700000)->json('data.id');
        $this->assertSame(3, $this->book->fresh()->stock_quantity);
        $this->assertSame(0, $second->fresh()->stock_quantity);
        $this->assertSame(Book::STATUS_OUT_OF_STOCK, $second->fresh()->status);
        $this->postJson('/api/orders/'.$id.'/cancel')->assertOk();
        $this->assertSame(5, $this->book->fresh()->stock_quantity);
        $this->assertSame(5, $second->fresh()->stock_quantity);
        $this->assertSame(Book::STATUS_ACTIVE, $second->fresh()->status);
        $this->postJson('/api/orders/'.$id.'/cancel')->assertUnprocessable();
        $this->assertSame(5, $second->fresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_transactions', 4);
    }

    public function test_invalid_cancel_reason_returns_validation_error(): void
    {
        $id = $this->withToken($this->token)->postJson('/api/orders', $this->orderPayload([
            ['book_id' => $this->book->id, 'quantity' => 1],
        ]))->assertCreated()->json('data.id');
        foreach ([['invalid'], 123, str_repeat('x', 1001)] as $reason) {
            $this->postJson('/api/orders/'.$id.'/cancel', ['cancel_reason' => $reason])
                ->assertUnprocessable()->assertJsonValidationErrors('cancel_reason');
        }
        $this->assertSame(4, $this->book->fresh()->stock_quantity);
        $this->assertDatabaseHas('orders', ['id' => $id, 'order_status' => Order::STATUS_PENDING]);
    }

    public function test_forgot_password_creates_reset_token_for_existing_account(): void
    {
        Notification::fake();
        $this->postJson('/api/forgot-password', ['email' => $this->customer->email])->assertOk();
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $this->customer->email]);
        Notification::assertSentTo($this->customer, ResetPasswordNotification::class);
        $notification = Notification::sent($this->customer, ResetPasswordNotification::class)->sole();
        $storedToken = DB::table('password_reset_tokens')->where('email', $this->customer->email)->value('token');
        $this->assertNotSame($notification->token, $storedToken);
        $this->assertTrue(Hash::check($notification->token, $storedToken));
        $url = $notification->toMail($this->customer)->actionUrl;
        $this->get($url)->assertOk()->assertSee('name="token" value="'.$notification->token.'"', false)
            ->assertSee($this->customer->email)->assertSee('name="password_confirmation"', false);
    }

    public function test_forgot_password_does_not_disclose_unknown_emails_or_resend_within_cooldown(): void
    {
        Notification::fake();
        $known = $this->postJson('/api/forgot-password', ['email' => $this->customer->email])->assertOk();
        $storedToken = DB::table('password_reset_tokens')->value('token');
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertOk();
        $repeated = $this->postJson('/api/forgot-password', ['email' => $this->customer->email])->assertOk();
        $this->assertSame($known->json(), $unknown->json());
        $this->assertSame($known->json(), $repeated->json());
        $this->assertSame($storedToken, DB::table('password_reset_tokens')->value('token'));
        $this->assertCount(1, Notification::sent($this->customer, ResetPasswordNotification::class));
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_forgot_password_renders_email_with_reset_link(): void
    {
        $this->postJson('/api/forgot-password', ['email' => $this->customer->email])->assertOk();
        $messages = app('mail.manager')->mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('/reset-password/', $messages->sole()->getOriginalMessage()->getHtmlBody());
    }

    public function test_password_reset_updates_password_revokes_tokens_and_prevents_reuse(): void
    {
        Event::fake([PasswordReset::class]);
        $this->customer->update(['must_change_password' => true, 'remember_token' => 'old-remember-token']);
        $this->customer->createToken('second-device');
        $token = PasswordBroker::createToken($this->customer);
        $payload = [
            'email' => strtoupper($this->customer->email), 'token' => $token,
            'password' => 'ResetPass123', 'password_confirmation' => 'ResetPass123',
        ];
        $this->postJson('/api/reset-password', $payload)->assertOk();
        $fresh = $this->customer->fresh();
        $this->assertTrue(Hash::check('ResetPass123', $fresh->password));
        $this->assertFalse($fresh->must_change_password);
        $this->assertNotSame('old-remember-token', $fresh->remember_token);
        $this->assertSame(0, $fresh->tokens()->count());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $fresh->email]);
        Event::assertDispatched(PasswordReset::class);
        $this->postJson('/api/reset-password', $payload)->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->getJson('/api/user/profile')->assertUnauthorized();
        $this->withoutToken()->postJson('/api/login', ['email' => $fresh->email, 'password' => 'AuditPass123'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $fresh->email, 'password' => 'ResetPass123'])->assertOk();
    }

    public function test_wrong_reset_token_does_not_change_password_or_revoke_sessions(): void
    {
        PasswordBroker::createToken($this->customer);
        $this->postJson('/api/reset-password', [
            'email' => $this->customer->email, 'token' => 'wrong-token',
            'password' => 'ResetPass123', 'password_confirmation' => 'ResetPass123',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertTrue(Hash::check('AuditPass123', $this->customer->fresh()->password));
        $this->assertSame(1, $this->customer->tokens()->count());
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $token = PasswordBroker::createToken($this->customer);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
        $this->postJson('/api/reset-password', [
            'email' => $this->customer->email, 'token' => $token,
            'password' => 'ResetPass123', 'password_confirmation' => 'ResetPass123',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertTrue(Hash::check('AuditPass123', $this->customer->fresh()->password));
    }

    public function test_reset_token_cannot_change_another_accounts_password(): void
    {
        $token = PasswordBroker::createToken($this->customer);
        $other = $this->customer('other@example.test');
        $this->postJson('/api/reset-password', [
            'email' => $other->email, 'token' => $token,
            'password' => 'ResetPass123', 'password_confirmation' => 'ResetPass123',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertTrue(Hash::check('AuditPass123', $other->fresh()->password));
        $this->assertTrue(PasswordBroker::tokenExists($this->customer, $token));
    }

    public function test_password_reset_requires_strong_confirmed_password(): void
    {
        $token = PasswordBroker::createToken($this->customer);
        foreach ([
            ['short1', 'short1'], ['onlyletters', 'onlyletters'],
            ['123456789', '123456789'], ['ResetPass123', 'DifferentPass123'],
        ] as [$password, $confirmation]) {
            $this->postJson('/api/reset-password', [
                'email' => $this->customer->email, 'token' => $token,
                'password' => $password, 'password_confirmation' => $confirmation,
            ])->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        $this->assertTrue(Hash::check('AuditPass123', $this->customer->fresh()->password));
        $this->assertTrue(PasswordBroker::tokenExists($this->customer, $token));
    }

    public function test_array_search_input_returns_validation_error(): void
    {
        foreach ([
            'search', 'query', 'category_id', 'category', 'author_id', 'author',
            'publisher_id', 'min_price', 'max_price', 'min_rating', 'sort', 'per_page', 'page',
        ] as $parameter) {
            $this->getJson('/api/books?'.$parameter.'[]=invalid')
                ->assertUnprocessable()->assertJsonValidationErrors($parameter);
        }
    }

    public function test_login_password_change_and_logout_with_fresh_guards(): void
    {
        $this->postJson('/api/login', ['identifier' => '0900000001', 'password' => 'incorrect'])->assertUnauthorized();
        $this->postJson('/api/login', ['password' => 'AuditPass123'])->assertUnprocessable();
        $token = $this->postJson('/api/login', [
            'identifier' => '0900000001', 'password' => 'AuditPass123',
        ])->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/change-password', [
            'current_password' => 'AuditPass123', 'password' => 'AuditChanged123',
            'password_confirmation' => 'AuditChanged123',
        ])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user/profile')->assertUnauthorized();
        $this->withoutToken()->postJson('/api/login', [
            'email' => $this->customer->email, 'password' => 'AuditPass123',
        ])->assertUnauthorized();
        $this->postJson('/api/login', [
            'email' => $this->customer->email, 'password' => 'AuditChanged123',
        ])->assertOk();
    }
}
