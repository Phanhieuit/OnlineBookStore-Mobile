<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Publisher;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentGatewayService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $other;

    private User $admin;

    private Book $book;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->customer = $this->user('customer', 'customer', '0900000001');
        $this->other = $this->user('other', 'customer', '0900000002');
        $this->admin = $this->user('admin', 'admin', '0900000003');
        $this->token = $this->customer->createToken('test')->plainTextToken;
        $category = Category::create(['name' => 'Test', 'slug' => 'features', 'is_active' => true]);
        $author = Author::create(['name' => 'Test Author', 'slug' => 'features-author']);
        $publisher = Publisher::create(['name' => 'Test Publisher', 'slug' => 'features-publisher']);
        $this->book = Book::create(['code' => 'FEATURE', 'title' => 'Feature Book', 'slug' => 'feature-book',
            'category_id' => $category->id, 'author_id' => $author->id, 'publisher_id' => $publisher->id,
            'sale_price' => 100000, 'stock_quantity' => 20, 'status' => 'active']);
        $this->withToken($this->token);
    }

    private function user(string $name, string $role, string $phone): User
    {
        return User::create(['name' => $name, 'email' => $name.'@features.test', 'password' => 'Password123',
            'role_id' => Role::where('name', $role)->value('id'), 'phone' => $phone, 'is_active' => true]);
    }

    private function payload(string $method = 'cod'): array
    {
        return ['shipping_name' => 'Customer', 'shipping_phone' => '0900000001', 'shipping_address' => '123 Feature Street',
            'payment_method' => $method, 'items' => [['book_id' => $this->book->id, 'quantity' => 2]]];
    }

    private function order(string $method = 'cod'): Order
    {
        return app(OrderService::class)->createCustomerOrder($this->customer, $this->payload($method));
    }

    private function complete(Order $order): Order
    {
        foreach (['confirmed', 'processing', 'shipping', 'completed'] as $status) {
            $order = app(OrderService::class)->updateStatus($order, $status, null, $this->admin);
        }

        return $order;
    }

    public function test_phone_normalization_and_duplicate_rejection(): void
    {
        $this->postJson('/api/register', ['name' => 'Duplicate', 'email' => 'duplicate@features.test', 'phone' => '+84 900 000 001',
            'password' => 'Password123', 'password_confirmation' => 'Password123'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/register', ['name' => 'Bad', 'email' => 'bad@features.test', 'phone' => ['invalid'],
            'password' => 'Password123', 'password_confirmation' => 'Password123'])->assertUnprocessable();
        $this->postJson('/api/login', ['identifier' => '+84900000001', 'password' => 'Password123'])->assertOk();
        $this->putJson('/api/user/profile', ['name' => 'Changed', 'phone' => '0900000002'])->assertUnprocessable();
    }

    public function test_disabled_account_and_old_password_tokens_are_revoked(): void
    {
        $otherToken = $this->customer->createToken('other-device')->plainTextToken;
        $this->postJson('/api/change-password', ['current_password' => 'Password123', 'password' => 'Changed123', 'password_confirmation' => 'Changed123'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/user/profile')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->getJson('/api/user/profile')->assertOk();
        $this->customer->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user/profile')->assertUnauthorized();
    }

    public function test_login_rate_limit_returns_429(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['identifier' => 'rate@features.test', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['identifier' => 'rate@features.test', 'password' => 'wrong'])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_admin_locking_staff_revokes_the_staff_api_token(): void
    {
        $staff = $this->user('staff', 'staff', '0900000004');
        $token = $staff->createToken('staff-device')->plainTextToken;
        $this->actingAs($this->admin)->put(route('admin.accounts.update', $staff), [
            'name' => $staff->name, 'email' => $staff->email, 'role_id' => $staff->role_id, 'is_active' => false,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, $staff->tokens()->count());
        $this->app['auth']->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user/profile')->assertUnauthorized();
    }

    public function test_late_payment_on_a_cancelled_order_requests_refund_without_reopening_order(): void
    {
        config(['payments.vnpay.enabled' => true, 'payments.vnpay.tmn_code' => 'TEST',
            'payments.vnpay.hash_secret' => 'secret', 'payments.vnpay.return_url' => 'https://example.test/return']);
        $order = $this->order('vnpay');
        app(PaymentGatewayService::class)->start($order, '127.0.0.1');
        $reference = $order->payments()->latest('id')->value('provider_reference');
        app(OrderService::class)->updateStatus($order, 'cancelled', 'Cancel', $this->customer);
        $values = ['vnp_TxnRef' => $reference, 'vnp_TmnCode' => 'TEST', 'vnp_Amount' => '22500000',
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => 'LATE-TX'];
        ksort($values);
        $values['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($values, '', '&', PHP_QUERY_RFC1738), 'secret');
        $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($values))->assertJsonPath('RspCode', '00');
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame('requested', $order->fresh()->refund_status);
        $this->assertSame(20, $this->book->fresh()->stock_quantity);
        $this->assertDatabaseHas('refund_requests', ['order_id' => $order->id, 'status' => 'requested']);
    }

    public function test_idempotency_preserves_stock_and_rejects_changed_payload(): void
    {
        $first = $this->withHeader('Idempotency-Key', 'feature-key')->postJson('/api/orders', $this->payload())->assertCreated();
        $second = $this->postJson('/api/orders', $this->payload())->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(18, $this->book->fresh()->stock_quantity);
        $changed = $this->payload();
        $changed['shipping_name'] = 'Changed';
        $this->postJson('/api/orders', $changed)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_cart_and_favorites_are_scoped_to_each_account(): void
    {
        $this->putJson('/api/cart', ['items' => [['book_id' => $this->book->id, 'quantity' => 3]]])->assertOk()->assertJsonPath('data.0.quantity', 3);
        $this->putJson('/api/favorites/'.$this->book->id)->assertOk();
        $this->getJson('/api/favorites')->assertJsonCount(1, 'data');
        $this->app['auth']->forgetGuards();
        $this->withToken($this->other->createToken('other')->plainTextToken)->getJson('/api/cart')->assertJsonCount(0, 'data');
        $this->getJson('/api/favorites')->assertJsonCount(0, 'data');
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->putJson('/api/cart', ['items' => []])->assertJsonCount(0, 'data');
    }

    public function test_reviews_require_purchase_and_cannot_modify_another_users_review(): void
    {
        $url = '/api/books/'.$this->book->id.'/reviews';
        $this->postJson($url, ['rating' => 5, 'comment' => 'Great'])->assertForbidden();
        $this->complete($this->order());
        $review = $this->postJson($url, ['rating' => 5, 'comment' => 'Great'])->assertCreated()->assertJsonPath('data.verified_purchase', true);
        $this->postJson($url, ['rating' => 4, 'comment' => 'Updated'])->assertOk();
        $this->assertDatabaseCount('reviews', 1);
        $this->app['auth']->forgetGuards();
        $this->withToken($this->other->createToken('other')->plainTextToken)->deleteJson('/api/reviews/'.$review->json('data.id'))->assertNotFound();
        $this->getJson($url)->assertJsonCount(1, 'data');
    }

    public function test_notifications_preferences_and_tracking_are_persisted_and_private(): void
    {
        $order = $this->order();
        $result = $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data');
        $id = $result->json('data.0.id');
        $this->patchJson('/api/notifications/'.$id.'/read')->assertOk();
        $this->assertDatabaseMissing('shop_notifications', ['id' => $id, 'read_at' => null]);
        $this->putJson('/api/user/preferences', ['order_notifications' => false, 'promotion_notifications' => false])->assertOk();
        app(OrderService::class)->updateStatus($order, 'confirmed', null, $this->admin);
        $this->getJson('/api/notifications')->assertJsonCount(1, 'data');
        $this->getJson('/api/orders/'.$order->id.'/tracking')->assertJsonCount(2, 'data.events');
        $this->patchJson('/api/admin/orders/'.$order->id.'/tracking', ['shipping_carrier' => 'Test', 'tracking_number' => 'ABC'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->admin->createToken('admin')->plainTextToken)->patchJson('/api/admin/orders/'.$order->id.'/tracking',
            ['shipping_carrier' => 'Carrier', 'tracking_number' => 'TRACK-1'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->other->createToken('other')->plainTextToken)->getJson('/api/orders/'.$order->id.'/tracking')->assertNotFound();
        $this->patchJson('/api/notifications/'.$id.'/read')->assertNotFound();
    }

    public function test_edit_address_and_avatar_upload_are_owned_and_validated(): void
    {
        Storage::fake('public');
        $address = ['recipient_name' => 'Person', 'phone' => '0900000001', 'province' => 'City', 'district' => 'District', 'ward' => 'Ward', 'street_address' => '123 Street'];
        $id = $this->postJson('/api/user/addresses', $address)->assertCreated()->json('data.id');
        $this->patchJson('/api/user/addresses/'.$id, [...$address, 'street_address' => '456 Street'])->assertOk()->assertJsonPath('data.street_address', '456 Street');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->createWithContent('avatar.png', $png)])->assertOk();
        Storage::disk('public')->assertExists($this->customer->fresh()->avatar);
        $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->createWithContent('avatar.php', 'bad')])->assertUnprocessable();
    }

    public function test_non_cod_completion_does_not_fabricate_a_payment_and_cancel_requests_refund(): void
    {
        $order = $this->complete($this->order('momo'));
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->payment->transaction_code);
        $paid = $this->order('bank_transfer');
        app(OrderService::class)->updatePaymentStatus($paid, 'paid', 'BANK-REAL', $this->admin);
        $cancelled = app(OrderService::class)->updateStatus($paid, 'cancelled', 'Test', $this->admin);
        $this->assertSame('paid', $cancelled->payment_status);
        $this->assertSame('requested', $cancelled->refund_status);
        app(OrderService::class)->updatePaymentStatus($cancelled, 'refunded', 'REFUND-REAL', $this->admin);
        $this->assertSame('refunded', $cancelled->fresh()->payment_status);
        $this->assertDatabaseHas('refund_requests', ['order_id' => $paid->id, 'status' => 'completed', 'reference' => 'REFUND-REAL']);
    }

    public function test_cancel_returns_promotion_capacity_once(): void
    {
        $promo = Promotion::create(['code' => 'CAPACITY', 'name' => 'Capacity', 'discount_type' => 'percent', 'discount_value' => 10,
            'min_order_amount' => 0, 'usage_limit' => 1, 'used_count' => 0, 'start_date' => now()->subDay(), 'end_date' => now()->addDay(), 'is_active' => true]);
        $order = app(OrderService::class)->createCustomerOrder($this->customer, [...$this->payload(), 'promotion_code' => 'CAPACITY']);
        app(OrderService::class)->updateStatus($order, 'cancelled', 'Test', $this->customer);
        app(OrderService::class)->updateStatus($order, 'cancelled', 'Again', $this->customer);
        $this->assertSame(0, $promo->fresh()->used_count);
        $this->assertSame(20, $this->book->fresh()->stock_quantity);
    }

    public function test_vnpay_signed_callback_checks_amount_and_is_idempotent(): void
    {
        config(['payments.vnpay.enabled' => true, 'payments.vnpay.tmn_code' => 'TEST', 'payments.vnpay.hash_secret' => 'secret', 'payments.vnpay.return_url' => 'https://example.test/return']);
        $order = $this->order('vnpay');
        $session = app(PaymentGatewayService::class)->start($order, '127.0.0.1');
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/', $session['payment_url']);
        $attempt = $order->payments()->latest('id')->first();
        $values = ['vnp_TxnRef' => $attempt->provider_reference, 'vnp_TmnCode' => 'TEST', 'vnp_Amount' => '1',
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => 'TX123'];
        $sign = function (array $values) {
            ksort($values);

            return [...$values, 'vnp_SecureHash' => hash_hmac('sha512', http_build_query($values, '', '&', PHP_QUERY_RFC1738), 'secret')];
        };
        $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($sign($values)))->assertJsonPath('RspCode', '97');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $values['vnp_Amount'] = '22500000';
        $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($sign($values)))->assertJsonPath('RspCode', '00');
        $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($sign($values)))->assertJsonPath('RspCode', '00');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(2, $order->events()->count());
    }

    public function test_momo_session_and_verified_webhook(): void
    {
        config(['payments.momo.enabled' => true, 'payments.momo.partner_code' => 'PARTNER', 'payments.momo.access_key' => 'ACCESS',
            'payments.momo.secret_key' => 'SECRET', 'payments.momo.redirect_url' => 'https://example.test/return', 'payments.momo.ipn_url' => 'https://example.test/ipn']);
        Http::fake(['*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay'], 200)]);
        $order = $this->order('momo');
        $this->postJson('/api/orders/'.$order->id.'/payments')->assertOk()->assertJsonPath('data.payment_url', 'https://test-payment.momo.vn/pay');
        $reference = $order->payments()->latest('id')->value('provider_reference');
        $data = ['amount' => '225000', 'extraData' => '', 'message' => 'Success', 'orderId' => $reference, 'orderInfo' => 'Test', 'orderType' => 'momo_wallet',
            'partnerCode' => 'PARTNER', 'payType' => 'qr', 'requestId' => $reference, 'responseTime' => '123456789', 'resultCode' => 0, 'transId' => '987654321'];
        $raw = 'accessKey=ACCESS';
        foreach ($data as $key => $value) {
            $raw .= '&'.$key.'='.$value;
        }
        $this->postJson('/api/payments/momo/ipn', [...$data, 'signature' => 'bad'])->assertStatus(400);
        $this->postJson('/api/payments/momo/ipn', [...$data, 'signature' => hash_hmac('sha256', $raw, 'SECRET')])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_unconfigured_gateways_fail_closed_and_banners_require_admin(): void
    {
        $order = $this->order('momo');
        $this->postJson('/api/orders/'.$order->id.'/payments')->assertStatus(503);
        $this->postJson('/api/admin/banners', [])->assertForbidden();
        $this->getJson('/api/payment-methods')->assertOk()->assertJsonPath('data.0.available', true);
        $this->getJson('/api/banners')->assertOk();
        $this->postJson('/api/user/push-devices', ['token' => 'bad'])->assertUnprocessable();
        $this->postJson('/api/user/push-devices', ['token' => 'ExponentPushToken[test123]'])->assertOk();
    }

    public function test_momo_timeout_retains_attempt_reference_for_retries_and_eventual_callback(): void
    {
        config(['payments.momo.enabled' => true, 'payments.momo.partner_code' => 'PARTNER', 'payments.momo.access_key' => 'ACCESS',
            'payments.momo.secret_key' => 'SECRET', 'payments.momo.redirect_url' => 'https://example.test/return', 'payments.momo.ipn_url' => 'https://example.test/ipn']);
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            if ($attempts++ === 0) {
                throw new ConnectionException('timeout');
            }

            return Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/retry'], 200);
        });
        $order = $this->order('momo');
        $this->postJson('/api/orders/'.$order->id.'/payments')->assertStatus(503);
        $reference = $order->payments()->latest('id')->value('provider_reference');
        $this->assertNotNull($reference);
        $count = $order->payments()->count();
        $this->postJson('/api/orders/'.$order->id.'/payments')->assertOk();
        $this->assertSame($reference, $order->payments()->latest('id')->value('provider_reference'));
        $this->assertSame($count, $order->payments()->count());
    }
}
