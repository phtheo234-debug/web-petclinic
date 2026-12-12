<?php

namespace App\Http\Controllers;

use App\Models\HangDoiKham;
use App\Models\LichHenKhach;
use App\Models\ThuCung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    public function index()
    {
        $ds = HangDoiKham::with('thuCung.chuNuoi')
            ->whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])
            ->whereNotIn('queue_id', LichHenKhach::whereNotNull('queue_id')
                ->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->select('queue_id'))
            ->get();

        $coHen = LichHenKhach::whereIn('queue_id', $ds->pluck('queue_id'))->pluck('queue_id')->flip();

        $kq = $ds->map(function ($h) use ($coHen) {
            $uuTien = $h->ghi_chu || $h->ghi_chu_tiep_nhan || $coHen->has($h->queue_id);
            return [
                'diem' => $h->trangthai === 'DANG_KHAM' ? 0 : ($uuTien ? 1 : 2),
                'queue_id' => $h->queue_id,
                'trangthai' => $h->trangthai,
                'ghi_chu' => $h->ghi_chu,
                'ghi_chu_tiep_nhan' => $h->ghi_chu_tiep_nhan,
                'co_lich_hen' => $coHen->has($h->queue_id),
                'da_thu_phi' => (bool) $h->invoice_id,
                'den_luc' => $h->created_at,
                'pet' => $h->thuCung?->only(['pet_id', 'mathucung', 'ten_thucung', 'loai', 'giong', 'cannang']),
                'chu_nuoi' => $h->thuCung?->chuNuoi?->only(['ho_ten', 'phone']),
            ];
        })->sortBy([['diem', 'asc'], ['den_luc', 'asc']])->values();

        return response()->json(['data' => $kq]);
    }

    /** Thêm thú cưng tái khám; nếu đã trong hàng đợi thì chỉ cập nhật ghi chú. */
    public function them(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'ghi_chu' => 'nullable|string|max:500',
        ], ['pet_id.required' => 'Vui lòng chọn thú cưng.']);

        $h = DB::transaction(function () use ($d, $request) {
            $dangCho = HangDoiKham::where('pet_id', $d['pet_id'])
                ->whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])
                ->whereNotIn('queue_id', LichHenKhach::whereNotNull('queue_id')
                    ->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->select('queue_id'))
                ->lockForUpdate()->first();

            if ($dangCho) {
                if (array_key_exists('ghi_chu', $d)) {
                    $dangCho->update(['ghi_chu' => $d['ghi_chu']]);
                }
                return [$dangCho, false];
            }

            return [HangDoiKham::create([
                'pet_id' => $d['pet_id'],
                'created_by' => $request->user()->user_id,
                'ghi_chu' => $d['ghi_chu'] ?? null,
                'trangthai' => 'CHO_KHAM',
            ]), true];
        });

        return response()->json([
            'message' => $h[1] ? 'Đã thêm vào hàng đợi khám.' : 'Thú cưng đã có trong hàng đợi, đã cập nhật ghi chú.',
            'queue' => $h[0],
        ], $h[1] ? 201 : 200);
    }

    public function capNhatGhiChu(Request $request, int $id)
    {
        $d = $request->validate(['ghi_chu' => 'nullable|string|max:500']);
        $h = HangDoiKham::findOrFail($id);
            if (LichHenKhach::where('queue_id', $id)->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->exists()) {
                return ['loi' => 'Chưa đến ngày hẹn của ca này.', 'ma' => 422];
            }

        if ($h->trangthai === 'DA_KHAM') {
            return response()->json(['message' => 'Ca này đã khám xong.'], 422);
        }

        $h->update(['ghi_chu' => $d['ghi_chu'] ?? null]);

        return response()->json(['message' => 'Đã cập nhật ghi chú.', 'queue' => $h]);
    }

    /** Chỉ tối đa 1 ca DANG_KHAM tại một thời điểm (BR-04). */
    public function batDau(int $id)
    {
        $ketQua = DB::transaction(function () use ($id) {
            // Khóa toàn bộ ca đang hoạt động để tránh hai bác sĩ bấm cùng lúc
            HangDoiKham::whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])->lockForUpdate()->get();

            $h = HangDoiKham::findOrFail($id);
            if (LichHenKhach::where('queue_id', $id)->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->exists()) {
                return ['loi' => 'Chưa đến ngày hẹn của ca này.', 'ma' => 422];
            }

            if (HangDoiKham::where('trangthai', 'DANG_KHAM')->where('queue_id', '!=', $id)->exists()) {
                return ['loi' => 'Đang có một thú cưng khác ở trạng thái đang khám. Hãy lưu phiếu khám hiện tại trước khi nhận ca kế tiếp.', 'ma' => 409];
            }
            if ($h->trangthai === 'DA_KHAM') {
                return ['loi' => 'Ca này đã khám xong.', 'ma' => 422];
            }

            $h->update(['trangthai' => 'DANG_KHAM']);

            return ['queue' => $h, 'pet' => ThuCung::with('chuNuoi')->find($h->pet_id)];
        });

        if (isset($ketQua['loi'])) {
            return response()->json(['message' => $ketQua['loi']], $ketQua['ma']);
        }

        return response()->json(['message' => 'Đã bắt đầu ca khám.'] + $ketQua);
    }

    /** Nhân viên hủy ca khám đang chờ (chưa bắt đầu). */
    public function huy(int $id)
    {
        $loi = DB::transaction(function () use ($id) {
            $h = HangDoiKham::lockForUpdate()->findOrFail($id);

            if ($h->trangthai !== 'CHO_KHAM') {
                return 'Chỉ hủy được ca đang chờ khám. Ca đang khám hoặc đã khám xong không thể hủy.';
            }
            if ($h->invoice_id) {
                return 'Ca này đã thu phí khám trước nên không thể hủy. Hãy hoàn tất lượt khám.';
            }

            // Lịch hẹn liên kết (nếu có) được hủy theo để trả lại khung giờ
            LichHenKhach::where('queue_id', $id)->where('trang_thai', 'DA_XAC_NHAN')
                ->update(['trang_thai' => 'DA_HUY', 'huy_luc' => now()]);
            LichHenKhach::where('queue_id', $id)->update(['queue_id' => null]);
            $h->delete();

            return null;
        });

        if ($loi) {
            return response()->json(['message' => $loi], 422);
        }

        return response()->json(['message' => 'Đã hủy ca khám khỏi hàng đợi.']);
    }
}