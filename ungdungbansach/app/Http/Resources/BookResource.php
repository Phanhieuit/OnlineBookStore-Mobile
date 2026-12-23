<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'slug' => $this->slug,
            'cover_url' => $this->cover_url,
            'isbn' => $this->isbn,
            'sale_price' => (float) $this->sale_price,
            'stock_quantity' => (int) $this->stock_quantity,
            'sold_count' => (int) ($this->sold_count ?? 0),
            'description' => $this->description,
            'published_year' => $this->published_year,
            'pages' => $this->pages,
            'language' => $this->language,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->name,
                'avatar_url' => $this->author->avatar_url,
                'biography' => $this->author->biography,
            ]),
            'publisher' => $this->whenLoaded('publisher', fn () => [
                'id' => $this->publisher->id,
                'name' => $this->publisher->name,
            ]),
            'average_rating' => $this->when(isset($this->visible_reviews_avg_rating), fn () => round((float) $this->visible_reviews_avg_rating, 1)),
            'reviews_count' => $this->whenCounted('visibleReviews'),
            'reviews' => ReviewResource::collection($this->whenLoaded('visibleReviews')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
