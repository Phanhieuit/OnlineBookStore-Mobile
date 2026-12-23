<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 255)->index();
            $table->string('slug', 191)->unique();
            $table->string('cover_image', 255)->nullable();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('authors')->restrictOnDelete();
            $table->foreignId('publisher_id')->constrained('publishers')->restrictOnDelete();
            $table->string('isbn', 30)->nullable()->unique();
            $table->decimal('import_price', 12, 2)->default(0);
            $table->decimal('sale_price', 12, 2)->index();
            $table->unsignedInteger('stock_quantity')->default(0)->index();
            $table->longText('description')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->unsignedInteger('pages')->nullable();
            $table->string('language', 80)->default('Tiếng Việt');
            $table->enum('status', ['active', 'inactive', 'out_of_stock'])->default('active')->index();
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index(['author_id', 'status']);
            $table->index(['publisher_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
