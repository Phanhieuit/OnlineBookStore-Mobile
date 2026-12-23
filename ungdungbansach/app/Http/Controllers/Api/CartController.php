<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function show(Request $request)
    {
        $cart = Cart::with('details.book.category', 'details.book.author', 'details.book.publisher')->where('user_id', $request->user()->id)->first();

        return response()->json(['data' => $cart ? $cart->details->map(fn ($line) => [
            'book' => new BookResource($line->book), 'quantity' => (int) $line->quantity,
        ]) : []]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'items' => ['present', 'array', 'max:100'],
            'items.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
            $cart->details()->whereNotIn('book_id', array_column($data['items'], 'book_id'))->delete();
            foreach ($data['items'] as $item) {
                $cart->details()->updateOrCreate(['book_id' => $item['book_id']], ['quantity' => $item['quantity']]);
            }
        });

        return $this->show($request);
    }
}
