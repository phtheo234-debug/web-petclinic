<?php

namespace Database\Seeders;

use App\Models\KhoHang;
use Illuminate\Database\Seeder;

class KhoHangSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            ['VX-CHO5', 'Vắc xin 5 bệnh chó', 'VAC_XIN', 'mũi', 180000, 60],
            ['VX-CHO7', 'Vắc xin 7 bệnh chó', 'VAC_XIN', 'mũi', 200000, 60],
            ['VX-MEO4', 'Vắc xin 4 bệnh mèo', 'VAC_XIN', 'mũi', 250000, 40],
            ['VX-DAI1', 'Vắc xin dại (1 năm)', 'VAC_XIN', 'mũi', 80000, 80],
            ['VX-DAI3', 'Vắc xin dại (3 năm)', 'VAC_XIN', 'mũi', 120000, 40],
            ['TH-GIUN', 'Thuốc tẩy giun sán', 'THUOC', 'liều', 60000, 100],
            ['TH-AMOX', 'Amoxicillin 250mg', 'THUOC', 'viên', 3000, 300],
            ['TH-CEFA', 'Cefalexin 500mg', 'THUOC', 'viên', 4500, 250],
            ['TH-METR', 'Metronidazole 250mg', 'THUOC', 'viên', 2000, 300],
            ['TH-MELO', 'Meloxicam (giảm đau, kháng viêm)', 'THUOC', 'viên', 4000, 200],
            ['TH-RING', 'Dịch truyền Ringer lactat 500ml', 'THUOC', 'chai', 25000, 40],
            ['TA-MEO1', 'Hạt Me-O cho mèo 1kg', 'THUC_AN', 'túi', 85000, 40],
            ['TA-ZOI1', 'Hạt Zoi Cat cho mèo 1kg', 'THUC_AN', 'túi', 67000, 40],
            ['TA-CAT1', 'Hạt Catsrang cho mèo 1kg', 'THUC_AN', 'túi', 120000, 30],
            ['TA-PED1', 'Hạt Pedigree cho chó 1,5kg', 'THUC_AN', 'túi', 95000, 30],
            ['DD-VONG', 'Vòng chống liếm', 'DO_DUNG', 'cái', 45000, 30],
            ['DD-DAY', 'Dây dắt chó', 'DO_DUNG', 'cái', 60000, 30],
            ['DD-CAT', 'Cát vệ sinh mèo 10L', 'DO_DUNG', 'bao', 90000, 25],
            ['DD-BAT', 'Bát ăn inox', 'DO_DUNG', 'cái', 35000, 40],
        ];

        foreach ($ds as [$ma, $ten, $dm, $dv, $gia, $ton]) {
            KhoHang::updateOrCreate(['masanpham' => $ma], [
                'ten_sanpham' => $ten, 'danhmuc' => $dm,
                'donvitinh' => $dv, 'dongia' => $gia, 'soluongton' => $ton,
            ]);
        }

        $moc = ['dưới 3kg', '3–5kg', '5–7kg', '7–10kg', '10–15kg'];
        $goi = [
            'TAM'  => ['Tắm vệ sinh', [140000, 170000, 220000, 250000, 300000]],
            'CAO'  => ['Tắm + Cạo',   [220000, 250000, 300000, 350000, 400000]],
            'CAT'  => ['Tắm + Cắt',   [280000, 350000, 400000, 450000, 500000]],
        ];

        foreach ($goi as $ky => [$ten, $gia]) {
            foreach ($moc as $i => $m) {
                KhoHang::updateOrCreate(['masanpham' => 'SPA-' . $ky . ($i + 1)], [
                    'ten_sanpham' => "$ten ($m)", 'danhmuc' => 'DICH_VU_SPA',
                    'donvitinh' => 'lượt', 'dongia' => $gia[$i], 'soluongton' => 9999,
                ]);
            }
        }
    }
}
