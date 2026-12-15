<?php

namespace Tests\Feature;

use App\Models\HangDoiKham;
use App\Models\HoaDon;
use App\Models\ThuCung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueReorderTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_chuyen_ca_khong_co_mat_xuong_cuoi_va_giu_nguyen_hoa_don(): void
    {
        $this->dangNhapNhanSu('nhanvien01');

        $pets = ThuCung::whereIn('mathucung', ['TC0001', 'TC0002', 'TC0003'])
            ->orderBy('mathucung')->get()->values();

        $hoaDon = HoaDon::forceCreate([
            'mahoadon' => 'HDT' . uniqid(),
            'tongtien' => 50000,
            'phuongthucthanhtoan' => 'TIEN_MAT',
            'trangthai' => 'DA_THANH_TOAN',
            'ngaytao' => now(),
        ]);

        $caVang = HangDoiKham::create([
            'pet_id' => $pets[0]->pet_id,
            'trangthai' => 'CHO_KHAM',
            'invoice_id' => $hoaDon->invoice_id,
        ]);
        $caHai = HangDoiKham::create(['pet_id' => $pets[1]->pet_id, 'trangthai' => 'CHO_KHAM']);
        $caBa = HangDoiKham::create(['pet_id' => $pets[2]->pet_id, 'trangthai' => 'CHO_KHAM']);

        $this->postJson("/medical/queue/{$caVang->queue_id}/move-to-end")
            ->assertOk()
            ->assertJsonPath('message', 'Đã chuyển ca xuống cuối hàng đợi. Thông tin và hóa đơn được giữ nguyên.');

        $this->assertSame(
            [$caHai->queue_id, $caBa->queue_id, $caVang->queue_id],
            collect($this->getJson('/medical/queue')->assertOk()->json('data'))
                ->pluck('queue_id')->all()
        );

        $this->assertSame('CHO_KHAM', $caVang->fresh()->trangthai);
        $this->assertSame($hoaDon->invoice_id, $caVang->fresh()->invoice_id);
        $this->assertDatabaseHas('hoa_don', ['invoice_id' => $hoaDon->invoice_id]);
    }

    public function test_khong_the_chuyen_ca_da_bat_dau_kham_xuong_cuoi(): void
    {
        $this->dangNhapNhanSu('nhanvien01');
        $pet = ThuCung::where('mathucung', 'TC0001')->firstOrFail();
        $ca = HangDoiKham::create(['pet_id' => $pet->pet_id, 'trangthai' => 'DANG_KHAM']);

        $this->postJson("/medical/queue/{$ca->queue_id}/move-to-end")
            ->assertStatus(422);

        $this->assertNull($ca->fresh()->day_cuoi_luc);
    }
}
