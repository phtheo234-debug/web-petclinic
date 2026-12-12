<?php

namespace Database\Seeders;

use App\Models\DanhMucPhauThuat;
use Illuminate\Database\Seeder;

class PhauThuatSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            ['PT-CD05', 'Triệt sản chó đực 0–5kg', 650000],
            ['PT-CD10', 'Triệt sản chó đực 5–10kg', 1000000],
            ['PT-CD15', 'Triệt sản chó đực 10–15kg', 1500000],
            ['PT-CD20', 'Triệt sản chó đực 15–20kg', 2000000],
            ['PT-CD30', 'Triệt sản chó đực 20–30kg', 2500000],
            ['PT-CD31', 'Triệt sản chó đực trên 30kg', 3000000],
            ['PT-CC05', 'Triệt sản chó cái 0–5kg', 900000],
            ['PT-CC10', 'Triệt sản chó cái 5–10kg', 1200000],
            ['PT-CC15', 'Triệt sản chó cái 10–15kg', 1900000],
            ['PT-CC20', 'Triệt sản chó cái 15–20kg', 2500000],
            ['PT-CC30', 'Triệt sản chó cái 20–30kg', 3000000],
            ['PT-CC31', 'Triệt sản chó cái trên 30kg', 3500000],
            ['PT-MD', 'Triệt sản mèo đực', 500000],
            ['PT-MC', 'Triệt sản mèo cái', 600000],
            ['PT-OTT', 'Đặt ống thông tiểu chó', 600000],
        ];

        foreach ($ds as [$ma, $ten, $gia]) {
            DanhMucPhauThuat::updateOrCreate(['ma_phauthuat' => $ma], [
                'ten_phauthuat' => $ten, 'gia' => $gia, 'trangthai' => 'HOAT_DONG',
            ]);
        }
    }
}
