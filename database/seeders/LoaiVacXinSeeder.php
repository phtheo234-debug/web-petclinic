<?php

namespace Database\Seeders;

use App\Models\KhoHang;
use App\Models\LoaiVacXin;
use Illuminate\Database\Seeder;

class LoaiVacXinSeeder extends Seeder
{
    public function run(): void
    {
        $ds = [
            'Vắc xin 5 bệnh chó' => 'VX-CHO5',
            'Vắc xin 7 bệnh chó' => 'VX-CHO7',
            'Vắc xin 4 bệnh mèo' => 'VX-MEO4',
            'Vắc xin dại (1 năm)' => 'VX-DAI1',
            'Vắc xin dại (3 năm)' => 'VX-DAI3',
        ];

        foreach ($ds as $ten => $ma) {
            LoaiVacXin::updateOrCreate(['name' => $ten], [
                'is_active' => true,
                'inventory_item_id' => KhoHang::where('masanpham', $ma)->value('item_id'),
            ]);
        }
    }
}
