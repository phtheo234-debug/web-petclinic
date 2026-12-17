<?php

namespace App\Http\Controllers;

use App\Models\HangDoiKham;
use App\Models\LichHenKhach;
use App\Models\ThuCung;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    private function hangDoiHenTuongLai()
    {
        return LichHenKhach::whereNotNull('queue_id')->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '>', today())->select('queue_id');
    }

    public function index()
    {
        $ds = HangDoiKham::with('thuCung.chuNuoi')
            ->whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])
            ->whereNotIn('queue_id', $this->hangDoiHenTuongLai())->get();

        $hen = LichHenKhach::whereIn('queue_id', $ds->pluck('queue_id'))
            ->where('trang_thai', 'DA_XAC_NHAN')->get()->keyBy('queue_id');
        $now = now();

        $kq = $ds->map(function ($h) use ($hen, $now) {
            $b = $hen->get($h->queue_id);
            if ($h->trangthai === 'DANG_KHAM') {
                $nhom = 0; $khoa = $h->updated_at?->timestamp ?? 0;
            } elseif ($h->day_cuoi_luc) {
                $nhom = 2;
                $khoa = $h->day_cuoi_luc->getTimestamp() + ((int) $h->day_cuoi_luc->format('u') / 1000000);
            } elseif ($b) {
                $nhom = 1;
                $gio = Carbon::parse($b->ngay_hen->toDateString() . ' ' . ($b->gio_bat_dau ?: '00:00'));
                $khoa = $gio->timestamp; // lịch hẹn: theo giờ hẹn
            } else {
                $nhom = 1;
                $khoa = $h->created_at?->timestamp ?? 0; // không hẹn: theo giờ tiếp nhận
            }

            return [
                'nhom' => $nhom, 'khoa' => $khoa, 'queue_id' => $h->queue_id, 'trangthai' => $h->trangthai,
                'ghi_chu' => $h->ghi_chu, 'ghi_chu_tiep_nhan' => $h->ghi_chu_tiep_nhan,
                'co_lich_hen' => (bool) $b, 'gio_hen' => $b?->gio_bat_dau, 'da_thu_phi' => (bool) $h->invoice_id,
                'da_day_cuoi' => (bool) $h->day_cuoi_luc,
                'den_luc' => $h->created_at,
                'pet' => $h->thuCung?->only(['pet_id', 'mathucung', 'ten_thucung', 'loai', 'giong', 'cannang']),
                'chu_nuoi' => $h->thuCung?->chuNuoi?->only(['ho_ten', 'phone']),
            ];
        })->sortBy([['nhom', 'asc'], ['khoa', 'asc']])->values();

        return response()->json(['data' => $kq]);
    }

    public function them(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'ghi_chu' => 'nullable|string|max:500',
        ], ['pet_id.required' => 'Vui lòng chọn thú cưng.']);

        $h = DB::transaction(function () use ($d, $request) {
            $dangCho = HangDoiKham::where('pet_id', $d['pet_id'])
                ->whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])
                ->whereNotIn('queue_id', $this->hangDoiHenTuongLai())->lockForUpdate()->first();

            if ($dangCho) {
                if (array_key_exists('ghi_chu', $d)) $dangCho->update(['ghi_chu' => $d['ghi_chu']]);
                return [$dangCho, false];
            }

            return [HangDoiKham::create([
                'pet_id' => $d['pet_id'], 'created_by' => $request->user()->user_id,
                'ghi_chu' => $d['ghi_chu'] ?? null, 'trangthai' => 'CHO_KHAM',
            ]), true];
        });

        return response()->json([
            'message' => $h[1] ? 'Đã thêm vào hàng đợi khám.' : 'Thú cưng đã có trong hàng đợi, đã cập nhật ghi chú.',
            'queue' => $h[0],
        ], $h[1] ? 201 : 200);
    }

    public function dangKy(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'ghi_chu_tiep_nhan' => 'nullable|string|max:500',
        ], ['pet_id.required' => 'Vui lòng chọn thú cưng.']);

        $kq = DB::transaction(function () use ($d, $request) {
            $dang = HangDoiKham::where('pet_id', $d['pet_id'])
                ->whereIn('trangthai', ['CHO_DONG_PHI', 'CHO_KHAM', 'DANG_KHAM'])
                ->whereNotIn('queue_id', $this->hangDoiHenTuongLai())->lockForUpdate()->first();

            if ($dang) return [$dang, false];

            return [HangDoiKham::create([
                'pet_id' => $d['pet_id'], 'created_by' => $request->user()->user_id,
                'ghi_chu_tiep_nhan' => $d['ghi_chu_tiep_nhan'] ?? null, 'trangthai' => 'CHO_DONG_PHI',
            ]), true];
        });

        return response()->json([
            'message' => $kq[1] ? 'Đã đăng ký khám, chờ thu phí khám trước.' : 'Thú cưng đã có lượt khám đang xử lý.',
            'queue' => $kq[0],
        ], $kq[1] ? 201 : 200);
    }

    /** Hủy lượt đăng ký khám khi chưa thu phí và chưa vào hàng đợi. */
    public function huyDangKy(int $id)
    {
        $ketQua = DB::transaction(function () use ($id) {
            $h = HangDoiKham::lockForUpdate()->findOrFail($id);

            if ($h->trangthai !== 'CHO_DONG_PHI') {
                return 'Chỉ được hủy lượt đăng ký khi đang ở trạng thái chờ đóng phí.';
            }

            if ($h->invoice_id) {
                return 'Lượt đăng ký đã phát sinh hóa đơn, không thể hủy tại đây.';
            }

            // Giữ nguyên lịch hẹn, chỉ gỡ liên kết đến lượt đăng ký khám bị hủy.
            LichHenKhach::where('queue_id', $id)->update(['queue_id' => null]);

            $h->delete();
            return null;
        });

        return $ketQua
            ? response()->json(['message' => $ketQua], 422)
            : response()->json(['message' => 'Đã hủy đăng ký khám.']);
    }

    public function vaoHangDoi(int $id)
    {
        $loi = DB::transaction(function () use ($id) {
            $h = HangDoiKham::lockForUpdate()->findOrFail($id);
            if ($h->trangthai !== 'CHO_DONG_PHI') return 'Chỉ đưa vào hàng đợi các ca đã đăng ký khám.';
            if (!$h->invoice_id) return 'Chưa thu phí khám trước nên chưa thể vào hàng đợi.';
            if (LichHenKhach::where('queue_id', $id)->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->exists()) {
                return 'Chưa đến ngày hẹn của ca này, chưa thể vào hàng đợi.';
            }

            $h->update(['trangthai' => 'CHO_KHAM']);
            return null;
        });

        return $loi ? response()->json(['message' => $loi], 422) : response()->json(['message' => 'Đã đưa vào hàng đợi khám.']);
    }

    public function capNhatGhiChu(Request $request, int $id)
    {
        $d = $request->validate(['ghi_chu' => 'nullable|string|max:500']);
        $h = HangDoiKham::findOrFail($id);
        if ($h->trangthai === 'DA_KHAM') return response()->json(['message' => 'Ca này đã khám xong.'], 422);
        $h->update(['ghi_chu' => $d['ghi_chu'] ?? null]);
        return response()->json(['message' => 'Đã cập nhật ghi chú.', 'queue' => $h]);
    }

    public function batDau(int $id)
    {
        $ketQua = DB::transaction(function () use ($id) {
            HangDoiKham::whereIn('trangthai', ['CHO_KHAM', 'DANG_KHAM'])->lockForUpdate()->get();
            $h = HangDoiKham::findOrFail($id);
            if (LichHenKhach::where('queue_id', $id)->where('trang_thai', 'DA_XAC_NHAN')->whereDate('ngay_hen', '>', today())->exists()) {
                return ['loi' => 'Chưa đến ngày hẹn của ca này.', 'ma' => 422];
            }
            if (HangDoiKham::where('trangthai', 'DANG_KHAM')->where('queue_id', '!=', $id)->exists()) {
                return ['loi' => 'Đang có một thú cưng khác ở trạng thái đang khám. Hãy lưu phiếu khám hiện tại trước khi nhận ca kế tiếp.', 'ma' => 409];
            }
            if ($h->trangthai === 'CHO_DONG_PHI') return ['loi' => 'Ca này chưa đóng phí khám trước, chưa vào hàng đợi.', 'ma' => 422];
            if ($h->trangthai === 'DA_KHAM') return ['loi' => 'Ca này đã khám xong.', 'ma' => 422];
            $h->update(['trangthai' => 'DANG_KHAM']);
            return ['queue' => $h, 'pet' => ThuCung::with('chuNuoi')->find($h->pet_id)];
        });

        return isset($ketQua['loi'])
            ? response()->json(['message' => $ketQua['loi']], $ketQua['ma'])
            : response()->json(['message' => 'Đã bắt đầu ca khám.'] + $ketQua);
    }

    public function dayCuoi(int $id)
    {
        $loi = DB::transaction(function () use ($id) {
            $h = HangDoiKham::lockForUpdate()->findOrFail($id);

            if ($h->trangthai !== 'CHO_KHAM') {
                return 'Chỉ chuyển xuống cuối hàng đợi đối với ca đang chờ khám.';
            }

            $h->update(['day_cuoi_luc' => now()]);
            return null;
        });

        return $loi
            ? response()->json(['message' => $loi], 422)
            : response()->json(['message' => 'Đã chuyển ca xuống cuối hàng đợi. Thông tin và hóa đơn được giữ nguyên.']);
    }
}