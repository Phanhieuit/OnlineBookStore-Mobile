<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::ADMIN,
                'display_name' => 'Quản trị viên (Admin)',
                'description' => 'Toàn quyền quản lý toàn bộ hệ thống OnlineBookStore.',
                'permissions' => ['*'],
            ],
            [
                'name' => Role::STAFF,
                'display_name' => 'Nhân viên (Staff)',
                'description' => 'Quản lý sách, danh mục, tác giả, NXB, khách hàng, đơn hàng, kho và đánh giá.',
                'permissions' => [
                    'dashboard',
                    'books',
                    'categories',
                    'authors',
                    'publishers',
                    'customers',
                    'orders',
                    'inventory',
                    'reviews',
                ],
            ],
            [
                'name' => Role::CUSTOMER,
                'display_name' => 'Khách hàng',
                'description' => 'Người mua sách trên ứng dụng di động React Native.',
                'permissions' => [],
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
