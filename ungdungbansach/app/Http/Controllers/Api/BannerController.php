<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BannerController extends Controller
{
    public function index()
    {
        return response()->json(['data' => DB::table('banners')->where('is_active', true)->orderBy('sort_order')->get()->map(fn ($banner) => [
            'id' => $banner->id, 'title' => $banner->title, 'subtitle' => $banner->subtitle, 'badge' => $banner->badge,
            'image_url' => asset($banner->image_path), 'category_slug' => $banner->category_slug, 'book_id' => $banner->book_id,
        ])]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'subtitle' => ['nullable', 'string', 'max:500'],
            'badge' => ['nullable', 'string', 'max:50'], 'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'category_slug' => ['nullable', 'string', 'exists:categories,slug'], 'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'], 'is_active' => ['nullable', 'boolean']]);
        unset($data['image']);
        $data['image_path'] = 'storage/'.$request->file('image')->store('banners', 'public');
        $id = DB::table('banners')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function destroy(Request $request, int $id)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless(DB::table('banners')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]), 404);

        return response()->json(['message' => 'Đã ẩn banner.']);
    }

    public function update(Request $request, int $id)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless(DB::table('banners')->where('id', $id)->exists(), 404);
        $data = $request->validate(['title' => ['sometimes', 'required', 'string', 'max:255'], 'subtitle' => ['nullable', 'string', 'max:500'],
            'badge' => ['nullable', 'string', 'max:50'], 'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'], 'category_slug' => ['nullable', 'string', 'exists:categories,slug'],
            'book_id' => ['nullable', 'integer', 'exists:books,id']]);
        DB::table('banners')->where('id', $id)->update([...$data, 'updated_at' => now()]);

        return response()->json(['message' => 'Đã cập nhật banner.']);
    }
}
