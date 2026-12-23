<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = Review::with(['user', 'book']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($rating = $request->input('rating')) {
            $query->where('rating', (int) $rating);
        }

        if ($request->filled('is_visible')) {
            $query->where('is_visible', $request->boolean('is_visible'));
        }

        $reviews = $query->orderByDesc('id')->paginate(12)->withQueryString();

        $avgRating = round((float) Review::where('is_visible', true)->avg('rating'), 2);
        $totalReviews = Review::count();
        $hiddenReviews = Review::where('is_visible', false)->count();

        return view('admin.reviews.index', compact('reviews', 'avgRating', 'totalReviews', 'hiddenReviews'));
    }

    public function toggleVisibility(Review $review): RedirectResponse
    {
        $review->is_visible = ! $review->is_visible;
        $review->save();

        $action = $review->is_visible ? 'hiển thị lại' : 'ẩn';

        return back()->with('success', "Đã {$action} đánh giá #{$review->id}.");
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Đã xóa đánh giá thành công.');
    }
}
