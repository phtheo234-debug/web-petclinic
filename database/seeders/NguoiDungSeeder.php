<?php

namespace Database\Seeders;

use App\Models\NguoiDung;
use Illuminate\Database\Seeder;

class NguoiDungSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            ['username' => 'admin',         'ho_ten' => 'Quản Trị Viên',     'email' => 'petclinc29@gmail.com',      'phone' => '0961072317', 'vaitro' => 'QUAN_TRI',  'mat_khau' => 'Admin@26'],
            ['username' => 'bacsithao',     'ho_ten' => 'Tạ Phương Thảo',    'email' => 'phtheo234@gmail.com',       'phone' => '0900000002', 'vaitro' => 'BAC_SI',    'mat_khau' => 'Thao@26'],
            ['username' => 'nhanvientrang', 'ho_ten' => 'Bùi Thị Thu Trang', 'email' => 'tt297188@gmail.com',        'phone' => '0900000003', 'vaitro' => 'NHAN_VIEN', 'mat_khau' => 'Trang@26'],
            ['username' => 'bacsitinh',     'ho_ten' => 'Lâm Quang Tình',    'email' => '0961072317bg@gmail.com',    'phone' => '0900000004', 'vaitro' => 'BAC_SI',    'mat_khau' => 'Tinh2912@'],
            ['username' => 'bacsi01',       'ho_ten' => 'Trần Minh Khoa',    'email' => 'khoa@petclinic.vn',         'phone' => '0900000005', 'vaitro' => 'BAC_SI',    'mat_khau' => 'Bacsi@123'],
            ['username' => 'nhanvien01',    'ho_ten' => 'Lê Thu Hà',         'email' => 'ha@petclinic.vn',           'phone' => '0900000006', 'vaitro' => 'NHAN_VIEN', 'mat_khau' => 'Nhanvien@1'],
        ];

        foreach ($ds as $u) {
            NguoiDung::updateOrCreate(
                ['username' => $u['username']],
                $u + ['trangthai' => 'HOAT_DONG', 'phai_doimatkhau' => $u['username'] === 'nhanvien01']
            );
        }
    }
}