<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        return BookResource::collection(Book::with('category', 'author', 'publisher')->whereHas('favorites', fn ($q) => $q->where('user_id', $request->user()->id))->where('status', '!=', 'inactive')->get());
    }

    public function store(Request $request, Book $book)
    {
        abort_if($book->status === Book::STATUS_INACTIVE, 404);
        Favorite::firstOrCreate(['user_id' => $request->user()->id, 'book_id' => $book->id]);

        return response()->json(['message' => 'Đã lưu sách yêu thích.']);
    }

    public function destroy(Request $request, Book $book)
    {
        Favorite::where('user_id', $request->user()->id)->where('book_id', $book->id)->delete();

        return response()->json(['message' => 'Đã bỏ yêu thích.']);
    }
}
