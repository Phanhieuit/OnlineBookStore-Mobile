<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublisherController extends Controller
{
    public function index(Request $request): View
    {
        $query = Publisher::withCount('books');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $publishers = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.publishers.index', compact('publishers'));
    }

    public function create(): View
    {
        return view('admin.publishers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:publishers,name'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Vui lòng nhập tên nhà xuất bản.',
            'name.unique' => 'Nhà xuất bản này đã tồn tại.',
            'email.email' => 'Email liên hệ không hợp lệ.',
            'website.url' => 'Website phải đúng định dạng URL (VD: https://...).',
        ]);

        Publisher::create([
            'name' => trim($validated['name']),
            'slug' => $this->makeUniqueSlug($validated['name']),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'website' => $validated['website'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.publishers.index')
            ->with('success', 'Thêm nhà xuất bản thành công!');
    }

    public function edit(Publisher $publisher): View
    {
        return view('admin.publishers.edit', compact('publisher'));
    }

    public function update(Request $request, Publisher $publisher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('publishers', 'name')->ignore($publisher->id)],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $publisher->update([
            'name' => trim($validated['name']),
            'slug' => $this->makeUniqueSlug($validated['name'], $publisher->id),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'website' => $validated['website'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.publishers.index')
            ->with('success', 'Cập nhật nhà xuất bản thành công!');
    }

    public function destroy(Publisher $publisher): RedirectResponse
    {
        $bookCount = $publisher->books()->count();
        if ($bookCount > 0) {
            return back()->with('error', "Không thể xóa nhà xuất bản \"{$publisher->name}\" vì đang có {$bookCount} đầu sách liên kết.");
        }

        $publisher->delete();

        return redirect()->route('admin.publishers.index')
            ->with('success', 'Đã xóa nhà xuất bản thành công.');
    }

    private function makeUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'publisher';
        $slug = $base;
        $counter = 1;

        while (Publisher::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
