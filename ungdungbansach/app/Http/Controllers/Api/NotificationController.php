<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['data' => ShopNotification::where('user_id', $request->user()->id)->latest('id')->limit(200)->get()]);
    }

    public function read(Request $request, int $id)
    {
        $notification = ShopNotification::where('user_id', $request->user()->id)->findOrFail($id);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return response()->json(['data' => $notification]);
    }

    public function readAll(Request $request)
    {
        ShopNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'Đã đọc tất cả.']);
    }

    public function preferences(Request $request)
    {
        if ($request->isMethod('put')) {
            $data = $request->validate(['order_notifications' => ['sometimes', 'boolean'], 'promotion_notifications' => ['sometimes', 'boolean']]);
            $request->user()->forceFill($data)->save();
        }

        return response()->json(['data' => [
            'order_notifications' => (bool) $request->user()->order_notifications,
            'promotion_notifications' => (bool) $request->user()->promotion_notifications,
        ]]);
    }

    public function device(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255', 'regex:/^(ExponentPushToken|ExpoPushToken)\[[a-zA-Z0-9_-]+\]$/']]);
        if ($request->isMethod('delete')) {
            DB::table('push_devices')->where('user_id', $request->user()->id)->where('token', $data['token'])->delete();
        } else {
            DB::table('push_devices')->updateOrInsert(['token' => $data['token']], ['user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        return response()->json(['message' => 'Đã cập nhật thiết bị.']);
    }
}
