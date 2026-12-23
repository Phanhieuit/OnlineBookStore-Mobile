<?php

namespace App\Jobs;

use App\Models\ShopNotification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SendOrderPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $notificationId) {}

    public function handle(): void
    {
        if (! config('services.expo.enabled')) {
            return;
        }
        $notification = ShopNotification::find($this->notificationId);
        $user = $notification ? User::find($notification->user_id) : null;
        if (! $notification || ! $user?->is_active || ! $user->order_notifications) {
            return;
        }
        $devices = DB::table('push_devices')->where('user_id', $notification->user_id)->get();
        foreach ($devices as $device) {
            $request = Http::timeout(10)->acceptJson();
            if ($token = config('services.expo.access_token')) {
                $request = $request->withToken($token);
            }
            $response = $request->post('https://exp.host/--/api/v2/push/send', [
                'to' => $device->token, 'title' => $notification->title, 'body' => $notification->message,
                'data' => ['orderId' => (string) $notification->order_id], 'sound' => 'default',
            ])->throw();
            if ($response->json('data.details.error') === 'DeviceNotRegistered') {
                DB::table('push_devices')->where('id', $device->id)->delete();
            }
        }
    }
}
