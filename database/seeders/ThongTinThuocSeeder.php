<?php

namespace Database\Seeders;

use App\Models\KhoHang;
use Illuminate\Database\Seeder;

class ThongTinThuocSeeder extends Seeder
{
    /** Dữ liệu mô tả chung để thử nghiệm; cần đối chiếu nhãn thuốc thực tế khi dùng thật. */
    public function run(): void
    {
        $lieu = 'Theo liều và số ngày do bác sĩ thú y chỉ định.';
        $ds = [
            'Amoxicillin 250mg' => ['Viên nén', 'Kháng sinh nhóm penicillin, dùng trong nhiễm khuẩn đường hô hấp, tiêu hóa, da.', 'Cho uống sau ăn. ' . $lieu, 21],
            'Cefalexin 500mg' => ['Viên nang', 'Kháng sinh nhóm cephalosporin, dùng trong nhiễm khuẩn da và đường tiết niệu.', 'Cho uống đủ liệu trình. ' . $lieu, 21],
            'Metronidazole 250mg' => ['Viên nén', 'Điều trị tiêu chảy do vi khuẩn kỵ khí và ký sinh trùng đơn bào.', 'Cho uống cùng bữa ăn. ' . $lieu, 21],
            'Meloxicam (giảm đau, kháng viêm)' => ['Viên nén', 'Giảm đau, kháng viêm, hạ sốt.', 'Cho uống cùng bữa ăn, không tự ý dùng kéo dài. ' . $lieu, 21],
            'Thuốc tẩy giun sán' => ['Viên nén', 'Tẩy giun tròn, giun móc và sán dây.', 'Cho uống theo liều tính trên cân nặng, lặp lại theo lịch bác sĩ.', 24],
            'Dịch truyền Ringer lactat 500ml' => ['Dung dịch truyền', 'Bù nước và điện giải.', 'Truyền tĩnh mạch do bác sĩ hoặc kỹ thuật viên thực hiện, tốc độ theo chỉ định.', 24],
            'Vắc xin 5 bệnh chó' => ['Thuốc tiêm', 'Phòng 5 bệnh truyền nhiễm thường gặp ở chó.', 'Tiêm theo phác đồ của bác sĩ, nhắc lại theo lịch hẹn.', 12],
            'Vắc xin 7 bệnh chó' => ['Thuốc tiêm', 'Phòng 7 bệnh truyền nhiễm thường gặp ở chó.', 'Tiêm theo phác đồ của bác sĩ, nhắc lại theo lịch hẹn.', 12],
            'Vắc xin 4 bệnh mèo' => ['Thuốc tiêm', 'Phòng 4 bệnh truyền nhiễm thường gặp ở mèo.', 'Tiêm theo phác đồ của bác sĩ, nhắc lại theo lịch hẹn.', 12],
            'Vắc xin dại (1 năm)' => ['Thuốc tiêm', 'Phòng bệnh dại, thời gian bảo hộ khoảng 1 năm.', 'Tiêm một liều, nhắc lại theo lịch hẹn.', 12],
            'Vắc xin dại (3 năm)' => ['Thuốc tiêm', 'Phòng bệnh dại, thời gian bảo hộ khoảng 3 năm.', 'Tiêm một liều, nhắc lại theo lịch hẹn.', 12],
        ];

        foreach ($ds as $ten => [$dang, $congDung, $cachDung, $thang]) {
            KhoHang::where('ten_sanpham', $ten)->update([
                'dang_thuoc' => $dang,
                'ngay_san_xuat' => now()->subMonths(3)->startOfMonth()->toDateString(),
                'han_su_dung' => now()->addMonths($thang)->startOfMonth()->toDateString(),
                'cong_dung' => $congDung,
                'cach_dung' => $cachDung,
            ]);
        }
    }
}