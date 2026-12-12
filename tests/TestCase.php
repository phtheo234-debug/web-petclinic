<?php

namespace Tests;

use App\Models\NguoiDung;
use App\Models\TaiKhoanKhach;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Chặn chạy test trên CSDL thật: chỉ cho phép CSDL có đuôi _test. */
    protected function setUpTraits()
    {
        $db = (string) config('database.connections.' . config('database.default') . '.database');
        if (!str_ends_with($db, '_test')) {
            throw new \RuntimeException("DUNG LAI: test dang tro vao CSDL '{$db}'. Chi duoc chay tren CSDL ket thuc bang _test.");
        }

        return parent::setUpTraits();
    }

    /** Đăng nhập nhân sự: gửi cả Bearer token (API) lẫn cookie petclinic_token (route web). */
    protected function dangNhapNhanSu(string $username): static
    {
        $u = NguoiDung::where('username', $username)->firstOrFail();
        $u->update(['phai_doimatkhau' => false]);
        $token = $u->createToken('test')->plainTextToken;

        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('Accept', 'application/json')
            ->withUnencryptedCookies(['petclinic_token' => $token]);
    }

    protected function dangNhapKhach(string $phone = '0901234567'): static
    {
        $a = TaiKhoanKhach::where('phone', $phone)->firstOrFail();
        $token = $a->createToken('khach', ['customer'])->plainTextToken;

        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer ' . $token)->withHeader('Accept', 'application/json');
    }
}