<?php

namespace Tests\Feature\Auth;

use App\Models\ChucVu;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_customer_and_authenticates(): void
    {
        $response = $this->post(route('register.store'), [
            'ho_ten' => 'Nguyen Van Test',
            'email' => 'customer@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('shop.products.index'));
        $this->assertDatabaseHas('tai_khoans', ['email' => 'customer@example.test']);
        $this->assertAuthenticated();
        $account = TaiKhoan::where('email', 'customer@example.test')->firstOrFail();
        $this->assertSame('Khách hàng', $account->chucVu->ten_chuc_vu);
    }


    public function test_customer_cannot_access_admin_routes(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        $account = TaiKhoan::create([
            'ho_ten' => 'Customer Test', 'email' => 'customer2@example.test',
            'mat_khau' => 'Password123!', 'chuc_vu_id' => $role->id,
            'trang_thai' => true, 'ngay_tao' => now(),
        ]);
        $this->actingAs($account)->get(route('admin.users.index'))->assertForbidden();
    }


    public function test_admin_can_access_admin_routes(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $account = TaiKhoan::create([
            'ho_ten' => 'Admin Test', 'email' => 'admin@example.test',
            'mat_khau' => 'Password123!', 'chuc_vu_id' => $role->id,
            'trang_thai' => true, 'ngay_tao' => now(),
        ]);
        $this->actingAs($account)->get(route('admin.users.index'))->assertOk();
    }

    public function test_login_page_renders_successfully(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_customer_can_login_with_valid_credentials_and_redirects_to_shop(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        $account = TaiKhoan::create([
            'ho_ten' => 'Customer Login',
            'email' => 'customer.login@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => '  CUSTOMER.LOGIN@example.test ',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('shop.products.index'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_admin_can_login_and_redirects_to_admin_dashboard(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $account = TaiKhoan::create([
            'ho_ten' => 'Admin Login',
            'email' => 'admin.login@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin.login@example.test',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        TaiKhoan::create([
            'ho_ten' => 'Customer Wrong Pass',
            'email' => 'wrongpass@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'wrongpass@example.test',
            'password' => 'WrongPassword!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_locked_account_cannot_login(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        TaiKhoan::create([
            'ho_ten' => 'Locked Customer',
            'email' => 'locked@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => false,
            'ngay_tao' => now(),
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'locked@example.test',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        $account = TaiKhoan::create([
            'ho_ten' => 'Logout User',
            'email' => 'logout@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $response = $this->actingAs($account)->post(route('logout'));

        $response->assertRedirect(route('shop.products.index'));
        $this->assertGuest();
    }
}
