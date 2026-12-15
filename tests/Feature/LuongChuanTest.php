<?php

namespace Tests\Feature;

use App\Models\DanhMucPhauThuat;
use App\Models\HangDoiKham;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Models\LoaiVacXin;
use App\Models\LongNuoi;
use App\Models\PhieuKham;
use App\Models\TaiKhoanKhach;
use App\Models\ThuCung;
use App\Models\YeuCauLuuTru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LuongChuanTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function hangDoi(string $ma): ?array
    {
        $ds = $this->getJson('/medical/queue')->assertOk()->json('data');

        return collect($ds)->first(fn ($h) => ($h['pet']['mathucung'] ?? null) === $ma);
    }

    /** Đăng ký khám, đóng phí khám trước rồi vào hàng đợi (luồng mới). */
    private function vaoHangDoi(array $pet): ?array
    {
        $this->assertNull($this->hangDoi($pet['mathucung']));
        $this->postJson('/payment/prepay', ['pet_id' => $pet['pet_id'], 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertCreated();
        $q = HangDoiKham::where('pet_id', $pet['pet_id'])->firstOrFail();
        $this->postJson('/medical/queue/' . $q->queue_id . '/enter')->assertOk();

        return $this->hangDoi($pet['mathucung']);
    }

    private function kho(string $ten): KhoHang
    {
        return KhoHang::where('ten_sanpham', $ten)->firstOrFail();
    }

    private function diemKhach(): int
    {
        return (int) TaiKhoanKhach::where('phone', '0901234567')->value('diem_tich_luy');
    }

    /** Luồng 1: khách đặt lịch, thu phí khám trước, khám ngoại trú có thuốc và tiêm, thu riêng, tích điểm. */
    public function test_luong_1_dat_lich_kham_ngoai_tru_tich_diem(): void
    {
        $milo = ThuCung::where('mathucung', 'TC0001')->firstOrFail();
        $ngay = now()->addDays(3)->toDateString();

        // TC 1.1 - 1.4: khách đăng nhập, đặt lịch, chặn trùng, khung giờ giảm chỗ
        $token = $this->postJson('/api/v1/public/customer/login', ['dinh_danh' => '0901234567', 'mat_khau' => 'Khach123'])
            ->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $token);

        $dat = ['pet_id' => $milo->pet_id, 'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => $ngay, 'ca_hen' => 'SANG', 'gio_bat_dau' => '08:00'];
        $this->postJson('/api/v1/customer/bookings', $dat)->assertCreated();
        $this->postJson('/api/v1/customer/bookings', $dat)->assertStatus(422);

        $slot = collect($this->getJson('/api/v1/public/bookings/slots?ngay_hen=' . $ngay)->json('data.SANG'))->firstWhere('gio', '08:00');
        $this->assertSame(2, $slot['con_lai']);

        // TC 1.5 - 1.6: lịch đặt trước chưa hiện trong hàng đợi; đến ngày hẹn thì hiện, có nhãn lịch hẹn
        $this->dangNhapNhanSu('nhanvien01');
        $this->assertNull($this->hangDoi('TC0001'));
        LichHenKhach::query()->update(['ngay_hen' => today()]);
        $this->assertNull($this->hangDoi('TC0001')); // chưa đóng phí khám trước nên bác sĩ chưa thấy

        // TC 1.7: thu phí khám trước = 50.000đ
        $r = $this->postJson('/payment/prepay', ['pet_id' => $milo->pet_id, 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertCreated();
        $this->assertSame(50000, (int) $r->json('invoice.tongtien'));
        $this->assertMatchesRegularExpression('/^HD\d{5}$/', $r->json('invoice.mahoadon'));
        $qid = HangDoiKham::where('pet_id', $milo->pet_id)->value('queue_id');
        $this->postJson("/medical/queue/{$qid}/enter")->assertOk();
        $h = $this->hangDoi('TC0001');
        $this->assertNotNull($h);
        $this->assertTrue($h['co_lich_hen']);
        $this->assertTrue($h['da_thu_phi']);

        // TC 1.8 - 1.9: bác sĩ khám, kê Amoxicillin x10 và tiêm vắc-xin dại
        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/medical/queue/' . $h['queue_id'] . '/start')->assertOk();

        $amox = $this->kho('Amoxicillin 250mg');
        $dai = $this->kho('Vắc xin dại (1 năm)');
        $lv = LoaiVacXin::where('name', 'Vắc xin dại (1 năm)')->firstOrFail();

        $this->postJson('/api/v1/medical/records', [
            'pet_id' => $milo->pet_id, 'cannangkhi_kham' => 4.6, 'chandoan' => 'Khám tổng quát', 'huong_xuly' => 'OUTPATIENT',
            'items' => [['item_id' => $amox->item_id, 'soluong' => 10], ['item_id' => $dai->item_id, 'soluong' => 1]],
            'vaccination' => ['vaccination_type_id' => $lv->vaccination_type_id, 'next_due_date' => now()->addYear()->toDateString()],
        ])->assertCreated();

        $this->assertSame(290, $amox->fresh()->soluongton);
        $this->assertSame(79, $dai->fresh()->soluongton);
        $this->assertEquals('4.60', ThuCung::find($milo->pet_id)->cannang);
        $this->assertNull($this->hangDoi('TC0001'));

        $lich = $this->getJson('/api/v1/vaccinations/schedule')->assertOk()->json('data.0');
        $this->assertSame('CON_HAN', $lich['phan_loai']);

        // TC 1.10 - 1.11: bảng kê không còn phí khám (đã thu trước); tổng 30.000 + 80.000 = 110.000
        $this->dangNhapNhanSu('nhanvien01');
        $p = $this->getJson('/payment/pets/' . $milo->pet_id . '/preview')->assertOk();
        $this->assertSame(110000, (int) $p->json('tong'));
        $this->assertSame(0, collect($p->json('dong'))->where('loai', 'PHI_KHAM')->count());

        $record = PhieuKham::where('pet_id', $milo->pet_id)->firstOrFail();
        $r2 = $this->postJson('/payment/visits/checkout', ['record_id' => $record->record_id, 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertCreated();
        $this->assertSame(110000, (int) $r2->json('invoice.tongtien'));

        // TC 1.12: điểm +5 và +11 = 16; lịch hẹn hoàn thành
        $this->assertSame(0, $this->diemKhach()); // đã bỏ tích điểm
        $this->assertSame('DA_HOAN_THANH', LichHenKhach::firstOrFail()->trang_thai);
    }

    /** Luồng 2: nội trú, xếp lồng, Spa, thanh toán và xuất viện. */
    public function test_luong_2_noi_tru_spa_xuat_vien(): void
    {
        $muop = ThuCung::where('mathucung', 'TC0002')->firstOrFail();

        // TC 2.1 - 2.2
        $this->dangNhapNhanSu('nhanvien01');
        $this->postJson('/medical/queue', ['pet_id' => $muop->pet_id, 'ghi_chu' => 'Bỏ ăn 2 ngày'])->assertCreated();
        $h = $this->hangDoi('TC0002');
        $this->assertNotNull($h);
        $this->assertNotEmpty($h['ghi_chu']);

        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/medical/queue/' . $h['queue_id'] . '/start')->assertOk();
        $ringer = $this->kho('Dịch truyền Ringer lactat 500ml');
        $this->postJson('/api/v1/medical/records', [
            'pet_id' => $muop->pet_id, 'cannangkhi_kham' => 3.2, 'chandoan' => 'Viêm dạ dày', 'huong_xuly' => 'INPATIENT',
            'items' => [['item_id' => $ringer->item_id, 'soluong' => 2]],
        ])->assertCreated();

        // TC 2.3 - 2.4: yêu cầu lồng THUONG, xếp lồng theo gợi ý
        $this->dangNhapNhanSu('nhanvien01');
        $yc = $this->getJson('/api/v1/boarding/requests')->assertOk()->json('data.0');
        $this->assertSame('THUONG', $yc['loai_long_yeu_cau']);
        $this->assertNotNull($yc['goi_y']);
        $cageId = $yc['goi_y']['cage_id'];

        $this->postJson('/api/v1/boarding/requests/' . $yc['request_id'] . '/confirm', ['cage_id' => $cageId])->assertOk();
        $this->assertSame('NOI_TRU', $muop->fresh()->trangthai);
        $this->assertSame('DA_CO_THU', LongNuoi::find($cageId)->trangthai);

        // TC 2.5: ghi nhận Spa 170.000đ
        $spa = $this->kho('Tắm vệ sinh (3–5kg)');
        $this->postJson('/api/v1/spa/usages', ['pet_id' => $muop->pet_id, 'item_id' => $spa->item_id, 'soluong' => 1])->assertCreated();

        // TC 2.6: phí khám 50.000 + thuốc 50.000 + lưu trú 1 ngày 50.000 + Spa 170.000 = 320.000
        $p = $this->getJson('/payment/pets/' . $muop->pet_id . '/preview')->assertOk();
        $this->assertSame(320000, (int) $p->json('tong'));

        // TC 2.7: thêm Me-O 85.000 => 405.000, xuất viện, trả lồng, trừ kho
        $meo = $this->kho('Hạt Me-O cho mèo 1kg');
        $r = $this->postJson('/api/v1/payment/checkout', [
            'pet_id' => $muop->pet_id, 'phuongthucthanhtoan' => 'TIEN_MAT',
            'items' => [['item_id' => $meo->item_id, 'soluong' => 1]],
        ])->assertCreated();

        $this->assertSame(405000, (int) $r->json('invoice.tongtien'));
        $this->assertSame('DA_XUAT_VIEN', $muop->fresh()->trangthai);
        $this->assertNull($muop->fresh()->cage_id);
        $this->assertSame('CON_TRONG', LongNuoi::find($cageId)->trangthai);
        $this->assertSame(39, $meo->fresh()->soluongton);

        // TC 2.8: +40 điểm
        $this->assertSame(0, $this->diemKhach()); // đã bỏ tích điểm

        // Thanh toán lần hai không còn gì để thu
        $this->postJson('/api/v1/payment/checkout', ['pet_id' => $muop->pet_id, 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertStatus(422);
    }

    /** Luồng 3: phẫu thuật vào lồng ICU và chuyển viện. */
    public function test_luong_3_phau_thuat_va_chuyen_vien(): void
    {
        // TC 3.1: tiếp nhận chủ nuôi mới và thú Lu, vào hàng đợi
        $this->dangNhapNhanSu('nhanvien01');
        $lu = $this->postJson('/api/v1/pets', [
            'owner' => ['ho_ten' => 'Trần Thị Bình', 'phone' => '0912345678'],
            'ten_thucung' => 'Lu', 'loai' => 'Chó', 'gioitinh' => 'Đực', 'cannang' => 8.2, 'kham_benh' => true,
        ])->assertCreated()->json('pet');
        $this->assertMatchesRegularExpression('/^TC\d{4}$/', $lu['mathucung']);
        $h = $this->vaoHangDoi($lu);
        $this->assertNotNull($h);

        // TC 3.2: bác sĩ chỉ định triệt sản chó đực 5-10kg => yêu cầu lồng ICU
        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/medical/queue/' . $h['queue_id'] . '/start')->assertOk();
        $pt = DanhMucPhauThuat::where('ma_phauthuat', 'PT-CD10')->firstOrFail();
        $this->postJson('/api/v1/medical/records', [
            'pet_id' => $lu['pet_id'], 'cannangkhi_kham' => 8.2, 'chandoan' => 'Triệt sản', 'huong_xuly' => 'SURGERY', 'surgery_id' => $pt->surgery_id,
        ])->assertCreated();
        $this->assertSame('CAP_CUU_ICU', YeuCauLuuTru::where('pet_id', $lu['pet_id'])->value('loai_long_yeu_cau'));

        // TC 3.3 - 3.4: chỉ lồng ICU hợp lệ; thanh toán 50.000 + 1.000.000 + 50.000
        $this->dangNhapNhanSu('nhanvien01');
        $yc = $this->getJson('/api/v1/boarding/requests')->assertOk()->json('data.0');
        $this->assertNotEmpty($yc['long_hop_le']);
        foreach ($yc['long_hop_le'] as $c) {
            $this->assertSame('CAP_CUU_ICU', $c['loailong']);
        }
        $this->postJson('/api/v1/boarding/requests/' . $yc['request_id'] . '/confirm', ['cage_id' => $yc['goi_y']['cage_id']])->assertOk();

        $r = $this->postJson('/api/v1/payment/checkout', ['pet_id' => $lu['pet_id'], 'phuongthucthanhtoan' => 'CHUYEN_KHOAN'])->assertCreated();
        $this->assertSame(1050000, (int) $r->json('invoice.tongtien')); // 50.000đ phí khám đã thu trước

        // TC 3.5 - 3.7: chuyển viện, không kê thuốc, không thu viện phí
        $bi = $this->postJson('/api/v1/pets', [
            'owner' => ['ho_ten' => 'Trần Thị Bình', 'phone' => '0912345678'],
            'ten_thucung' => 'Bi', 'loai' => 'Mèo', 'cannang' => 3, 'kham_benh' => true,
        ])->assertCreated()->json('pet');

        $hb = $this->vaoHangDoi($bi);
        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/medical/queue/' . $hb['queue_id'] . '/start')->assertOk();

        $amox = $this->kho('Amoxicillin 250mg');
        $this->postJson('/api/v1/medical/records', [
            'pet_id' => $bi['pet_id'], 'cannangkhi_kham' => 3, 'chandoan' => 'Nặng', 'huong_xuly' => 'TRANSFER',
            'items' => [['item_id' => $amox->item_id, 'soluong' => 1]],
        ])->assertStatus(422);

        $this->postJson('/api/v1/medical/records', [
            'pet_id' => $bi['pet_id'], 'cannangkhi_kham' => 3, 'chandoan' => 'Nặng', 'huong_xuly' => 'TRANSFER',
        ])->assertCreated();
        $this->assertSame('CHUYEN_VIEN', ThuCung::find($bi['pet_id'])->trangthai);

        $this->dangNhapNhanSu('nhanvien01');
        $ma = collect($this->getJson('/payment/eligible-pets')->assertOk()->json('data'))->pluck('mathucung');
        $this->assertFalse($ma->contains($bi['mathucung']));
    }
}