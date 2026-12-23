<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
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

        $stockFilter = $request->input('stock_filter');
        if ($stockFilter === 'low') {
            $query->where('stock_quantity', '>', 0)
                ->where('stock_quantity', '<=', Book::LOW_STOCK_THRESHOLD);
        } elseif ($stockFilter === 'out') {
            $query->where('stock_quantity', 0);
        } elseif ($stockFilter === 'in_stock') {
            $query->where('stock_quantity', '>', Book::LOW_STOCK_THRESHOLD);
        }

        $books = $query->orderBy('stock_quantity')->orderBy('title')->paginate(12)->withQueryString();

        $summary = [
            'total_books' => Book::count(),
            'total_units' => (int) Book::sum('stock_quantity'),
            'low_stock_count' => Book::where('stock_quantity', '>', 0)->where('stock_quantity', '<=', Book::LOW_STOCK_THRESHOLD)->count(),
            'out_of_stock_count' => Book::where('stock_quantity', 0)->count(),
        ];

        $allBooks = Book::orderBy('title')->get(['id', 'code', 'title', 'stock_quantity', 'import_price']);

        return view('admin.inventory.index', compact('books', 'summary', 'allBooks', 'stockFilter'));
    }

    public function history(Request $request): View
    {
        $query = InventoryTransaction::with(['book', 'user', 'order']);

        if ($bookId = $request->input('book_id')) {
            $query->where('book_id', $bookId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('note', 'like', "%{$search}%")
                    ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $books = Book::orderBy('title')->get(['id', 'code', 'title']);
        $typeLabels = InventoryTransaction::typeLabels();

        return view('admin.inventory.history', compact('transactions', 'books', 'typeLabels'));
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'book_id.required' => 'Vui lòng chọn đầu sách cần nhập.',
            'quantity.min' => 'Số lượng nhập phải lớn hơn hoặc bằng 1.',
        ]);

        $book = Book::findOrFail($validated['book_id']);

        try {
            $this->inventoryService->importStock(
                $book,
                (int) $validated['quantity'],
                isset($validated['unit_cost']) && $validated['unit_cost'] !== '' ? (float) $validated['unit_cost'] : null,
                $validated['note'] ?? null,
                $request->user()
            );

            return back()->with('success', "Đã nhập thêm {$validated['quantity']} cuốn cho sách \"{$book->title}\".");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'new_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['required', 'string', 'max:500'],
        ], [
            'book_id.required' => 'Vui lòng chọn đầu sách cần điều chỉnh.',
            'new_quantity.min' => 'Tồn kho không được phép là số âm.',
            'note.required' => 'Vui lòng ghi rõ lý do điều chỉnh tồn kho.',
        ]);

        $book = Book::findOrFail($validated['book_id']);

        try {
            $this->inventoryService->adjustStock(
                $book,
                (int) $validated['new_quantity'],
                $validated['note'],
                $request->user()
            );

            return back()->with('success', "Đã điều chỉnh tồn kho sách \"{$book->title}\" thành {$validated['new_quantity']} cuốn.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
