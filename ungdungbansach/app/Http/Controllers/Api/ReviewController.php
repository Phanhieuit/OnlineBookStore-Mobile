<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Book;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(Book $book)
    {
        abort_if($book->status === Book::STATUS_INACTIVE, 404);

        return ReviewResource::collection($book->reviews()->with('user')->where('is_visible', true)->latest()->paginate(20));
    }

    public function store(Request $request, Book $book)
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:2000']]);
        abort_if($book->status === Book::STATUS_INACTIVE, 404);

        return DB::transaction(function () use ($request, $book, $data) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $order = Order::where('user_id', $request->user()->id)->where('order_status', Order::STATUS_COMPLETED)
                ->whereHas('details', fn ($q) => $q->where('book_id', $book->id))->latest('ordered_at')->first();
            abort_unless($order, 403, 'Chỉ có thể đánh giá sách từ đơn đã hoàn thành.');
            $review = Review::where('user_id', $request->user()->id)->where('book_id', $book->id)->first();
            if ($review && ! $review->is_visible) {
                abort(403, 'Đánh giá đang được kiểm duyệt.');
            }
            $review = Review::updateOrCreate(['user_id' => $request->user()->id, 'book_id' => $book->id], [
                ...$data, 'order_id' => $order->id, 'is_visible' => true,
            ]);

            return new ReviewResource($review->load('user'));
        });
    }

    public function destroy(Request $request, Review $review)
    {
        abort_unless($review->user_id === $request->user()->id, 404);
        $review->delete();

        return response()->json(['message' => 'Đã xóa đánh giá.']);
    }
}
