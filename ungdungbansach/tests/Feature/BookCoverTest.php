<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookCoverTest extends TestCase
{
    public function test_catalog_books_have_bundled_covers_when_no_image_was_uploaded(): void
    {
        foreach (config('book_covers.catalog') as $code => $filename) {
            $book = new Book(['code' => $code]);

            $this->assertFileExists(public_path('images/book-covers/'.$filename));
            $this->assertSame(asset('images/book-covers/'.$filename), $book->cover_url);
        }
    }

    public function test_an_uploaded_cover_takes_precedence_over_the_catalog_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('books/custom.jpg', 'custom image');
        $book = new Book(['code' => 'BK0001', 'cover_image' => 'books/custom.jpg']);

        $this->assertSame(asset('storage/books/custom.jpg'), $book->cover_url);
    }

    public function test_a_missing_upload_uses_the_catalog_image_instead_of_a_broken_url(): void
    {
        Storage::fake('public');
        $book = new Book(['code' => 'BK0001', 'cover_image' => 'books/missing.jpg']);

        $this->assertSame(asset('images/book-covers/mat-biec.jpg'), $book->cover_url);
    }

    public function test_unknown_books_have_a_generic_book_image(): void
    {
        $book = new Book(['code' => 'CUSTOM-001']);
        $filename = config('book_covers.default');

        $this->assertFileExists(public_path('images/book-covers/'.$filename));
        $this->assertSame(asset('images/book-covers/'.$filename), $book->cover_url);
    }
}
