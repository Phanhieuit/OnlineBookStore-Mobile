<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Address;
use App\Models\User;
use App\Services\ImageUploadService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        $user = $request->user()->load(['role', 'addresses']);

        return new UserResource($user);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^0[0-9]{9}$/', Rule::unique('users', 'phone_normalized')->ignore($user->id)],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : $user->email,
            'phone' => $validated['phone'] ?? $user->phone,
        ]);

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'data' => new UserResource($user->load(['role', 'addresses'])),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:25'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street_address' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address = $user->addresses()->create([
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'province' => trim($validated['province']),
                'district' => trim($validated['district']),
                'ward' => trim($validated['ward']),
                'street_address' => trim($validated['street_address']),
                'is_default' => $isDefault,
            ]);

            return response()->json([
                'message' => 'Đã thêm địa chỉ giao hàng.',
                'data' => $address,
            ], 201);
        });
    }

    public function setDefaultAddress(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $address = Address::where('user_id', $user->id)->findOrFail($id);

            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);

            return response()->json([
                'message' => 'Đã cập nhật địa chỉ mặc định.',
                'data' => $address,
            ]);
        });
    }

    public function deleteAddress(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $address = Address::where('user_id', $user->id)->findOrFail($id);
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $user->addresses()->first()?->update(['is_default' => true]);
            }

            return response()->json([
                'message' => 'Đã xóa địa chỉ.',
            ]);
        });
    }

    public function updateAddress(Request $request, int $id): JsonResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:150'], 'phone' => ['required', 'string', 'max:25'],
            'province' => ['required', 'string', 'max:100'], 'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'], 'street_address' => ['required', 'string', 'max:255'],
        ]);
        $address->update($data);

        return response()->json(['data' => $address]);
    }

    public function avatar(Request $request, ImageUploadService $images): JsonResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $user = $request->user();
        $path = $images->upload($request->file('avatar'), 'avatars', $user->avatar);
        $user->update(['avatar' => $path]);

        return response()->json(['data' => new UserResource($user->load('role', 'addresses'))]);
    }
}
