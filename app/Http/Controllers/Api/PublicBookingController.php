<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChuNuoi;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Services\DichVuDatLich;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicBookingController extends Controller
{
    private function phoneHopLe(?string $phone): bool
    {
        return (bool) preg_match('/^\d{9,15}$/', (string) $phone);
    }

    public function owners(Request $request)
    {
        $phone = (string) $request->query('phone');
        if (!$this->phoneHopLe($phone)) {
            return response()->json(['message' => 'Số điện thoại gồm 9–15 chữ số.'], 422);
        }

        $o = ChuNuoi::with('thuCung:pet_id,owner_id,mathucung,ten_thucung,loai,giong')
            ->where('phone', $phone)
            ->first();

        return response()->json([
            'found' => (bool) $o,
            'owner' => $o?->only(['ho_ten']),
            'pets' => $o ? $o->thuCung->map->only(['pet_id', 'mathucung', 'ten_thucung', 'loai', 'giong'])->values() : [],
        ]);
    }

    public function spa()
    {
        return response()->json([
            'data' => KhoHang::where('danhmuc', 'DICH_VU_SPA')
                ->orderBy('ten_sanpham')
                ->get(['item_id', 'ten_sanpham', 'donvitinh', 'dongia']),
        ]);
    }

    public function slots(Request $request)
    {
        $d = $request->validate([
            'ngay_hen' => 'required|date_format:Y-m-d|after:tomorrow',
        ], [
            'ngay_hen.after' => 'Ngày hẹn phải từ sau ngày mai.',
        ]);

        return response()->json([
            'suc_chua' => DichVuDatLich::SUC_CHUA,
            'data' => DichVuDatLich::slots($d['ngay_hen']),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'phone' => 'required|digits_between:9,15',
            'ho_ten' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:120',
            'diachi' => 'nullable|string|max:255',
            'pet_id' => 'nullable|integer',
            'pet' => 'nullable|array',
            'pet.ten_thucung' => 'nullable|string|max:100',
            'pet.loai' => 'nullable|string|max:50',
            'pet.giong' => 'nullable|string|max:100',
            'pet.cannang' => 'nullable|numeric|min:0.1|max:999',
            'loai_dich_vu' => ['required', Rule::in(['MEDICAL', 'SPA', 'BOTH'])],
            'spa_ids' => 'nullable|array',
            'spa_ids.*' => 'integer',
            'ngay_hen' => 'required|date_format:Y-m-d|after:tomorrow',
            'ca_hen' => ['required', Rule::in(['SANG', 'CHIEU'])],
            'gio_bat_dau' => 'required|string|max:5',
            'ghi_chu_kham' => 'nullable|string|max:500',
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.digits_between' => 'Số điện thoại gồm 9–15 chữ số.',
            'ngay_hen.after' => 'Ngày hẹn phải từ sau ngày mai.',
            'ngay_hen.required' => 'Vui lòng chọn ngày hẹn.',
            'gio_bat_dau.required' => 'Vui lòng chọn khung giờ.',
        ]);

        $b = DichVuDatLich::tao($d);

        return response()->json([
            'message' => 'Đặt lịch thành công. Lịch hẹn đã được xác nhận tự động.',
            'booking' => [
                'ma_lich_hen' => $b->ma_lich_hen,
                'ten_thucung' => $b->thuCung->ten_thucung,
                'ngay_hen' => $b->ngay_hen->toDateString(),
                'gio_bat_dau' => $b->gio_bat_dau,
                'loai_dich_vu' => $b->loai_dich_vu,
                'han_huy' => DichVuDatLich::hanHuy($b)->format('H:i d/m/Y'),
            ],
        ], 201);
    }

    public function lookup(Request $request)
    {
        $phone = (string) $request->query('phone');
        if (!$this->phoneHopLe($phone)) {
            return response()->json(['message' => 'Số điện thoại gồm 9–15 chữ số.'], 422);
        }

        $o = ChuNuoi::where('phone', $phone)->first();
        $ds = $o
            ? LichHenKhach::with('thuCung:pet_id,mathucung,ten_thucung')
                ->where('owner_id', $o->owner_id)
                ->whereDate('ngay_hen', '>=', today()->subDays(30))
                ->orderByDesc('ngay_hen')
                ->orderBy('gio_bat_dau')
                ->get()
            : collect();

        return response()->json([
            'data' => $ds->map(fn ($b) => [
                'ma_lich_hen' => $b->ma_lich_hen,
                'ten_thucung' => $b->thuCung?->ten_thucung,
                'ngay_hen' => $b->ngay_hen->toDateString(),
                'gio_bat_dau' => $b->gio_bat_dau,
                'loai_dich_vu' => $b->loai_dich_vu,
                'trang_thai' => $b->trang_thai,
                'han_huy' => DichVuDatLich::hanHuy($b)->format('H:i d/m/Y'),
                'co_the_huy' => DichVuDatLich::choPhepHuy($b),
            ])->values(),
        ]);
    }

    public function cancel(Request $request)
    {
        $d = $request->validate([
            'phone' => 'required|digits_between:9,15',
            'ma_lich_hen' => 'required|string|max:20',
        ]);

        // Đối chiếu khớp SĐT chủ nuôi, không tiết lộ lịch của người khác
        $b = LichHenKhach::where('ma_lich_hen', $d['ma_lich_hen'])
            ->whereHas('chuNuoi', fn ($q) => $q->where('phone', $d['phone']))
            ->first();

        if (!$b) {
            return response()->json(['message' => 'Không tìm thấy lịch hẹn phù hợp với số điện thoại này.'], 404);
        }

        DichVuDatLich::huy($b);

        return response()->json(['message' => 'Đã hủy lịch hẹn ' . $b->ma_lich_hen . '.']);
    }
}