<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}

    public function index(Request $request): View
    {
        $query = Author::withCount('books');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('biography', 'like', "%{$search}%");
            });
        }

        $authors = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.authors.index', compact('authors'));
    }

    public function create(): View
    {
        return view('admin.authors.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'biography' => ['nullable', 'string', 'max:3000'],
        ], [
            'name.required' => 'Vui lòng nhập tên tác giả.',
            'avatar.image' => 'Ảnh đại diện không hợp lệ.',
            'avatar.mimes' => 'Ảnh đại diện chỉ hỗ trợ JPG, JPEG, PNG hoặc WEBP.',
            'avatar.max' => 'Dung lượng ảnh đại diện tối đa 2MB.',
        ]);

        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->imageUploadService->upload($request->file('avatar'), 'authors');
        }

        Author::create([
            'name' => trim($validated['name']),
            'slug' => $this->makeUniqueSlug($validated['name']),
            'avatar' => $avatarPath,
            'biography' => $validated['biography'] ?? null,
        ]);

        return redirect()->route('admin.authors.index')
            ->with('success', 'Thêm tác giả thành công!');
    }

    public function edit(Author $author): View
    {
        return view('admin.authors.edit', compact('author'));
    }

    public function update(Request $request, Author $author): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'biography' => ['nullable', 'string', 'max:3000'],
        ]);

        $avatarPath = $author->avatar;
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->imageUploadService->upload($request->file('avatar'), 'authors', $author->avatar);
        }

        $author->update([
            'name' => trim($validated['name']),
            'slug' => $this->makeUniqueSlug($validated['name'], $author->id),
            'avatar' => $avatarPath,
            'biography' => $validated['biography'] ?? null,
        ]);

        return redirect()->route('admin.authors.index')
            ->with('success', 'Cập nhật thông tin tác giả thành công!');
    }

    public function destroy(Author $author): RedirectResponse
    {
        $bookCount = $author->books()->count();
        if ($bookCount > 0) {
            return back()->with('error', "Không thể xóa tác giả \"{$author->name}\" vì đang có {$bookCount} đầu sách liên kết.");
        }

        $this->imageUploadService->delete($author->avatar);
        $author->delete();

        return redirect()->route('admin.authors.index')
            ->with('success', 'Đã xóa tác giả thành công.');
    }

    private function makeUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'author';
        $slug = $base;
        $counter = 1;

        while (Author::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
