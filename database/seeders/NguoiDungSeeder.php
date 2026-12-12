<?php

namespace Database\Seeders;

use App\Models\NguoiDung;
use Illuminate\Database\Seeder;

class NguoiDungSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            ['username' => 'admin',      'ho_ten' => 'Quản Trị Viên',   'email' => 'admin@petclinic.vn', 'phone' => '0900000001', 'vaitro' => 'QUAN_TRI',  'mat_khau' => 'Admin@123'],
            ['username' => 'bacsi01',    'ho_ten' => 'Trần Minh Khoa',  'email' => 'khoa@petclinic.vn',  'phone' => '0900000002', 'vaitro' => 'BAC_SI',    'mat_khau' => 'Bacsi@123'],
            ['username' => 'nhanvien01', 'ho_ten' => 'Lê Thu Hà',       'email' => 'ha@petclinic.vn',    'phone' => '0900000003', 'vaitro' => 'NHAN_VIEN', 'mat_khau' => 'Nhanvien@1'],
        ];

        foreach ($ds as $u) {
            NguoiDung::updateOrCreate(
                ['username' => $u['username']],
                $u + ['trangthai' => 'HOAT_DONG', 'phai_doimatkhau' => true]
            );
        }
    }
}
