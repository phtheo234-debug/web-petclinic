<?php

namespace Database\Seeders;

use App\Models\KhoHang;
use Illuminate\Database\Seeder;

class HanDungThucAnSeeder extends Seeder
{
    public function run(): void
    {
        $han = [
            'Hạt Catsrang cho mèo 1kg' => 300,
            'Hạt Me-O cho mèo 1kg' => 240,
            'Hạt Pedigree cho chó 1,5kg' => 330,
            'Hạt Zoi Cat cho mèo 1kg' => 70,
        ];

        foreach ($han as $ten => $ngay) {
            KhoHang::where('ten_sanpham', $ten)->update([
                'ngay_san_xuat' => now()->subMonths(3)->startOfMonth()->toDateString(),
                'han_su_dung' => now()->addDays($ngay)->toDateString(),
            ]);
        }
    }
}