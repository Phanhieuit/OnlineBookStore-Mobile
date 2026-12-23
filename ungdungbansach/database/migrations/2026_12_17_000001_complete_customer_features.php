<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $phones = [];
        foreach (DB::table('users')->whereNotNull('phone')->get(['id', 'phone']) as $user) {
            $phone = Phone::normalize($user->phone);
            if ($phone && isset($phones[$phone])) {
                throw new RuntimeException('Duplicate phone numbers must be resolved before migration. User IDs: '.$phones[$phone].', '.$user->id);
            }
            if ($phone) {
                $phones[$phone] = $user->id;
            }
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_normalized', 25)->nullable()->unique();
            $table->boolean('order_notifications')->default(true);
            $table->boolean('promotion_notifications')->default(true);
        });
        foreach ($phones as $phone => $id) {
            DB::table('users')->where('id', $id)->update(['phone_normalized' => (string) $phone]);
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable();
            $table->string('request_hash', 64)->nullable();
            $table->string('shipping_carrier', 100)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->string('refund_status', 30)->nullable();
            $table->unique(['user_id', 'idempotency_key']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider_reference', 100)->nullable()->unique();
            $table->text('payment_url')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('title', 255);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('shop_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->default('ORDER');
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
        Schema::create('push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 255)->unique();
            $table->timestamps();
        });
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('status', 30)->default('requested');
            $table->string('reference', 150)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle', 500)->nullable();
            $table->string('badge', 50)->nullable();
            $table->string('image_path');
            $table->string('category_slug')->nullable();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['banners', 'refund_requests', 'push_devices', 'shop_notifications', 'order_events'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['provider_reference', 'payment_url', 'expires_at']));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'idempotency_key']);
            $table->dropColumn(['idempotency_key', 'request_hash', 'shipping_carrier', 'tracking_number', 'refund_status']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone_normalized']);
            $table->dropColumn(['phone_normalized', 'order_notifications', 'promotion_notifications']);
        });
    }
};
