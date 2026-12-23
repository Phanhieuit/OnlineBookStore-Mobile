<?php

namespace App\Services;

use App\Jobs\SendOrderPush;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\ShopNotification;
use App\Models\User;

class OrderActivityService
{
    public function record(Order $order, string $title, ?User $actor = null): void
    {
        OrderEvent::create(['order_id' => $order->id, 'status' => $order->order_status, 'title' => $title, 'actor_id' => $actor?->id]);
        if ($order->user?->order_notifications) {
            $notification = ShopNotification::create([
                'user_id' => $order->user_id, 'order_id' => $order->id, 'type' => 'ORDER',
                'title' => $title.' #'.$order->order_code, 'message' => 'Đơn hàng '.$order->order_code.': '.$title.'.',
            ]);
            if (config('services.expo.enabled')) {
                SendOrderPush::dispatch($notification->id)->afterCommit();
            }
        }
    }
}
