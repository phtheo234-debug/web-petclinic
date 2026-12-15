<?php

namespace App\Http\Controllers;

use App\Models\HangDoiKham;
use App\Models\HoaDon;
use App\Models\LichHenKhach;
use App\Models\KhoHang;
use App\Models\LuotDichVuSpa;
use App\Models\LuotLuuTru;
use App\Models\PhieuKham;
use App\Models\ThuCung;
use App\Services\DichVuThanhToan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private function pttt(): array
    {
        return ['required', Rule::in(['TIEN_MAT', 'CHUYEN_KHOAN', 'THE'])];
    }

    private const THONG_BAO = [
        'phuongthucthanhtoan.required' => 'Vui lòng chọn phương thức thanh toán.',
        'phuongthucthanhtoan.in' => 'Phương thức thanh toán không hợp lệ.',
        'items.*.soluong.min' => 'Số lượng phải từ 1 trở lên.',
        'items.*.soluong.integer' => 'Số lượng phải là số nguyên.',
        'items.required' => 'Giỏ hàng đang trống.',
        'items.min' => 'Giỏ hàng đang trống.',
    ];

    /** FR-BILL-01: danh sách thú đủ điều kiện thanh toán. */
    public function eligiblePets()
    {
        $ids = PhieuKham::whereNull('invoice_id')->where('huong_xuly', '!=', 'TRANSFER')->pluck('pet_id')
            ->merge(LuotLuuTru::whereNull('invoice_id')->pluck('pet_id'))
            ->merge(LuotDichVuSpa::whereNull('invoice_id')->pluck('pet_id'))
            ->unique()->values();

        $ds = ThuCung::with('chuNuoi')->whereIn('pet_id', $ids)
            ->whereNotIn('trangthai', ['DA_XUAT_VIEN', 'CHUYEN_VIEN'])->get()
            ->reject(fn ($p) => DichVuThanhToan::lyDoChan($p) !== null || empty(DichVuThanhToan::tongHop($p)['dong']))
            ->map(fn ($p) => [
                'pet_id' => $p->pet_id,
                'mathucung' => $p->mathucung,
                'ten_thucung' => $p->ten_thucung,
                'loai' => $p->loai,
                'trangthai' => $p->trangthai,
                'chu_nuoi' => $p->chuNuoi?->only(['ho_ten', 'phone']),
            ])->values();

        return response()->json(['data' => $ds]);
    }

    /** FR-BILL-01: bảng kê xem trước chi phí. */
    public function preview(int $petId)
    {
        $pet = ThuCung::with(['chuNuoi', 'longNuoi'])->findOrFail($petId);
        if ($ly = DichVuThanhToan::lyDoChan($pet)) {
            return response()->json(['message' => $ly], 422);
        }
        $tg = DichVuThanhToan::tongHop($pet);
        $dong = collect($tg['dong'])->map(fn ($d) => $d + ['thanhtien' => $d['sl'] * $d['gia']])->values();

        return response()->json([
            'pet' => $pet,
            'dong' => $dong,
            'tong' => $dong->sum('thanhtien'),
            'phieu' => $tg['phieu']->map->only(['record_id', 'ngaykham', 'huong_xuly', 'chandoan'])->values(),
            'danh_muc' => KhoHang::whereIn('danhmuc', DichVuThanhToan::NGOAI_KHAM)->orderBy('danhmuc')->orderBy('ten_sanpham')
                ->get(['item_id', 'ten_sanpham', 'danhmuc', 'donvitinh', 'dongia', 'soluongton']),
        ]);
    }

    /** FR-BILL-02: POST /api/v1/payment/checkout */
    public function checkout(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'phuongthucthanhtoan' => $this->pttt(),
            'items' => 'nullable|array',
            'items.*.item_id' => 'required|integer',
            'items.*.soluong' => 'nullable|integer|min:1|max:99',
        ], self::THONG_BAO);

        $hd = DichVuThanhToan::checkout($d['pet_id'], $d['items'] ?? [], $d['phuongthucthanhtoan']);

        return response()->json([
            'message' => 'Đã lập hóa đơn ' . $hd->mahoadon . ($hd->thuCung?->trangthai === 'DA_XUAT_VIEN' ? ' và hoàn tất xuất viện.' : '.'),
            'invoice' => $hd,
        ], 201);
    }

    public function visitCheckout(Request $request)
    {
        $d = $request->validate([
            'record_id' => 'required|exists:phieu_kham,record_id',
            'phuongthucthanhtoan' => $this->pttt(),
        ], self::THONG_BAO);

        $hd = DichVuThanhToan::thuLuotKham($d['record_id'], $d['phuongthucthanhtoan']);

        return response()->json(['message' => 'Đã lập hóa đơn ' . $hd->mahoadon . '.', 'invoice' => $hd], 201);
    }

    public function posCheckout(Request $request)
    {
        $d = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.soluong' => 'required|integer|min:1|max:999',
            'phuongthucthanhtoan' => $this->pttt(),
            'pet_id' => 'nullable|integer',
            'phone' => 'nullable|digits_between:9,15',
        ], self::THONG_BAO);

        $hd = DichVuThanhToan::banLe($d['items'], $d['phuongthucthanhtoan'], $d['pet_id'] ?? null, $d['phone'] ?? null);

        return response()->json(['message' => 'Đã lập hóa đơn ' . $hd->mahoadon . '.', 'invoice' => $hd], 201);
    }

    /** Thanh toán trước, khám sau: các ca đang ở hàng đợi chưa thu phí khám. */
    public function prepayCandidates()
    {
        $ds = HangDoiKham::with('thuCung.chuNuoi')
            ->whereIn('trangthai', ['CHO_DONG_PHI', 'CHO_KHAM', 'DANG_KHAM'])->whereNull('invoice_id')
            ->orderBy('created_at')->get();

        $hen = LichHenKhach::whereIn('queue_id', $ds->pluck('queue_id'))
            ->where('trang_thai', 'DA_XAC_NHAN')->get()->keyBy('queue_id');

        $kq = $ds->map(function ($h) use ($hen) {
            $b = $hen->get($h->queue_id);

            return [
                'queue_id' => $h->queue_id,
                'trangthai' => $h->trangthai,
                'pet' => $h->thuCung?->only(['pet_id', 'mathucung', 'ten_thucung', 'loai']),
                'chu_nuoi' => $h->thuCung?->chuNuoi?->only(['ho_ten', 'phone']),
                'phi' => DichVuThanhToan::PHI_KHAM,
                'lich_hen' => $b ? ['ngay_hen' => $b->ngay_hen->toDateString(), 'gio_bat_dau' => $b->gio_bat_dau] : null,
                'sap_xep' => $b
                    ? $b->ngay_hen->toDateString() . ' ' . ($b->gio_bat_dau ?: '00:00')
                    : $h->created_at->format('Y-m-d H:i'),
            ];
        })->sortBy('sap_xep')->values();

        return response()->json(['data' => $kq]);
    }

    public function prepay(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'phuongthucthanhtoan' => $this->pttt(),
        ], self::THONG_BAO);

        $hd = DichVuThanhToan::thuTruocPhiKham($d['pet_id'], $d['phuongthucthanhtoan']);

        return response()->json(['message' => 'Đã thu trước phí khám, hóa đơn ' . $hd->mahoadon . '.', 'invoice' => $hd], 201);
    }

    /** Tra cứu lịch sử hóa đơn. */
    public function invoices(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $ds = HoaDon::with(['thuCung:pet_id,mathucung,ten_thucung', 'chuNuoi:owner_id,ho_ten,phone'])
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('mahoadon', 'like', "%{$q}%")
                ->orWhereHas('thuCung', fn ($p) => $p->where('mathucung', 'like', "%{$q}%")->orWhere('ten_thucung', 'like', "%{$q}%"))
                ->orWhereHas('chuNuoi', fn ($o) => $o->where('phone', 'like', "%{$q}%"))))
            ->when($request->query('from'), fn ($x, $v) => $x->whereDate('ngaytao', '>=', $v))
            ->when($request->query('to'), fn ($x, $v) => $x->whereDate('ngaytao', '<=', $v))
            ->orderByDesc('invoice_id')->limit(100)->get();

        return response()->json(['data' => $ds]);
    }

    public function invoice(int $id)
    {
        return response()->json([
            'invoice' => HoaDon::with(['chiTiet', 'thuCung', 'chuNuoi', 'lichSuDiem'])->findOrFail($id),
        ]);
    }
}