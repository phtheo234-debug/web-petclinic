<?php

namespace Database\Seeders;

use App\Models\LongNuoi;
use Illuminate\Database\Seeder;

class LongNuoiSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            ['L-T01', 'Lồng thường 01', 'THUONG', 1, 15, 'TAT_CA'],
            ['L-T02', 'Lồng thường 02', 'THUONG', 1, 15, 'TAT_CA'],
            ['L-T03', 'Lồng thường 03', 'THUONG', 1, 15, 'TAT_CA'],
            ['L-T04', 'Lồng thường 04', 'THUONG', 1, 15, 'MEO'],
            ['L-T05', 'Lồng lớn 05', 'THUONG', 1, 40, 'CHO'],
            ['L-I01', 'Lồng ICU 01', 'CAP_CUU_ICU', 1, 30, 'TAT_CA'],
            ['L-I02', 'Lồng ICU 02', 'CAP_CUU_ICU', 1, 30, 'TAT_CA'],
            ['L-C01', 'Lồng cách ly 01', 'CACH_LY', 1, 30, 'TAT_CA'],
            ['L-C02', 'Lồng cách ly 02', 'CACH_LY', 1, 30, 'TAT_CA'],
        ];

        foreach ($ds as [$ma, $ten, $loai, $sc, $tai, $ap]) {
            LongNuoi::updateOrCreate(['malong' => $ma], [
                'ten_long' => $ten, 'loailong' => $loai, 'succhua' => $sc,
                'soluonghientai' => 0, 'tai_trong_toi_da' => $tai,
                'loai_ap_dung' => $ap, 'trangthai' => 'CON_TRONG',
            ]);
        }
    }
}
