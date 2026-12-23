<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Publisher;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}

    public function index(Request $request): View
    {
        $query = Book::with(['category', 'author', 'publisher']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($authorId = $request->input('author_id')) {
            $query->where('author_id', $authorId);
        }

        if ($publisherId = $request->input('publisher_id')) {
            $query->where('publisher_id', $publisherId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $books = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.books.index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
            'publishers' => Publisher::orderBy('name')->get(),
            'statusLabels' => Book::statusLabels(),
        ]);
    }

    public function create(): View
    {
        return view('admin.books.create', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
            'publishers' => Publisher::orderBy('name')->get(),
            'statusLabels' => Book::statusLabels(),
            'suggestedCode' => $this->generateNextCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBook($request);

        DB::transaction(function () use ($request, $validated) {
            $coverPath = null;
            if ($request->hasFile('cover_image')) {
                $coverPath = $this->imageUploadService->upload($request->file('cover_image'), 'books');
            }

            $stock = (int) $validated['stock_quantity'];
            $status = $validated['status'];
            if ($stock === 0 && $status === Book::STATUS_ACTIVE) {
                $status = Book::STATUS_OUT_OF_STOCK;
            }

            $book = Book::create([
                'code' => strtoupper(trim($validated['code'])),
                'title' => trim($validated['title']),
                'slug' => $this->makeUniqueSlug($validated['title']),
                'cover_image' => $coverPath,
                'category_id' => $validated['category_id'],
                'author_id' => $validated['author_id'],
                'publisher_id' => $validated['publisher_id'],
                'isbn' => $validated['isbn'] ? trim($validated['isbn']) : null,
                'import_price' => $validated['import_price'],
                'sale_price' => $validated['sale_price'],
                'stock_quantity' => $stock,
                'description' => $validated['description'] ?? null,
                'published_year' => $validated['published_year'] ?? null,
                'pages' => $validated['pages'] ?? null,
                'language' => $validated['language'] ?: 'Tiếng Việt',
                'status' => $status,
            ]);

            if ($stock > 0) {
                InventoryTransaction::create([
                    'book_id' => $book->id,
                    'user_id' => $request->user()?->id,
                    'type' => InventoryTransaction::TYPE_IMPORT,
                    'quantity_change' => $stock,
                    'stock_before' => 0,
                    'stock_after' => $stock,
                    'unit_cost' => $book->import_price,
                    'note' => 'Tồn kho ban đầu khi tạo mới sách',
                ]);
            }
        });

        return redirect()->route('admin.books.index')
            ->with('success', 'Thêm sách mới thành công!');
    }

    public function show(Book $book): View
    {
        $book->load([
            'category',
            'author',
            'publisher',
            'reviews.user',
            'inventoryTransactions' => fn ($q) => $q->with(['user', 'order'])->latest()->limit(15),
        ]);

        $totalSold = $book->orderDetails()
            ->whereHas('order', fn ($q) => $q->where('order_status', '!=', 'cancelled'))
            ->sum('quantity');

        $avgRating = $book->reviews()->where('is_visible', true)->avg('rating');

        return view('admin.books.show', compact('book', 'totalSold', 'avgRating'));
    }

    public function edit(Book $book): View
    {
        return view('admin.books.edit', [
            'book' => $book,
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
            'publishers' => Publisher::orderBy('name')->get(),
            'statusLabels' => Book::statusLabels(),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $this->validateBook($request, $book);

        DB::transaction(function () use ($request, $book, $validated) {
            $oldStock = (int) $book->stock_quantity;
            $newStock = (int) $validated['stock_quantity'];
            $coverPath = $book->cover_image;

            if ($request->hasFile('cover_image')) {
                $coverPath = $this->imageUploadService->upload($request->file('cover_image'), 'books', $book->cover_image);
            }

            $status = $validated['status'];
            if ($newStock === 0 && $status === Book::STATUS_ACTIVE) {
                $status = Book::STATUS_OUT_OF_STOCK;
            }

            $book->update([
                'code' => strtoupper(trim($validated['code'])),
                'title' => trim($validated['title']),
                'slug' => $book->title !== trim($validated['title'])
                    ? $this->makeUniqueSlug($validated['title'], $book->id)
                    : $book->slug,
                'cover_image' => $coverPath,
                'category_id' => $validated['category_id'],
                'author_id' => $validated['author_id'],
                'publisher_id' => $validated['publisher_id'],
                'isbn' => $validated['isbn'] ? trim($validated['isbn']) : null,
                'import_price' => $validated['import_price'],
                'sale_price' => $validated['sale_price'],
                'stock_quantity' => $newStock,
                'description' => $validated['description'] ?? null,
                'published_year' => $validated['published_year'] ?? null,
                'pages' => $validated['pages'] ?? null,
                'language' => $validated['language'] ?: 'Tiếng Việt',
                'status' => $status,
            ]);

            if ($newStock !== $oldStock) {
                InventoryTransaction::create([
                    'book_id' => $book->id,
                    'user_id' => $request->user()?->id,
                    'type' => InventoryTransaction::TYPE_ADJUSTMENT,
                    'quantity_change' => $newStock - $oldStock,
                    'stock_before' => $oldStock,
                    'stock_after' => $newStock,
                    'note' => 'Điều chỉnh tồn kho từ trang chỉnh sửa sách',
                ]);
            }
        });

        return redirect()->route('admin.books.index')
            ->with('success', 'Cập nhật thông tin sách thành công!');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->orderDetails()->exists()) {
            return back()->with('error', 'Không thể xóa sách này vì đã phát sinh trong đơn hàng. Bạn có thể chuyển sang trạng thái "Ngừng kinh doanh".');
        }

        if ($book->inventoryTransactions()->exists()) {
            $book->inventoryTransactions()->delete();
        }

        $this->imageUploadService->delete($book->cover_image);
        $book->delete();

        return redirect()->route('admin.books.index')
            ->with('success', 'Đã xóa sách khỏi hệ thống.');
    }

    private function validateBook(Request $request, ?Book $book = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('books', 'code')->ignore($book?->id)],
            'title' => ['required', 'string', 'max:255'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'category_id' => ['required', 'exists:categories,id'],
            'author_id' => ['required', 'exists:authors,id'],
            'publisher_id' => ['required', 'exists:publishers,id'],
            'isbn' => ['nullable', 'string', 'max:30', Rule::unique('books', 'isbn')->ignore($book?->id)],
            'import_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'published_year' => ['nullable', 'integer', 'min:1800', 'max:' . (date('Y') + 1)],
            'pages' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'language' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(array_keys(Book::statusLabels()))],
        ], [
            'code.unique' => 'Mã sách đã tồn tại trong hệ thống.',
            'isbn.unique' => 'Mã ISBN đã tồn tại trong hệ thống.',
            'cover_image.image' => 'File tải lên phải là hình ảnh hợp lệ.',
            'cover_image.mimes' => 'Ảnh bìa chỉ hỗ trợ định dạng JPG, JPEG, PNG hoặc WEBP.',
            'cover_image.max' => 'Dung lượng ảnh bìa không được vượt quá 2MB.',
            'stock_quantity.min' => 'Số lượng tồn kho không được nhỏ hơn 0.',
        ]);
    }

    private function generateNextCode(): string
    {
        $nextId = (Book::max('id') ?? 0) + 1;

        return 'BK' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function makeUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'book';
        $slug = $base;
        $counter = 1;

        while (Book::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
