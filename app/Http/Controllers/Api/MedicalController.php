<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DanhMucPhauThuat;
use App\Models\DonThuoc;
use App\Models\HangDoiKham;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Services\DichVuDatLich;
use App\Models\LichSuTiemChung;
use App\Models\LoaiVacXin;
use App\Models\LongNuoi;
use App\Models\LuotLuuTru;
use App\Models\PhieuKham;
use App\Models\ThuCung;
use App\Models\YeuCauLuuTru;
use App\Services\DichVuSucChuaLong;
use App\Services\DichVuXepLong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MedicalController extends Controller
{
    private const THONG_BAO = [
        'chandoan.required' => 'Vui lòng nhập chẩn đoán.',
        'cannangkhi_kham.required' => 'Vui lòng nhập cân nặng lúc khám.',
        'cannangkhi_kham.min' => 'Cân nặng tối thiểu 0,1 kg.',
        'items.*.soluong.min' => 'Số lượng thuốc phải lớn hơn 0.',
        'items.*.soluong.integer' => 'Số lượng thuốc phải là số nguyên.',
        'items.*.item_id.exists' => 'Mặt hàng không tồn tại.',
        'items.required' => 'Vui lòng chọn ít nhất một thuốc.',
    ];

    private function loi(string $truong, string $msg): never
    {
        throw ValidationException::withMessages([$truong => $msg]);
    }

    /* ---------- FR-MED-01: lập phiếu khám ---------- */
    public function store(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'cannangkhi_kham' => 'required|numeric|min:0.1|max:999',
            'trieuchung' => 'nullable|string|max:2000',
            'chandoan' => 'required|string|max:2000',
            'huong_xuly' => ['required', Rule::in(['OUTPATIENT', 'INPATIENT', 'SURGERY', 'TRANSFER'])],
            'yeu_cau_cach_ly' => 'nullable|boolean',
            'surgery_id' => 'nullable|integer',
            'items' => 'nullable|array',
            'items.*.item_id' => 'required|integer|exists:kho_hang,item_id',
            'items.*.soluong' => 'required|integer|min:1',
            'items.*.huongdan' => 'nullable|string|max:500',
            'vaccination' => 'nullable|array',
            'vaccination.vaccination_type_id' => 'required_with:vaccination|integer|exists:loai_vac_xin,vaccination_type_id',
            'vaccination.next_due_date' => 'nullable|date',
            'vaccination.notes' => 'nullable|string|max:500',
        ], self::THONG_BAO);

        $items = $d['items'] ?? [];
        $vac = $d['vaccination'] ?? null;
        $cachLy = (bool) ($d['yeu_cau_cach_ly'] ?? false);

        if ($d['huong_xuly'] === 'TRANSFER' && ($items || $vac)) {
            $this->loi('items', 'Không được kê thêm thuốc hoặc vắc-xin trên phiếu khám có kết luận chuyển viện.');
        }

        $pt = null;
        if ($d['huong_xuly'] === 'SURGERY') {
            $pt = !empty($d['surgery_id']) ? DanhMucPhauThuat::find($d['surgery_id']) : null;
            if (!$pt || $pt->trangthai !== 'HOAT_DONG') {
                $this->loi('surgery_id', 'Vui lòng chọn loại phẫu thuật đang áp dụng.');
            }
        }

        $user = $request->user();
        $pk = DB::transaction(function () use ($d, $items, $vac, $cachLy, $pt, $user) {
            $hang = HangDoiKham::where('pet_id', $d['pet_id'])->where('trangthai', 'DANG_KHAM')->lockForUpdate()->first();
            if (!$hang) {
                $this->loi('pet_id', 'Thú cưng này chưa được nhận khám (không ở trạng thái đang khám).');
            }
            $pet = ThuCung::lockForUpdate()->findOrFail($d['pet_id']);
            $pk = PhieuKham::create([
                'pet_id' => $pet->pet_id,
                'doctor_id' => $user->user_id,
                'ngaykham' => now(),
                'trieuchung' => $d['trieuchung'] ?? null,
                'chandoan' => $d['chandoan'],
                'cannangkhi_kham' => $d['cannangkhi_kham'],
                'huong_xuly' => $d['huong_xuly'],
                'yeu_cau_cach_ly' => $cachLy,
                'surgery_id' => $pt?->surgery_id,
                'surgery_price' => $pt?->gia, // chốt giá tại thời điểm chỉ định
                'da_thu_phi_kham' => (bool) $hang->invoice_id,
            ]);

            if ($items) {
                $this->truKho($pk, $items);
            }
            if ($vac) {
                $this->ghiTiem($pk, $vac, $items, $user->user_id);
            }

            // BR-04: ảnh chụp cân nặng tại phiếu và đồng bộ lên hồ sơ thú cưng
            $pet->cannang = $d['cannangkhi_kham'];
            if (in_array($pet->trangthai, ['DA_XUAT_VIEN', 'CHUYEN_VIEN'], true)) {
                $pet->trangthai = 'NGOAI_TRU'; // đợt khám mới
            }
            $pet->save();
            $hang->update(['trangthai' => 'DA_KHAM']);

            DichVuDatLich::capNhatHoanThanh($pet->pet_id);

            $this->dieuHuong($pk, $pet->fresh(), $cachLy);

            return $pk;
        });

        return response()->json([
            'message' => 'Đã lưu phiếu khám #' . $pk->record_id . ' và hoàn tất lượt khám.',
            'record' => $this->chiTiet($pk->record_id),
        ], 201);
    }

    /** Trừ kho trực tiếp và lưu don_thuoc (FR-MED-02, BR-08). */
    private function truKho(PhieuKham $pk, array $items): void
    {
        $gop = [];
        foreach ($items as $it) {
            $id = (int) $it['item_id'];
            $gop[$id] ??= ['soluong' => 0, 'huongdan' => $it['huongdan'] ?? null];
            $gop[$id]['soluong'] += (int) $it['soluong'];
        }
        ksort($gop); // khóa theo thứ tự cố định để tránh deadlock
        foreach ($gop as $id => $g) {
            $k = KhoHang::lockForUpdate()->find($id);
            if (!$k || !in_array($k->danhmuc, ['THUOC', 'VAC_XIN'], true)) {
                $this->loi('items', 'Chỉ được kê thuốc hoặc vắc-xin từ kho.');
            }
            if ($k->han_su_dung && $k->han_su_dung->lt(today())) {
                $this->loi('items', "\"{$k->ten_sanpham}\" đã hết hạn sử dụng ({$k->han_su_dung->format('d/m/Y')}), không được kê.");
            }
            if ($k->soluongton < $g['soluong']) {
                $this->loi('items', "Tồn kho \"{$k->ten_sanpham}\" không đủ (còn {$k->soluongton} {$k->donvitinh}).");
            }
            $k->soluongton -= $g['soluong'];
            $k->save();
            DonThuoc::create([
                'record_id' => $pk->record_id,
                'item_id' => $id,
                'soluong' => $g['soluong'],
                'huongdan' => $g['huongdan'],
            ]);
        }
    }

    /** FR-MED-03: mỗi mũi tiêm phải xuất đúng 1 liều vắc-xin tương ứng. */
    private function ghiTiem(PhieuKham $pk, array $vac, array $items, int $userId): void
    {
        $lv = LoaiVacXin::find($vac['vaccination_type_id']);
        if (!$lv || !$lv->is_active) {
            $this->loi('vaccination', 'Loại vắc-xin này đã ngừng sử dụng.');
        }
        $soLieu = $lv->inventory_item_id
            ? collect($items)->filter(fn ($i) => (int) $i['item_id'] === (int) $lv->inventory_item_id)
                ->sum(fn ($i) => (int) $i['soluong'])
            : 0;
        if ($soLieu !== 1) {
            $this->loi('vaccination', 'Mỗi mũi tiêm phải xuất đúng 1 liều vắc-xin tương ứng trong đơn.');
        }
        $hen = $vac['next_due_date'] ?? null;
        if ($hen && \Carbon\Carbon::parse($hen)->lt(today())) {
            $this->loi('vaccination', 'Ngày hẹn tiêm nhắc lại không được nhỏ hơn ngày tiêm.');
        }
        LichSuTiemChung::create([
            'pet_id' => $pk->pet_id,
            'vaccination_type_id' => $lv->vaccination_type_id,
            'vaccinated_at' => now(),
            'next_due_date' => $hen,
            'notes' => $vac['notes'] ?? null,
            'administered_by' => $userId,
        ]);
    }

    /** Điều hướng sau khám: chuyển viện hoặc tạo yêu cầu lưu trú (FR-MED-01/04/05). */
    private function dieuHuong(PhieuKham $pk, ThuCung $pet, bool $cachLy): void
    {
        if ($pk->huong_xuly === 'TRANSFER') {
            $luot = LuotLuuTru::where('pet_id', $pet->pet_id)->where('status', 'checked_in')->lockForUpdate()->get();
            $cacLong = $luot->pluck('cage_id')->push($pet->cage_id)->filter()->unique();
            foreach ($luot as $l) {
                $l->update(['check_out' => now(), 'status' => 'checked_out']);
            }
            YeuCauLuuTru::where('pet_id', $pet->pet_id)->where('status', 'pending')->update(['status' => 'cancelled']);
            YeuCauLuuTru::where('pet_id', $pet->pet_id)->where('status', 'checked_in')->update(['status' => 'completed']);
            $pet->update(['trangthai' => 'CHUYEN_VIEN', 'cage_id' => null]);
            foreach ($cacLong as $cid) {
                DichVuSucChuaLong::sync($cid);
            }
            return;
        }
        if (!in_array($pk->huong_xuly, ['INPATIENT', 'SURGERY'], true) && !$cachLy) {
            return;
        }
        $loai = $cachLy ? 'CACH_LY' : ($pk->huong_xuly === 'SURGERY' ? 'CAP_CUU_ICU' : 'THUONG');
        $du = [
            'pet_id' => $pet->pet_id,
            'medical_record_id' => $pk->record_id,
            'loai_long_yeu_cau' => $loai,
            'yeu_cau_cach_ly' => $cachLy,
            'ghi_chu' => $pk->huong_xuly === 'SURGERY' ? 'Lưu trú hậu phẫu' : 'Chỉ định của bác sĩ',
        ];
        // Đang nội trú và lồng hiện tại vẫn phù hợp (loại lồng, loài, cân nặng mới) thì không cần xếp lại
        if ($pet->trangthai === 'NOI_TRU' && $pet->cage_id) {
            $hienTai = LongNuoi::find($pet->cage_id);
            if ($hienTai && DichVuXepLong::kiemTra($hienTai, $pet, new YeuCauLuuTru($du), true) === null) {
                return;
            }
        }
        YeuCauLuuTru::where('pet_id', $pet->pet_id)->where('status', 'pending')->update(['status' => 'cancelled']);
        YeuCauLuuTru::create($du + ['status' => 'pending']);
    }

    /* ---------- FR-MED-02: kê đơn bổ sung ---------- */
    public function keDon(Request $request)
    {
        $d = $request->validate([
            'record_id' => 'required|exists:phieu_kham,record_id',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer|exists:kho_hang,item_id',
            'items.*.soluong' => 'required|integer|min:1',
            'items.*.huongdan' => 'nullable|string|max:500',
        ], self::THONG_BAO);

        $pk = PhieuKham::findOrFail($d['record_id']);
        $user = $request->user();
        if (!$user->coVaiTro('QUAN_TRI') && (int) $pk->doctor_id !== (int) $user->user_id) {
            return response()->json(['message' => 'Chỉ bác sĩ lập phiếu mới được bổ sung đơn thuốc.'], 403);
        }
        if ($pk->huong_xuly === 'TRANSFER') {
            return response()->json(['message' => 'Không được kê thuốc trên phiếu khám chuyển viện.'], 422);
        }
        if ($pk->invoice_id) {
            return response()->json(['message' => 'Phiếu khám đã thanh toán, không thể bổ sung đơn.'], 422);
        }
        DB::transaction(fn () => $this->truKho($pk, $d['items']));

        return response()->json(['message' => 'Đã kê đơn và trừ tồn kho.', 'record' => $this->chiTiet($pk->record_id)]);
    }

    /* ---------- Xem phiếu khám ---------- */
    private function chiTiet(int $id): PhieuKham
    {
        return PhieuKham::with([
            'thuCung.chuNuoi', 'bacSi:user_id,ho_ten', 'donThuoc.khoHang',
            'phauThuat', 'hoaDon:invoice_id,mahoadon,tongtien,trangthai',
        ])->findOrFail($id);
    }

    public function show(int $id)
    {
        return response()->json(['record' => $this->chiTiet($id)]);
    }

    /* ---------- FR-MED-03: danh mục và lịch nhắc tiêm ---------- */
    public function loaiVacXin()
    {
        $ds = LoaiVacXin::where('is_active', true)
            ->with('khoHang:item_id,ten_sanpham,soluongton,donvitinh')->orderBy('name')->get();

        return response()->json(['data' => $ds]);
    }

    public function lichNhac(Request $request)
    {
        $loc = $request->query('phan_loai');
        $ds = LichSuTiemChung::with(['thuCung.chuNuoi', 'loaiVacXin'])
            ->whereNotNull('next_due_date')->orderByDesc('vaccinated_at')->get()
            ->unique(fn ($v) => $v->pet_id . '-' . $v->vaccination_type_id) // chỉ lấy mũi mới nhất mỗi loại
            ->map(function ($v) {
                $con = (int) today()->diffInDays($v->next_due_date->copy()->startOfDay(), false);
                return [
                    'pet' => $v->thuCung?->only(['pet_id', 'mathucung', 'ten_thucung']),
                    'chu_nuoi' => $v->thuCung?->chuNuoi?->only(['ho_ten', 'phone']),
                    'vac_xin' => $v->loaiVacXin?->name,
                    'ngay_tiem' => $v->vaccinated_at,
                    'ngay_nhac' => $v->next_due_date->toDateString(),
                    'con_lai' => $con,
                    'phan_loai' => $con < 0 ? 'QUA_HAN' : ($con <= 30 ? 'SAP_DEN_HAN' : 'CON_HAN'),
                ];
            })
            ->when($loc, fn ($c) => $c->where('phan_loai', $loc))
            ->sortBy('ngay_nhac')->values();

        return response()->json(['data' => $ds]);
    }
}