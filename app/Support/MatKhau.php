<?php

namespace App\Support;

use App\Models\NguoiDung;
use Illuminate\Support\Facades\Hash;

class MatKhau
{
    const REGEX = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{6,10}$/';

    public const THONG_BAO = 'Mật khẩu phải dài 6–10 ký tự, không có khoảng trắng, gồm chữ cái, chữ số và ký tự đặc biệt.';

    public static function dat(string $matKhau): bool
    {
        return preg_match(self::REGEX, $matKhau) === 1;
    }

    public static function trungTaiKhoanKhac(string $matKhau, ?int $boQuaId = null): bool
    {
        return NguoiDung::query()
            ->when($boQuaId, fn ($q) => $q->where('user_id', '!=', $boQuaId))
            ->get(['user_id', 'mat_khau'])
            ->contains(fn ($u) => Hash::check($matKhau, $u->mat_khau));
    }

    public static function sinhTam(): string
    {
        $nhom = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '@#$%&*!'];
        $tatCa = implode('', $nhom);

        do {
            $kyTu = [];
            foreach ($nhom as $n) {
                $kyTu[] = $n[random_int(0, strlen($n) - 1)];
            }
            while (count($kyTu) < 9) {
                $kyTu[] = $tatCa[random_int(0, strlen($tatCa) - 1)];
            }
            shuffle($kyTu);
            $mk = implode('', $kyTu);
        } while (self::trungTaiKhoanKhac($mk));

        return $mk;
    }
}
