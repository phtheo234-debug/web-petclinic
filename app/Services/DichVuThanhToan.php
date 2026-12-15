<?php

namespace App\Services;

use App\Models\ChiTietHoaDon;
use App\Models\ChuNuoi;
use App\Models\DonThuoc;
use App\Models\HangDoiKham;
use App\Models\HoaDon;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Models\LichSuDiem;
use App\Models\LuotDichVuSpa;
use App\Models\LuotLuuTru;
use App\Models\PhieuKham;
use App\Models\TaiKhoanKhach;
use App\Models\ThuCung;
use App\Models\YeuCauLuuTru;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DichVuThanhToan
{
    public const PHI_KHAM = 50000;      // BR-10
    public const PHI_LUU_TRU = 50000;   // đồng giá mọi loại lồng, mỗi ngày
    public const NGOAI_KHAM = ['DICH_VU_SPA', 'THUC_AN', 'DO_DUNG'];
    public const DIEM_MOI = 10000;      // 10.000đ = 1 điểm (Module 9)

    private static function loi(string $truong, string $msg): never
    {
        throw ValidationException::withMessages([$truong => $msg]);
    }

    /** Ca đặt lịch cho ngày sau chưa tính là đang chờ khám. */
    public static function hangDoiDangCho(int $petId): bool
    {
        return HangDoiKham::where('pet_id', $petId)->whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])
            ->whereNotIn('queue_id', LichHenKhach::whereNotNull('queue_id')
                ->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->select('queue_id'))
            ->exists();
    }

    /** BR-06: lý do chặn thanh toán, null nếu đủ điều kiện. */
    public static function lyDoChan(ThuCung $pet): ?string
    {
        if ($pet->trangthai === 'CHUYEN_VIEN') {
            return 'Thú cưng đã chuyển viện, không thu viện phí điều trị tại phòng khám.';
        }
        if ($pet->trangthai === 'DA_XUAT_VIEN') {
            return 'Thú cưng đã xuất viện, không còn khoản nào cần thanh toán.';
        }
        if (self::hangDoiDangCho($pet->pet_id)) {
            return 'Thú cưng đang chờ khám hoặc đang khám, chưa thể thanh toán.';
        }
        if (YeuCauLuuTru::where('pet_id', $pet->pet_id)->where('status', 'pending')->exists()) {
            return 'Thú cưng đang chờ xếp lồng theo chỉ định, chưa thể thanh toán.';
        }
        return null;
    }

    /** Gom mọi khoản chưa thanh toán của một thú cưng (trừ phiếu TRANSFER). */
    public static function tongHop(ThuCung $pet, bool $khoa = false): array
    {
        $qPhieu = PhieuKham::with('phauThuat')->where('pet_id', $pet->pet_id)
            ->whereNull('invoice_id')->where('huong_xuly', '!=', 'TRANSFER')->orderBy('ngaykham');
        $qLuot = LuotLuuTru::with('longNuoi')->where('pet_id', $pet->pet_id)->whereNull('invoice_id')->orderBy('check_in');
        $qSpa = LuotDichVuSpa::where('pet_id', $pet->pet_id)->whereNull('invoice_id');

        if ($khoa) {
            $qPhieu->lockForUpdate();
            $qLuot->lockForUpdate();
            $qSpa->lockForUpdate();
        }

        $phieu = $qPhieu->get();
        $luot = $qLuot->get();
        $spa = $qSpa->get();

        $qDon = DonThuoc::with('khoHang')->whereIn('record_id', $phieu->pluck('record_id'))->whereNull('invoice_id');
        if ($khoa) {
            $qDon->lockForUpdate();
        }
        $don = $qDon->get();

        $dong = [];
        foreach ($phieu as $p) {
            if (!$p->da_thu_phi_kham) {
                $dong[] = [
                    'loai' => 'PHI_KHAM',
                    'ten' => 'Phí khám #' . $p->record_id . ' (' . $p->ngaykham->format('d/m/Y') . ')',
                    'dvt' => 'lượt',
                    'sl' => 1,
                    'gia' => self::PHI_KHAM,
                    'prescription_id' => null,
                ];
            }
            if ($p->surgery_id) {
                $dong[] = [
                    'loai' => 'PHAU_THUAT',
                    'ten' => $p->phauThuat?->ten_phauthuat ?? 'Phẫu thuật',
                    'dvt' => 'ca',
                    'sl' => 1,
                    'gia' => (int) $p->surgery_price,
                    'prescription_id' => null,
                ];
            }
        }
        foreach ($don as $t) {
            $k = $t->khoHang;
            $dong[] = [
                'loai' => $k->danhmuc === 'VAC_XIN' ? 'VAC_XIN' : 'THUOC',
                'ten' => $k->ten_sanpham,
                'dvt' => $k->donvitinh,
                'sl' => (int) $t->soluong,
                'gia' => (int) $k->dongia,
                'prescription_id' => $t->prescription_id,
                'ghichu' => $t->huongdan,
            ];
        }
        foreach ($luot as $l) {
            $vao = $l->check_in->copy()->startOfDay();
            $ra = ($l->check_out ?? now())->copy()->startOfDay();
            $ngay = (int) abs($vao->diffInDays($ra)) + 1; // tính cả ngày vào lồng
            $dong[] = [
                'loai' => 'LUU_TRU',
                'ten' => 'Lưu trú ' . ($l->longNuoi?->ten_long ?? 'lồng') . ' (' . $ngay . ' ngày)',
                'dvt' => 'ngày',
                'sl' => $ngay,
                'gia' => self::PHI_LUU_TRU,
                'prescription_id' => null,
            ];
        }
        foreach ($spa as $s) {
            $dong[] = [
                'loai' => 'DICH_VU_SPA',
                'ten' => $s->ten_dichvu,
                'dvt' => $s->donvitinh,
                'sl' => (int) $s->soluong,
                'gia' => (int) $s->dongia,
                'prescription_id' => null,
            ];
        }

        return compact('dong', 'phieu', 'don', 'luot', 'spa');
    }

    /** Dịch vụ/sản phẩm ngoài khám: Spa, thức ăn, đồ dùng. Trừ kho trực tiếp với thức ăn và đồ dùng. */
    private static function dongNgoai(array $items, bool $choGop): array
    {
        $gop = [];
        foreach ($items as $it) {
            $id = (int) $it['item_id'];
            $sl = (int) ($it['soluong'] ?? 1);
            if (isset($gop[$id])) {
                if (!$choGop) {
                    self::loi('items', 'Mỗi mục ngoài khám chỉ được chọn tối đa 1 lần.');
                }
                $gop[$id] += $sl;
            } else {
                $gop[$id] = $sl;
            }
        }
        ksort($gop);

        $dong = [];
        foreach ($gop as $id => $sl) {
            $k = KhoHang::lockForUpdate()->find($id);
            if (!$k || !in_array($k->danhmuc, self::NGOAI_KHAM, true)) {
                self::loi('items', 'Chỉ được chọn dịch vụ Spa, thức ăn hoặc đồ dùng. Thuốc và vắc-xin phải qua đơn của bác sĩ.');
            }
            if ($k->danhmuc !== 'DICH_VU_SPA') {
                if ($k->khongDuocSuDung()) {
                    self::loi('items', "\"{$k->ten_sanpham}\" đã hết hạn hoặc còn dưới 15 ngày sử dụng, không được bán.");
                }
                if ($k->soluongton < $sl) {
                    self::loi('items', "Tồn kho \"{$k->ten_sanpham}\" không đủ (còn {$k->soluongton} {$k->donvitinh}).");
                }
                $k->soluongton -= $sl;
                $k->save();
            }
            $dong[] = [
                'loai' => $k->danhmuc,
                'ten' => $k->ten_sanpham,
                'dvt' => $k->donvitinh,
                'sl' => $sl,
                'gia' => (int) $k->dongia,
                'prescription_id' => null,
            ];
        }

        return $dong;
    }

    /** Tạo hóa đơn DA_THANH_TOAN kèm chi tiết; hóa đơn là chứng từ bất biến. */
    private static function taoHoaDon(?int $petId, ?int $ownerId, array $dong, string $pttt): HoaDon
    {
        if (!$dong) {
            self::loi('items', 'Không có khoản nào cần thanh toán.');
        }
        $tong = array_sum(array_map(fn ($d) => $d['sl'] * $d['gia'], $dong));
        $hd = HoaDon::create([
            'mahoadon' => 'TMP' . Str::random(10),
            'pet_id' => $petId,
            'owner_id' => $ownerId,
            'tongtien' => $tong,
            'phuongthucthanhtoan' => $pttt,
            'trangthai' => 'DA_THANH_TOAN',
        ]);
        $hd->mahoadon = sprintf('HD%05d', $hd->invoice_id);
        $hd->save();

        foreach ($dong as $d) {
            ChiTietHoaDon::create([
                'invoice_id' => $hd->invoice_id,
                'prescription_id' => $d['prescription_id'] ?? null,
                'loai_chiphi' => $d['loai'],
                'ten_sanpham' => $d['ten'],
                'donvitinh' => $d['dvt'],
                'soluong' => $d['sl'],
                'dongia' => $d['gia'],
                'thanhtien' => $d['sl'] * $d['gia'],
                'ghichu' => $d['ghichu'] ?? null,
            ]);
        }
        self::tichDiem($hd);

        return $hd;
    }

    /** FR-CUS-05: 10.000đ = 1 điểm, mỗi hóa đơn cộng đúng một lần. */
    private static function tichDiem(HoaDon $hd): void
    {
        return; // đã bỏ tính năng tích điểm
        if (!$hd->owner_id) {
            return;
        }
        $acc = TaiKhoanKhach::where('owner_id', $hd->owner_id)->lockForUpdate()->first();
        if (!$acc || $acc->trangthai !== 'HOAT_DONG') {
            return;
        }
        $diem = intdiv((int) $hd->tongtien, self::DIEM_MOI);
        if ($diem <= 0) {
            return;
        }
        LichSuDiem::create([
            'account_id' => $acc->account_id,
            'invoice_id' => $hd->invoice_id,
            'diem' => $diem,
            'ghi_chu' => 'Tích điểm hóa đơn ' . $hd->mahoadon,
        ]);
        $acc->increment('diem_tich_luy', $diem);
    }

    /** FR-BILL-02: thanh toán tổng hợp và xuất viện. */
    public static function checkout(int $petId, array $extra, string $pttt): HoaDon
    {
        return DB::transaction(function () use ($petId, $extra, $pttt) {
            $pet = ThuCung::lockForUpdate()->findOrFail($petId);
            if ($ly = self::lyDoChan($pet)) {
                self::loi('pet_id', $ly);
            }
            $tg = self::tongHop($pet, true);
            $dong = array_merge($tg['dong'], self::dongNgoai($extra, false));
            if (!$dong) {
                self::loi('items', 'Không có khoản chi phí nào cần thanh toán.');
            }
            $hd = self::taoHoaDon($pet->pet_id, $pet->owner_id, $dong, $pttt);

            PhieuKham::whereIn('record_id', $tg['phieu']->pluck('record_id'))->update(['invoice_id' => $hd->invoice_id]);
            DonThuoc::whereIn('prescription_id', $tg['don']->pluck('prescription_id'))->update(['invoice_id' => $hd->invoice_id]);
            LuotLuuTru::whereIn('id', $tg['luot']->pluck('id'))->update(['invoice_id' => $hd->invoice_id]);
            LuotDichVuSpa::whereIn('spa_usage_id', $tg['spa']->pluck('spa_usage_id'))->update(['invoice_id' => $hd->invoice_id]);

            // BR-05: nội trú thì xuất viện, trả lồng
            if ($pet->trangthai === 'NOI_TRU') {
                $dangO = LuotLuuTru::where('pet_id', $pet->pet_id)->where('status', 'checked_in')->lockForUpdate()->get();
                $cacLong = $dangO->pluck('cage_id')->push($pet->cage_id)->filter()->unique();
                LuotLuuTru::whereIn('id', $dangO->pluck('id'))->update(['check_out' => now(), 'status' => 'checked_out']);
                YeuCauLuuTru::where('pet_id', $pet->pet_id)->where('status', 'checked_in')->update(['status' => 'completed']);
                $pet->update(['trangthai' => 'DA_XUAT_VIEN', 'cage_id' => null]);
                foreach ($cacLong as $cid) {
                    DichVuSucChuaLong::sync($cid);
                }
            }

            return $hd->load(['chiTiet', 'thuCung', 'chuNuoi']);
        });
    }

    /** FR-BILL-03: thu riêng một lượt khám ngoại trú (phí khám + thuốc), không xuất viện. */
    public static function thuLuotKham(int $recordId, string $pttt): HoaDon
    {
        return DB::transaction(function () use ($recordId, $pttt) {
            $pk = PhieuKham::lockForUpdate()->findOrFail($recordId);
            if ($pk->invoice_id) {
                self::loi('record_id', 'Phiếu khám này đã được thanh toán.');
            }
            if ($pk->huong_xuly !== 'OUTPATIENT') {
                self::loi('record_id', 'Chỉ thu riêng cho lượt khám ngoại trú. Ca nội trú, phẫu thuật thanh toán khi xuất viện.');
            }
            $pet = ThuCung::lockForUpdate()->findOrFail($pk->pet_id);
            if (self::hangDoiDangCho($pet->pet_id)) {
                self::loi('record_id', 'Thú cưng đang chờ khám hoặc đang khám, chưa thể thanh toán.');
            }

            $dong = $pk->da_thu_phi_kham ? [] : [[
                'loai' => 'PHI_KHAM',
                'ten' => 'Phí khám #' . $pk->record_id . ' (' . $pk->ngaykham->format('d/m/Y') . ')',
                'dvt' => 'lượt',
                'sl' => 1,
                'gia' => self::PHI_KHAM,
                'prescription_id' => null,
            ]];

            $don = DonThuoc::with('khoHang')->where('record_id', $pk->record_id)->whereNull('invoice_id')->lockForUpdate()->get();
            foreach ($don as $t) {
                $k = $t->khoHang;
                $dong[] = [
                    'loai' => $k->danhmuc === 'VAC_XIN' ? 'VAC_XIN' : 'THUOC',
                    'ten' => $k->ten_sanpham,
                    'dvt' => $k->donvitinh,
                    'sl' => (int) $t->soluong,
                    'gia' => (int) $k->dongia,
                    'prescription_id' => $t->prescription_id,
                    'ghichu' => $t->huongdan,
                ];
            }

            $hd = self::taoHoaDon($pet->pet_id, $pet->owner_id, $dong, $pttt);
            $pk->update(['invoice_id' => $hd->invoice_id]);
            DonThuoc::whereIn('prescription_id', $don->pluck('prescription_id'))->update(['invoice_id' => $hd->invoice_id]);

            return $hd->load(['chiTiet', 'thuCung', 'chuNuoi']);
        });
    }

    /** Thanh toán trước, khám sau: thu phí khám khi thú đang ở hàng đợi. */
    public static function thuTruocPhiKham(int $petId, string $pttt): HoaDon
    {
        return DB::transaction(function () use ($petId, $pttt) {
            $pet = ThuCung::lockForUpdate()->findOrFail($petId);

            $h = HangDoiKham::where('pet_id', $petId)->whereIn('trangthai', ['CHO_DONG_PHI', 'CHO_KHAM', 'DANG_KHAM'])
                ->whereNull('invoice_id')
                ->whereNotIn('queue_id', LichHenKhach::whereNotNull('queue_id')
                    ->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->select('queue_id'))
                ->orderBy('queue_id')->lockForUpdate()->first();

            if (!$h) {
                self::loi('pet_id', 'Thú cưng không ở trong hàng đợi khám hoặc đã được thu phí khám trước.');
            }

            $hd = self::taoHoaDon($pet->pet_id, $pet->owner_id, [[
                'loai' => 'PHI_KHAM', 'ten' => 'Phí khám (thu trước)', 'dvt' => 'lượt',
                'sl' => 1, 'gia' => self::PHI_KHAM, 'prescription_id' => null,
            ]], $pttt);

            $h->update(['invoice_id' => $hd->invoice_id]);

            return $hd->load(['chiTiet', 'thuCung', 'chuNuoi']);
        });
    }

    /** FR-BILL-03: bán lẻ POS, chỉ thức ăn, đồ dùng, Spa. */
    public static function banLe(array $items, string $pttt, ?int $petId, ?string $phone): HoaDon
    {
        return DB::transaction(function () use ($items, $pttt, $petId, $phone) {
            $dong = self::dongNgoai($items, true);
            if (!$dong) {
                self::loi('items', 'Giỏ hàng đang trống.');
            }
            $pet = $petId ? ThuCung::find($petId) : null;
            $ownerId = $pet?->owner_id ?? ($phone ? ChuNuoi::where('phone', $phone)->value('owner_id') : null);

            return self::taoHoaDon($pet?->pet_id, $ownerId, $dong, $pttt)->load(['chiTiet', 'thuCung', 'chuNuoi']);
        });
    }
}