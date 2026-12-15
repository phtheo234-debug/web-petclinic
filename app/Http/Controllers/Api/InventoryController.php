<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KhoHang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public const KHO = ['THUOC', 'VAC_XIN', 'THUC_AN', 'DO_DUNG'];
    public const NGUONG = 5; // ngưỡng cảnh báo cố định (BR-08)

    private function tim($query, string $q)
    {
        return $query->when($q !== '', fn ($x) => $x->where(
            fn ($y) => $y->where('masanpham', 'like', "%{$q}%")->orWhere('ten_sanpham', 'like', "%{$q}%")
        ));
    }

    public function index(Request $request)
    {
        $dm = $request->query('danhmuc');
        $q = trim((string) $request->query('q'));

        $ds = $this->tim(
            KhoHang::whereIn('danhmuc', in_array($dm, self::KHO, true) ? [$dm] : self::KHO),
            $q
        )->orderBy('danhmuc')->orderBy('ten_sanpham')->get();

        return response()->json(['data' => $ds, 'nguong' => self::NGUONG]);
    }

    public function spaIndex(Request $request)
    {
        $ds = $this->tim(KhoHang::where('danhmuc', 'DICH_VU_SPA'), trim((string) $request->query('q')))
            ->orderBy('ten_sanpham')->get();

        return response()->json(['data' => $ds]);
    }

    public function export(Request $request)
    {
        $d = $request->validate([
            'medicine_id' => 'required|integer',
            'required_qty' => 'required|integer|min:1',
        ], [
            'required_qty.min' => 'Số lượng xuất phải từ 1 trở lên.',
            'required_qty.required' => 'Vui lòng nhập số lượng xuất.',
        ]);

        $kq = DB::transaction(function () use ($d) {
            $item = KhoHang::lockForUpdate()->find($d['medicine_id']);

            if (!$item) {
                return ['loi' => 'Không tìm thấy mặt hàng.', 'ma' => 404];
            }
            if ($item->danhmuc === 'DICH_VU_SPA') {
                return ['loi' => 'Dịch vụ Spa không quản lý tồn kho, không thể xuất kho.', 'ma' => 400];
            }
            if ($item->khongDuocSuDung()) {
                return ['loi' => 'Sản phẩm đã hết hạn hoặc còn dưới 15 ngày hạn sử dụng, không được xuất.', 'ma' => 400];
            }
            if ($item->soluongton < $d['required_qty']) {
                return ['loi' => "Tồn kho không đủ (còn {$item->soluongton} {$item->donvitinh}).", 'ma' => 400];
            }

            $item->soluongton -= $d['required_qty'];
            $item->save();

            return ['item' => $item];
        });

        if (isset($kq['loi'])) {
            return response()->json(['message' => $kq['loi']], $kq['ma']);
        }

        return response()->json([
            'message' => 'Đã xuất kho. Tồn còn lại: ' . $kq['item']->soluongton . ' ' . $kq['item']->donvitinh . '.',
            'item' => $kq['item'],
        ]);
    }

    /** Sản phẩm còn dưới 3 tháng hạn sử dụng (kể cả đã hết hạn) mà vẫn còn tồn. */
    public function hetHan()
    {
        $moc = today()->addMonthsNoOverflow(3);

        $ds = KhoHang::whereIn('danhmuc', self::KHO)->whereNotNull('han_su_dung')
            ->whereDate('han_su_dung', '<=', $moc)->where('soluongton', '>', 0)
            ->orderBy('han_su_dung')->get()
            ->map(function ($k) {
                $han = \Carbon\Carbon::parse($k->han_su_dung)->startOfDay();
                $con = (int) today()->diffInDays($han, false);

                return [
                    'item_id' => $k->item_id, 'masanpham' => $k->masanpham, 'ten_sanpham' => $k->ten_sanpham,
                    'danhmuc' => $k->danhmuc, 'donvitinh' => $k->donvitinh, 'soluongton' => $k->soluongton,
                    'han_su_dung' => $han->toDateString(), 'con_lai' => $con,
                    'tinh_trang' => $con < 0 ? 'DA_HET_HAN' : ($con < KhoHang::NGAY_CAM_DUNG ? 'KHONG_DUOC_DUNG' : 'SAP_HET_HAN'),
                ];
            })->values();

        return response()->json(['data' => $ds, 'ngay_cam_dung' => KhoHang::NGAY_CAM_DUNG]);
    }

    public function canhBao()
    {
        $nhom = KhoHang::whereIn('danhmuc', self::KHO)
            ->where('soluongton', '<=', self::NGUONG)
            ->orderBy('soluongton')->get()->groupBy('danhmuc');

        $kho = collect(self::KHO)->map(function ($dm) use ($nhom) {
            $it = $nhom->get($dm, collect());

            return [
                'danhmuc' => $dm,
                'so_mat_hang' => $it->count(),
                'items' => $it->map->only(['item_id', 'masanpham', 'ten_sanpham', 'donvitinh', 'soluongton'])->values(),
            ];
        })->values();

        return response()->json([
            'nguong' => self::NGUONG,
            'tong' => $kho->sum('so_mat_hang'),
            'data' => $kho,
        ]);
    }
}