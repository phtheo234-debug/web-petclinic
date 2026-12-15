<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            NguoiDungSeeder::class,
            LongNuoiSeeder::class,
            KhoHangSeeder::class,
            PhauThuatSeeder::class,
            LoaiVacXinSeeder::class,
            ThongTinThuocSeeder::class,
            HanDungThucAnSeeder::class,
            DuLieuMauSeeder::class,
        ]);
    }
}
