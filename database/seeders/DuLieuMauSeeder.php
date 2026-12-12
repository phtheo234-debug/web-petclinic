<?php

namespace Database\Seeders;

use App\Models\ChuNuoi;
use App\Models\TaiKhoanKhach;
use App\Models\ThuCung;
use Illuminate\Database\Seeder;

class DuLieuMauSeeder extends Seeder
{
    public function run(): void
    {
        $chu = ChuNuoi::firstOrCreate(['phone' => '0901234567'], [
            'ho_ten' => 'Nguyễn Văn An',
            'diachi' => 'Cầu Diễn, Nam Từ Liêm, Hà Nội',
            'email' => 'an.nguyen@example.com',
        ]);

        TaiKhoanKhach::firstOrCreate(['owner_id' => $chu->owner_id], [
            'mat_khau' => 'Khach123',
            'email' => $chu->email,
            'phone' => $chu->phone,
            'trangthai' => 'HOAT_DONG',
            'email_xac_thuc_luc' => now(),
            'diem_tich_luy' => 0,
        ]);

        ThuCung::firstOrCreate(['mathucung' => 'TC0001'], [
            'owner_id' => $chu->owner_id, 'ten_thucung' => 'Milo', 'loai' => 'Chó',
            'giong' => 'Poodle', 'cannang' => 4.5, 'gioitinh' => 'Đực', 'ngaysinh' => '2024-03-12',
        ]);

        ThuCung::firstOrCreate(['mathucung' => 'TC0002'], [
            'owner_id' => $chu->owner_id, 'ten_thucung' => 'Mướp', 'loai' => 'Mèo',
            'giong' => 'Mèo ta', 'cannang' => 3.2, 'gioitinh' => 'Cái', 'ngaysinh' => '2025-01-20',
        ]);
    }
}
