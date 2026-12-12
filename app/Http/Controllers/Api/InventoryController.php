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