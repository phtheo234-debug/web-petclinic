<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChiTietHoaDon;
use App\Models\HoaDon;
use App\Models\LongNuoi;
use App\Models\PhieuKham;
use App\Models\ThuCung;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    private const NHOM = ['PHI_KHAM', 'PHAU_THUAT', 'THUOC', 'VAC_XIN', 'LUU_TRU', 'DICH_VU_SPA', 'THUC_AN', 'DO_DUNG'];

    /** FR-STAT-01 */
    public function dashboard()
    {
        return response()->json([
            'ngay' => today()->toDateString(),
            'ca_kham_trong_ngay' => PhieuKham::whereDate('ngaykham', today())->count(),
            'thu_noi_tru' => ThuCung::where('trangthai', 'NOI_TRU')->count(),
            'long_trong' => LongNuoi::where('trangthai', 'CON_TRONG')->count(),
            'doanh_thu_trong_ngay' => (int) HoaDon::whereDate('ngaytao', today())
                ->where('trangthai', 'DA_THANH_TOAN')->sum('tongtien'),
        ]);
    }

    /** Trả về [từ, đến, kỳ trước từ, kỳ trước đến]. */
    private function khoang(array $d): array
    {
        if ($d['ky'] === 'KHOANG') {
            $tu = Carbon::parse($d['tu'])->startOfDay();
            $den = Carbon::parse($d['den'])->endOfDay();
            $n = (int) abs($tu->diffInDays($den->copy()->startOfDay())) + 1;

            return [$tu, $den, $tu->copy()->subDays($n), $tu->copy()->subDay()->endOfDay()];
        }

        $a = Carbon::parse($d['ngay'] ?? today()->toDateString());

        return match ($d['ky']) {
            'NGAY' => [
                $a->copy()->startOfDay(), $a->copy()->endOfDay(),
                $a->copy()->subDay()->startOfDay(), $a->copy()->subDay()->endOfDay(),
            ],
            'TUAN' => [
                $a->copy()->startOfWeek(Carbon::MONDAY), $a->copy()->endOfWeek(Carbon::SUNDAY),
                $a->copy()->subWeek()->startOfWeek(Carbon::MONDAY), $a->copy()->subWeek()->endOfWeek(Carbon::SUNDAY),
            ],
            'THANG' => [
                $a->copy()->startOfMonth(), $a->copy()->endOfMonth(),
                $a->copy()->subMonthNoOverflow()->startOfMonth(), $a->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'NAM' => [
                $a->copy()->startOfYear(), $a->copy()->endOfYear(),
                $a->copy()->subYear()->startOfYear(), $a->copy()->subYear()->endOfYear(),
            ],
        };
    }

    private function tong(Carbon $a, Carbon $b): array
    {
        $r = HoaDon::where('trangthai', 'DA_THANH_TOAN')->whereBetween('ngaytao', [$a, $b])
            ->selectRaw('COALESCE(SUM(tongtien), 0) AS t, COUNT(*) AS n')->first();

        return [(int) $r->t, (int) $r->n];
    }

    /** FR-STAT-02: báo cáo doanh thu, chỉ tính hóa đơn DA_THANH_TOAN (BR-07). */
    public function revenue(Request $request)
    {
        $d = $request->validate([
            'ky' => ['required', Rule::in(['NGAY', 'TUAN', 'THANG', 'NAM', 'KHOANG'])],
            'ngay' => 'nullable|date_format:Y-m-d',
            'tu' => 'required_if:ky,KHOANG|nullable|date_format:Y-m-d',
            'den' => 'required_if:ky,KHOANG|nullable|date_format:Y-m-d|after_or_equal:tu',
        ], [
            'ky.required' => 'Vui lòng chọn kỳ báo cáo.',
            'ky.in' => 'Kỳ báo cáo không hợp lệ.',
            '*.date_format' => 'Ngày phải đúng định dạng YYYY-MM-DD.',
            'tu.required_if' => 'Vui lòng chọn ngày bắt đầu.',
            'den.required_if' => 'Vui lòng chọn ngày kết thúc.',
            'den.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        [$tu, $den, $truocTu, $truocDen] = $this->khoang($d);

        if (abs($tu->diffInDays($den)) > 731) {
            return response()->json(['message' => 'Khoảng thời gian báo cáo tối đa 2 năm.'], 422);
        }

        [$doanhThu, $soHoaDon] = $this->tong($tu, $den);
        [$doanhThuTruoc, $soHoaDonTruoc] = $this->tong($truocTu, $truocDen);

        $cc = ChiTietHoaDon::join('hoa_don', 'hoa_don.invoice_id', '=', 'chi_tiet_hoa_don.invoice_id')
            ->where('hoa_don.trangthai', 'DA_THANH_TOAN')->whereBetween('hoa_don.ngaytao', [$tu, $den])
            ->groupBy('chi_tiet_hoa_don.loai_chiphi')
            ->selectRaw('chi_tiet_hoa_don.loai_chiphi AS loai, SUM(chi_tiet_hoa_don.thanhtien) AS t')
            ->pluck('t', 'loai');
        $coCau = collect(self::NHOM)->map(fn ($l) => ['loai' => $l, 'so_tien' => (int) $cc->get($l, 0)])->values();

        $theoThang = abs($tu->diffInDays($den)) > 62;
        $fmt = $theoThang ? '%Y-%m' : '%Y-%m-%d';
        $rows = HoaDon::where('trangthai', 'DA_THANH_TOAN')->whereBetween('ngaytao', [$tu, $den])
            ->selectRaw("DATE_FORMAT(ngaytao, '{$fmt}') AS k, SUM(tongtien) AS t, COUNT(*) AS n")
            ->groupBy('k')->orderBy('k')->get()->keyBy('k');

        $chuoi = [];
        if (!$theoThang) {
            for ($c = $tu->copy()->startOfDay(); $c->lte($den); $c->addDay()) {
                $r = $rows->get($c->format('Y-m-d'));
                $chuoi[] = ['nhan' => $c->format('d/m'), 'doanh_thu' => (int) ($r->t ?? 0), 'so_hoa_don' => (int) ($r->n ?? 0)];
            }
        } else {
            for ($c = $tu->copy()->startOfMonth(); $c->lte($den); $c->addMonthNoOverflow()) {
                $r = $rows->get($c->format('Y-m'));
                $chuoi[] = ['nhan' => $c->format('m/Y'), 'doanh_thu' => (int) ($r->t ?? 0), 'so_hoa_don' => (int) ($r->n ?? 0)];
            }
        }

        return response()->json([
            'ky' => $d['ky'],
            'tu' => $tu->toDateString(),
            'den' => $den->toDateString(),
            'doanh_thu' => $doanhThu,
            'so_hoa_don' => $soHoaDon,
            'so_ca_kham' => PhieuKham::whereBetween('ngaykham', [$tu, $den])->count(),
            'ky_truoc' => [
                'tu' => $truocTu->toDateString(), 'den' => $truocDen->toDateString(),
                'doanh_thu' => $doanhThuTruoc, 'so_hoa_don' => $soHoaDonTruoc,
            ],
            'tang_truong' => $doanhThuTruoc > 0 ? round(($doanhThu - $doanhThuTruoc) / $doanhThuTruoc * 100, 1) : null,
            'theo_thang' => $theoThang,
            'chuoi' => $chuoi,
            'co_cau' => $coCau,
        ]);
    }
}