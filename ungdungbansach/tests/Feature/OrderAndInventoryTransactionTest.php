<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndInventoryTransactionTest extends TestCase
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

    public function test_order_status_transitions_deduct_stock_only_once_and_complete_payment(): void
    {
        $customerRoleId = Role::where('name', Role::CUSTOMER)->value('id');
        $customer = User::where('role_id', $customerRoleId)->firstOrFail();
        $book = Book::where('stock_quantity', '>=', 20)->firstOrFail();
        $initialStock = $book->stock_quantity;

        $order = Order::create([
            'order_code' => 'ORD-TEST-0001',
            'user_id' => $customer->id,
            'shipping_name' => $customer->name,
            'shipping_phone' => '0909123456',
            'shipping_address' => 'TP.HCM',
            'subtotal' => (float) $book->sale_price * 3,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => (float) $book->sale_price * 3,
            'payment_method' => Order::METHOD_COD,
            'payment_status' => Order::PAYMENT_UNPAID,
            'order_status' => Order::STATUS_PENDING,
            'stock_deducted' => false,
            'ordered_at' => now(),
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'book_title' => $book->title,
            'quantity' => 3,
            'unit_price' => $book->sale_price,
            'line_total' => (float) $book->sale_price * 3,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Order::METHOD_COD,
            'amount' => $order->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);

        // 1. pending -> confirmed (deducts 3 once)
        $this->patch(route('admin.orders.update-status', $order), [
            'order_status' => Order::STATUS_CONFIRMED,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($initialStock - 3, $book->fresh()->stock_quantity);
        $this->assertTrue($order->fresh()->stock_deducted);

        // 2. confirmed -> processing (MUST NOT deduct again)
        $this->patch(route('admin.orders.update-status', $order), [
            'order_status' => Order::STATUS_PROCESSING,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame($initialStock - 3, $book->fresh()->stock_quantity);

        // 3. processing -> shipping (MUST NOT deduct again)
        $this->patch(route('admin.orders.update-status', $order), [
            'order_status' => Order::STATUS_SHIPPING,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame($initialStock - 3, $book->fresh()->stock_quantity);

        // 4. shipping -> completed (MUST NOT deduct again, COD auto marked paid)
        $this->patch(route('admin.orders.update-status', $order), [
            'order_status' => Order::STATUS_COMPLETED,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($initialStock - 3, $book->fresh()->stock_quantity);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);

        // Exactly ONE export inventory transaction for this order
        $exportCount = InventoryTransaction::where('order_id', $order->id)
            ->where('type', InventoryTransaction::TYPE_EXPORT)
            ->count();
        $this->assertSame(1, $exportCount);

        // Invoice page works
        $this->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('ORD-TEST-0001');
    }

    public function test_cancelling_confirmed_order_restores_stock_once(): void
    {
        $customerRoleId = Role::where('name', Role::CUSTOMER)->value('id');
        $customer = User::where('role_id', $customerRoleId)->firstOrFail();
        $book = Book::where('stock_quantity', '>=', 15)->firstOrFail();
        $initialStock = $book->stock_quantity;

        $order = Order::create([
            'order_code' => 'ORD-TEST-0002',
            'user_id' => $customer->id,
            'shipping_name' => $customer->name,
            'shipping_phone' => '0909123456',
            'shipping_address' => 'Hà Nội',
            'subtotal' => (float) $book->sale_price * 4,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => (float) $book->sale_price * 4,
            'payment_method' => Order::METHOD_MOMO,
            'payment_status' => Order::PAYMENT_PAID,
            'order_status' => Order::STATUS_PENDING,
            'stock_deducted' => false,
            'ordered_at' => now(),
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'book_title' => $book->title,
            'quantity' => 4,
            'unit_price' => $book->sale_price,
            'line_total' => (float) $book->sale_price * 4,
        ]);

        // Confirm first -> stock deducted
        $this->patch(route('admin.orders.update-status', $order), [
            'order_status' => Order::STATUS_CONFIRMED,
        ])->assertRedirect();
        $this->assertSame($initialStock - 4, $book->fresh()->stock_quantity);

        // Cancellation restores stock and requests a refund; money is not assumed returned.
        $this->post(route('admin.orders.cancel', $order), [
            'cancel_reason' => 'Khách yêu cầu hủy',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($initialStock, $book->fresh()->stock_quantity);
        $this->assertFalse($order->fresh()->stock_deducted);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame('requested', $order->fresh()->refund_status);
        $this->patch(route('admin.orders.update-payment-status', $order), [
            'payment_status' => Order::PAYMENT_REFUNDED, 'reference' => 'BANK-REFUND-TEST',
        ])->assertSessionHas('success');
        $this->assertSame(Order::PAYMENT_REFUNDED, $order->fresh()->payment_status);
    }

    public function test_inventory_import_and_adjust_prevent_negative_stock(): void
    {
        $outBook = Book::where('stock_quantity', 0)->firstOrFail();

        // Import 15 units -> auto active
        $this->post(route('admin.inventory.import'), [
            'book_id' => $outBook->id,
            'quantity' => 15,
            'unit_cost' => 100000,
            'note' => 'Nhập bổ sung',
        ])->assertRedirect()->assertSessionHas('success');

        $outBook->refresh();
        $this->assertSame(15, $outBook->stock_quantity);
        $this->assertSame(Book::STATUS_ACTIVE, $outBook->status);

        // Reject negative adjustment
        $this->post(route('admin.inventory.adjust'), [
            'book_id' => $outBook->id,
            'new_quantity' => -5,
            'note' => 'Thử âm kho',
        ])->assertSessionHasErrors('new_quantity');
        $this->assertSame(15, $outBook->fresh()->stock_quantity);

        // Valid adjustment to 12
        $this->post(route('admin.inventory.adjust'), [
            'book_id' => $outBook->id,
            'new_quantity' => 12,
            'note' => 'Kiểm kê thiếu 3 cuốn',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(12, $outBook->fresh()->stock_quantity);
    }
}
