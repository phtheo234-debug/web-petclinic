<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LichHenKhach;
use App\Models\LichSuDiem;
use App\Models\ThuCung;
use App\Services\DichVuDatLich;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function pets(Request $request)
    {
        $ds = ThuCung::where('owner_id', $request->user()->owner_id)->orderBy('pet_id')
            ->get(['pet_id', 'mathucung', 'ten_thucung', 'loai', 'giong', 'cannang', 'trangthai']);

        return response()->json(['data' => $ds]);
    }

    private function dong(LichHenKhach $b): array
    {
        return [
            'id' => $b->id,
            'ma_lich_hen' => $b->ma_lich_hen,
            'ten_thucung' => $b->thuCung?->ten_thucung,
            'ngay_hen' => $b->ngay_hen->toDateString(),
            'gio_bat_dau' => $b->gio_bat_dau,
            'loai_dich_vu' => $b->loai_dich_vu,
            'trang_thai' => $b->trang_thai,
            'han_huy' => DichVuDatLich::hanHuy($b)->format('H:i d/m/Y'),
            'co_the_huy' => DichVuDatLich::choPhepHuy($b),
        ];
    }

    public function bookings(Request $request)
    {
        $ds = LichHenKhach::with('thuCung:pet_id,ten_thucung')->where('owner_id', $request->user()->owner_id)
            ->orderByDesc('ngay_hen')->orderBy('gio_bat_dau')->limit(100)->get();

        return response()->json(['data' => $ds->map(fn ($b) => $this->dong($b))->values()]);
    }

    /** FR-CUS-03: đặt lịch theo khung giờ, gắn account_id. */
    public function storeBooking(Request $request)
    {
        $d = $request->validate([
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
            'ngay_hen.after' => 'Ngày hẹn phải từ sau ngày mai.',
            'ngay_hen.required' => 'Vui lòng chọn ngày hẹn.',
            'gio_bat_dau.required' => 'Vui lòng chọn khung giờ.',
        ]);

        $acc = $request->user()->load('chuNuoi');
        $d['phone'] = $acc->phone;
        $d['ho_ten'] = $acc->chuNuoi?->ho_ten;

        $b = DichVuDatLich::tao($d, $acc->account_id);

        return response()->json([
            'message' => 'Đặt lịch thành công. Mã lịch hẹn: ' . $b->ma_lich_hen . '.',
            'booking' => $this->dong($b),
        ], 201);
    }

    /** FR-CUS-04: hủy theo mốc hạn 17:00 ngày liền trước. */
    public function cancel(Request $request, int $id)
    {
        $b = LichHenKhach::where('id', $id)->where('owner_id', $request->user()->owner_id)->first();
        if (!$b) {
            return response()->json(['message' => 'Không tìm thấy lịch hẹn.'], 404);
        }

        DichVuDatLich::huy($b);

        return response()->json(['message' => 'Đã hủy lịch hẹn ' . $b->ma_lich_hen . '.']);
    }

    /** FR-CUS-05 */
    public function points(Request $request)
    {
        $acc = $request->user();

        $ls = LichSuDiem::with('hoaDon:invoice_id,mahoadon,tongtien')->where('account_id', $acc->account_id)
            ->orderByDesc('id')->limit(100)->get()->map(fn ($x) => [
                'ngay' => $x->ngaytao, 'diem' => $x->diem, 'ghi_chu' => $x->ghi_chu,
                'mahoadon' => $x->hoaDon?->mahoadon, 'tongtien' => $x->hoaDon?->tongtien,
            ]);

        return response()->json(['diem_tich_luy' => (int) $acc->diem_tich_luy, 'lich_su' => $ls]);
    }
}