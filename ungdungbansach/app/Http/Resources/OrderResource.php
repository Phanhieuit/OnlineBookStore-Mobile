<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'shipping_name' => $this->shipping_name,
            'shipping_phone' => $this->shipping_phone,
            'shipping_address' => $this->shipping_address,
            'subtotal' => (float) $this->subtotal,
            'shipping_fee' => (float) $this->shipping_fee,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_method_label' => $this->payment_method_label,
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status_label,
            'order_status' => $this->order_status,
            'order_status_label' => $this->status_label,
            'note' => $this->note,
            'cancel_reason' => $this->cancel_reason,
            'shipping_carrier' => $this->shipping_carrier,
            'tracking_number' => $this->tracking_number,
            'refund_status' => $this->refund_status,
            'timeline' => $this->events->map(fn ($event) => [
                'title' => $event->title, 'status' => $event->status, 'time' => $event->created_at->toIso8601String(), 'completed' => true,
            ]),
            'ordered_at' => $this->ordered_at?->toIso8601String(),
            'items' => OrderDetailResource::collection($this->whenLoaded('details')),
        ];
    }
}
