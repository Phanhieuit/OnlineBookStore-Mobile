<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'query' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'max:191'],
            'author_id' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'string', 'max:150'],
            'publisher_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'string', Rule::in([
                'latest', 'price_asc', 'price_desc', 'title_asc',
                'bestseller', 'popular', 'rating_desc',
            ])],
            'per_page' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Book::with(['category', 'author', 'publisher', 'visibleReviews.user'])
            ->withCount('visibleReviews')
            ->withAvg('visibleReviews', 'rating')
            ->withSum([
                'orderDetails as sold_count' => fn ($q) => $q->whereHas(
                    'order',
                    fn ($oq) => $oq->where('order_status', '!=', Order::STATUS_CANCELLED)
                ),
            ], 'quantity')
            ->where('status', '!=', Book::STATUS_INACTIVE);

        $search = trim((string) ($request->input('search') ?? $request->input('query') ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhereHas('author', fn ($a) => $a->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('publisher', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        } elseif (($categorySlug = $request->input('category')) && $categorySlug !== 'all') {
            $query->whereHas('category', fn ($c) => $c->where('slug', $categorySlug));
        }

        if ($authorId = $request->input('author_id')) {
            $query->where('author_id', $authorId);
        } elseif (($authorName = $request->input('author')) && $authorName !== 'all') {
            $query->whereHas('author', fn ($a) => $a->where('name', $authorName));
        }

        if ($publisherId = $request->input('publisher_id')) {
            $query->where('publisher_id', $publisherId);
        }

        if ($request->filled('min_price')) {
            $query->where('sale_price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('sale_price', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('min_rating') && (float) $request->input('min_rating') > 0) {
            $query->having('visible_reviews_avg_rating', '>=', (float) $request->input('min_rating'));
        }

        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('sale_price'),
            'price_desc' => $query->orderByDesc('sale_price'),
            'title_asc' => $query->orderBy('title'),
            'bestseller', 'popular' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            'rating_desc' => $query->orderByDesc('visible_reviews_avg_rating')->orderByDesc('visible_reviews_count'),
            default => $query->orderByDesc('id'),
        };

        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);

        return BookResource::collection($query->paginate($perPage));
    }

    public function show(int $id): BookResource
    {
        $book = Book::with([
            'category',
            'author',
            'publisher',
            'visibleReviews.user',
        ])
            ->withCount('visibleReviews')
            ->withAvg('visibleReviews', 'rating')
            ->withSum([
                'orderDetails as sold_count' => fn ($q) => $q->whereHas(
                    'order',
                    fn ($oq) => $oq->where('order_status', '!=', Order::STATUS_CANCELLED)
                ),
            ], 'quantity')
            ->where('status', '!=', Book::STATUS_INACTIVE)
            ->findOrFail($id);

        return new BookResource($book);
    }
}
