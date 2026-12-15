<?php

namespace Tests\Feature;

use App\Models\ChiTietHoaDon;
use App\Models\ChuNuoi;
use App\Models\HangDoiKham;
use App\Models\HoaDon;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Models\LongNuoi;
use App\Models\PhieuKham;
use App\Models\TaiKhoanKhach;
use App\Models\ThuCung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RangBuocTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function kho(string $ten): KhoHang
    {
        return KhoHang::where('ten_sanpham', $ten)->firstOrFail();
    }

    private function dangKham(string $ma = 'TC0001'): HangDoiKham
    {
        return HangDoiKham::create(['pet_id' => ThuCung::where('mathucung', $ma)->value('pet_id'), 'trangthai' => 'DANG_KHAM']);
    }

    public function test_phan_quyen_theo_vai_tro(): void
    {
        $this->dangNhapNhanSu('bacsi01');
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/payment/eligible-pets')->assertForbidden();

        $this->dangNhapNhanSu('nhanvien01');
        $this->getJson('/api/v1/analytics/revenue?ky=NAM')->assertForbidden();
        $this->getJson('/api/v1/customer/me')->assertForbidden();

        $this->dangNhapKhach();
        $this->getJson('/api/v1/pets')->assertForbidden();
        $this->getJson('/api/v1/customer/me')->assertOk();
    }

    public function test_bat_buoc_doi_mat_khau_lan_dau_va_quy_tac_mat_khau(): void
    {
        $token = $this->postJson('/api/v1/auth/login', ['username' => 'admin', 'mat_khau' => 'Admin@123'])
            ->assertOk()->assertJsonPath('phai_doimatkhau', true)->json('token');
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $token)->withHeader('Accept', 'application/json');

        $this->getJson('/api/v1/admin/users')->assertForbidden()->assertJsonPath('phai_doimatkhau', true);

        $this->putJson('/api/v1/users/change-password', [
            'mat_khau_cu' => 'Admin@123', 'mat_khau_moi' => 'abc', 'mat_khau_moi_confirmation' => 'abc',
        ])->assertStatus(422);

        $this->putJson('/api/v1/users/change-password', [
            'mat_khau_cu' => 'Admin@123', 'mat_khau_moi' => 'Admin#456', 'mat_khau_moi_confirmation' => 'Admin#456',
        ])->assertOk();

        $this->getJson('/api/v1/admin/users')->assertOk();
    }

    public function test_xuat_kho_khong_vuot_ton_va_canh_bao_hang_sap_het(): void
    {
        $this->dangNhapNhanSu('nhanvien01');
        $k = $this->kho('Vòng chống liếm'); // tồn 30

        $this->postJson('/api/v1/inventory/export', ['medicine_id' => $k->item_id, 'required_qty' => 9999])->assertStatus(400);
        $this->assertSame(30, $k->fresh()->soluongton);

        $this->postJson('/api/v1/inventory/export', ['medicine_id' => $k->item_id, 'required_qty' => 27])->assertOk();
        $this->assertSame(3, $k->fresh()->soluongton);

        $ten = collect($this->getJson('/api/v1/analytics/inventory-alerts')->json('data'))
            ->flatMap(fn ($kho) => $kho['items'])->pluck('ten_sanpham');
        $this->assertTrue($ten->contains('Vòng chống liếm'));
    }

    public function test_ke_don_vuot_ton_khong_luu_phieu_va_khong_tru_kho(): void
    {
        $this->dangKham();
        $ringer = $this->kho('Dịch truyền Ringer lactat 500ml');
        $amox = $this->kho('Amoxicillin 250mg');

        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/api/v1/medical/records', [
            'pet_id' => ThuCung::where('mathucung', 'TC0001')->value('pet_id'), 'cannangkhi_kham' => 4.5, 'chandoan' => 'Test', 'huong_xuly' => 'OUTPATIENT',
            'items' => [['item_id' => $ringer->item_id, 'soluong' => 1], ['item_id' => $amox->item_id, 'soluong' => 9999]],
        ])->assertStatus(422);

        $this->assertSame(0, PhieuKham::count());
        $this->assertSame(40, $ringer->fresh()->soluongton);
        $this->assertSame('DANG_KHAM', HangDoiKham::first()->trangthai);
    }

    public function test_khong_ke_thuoc_het_han(): void
    {
        $this->dangKham();
        $amox = $this->kho('Amoxicillin 250mg');
        $amox->update(['han_su_dung' => now()->subDay()->toDateString()]);

        $this->dangNhapNhanSu('bacsi01');
        $r = $this->postJson('/api/v1/medical/records', [
            'pet_id' => ThuCung::where('mathucung', 'TC0001')->value('pet_id'), 'cannangkhi_kham' => 4.5, 'chandoan' => 'Test', 'huong_xuly' => 'OUTPATIENT',
            'items' => [['item_id' => $amox->item_id, 'soluong' => 1]],
        ])->assertStatus(422);

        $this->assertStringContainsString('hết hạn', $r->json('errors.items.0'));
        $this->assertSame(0, PhieuKham::count());
    }

    public function test_chi_mot_ca_dang_kham_tai_mot_thoi_diem(): void
    {
        $a = HangDoiKham::create(['pet_id' => ThuCung::where('mathucung', 'TC0001')->value('pet_id'), 'trangthai' => 'CHO_KHAM']);
        $b = HangDoiKham::create(['pet_id' => ThuCung::where('mathucung', 'TC0002')->value('pet_id'), 'trangthai' => 'CHO_KHAM']);

        $this->dangNhapNhanSu('bacsi01');
        $this->postJson('/medical/queue/' . $a->queue_id . '/start')->assertOk();
        $this->postJson('/medical/queue/' . $b->queue_id . '/start')->assertStatus(409);
    }

    public function test_moi_khung_gio_toi_da_3_lich(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $ngay = now()->addDays(4)->toDateString();
        $dat = fn (int $i) => $this->postJson('/api/v1/public/bookings', [
            'phone' => '091000000' . $i, 'ho_ten' => 'Khách ' . $i,
            'pet' => ['ten_thucung' => 'Pet' . $i, 'loai' => 'Chó'],
            'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => $ngay, 'ca_hen' => 'SANG', 'gio_bat_dau' => '09:00',
        ]);

        foreach ([1, 2, 3] as $i) {
            $dat($i)->assertCreated();
        }
        $dat(4)->assertStatus(422);

        $slot = collect($this->getJson('/api/v1/public/bookings/slots?ngay_hen=' . $ngay)->json('data.SANG'))->firstWhere('gio', '09:00');
        $this->assertSame(0, $slot['con_lai']);
    }

    public function test_ngay_dat_lich_phai_tu_sau_ngay_mai(): void
    {
        $this->postJson('/api/v1/public/bookings', [
            'phone' => '0910000009', 'ho_ten' => 'Khách', 'pet' => ['ten_thucung' => 'X', 'loai' => 'Chó'],
            'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => now()->addDay()->toDateString(), 'ca_hen' => 'SANG', 'gio_bat_dau' => '08:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['ngay_hen']);
    }

    public function test_han_huy_lich_la_17h_ngay_hom_truoc(): void
    {
        $this->dangNhapKhach();
        $ngay = now()->addDays(2)->toDateString();
        $milo = ThuCung::where('mathucung', 'TC0001')->value('pet_id');

        $id = $this->postJson('/api/v1/customer/bookings', [
            'pet_id' => $milo, 'loai_dich_vu' => 'MEDICAL', 'ngay_hen' => $ngay, 'ca_hen' => 'CHIEU', 'gio_bat_dau' => '14:00',
        ])->assertCreated()->json('booking.id');

        // 18:00 hôm trước: quá hạn
        $this->travelTo(Carbon::parse($ngay)->subDay()->setTime(18, 0));
        $this->postJson('/api/v1/customer/bookings/' . $id . '/cancel')->assertStatus(422)->assertJsonValidationErrors(['ma_lich_hen']);
        $this->assertSame('DA_XAC_NHAN', LichHenKhach::find($id)->trang_thai);

        // 16:00 hôm trước: còn hạn, hủy được và dọn hàng đợi
        $this->travelTo(Carbon::parse($ngay)->subDay()->setTime(16, 0));
        $this->postJson('/api/v1/customer/bookings/' . $id . '/cancel')->assertOk();
        $this->assertSame('DA_HUY', LichHenKhach::find($id)->trang_thai);
        $this->assertSame(0, HangDoiKham::count());
    }

    public function test_khong_chuyen_long_dang_co_thu_sang_ve_sinh(): void
    {
        $cage = LongNuoi::where('malong', 'L-T01')->firstOrFail();
        ThuCung::where('mathucung', 'TC0001')->update(['trangthai' => 'NOI_TRU', 'cage_id' => $cage->cage_id]);

        $this->dangNhapNhanSu('admin');
        $this->putJson('/api/v1/admin/cages/' . $cage->cage_id . '/status', ['trangthai' => 'DANG_VE_SINH'])->assertStatus(422);
        $this->putJson('/api/v1/admin/cages/' . $cage->cage_id, [
            'ten_long' => 'Đổi tên', 'loailong' => 'THUONG', 'succhua' => 1, 'tai_trong_toi_da' => 15, 'loai_ap_dung' => 'TAT_CA',
        ])->assertStatus(409);
    }

    public function test_hoa_don_la_chung_tu_bat_bien(): void
    {
        $hd = HoaDon::forceCreate([
            'mahoadon' => 'HDT' . uniqid(), 'tongtien' => 1000, 'phuongthucthanhtoan' => 'TIEN_MAT',
            'trangthai' => 'DA_THANH_TOAN', 'ngaytao' => now(),
        ]);

        $this->dangNhapNhanSu('nhanvien01');
        $this->assertContains($this->deleteJson('/payment/invoices/' . $hd->invoice_id)->status(), [404, 405]);
        $this->assertContains($this->putJson('/payment/invoices/' . $hd->invoice_id, ['tongtien' => 1])->status(), [404, 405]);
        $this->assertSame(1000, (int) $hd->fresh()->tongtien);
    }

    public function test_bao_cao_doanh_thu_khop_hoa_don_da_thanh_toan(): void
    {
        $tao = function (string $tt, int $tong, array $dong) {
            $hd = HoaDon::forceCreate([
                'mahoadon' => 'HDT' . uniqid(), 'tongtien' => $tong, 'phuongthucthanhtoan' => 'TIEN_MAT',
                'trangthai' => $tt, 'ngaytao' => now(),
            ]);
            foreach ($dong as [$loai, $tien]) {
                ChiTietHoaDon::create([
                    'invoice_id' => $hd->invoice_id, 'loai_chiphi' => $loai, 'ten_sanpham' => $loai,
                    'soluong' => 1, 'dongia' => $tien, 'thanhtien' => $tien,
                ]);
            }
        };
        $tao('DA_THANH_TOAN', 150000, [['PHI_KHAM', 50000], ['THUOC', 100000]]);
        $tao('DA_HUY', 999999, [['PHAU_THUAT', 999999]]);

        $this->dangNhapNhanSu('admin');
        $r = $this->getJson('/api/v1/analytics/revenue?ky=NAM&ngay=' . today()->toDateString())->assertOk();

        $this->assertSame(150000, $r->json('doanh_thu'));
        $this->assertSame(1, $r->json('so_hoa_don'));
        $this->assertSame(150000, collect($r->json('co_cau'))->sum('so_tien'));
        $this->assertSame(50000, collect($r->json('co_cau'))->firstWhere('loai', 'PHI_KHAM')['so_tien']);
        $this->assertSame(0, collect($r->json('co_cau'))->firstWhere('loai', 'PHAU_THUAT')['so_tien']);

        $this->getJson('/api/v1/analytics/revenue?ky=KHOANG&tu=2026-12-10&den=2026-12-01')->assertStatus(422);
    }

    public function test_dang_ky_khach_hang_otp_chong_chiem_ho_so_va_diem_bu(): void
    {
        $owner = ChuNuoi::create(['ho_ten' => 'Lê Văn Cường', 'phone' => '0944444444', 'email' => 'cuong@example.com']);
        HoaDon::forceCreate([
            'mahoadon' => 'HDT' . uniqid(), 'owner_id' => $owner->owner_id, 'tongtien' => 250000,
            'phuongthucthanhtoan' => 'TIEN_MAT', 'trangthai' => 'DA_THANH_TOAN', 'ngaytao' => now(),
        ]);

        $dk = ['phone' => '0944444444', 'email' => 'khac@example.com', 'ho_ten' => 'Lê Văn Cường', 'mat_khau' => 'Abc@1234', 'mat_khau_confirmation' => 'Abc@1234'];

        // Email khác email đã lưu của chủ nuôi: bị từ chối
        $this->postJson('/api/v1/public/customer/register', $dk)->assertStatus(422)->assertJsonValidationErrors(['email']);

        $dk['email'] = 'cuong@example.com';
        $this->postJson('/api/v1/public/customer/register', $dk)->assertOk();
        $this->postJson('/api/v1/public/customer/verify', ['phone' => '0944444444', 'otp' => '000000'])->assertStatus(422);

        // Đặt OTP biết trước để xác thực
        $khoa = 'kh_dk:' . sha1('0944444444');
        $p = Cache::get($khoa);
        $p['otp'] = Hash::make('123456');
        Cache::put($khoa, $p, 300);

        $this->postJson('/api/v1/public/customer/verify', ['phone' => '0944444444', 'otp' => '123456'])->assertCreated();
        $this->assertSame(0, (int) TaiKhoanKhach::where('phone', '0944444444')->value('diem_tich_luy')); // đã bỏ tích điểm
    }
}