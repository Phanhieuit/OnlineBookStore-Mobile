<?php

namespace App\Services;

use App\Models\Book;
use App\Models\InventoryTransaction;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function importStock(
        Book $book,
        int $quantity,
        ?float $unitCost = null,
        ?string $note = null,
        ?User $actor = null
    ): InventoryTransaction {
        if ($quantity <= 0) {
            throw new DomainException('Số lượng nhập kho phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($book, $quantity, $unitCost, $note, $actor) {
            $lockedBook = Book::where('id', $book->id)->lockForUpdate()->firstOrFail();

            $before = (int) $lockedBook->stock_quantity;
            $after = $before + $quantity;

            $lockedBook->stock_quantity = $after;
            if ($unitCost !== null && $unitCost >= 0) {
                $lockedBook->import_price = $unitCost;
            }
            if ($lockedBook->status === Book::STATUS_OUT_OF_STOCK && $after > 0) {
                $lockedBook->status = Book::STATUS_ACTIVE;
            }
            $lockedBook->save();

            return InventoryTransaction::create([
                'book_id' => $lockedBook->id,
                'user_id' => $actor?->id,
                'type' => InventoryTransaction::TYPE_IMPORT,
                'quantity_change' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'unit_cost' => $unitCost ?? $lockedBook->import_price,
                'note' => $note ?: 'Nhập thêm sách vào kho',
            ]);
        });
    }

    public function adjustStock(
        Book $book,
        int $newQuantity,
        ?string $note = null,
        ?User $actor = null
    ): InventoryTransaction {
        if ($newQuantity < 0) {
            throw new DomainException('Số lượng tồn kho không được phép nhỏ hơn 0.');
        }

        return DB::transaction(function () use ($book, $newQuantity, $note, $actor) {
            $lockedBook = Book::where('id', $book->id)->lockForUpdate()->firstOrFail();

            $before = (int) $lockedBook->stock_quantity;
            $delta = $newQuantity - $before;

            if ($delta === 0) {
                throw new DomainException('Số lượng tồn kho mới trùng với tồn kho hiện tại.');
            }

            $lockedBook->stock_quantity = $newQuantity;
            if ($newQuantity === 0 && $lockedBook->status === Book::STATUS_ACTIVE) {
                $lockedBook->status = Book::STATUS_OUT_OF_STOCK;
            } elseif ($newQuantity > 0 && $lockedBook->status === Book::STATUS_OUT_OF_STOCK) {
                $lockedBook->status = Book::STATUS_ACTIVE;
            }
            $lockedBook->save();

            return InventoryTransaction::create([
                'book_id' => $lockedBook->id,
                'user_id' => $actor?->id,
                'type' => InventoryTransaction::TYPE_ADJUSTMENT,
                'quantity_change' => $delta,
                'stock_before' => $before,
                'stock_after' => $newQuantity,
                'note' => $note ?: 'Điều chỉnh tồn kho kiểm kê',
            ]);
        });
    }
}
