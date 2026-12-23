<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::create([
            'role_id' => Role::where('name', Role::ADMIN)->value('id'),
            'name' => 'Test Admin',
            'email' => 'admin@test.vn',
            'password' => Hash::make('Admin@123456'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->staff = User::create([
            'role_id' => Role::where('name', Role::STAFF)->value('id'),
            'name' => 'Test Staff',
            'email' => 'staff@test.vn',
            'password' => Hash::make('Staff@123456'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->customer = User::create([
            'role_id' => Role::where('name', Role::CUSTOMER)->value('id'),
            'name' => 'Test Customer',
            'email' => 'customer@test.vn',
            'password' => Hash::make('Customer@123'),
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/books')->assertRedirect(route('admin.login'));
        $this->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->get('/admin/accounts')->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_login_to_admin_panel(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'customer@test.vn',
            'password' => 'Customer@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_login_access_dashboard_change_password_and_logout(): void
    {
        $this->post(route('admin.login.submit'), [
            'email' => 'admin@test.vn',
            'password' => 'Admin@123456',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Tổng quan kinh doanh');

        // Change password
        $this->put(route('admin.profile.password.update'), [
            'current_password' => 'Admin@123456',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(Hash::check('NewSecret123', $this->admin->fresh()->password));

        // Logout
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_staff_is_blocked_at_backend_from_admin_only_modules(): void
    {
        $this->actingAs($this->staff);

        // Allowed modules
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.books.index'))->assertOk();
        $this->get(route('admin.orders.index'))->assertOk();
        $this->get(route('admin.inventory.index'))->assertOk();

        // Restricted modules must return 403 at backend middleware
        $this->get(route('admin.accounts.index'))->assertForbidden();
        $this->get(route('admin.promotions.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_admin_can_access_all_protected_modules(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.accounts.index'))->assertOk();
        $this->get(route('admin.promotions.index'))->assertOk();
        $this->get(route('admin.reports.index'))->assertOk();
    }
}
