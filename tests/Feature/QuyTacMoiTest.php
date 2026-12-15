<?php

namespace Tests\Feature;

use App\Models\HangDoiKham;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Models\ThuCung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuyTacMoiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_thuoc_con_duoi_15_ngay_han_dung_khong_duoc_ke(): void
    {
        $pet = ThuCung::where('mathucung', 'TC0001')->firstOrFail();
        HangDoiKham::create(['pet_id' => $pet->pet_id, 'trangthai' => 'DANG_KHAM']);
        $amox = KhoHang::where('ten_sanpham', 'Amoxicillin 250mg')->firstOrFail();

        $this->dangNhapNhanSu('bacsi01');
        $body = [
            'pet_id' => $pet->pet_id, 'cannangkhi_kham' => 4.5, 'chandoan' => 'Test', 'huong_xuly' => 'OUTPATIENT',
            'items' => [['item_id' => $amox->item_id, 'soluong' => 1]],
        ];

        $amox->update(['han_su_dung' => now()->addDays(10)->toDateString()]);
        $this->postJson('/api/v1/medical/records', $body)->assertStatus(422);

        $amox->update(['han_su_dung' => now()->addDays(20)->toDateString()]);
        $this->postJson('/api/v1/medical/records', $body)->assertCreated();
    }

    public function test_bang_canh_bao_sap_het_han_duoi_3_thang(): void
    {
        KhoHang::where('ten_sanpham', 'Amoxicillin 250mg')->update(['han_su_dung' => now()->addDays(40)->toDateString()]);
        KhoHang::where('ten_sanpham', 'Cefalexin 500mg')->update(['han_su_dung' => now()->addDays(5)->toDateString()]);

        $this->dangNhapNhanSu('admin');
        $ds = collect($this->getJson('/api/v1/analytics/expiry-alerts')->assertOk()->json('data'))->keyBy('ten_sanpham');

        $this->assertSame('SAP_HET_HAN', $ds['Amoxicillin 250mg']['tinh_trang']);
        $this->assertSame('KHONG_DUOC_DUNG', $ds['Cefalexin 500mg']['tinh_trang']);
        $this->assertFalse($ds->has('Metronidazole 250mg'));
    }

    public function test_phai_dong_phi_kham_truoc_moi_vao_hang_doi(): void
    {
        $this->dangNhapNhanSu('nhanvien01');
        $pet = ThuCung::where('mathucung', 'TC0001')->firstOrFail();

        $qid = $this->postJson('/medical/queue/register', ['pet_id' => $pet->pet_id, 'ghi_chu_tiep_nhan' => 'Ho'])
            ->assertCreated()->json('queue.queue_id');

        $this->postJson("/medical/queue/{$qid}/enter")->assertStatus(422);
        $this->assertCount(0, $this->getJson('/medical/queue')->json('data'));

        $this->postJson('/payment/prepay', ['pet_id' => $pet->pet_id, 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertCreated();
        $dong = collect($this->getJson('/api/v1/pets')->json('data'))->firstWhere('mathucung', 'TC0001');
        $this->assertSame('DA_DONG', $dong['phi_truoc']);

        $this->postJson("/medical/queue/{$qid}/enter")->assertOk();
        $this->assertCount(1, $this->getJson('/medical/queue')->json('data'));
    }

    public function test_ca_dat_lich_hien_trong_danh_sach_thu_phi_truoc_nhung_chua_vao_hang_doi_truoc_ngay_hen(): void
    {
        $this->postJson('/api/v1/public/bookings', [
            'phone' => '0901234567', 'pet_id' => ThuCung::where('mathucung', 'TC0001')->value('pet_id'),
            'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => now()->addDays(3)->toDateString(), 'ca_hen' => 'SANG', 'gio_bat_dau' => '09:00',
        ])->assertCreated();

        $this->dangNhapNhanSu('nhanvien01');
        $ds = collect($this->getJson('/payment/prepay-candidates')->assertOk()->json('data'));
        $this->assertCount(1, $ds);
        $this->assertSame('CHO_DONG_PHI', $ds[0]['trangthai']);
        $this->assertNotNull($ds[0]['lich_hen']);

        $this->postJson('/payment/prepay', ['pet_id' => $ds[0]['pet']['pet_id'], 'phuongthucthanhtoan' => 'TIEN_MAT'])->assertCreated();
        $this->postJson('/medical/queue/' . $ds[0]['queue_id'] . '/enter')->assertStatus(422); // chưa đến ngày hẹn
    }

    /** Dựng hàng đợi lúc 12:00: Milo tiếp nhận không hẹn, Mướp có lịch hẹn hôm nay lúc 09:00. */
    private function thuTuHangDoi(int $gioTiepNhan): array
    {
        $this->travelTo(today()->setTime(12, 0));
        $milo = ThuCung::where('mathucung', 'TC0001')->firstOrFail();
        $muop = ThuCung::where('mathucung', 'TC0002')->firstOrFail();

        $a = HangDoiKham::create(['pet_id' => $milo->pet_id, 'trangthai' => 'CHO_KHAM']);
        $a->forceFill(['created_at' => today()->setTime($gioTiepNhan, 0)])->save();
        $b = HangDoiKham::create(['pet_id' => $muop->pet_id, 'trangthai' => 'CHO_KHAM']);
        LichHenKhach::create([
            'ma_lich_hen' => 'PCTEST00001', 'owner_id' => $muop->owner_id, 'pet_id' => $muop->pet_id, 'queue_id' => $b->queue_id,
            'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => today(), 'ca_hen' => 'SANG', 'gio_bat_dau' => '09:00', 'trang_thai' => 'DA_XAC_NHAN',
        ]);

        $this->dangNhapNhanSu('nhanvien01');
        $ma = fn ($ds) => collect($ds)->map(fn ($x) => $x['pet']['mathucung'] ?? $x['mathucung'])->values()->all();

        return [$ma($this->getJson('/medical/queue')->json('data')), array_slice($ma($this->getJson('/api/v1/pets')->json('data')), 0, 2)];
    }

    public function test_tiep_nhan_truoc_gio_hen_thi_dung_truoc(): void
    {
        [$hang, $pets] = $this->thuTuHangDoi(8); // tiếp nhận 08:00, lịch hẹn 09:00
        $this->assertSame(['TC0001', 'TC0002'], $hang);
        $this->assertSame(['TC0001', 'TC0002'], $pets);
    }

    public function test_lich_hen_som_hon_gio_tiep_nhan_thi_dung_truoc(): void
    {
        [$hang, $pets] = $this->thuTuHangDoi(10); // tiếp nhận 10:00, lịch hẹn 09:00
        $this->assertSame(['TC0002', 'TC0001'], $hang);
        $this->assertSame(['TC0002', 'TC0001'], $pets);
    }

    public function test_ngay_hen_hien_thi_khong_bi_lech_mot_ngay(): void
    {
        $ngay = now()->addDays(3)->toDateString();
        $this->postJson('/api/v1/public/bookings', [
            'phone' => '0901234567', 'pet_id' => ThuCung::where('mathucung', 'TC0001')->value('pet_id'),
            'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => $ngay, 'ca_hen' => 'SANG', 'gio_bat_dau' => '09:00',
        ])->assertCreated();

        $this->dangNhapNhanSu('nhanvien01');
        $milo = collect($this->getJson('/api/v1/pets')->json('data'))->firstWhere('mathucung', 'TC0001');
        $this->assertSame($ngay, $milo['lich_hen']['ngay_hen']); // dạng YYYY-MM-DD thuần, không kèm múi giờ
    }
}