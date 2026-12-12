<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonThuoc;
use App\Models\KhoHang;
use App\Models\LoaiVacXin;
use App\Models\LuotDichVuSpa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminInventoryController extends Controller
{
    private const TIEN_TO = [
        'THUOC' => 'THUOC', 'VAC_XIN' => 'VACXIN', 'THUC_AN' => 'THUCAN',
        'DO_DUNG' => 'DODUNG', 'DICH_VU_SPA' => 'SPA',
    ];

    private const THONG_BAO = [
        'ten_sanpham.required' => 'Vui lòng nhập tên.',
        'donvitinh.required' => 'Vui lòng nhập đơn vị tính.',
        'dongia.required' => 'Vui lòng nhập đơn giá.',
        'dongia.min' => 'Đơn giá không được âm.',
        'dongia.integer' => 'Đơn giá phải là số nguyên (đồng).',
        'soluongton.required' => 'Vui lòng nhập số lượng tồn.',
        'soluongton.min' => 'Số lượng tồn không được âm.',
    ];

    private function maHopLe(?string $ma, string $dm): string
    {
        $tt = self::TIEN_TO[$dm];

        if ($ma === null || trim($ma) === '') {
            do {
                $ma = $tt . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
            } while (KhoHang::where('masanpham', $ma)->exists());

            return $ma;
        }

        $ma = strtoupper(trim($ma));
        if (!preg_match('/^' . $tt . '-\d{8}-[A-Z0-9]{6}$/', $ma)) {
            throw ValidationException::withMessages(['masanpham' => "Mã phải đúng định dạng {$tt}-YYYYMMDD-XXXXXX."]);
        }
        if (KhoHang::where('masanpham', $ma)->exists()) {
            throw ValidationException::withMessages(['masanpham' => 'Mã sản phẩm đã tồn tại.']);
        }

        return $ma;
    }

    private function lienKetVacXin(KhoHang $item): void
    {
        $lv = LoaiVacXin::where('name', $item->ten_sanpham)->first();

        if (!$lv) {
            LoaiVacXin::create(['name' => $item->ten_sanpham, 'is_active' => true, 'inventory_item_id' => $item->item_id]);
            return;
        }
        if ($lv->inventory_item_id && (int) $lv->inventory_item_id !== (int) $item->item_id) {
            throw ValidationException::withMessages(['ten_sanpham' => 'Đã có loại vắc-xin trùng tên gắn với mặt hàng khác.']);
        }
        $lv->update(['inventory_item_id' => $item->item_id]);
    }

    /* ---------------- Hàng hóa (4 kho) ---------------- */

    public function store(Request $request)
    {
        $d = $request->validate([
            'masanpham' => 'nullable|string|max:30',
            'ten_sanpham' => 'required|string|max:150',
            'danhmuc' => ['required', Rule::in(InventoryController::KHO)],
            'donvitinh' => 'required|string|max:30',
            'dongia' => 'required|integer|min:0',
            'soluongton' => 'required|integer|min:0',
            'dang_thuoc' => 'nullable|string|max:50',
            'ngay_san_xuat' => 'nullable|date|before_or_equal:today',
            'han_su_dung' => ['nullable', 'date', function ($attr, $v, $fail) use ($request) {
                $n = $request->input('ngay_san_xuat');
                if ($v && $n && $v < $n) {
                    $fail('Hạn sử dụng phải sau ngày sản xuất.');
                }
            }],
            'cong_dung' => 'nullable|string|max:1000',
            'cach_dung' => 'nullable|string|max:1000',
        ], self::THONG_BAO);

        $item = DB::transaction(function () use ($d) {
            $item = KhoHang::create([
                'masanpham' => $this->maHopLe($d['masanpham'] ?? null, $d['danhmuc']),
                'ten_sanpham' => $d['ten_sanpham'],
                'danhmuc' => $d['danhmuc'],
                'donvitinh' => $d['donvitinh'],
                'dongia' => $d['dongia'],
                'soluongton' => $d['soluongton'],
                ...array_intersect_key($d, array_flip(['dang_thuoc', 'ngay_san_xuat', 'han_su_dung', 'cong_dung', 'cach_dung'])),
            ]);

            if ($d['danhmuc'] === 'VAC_XIN') {
                $this->lienKetVacXin($item);
            }

            return $item;
        });

        return response()->json(['message' => 'Đã thêm mặt hàng ' . $item->masanpham . '.', 'item' => $item], 201);
    }

    public function update(Request $request, int $id)
    {
        $item = KhoHang::findOrFail($id);
        abort_if($item->danhmuc === 'DICH_VU_SPA', 404);

        $d = $request->validate([
            'ten_sanpham' => 'required|string|max:150',
            'donvitinh' => 'required|string|max:30',
            'dongia' => 'required|integer|min:0',
            'soluongton' => 'required|integer|min:0',
            'dang_thuoc' => 'nullable|string|max:50',
            'ngay_san_xuat' => 'nullable|date|before_or_equal:today',
            'han_su_dung' => ['nullable', 'date', function ($attr, $v, $fail) use ($request) {
                $n = $request->input('ngay_san_xuat');
                if ($v && $n && $v < $n) {
                    $fail('Hạn sử dụng phải sau ngày sản xuất.');
                }
            }],
            'cong_dung' => 'nullable|string|max:1000',
            'cach_dung' => 'nullable|string|max:1000',
        ], self::THONG_BAO);

        DB::transaction(function () use ($item, $d) {
            if ($item->danhmuc === 'VAC_XIN' && $d['ten_sanpham'] !== $item->ten_sanpham) {
                $trung = LoaiVacXin::where('name', $d['ten_sanpham'])
                    ->where(fn ($q) => $q->whereNull('inventory_item_id')->orWhere('inventory_item_id', '!=', $item->item_id))
                    ->exists();
                if ($trung) {
                    throw ValidationException::withMessages(['ten_sanpham' => 'Đã có loại vắc-xin trùng tên.']);
                }
                // Đồng bộ tên sang loai_vac_xin
                LoaiVacXin::where('inventory_item_id', $item->item_id)->update(['name' => $d['ten_sanpham']]);
            }
            $item->update($d);
        });

        return response()->json(['message' => 'Đã cập nhật mặt hàng.', 'item' => $item->fresh()]);
    }

    public function destroy(int $id)
    {
        $item = KhoHang::findOrFail($id);
        abort_if($item->danhmuc === 'DICH_VU_SPA', 404);

        if ($item->soluongton > 0) {
            return response()->json(['message' => 'Mặt hàng còn tồn kho, không thể xóa.'], 422);
        }
        if (LoaiVacXin::where('inventory_item_id', $id)->exists()) {
            return response()->json(['message' => 'Mặt hàng đang liên kết danh mục vắc-xin, không thể xóa.'], 422);
        }
        if (DonThuoc::where('item_id', $id)->exists()) {
            return response()->json(['message' => 'Mặt hàng đã được kê đơn, không thể xóa.'], 422);
        }

        $item->delete();

        return response()->json(['message' => 'Đã xóa mặt hàng.']);
    }

    /* ---------------- Dịch vụ Spa (không quản lý tồn) ---------------- */

    public function storeSpa(Request $request)
    {
        $d = $request->validate([
            'masanpham' => 'nullable|string|max:30',
            'ten_sanpham' => 'required|string|max:150',
            'donvitinh' => 'nullable|string|max:30',
            'dongia' => 'required|integer|min:0',
        ], self::THONG_BAO);

        $item = KhoHang::create([
            'masanpham' => $this->maHopLe($d['masanpham'] ?? null, 'DICH_VU_SPA'),
            'ten_sanpham' => $d['ten_sanpham'],
            'danhmuc' => 'DICH_VU_SPA',
            'donvitinh' => $d['donvitinh'] ?: 'lượt',
            'dongia' => $d['dongia'],
            'soluongton' => 0,
        ]);

        return response()->json(['message' => 'Đã thêm dịch vụ ' . $item->masanpham . '.', 'item' => $item], 201);
    }

    public function updateSpa(Request $request, int $id)
    {
        $item = KhoHang::where('danhmuc', 'DICH_VU_SPA')->findOrFail($id);

        $d = $request->validate([
            'ten_sanpham' => 'required|string|max:150',
            'donvitinh' => 'nullable|string|max:30',
            'dongia' => 'required|integer|min:0',
        ], self::THONG_BAO);

        $item->update([
            'ten_sanpham' => $d['ten_sanpham'],
            'donvitinh' => $d['donvitinh'] ?: 'lượt',
            'dongia' => $d['dongia'],
        ]);

        return response()->json(['message' => 'Đã cập nhật dịch vụ.', 'item' => $item]);
    }

    public function destroySpa(int $id)
    {
        $item = KhoHang::where('danhmuc', 'DICH_VU_SPA')->findOrFail($id);

        if (LuotDichVuSpa::where('item_id', $id)->exists()) {
            return response()->json(['message' => 'Dịch vụ đã phát sinh lượt sử dụng, không thể xóa.'], 422);
        }

        $item->delete();

        return response()->json(['message' => 'Đã xóa dịch vụ.']);
    }
}