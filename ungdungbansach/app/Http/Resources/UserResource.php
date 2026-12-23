<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'role' => $this->role?->name,
            'is_active' => (bool) $this->is_active,
            'order_notifications' => (bool) $this->order_notifications,
            'promotion_notifications' => (bool) $this->promotion_notifications,
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(fn ($addr) => [
                'id' => $addr->id,
                'recipient_name' => $addr->recipient_name,
                'phone' => $addr->phone,
                'province' => $addr->province,
                'district' => $addr->district,
                'ward' => $addr->ward,
                'street_address' => $addr->street_address,
                'full_address' => $addr->full_address,
                'is_default' => (bool) $addr->is_default,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
