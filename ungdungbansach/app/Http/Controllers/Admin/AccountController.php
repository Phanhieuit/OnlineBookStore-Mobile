<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $adminRoleIds = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->pluck('id');

        $query = User::with('role')->whereIn('role_id', $adminRoleIds);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->input('role_id')) {
            $query->where('role_id', $roleId);
        }

        $accounts = $query->orderByDesc('id')->paginate(10)->withQueryString();
        $roles = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->get();

        return view('admin.accounts.index', compact('accounts', 'roles'));
    }

    public function create(): View
    {
        $roles = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->get();

        return view('admin.accounts.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        }
        $validRoleIds = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^0[0-9]{9}$/', Rule::unique('users', 'phone_normalized')],
            'role_id' => ['required', Rule::in($validRoleIds)],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('admin.accounts.index')
            ->with('success', 'Tạo tài khoản quản trị thành công!');
    }

    public function edit(User $account): View
    {
        abort_unless(in_array($account->role?->name, [Role::ADMIN, Role::STAFF], true), 404);
        $roles = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->get();

        return view('admin.accounts.edit', compact('account', 'roles'));
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        }
        abort_unless(in_array($account->role?->name, [Role::ADMIN, Role::STAFF], true), 404);
        $validRoleIds = Role::whereIn('name', [Role::ADMIN, Role::STAFF])->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($account->id)],
            'phone' => ['nullable', 'string', 'regex:/^0[0-9]{9}$/', Rule::unique('users', 'phone_normalized')->ignore($account->id)],
            'role_id' => ['required', Rule::in($validRoleIds)],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSelf = $account->id === $request->user()->id;
        $isActive = $isSelf ? true : $request->boolean('is_active');

        $data = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'role_id' => $isSelf ? $account->role_id : $validated['role_id'],
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $account->update($data);

        return redirect()->route('admin.accounts.index')
            ->with('success', 'Cập nhật tài khoản thành công!');
    }

    public function destroy(Request $request, User $account): RedirectResponse
    {
        abort_unless(in_array($account->role?->name, [Role::ADMIN, Role::STAFF], true), 404);

        if ($account->id === $request->user()->id) {
            return back()->with('error', 'Bạn không thể tự xóa tài khoản đang đăng nhập.');
        }

        $account->delete();

        return redirect()->route('admin.accounts.index')
            ->with('success', 'Đã xóa tài khoản quản trị.');
    }
}
