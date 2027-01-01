<?php

namespace Tests;

use App\Models\ChucVu;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(string $email = 'admin-test@example.test'): TaiKhoan
    {
        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $admin = TaiKhoan::firstOrCreate(
            ['email' => $email],
            [
                'ho_ten' => 'Quản trị viên',
                'mat_khau' => 'Password123!',
                'chuc_vu_id' => $adminRole->id,
                'trang_thai' => true,
                'ngay_tao' => now(),
            ]
        );

        $this->actingAs($admin);

        return $admin;
    }
}
