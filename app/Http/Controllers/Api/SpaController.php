<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KhoHang;
use App\Models\LuotDichVuSpa;
use App\Models\ThuCung;
use App\Services\DichVuDatLich;
use Illuminate\Http\Request;

class SpaController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'pet_id' => 'required|exists:thu_cung,pet_id',
            'item_id' => 'required|integer',
            'soluong' => 'required|integer|min:1|max:99',
            'ghichu' => 'nullable|string|max:500',
        ], [
            'soluong.min' => 'Số lượng phải từ 1 trở lên.',
        ]);

        $pet = ThuCung::findOrFail($d['pet_id']);
        if ($pet->trangthai !== 'NOI_TRU') {
            return response()->json([
                'message' => 'Chỉ ghi nhận Spa cho thú cưng đang nội trú. Khách vãng lai thanh toán trực tiếp qua bán lẻ.',
            ], 422);
        }

        $sv = KhoHang::where('item_id', $d['item_id'])->where('danhmuc', 'DICH_VU_SPA')->first();
        if (!$sv) {
            return response()->json(['message' => 'Dịch vụ không thuộc danh mục Spa.'], 422);
        }

        // Spa không trừ tồn kho; chưa xuất hóa đơn (invoice_id = null) để cộng dồn khi xuất viện
        $luot = LuotDichVuSpa::create([
            'pet_id' => $pet->pet_id,
            'item_id' => $sv->item_id,
            'staff_id' => $request->user()->user_id,
            'soluong' => $d['soluong'],
            'ten_dichvu' => $sv->ten_sanpham,
            'donvitinh' => $sv->donvitinh,
            'dongia' => $sv->dongia,
            'thanhtien' => $sv->dongia * $d['soluong'],
            'ghichu' => $d['ghichu'] ?? null,
            'invoice_id' => null,
        ]);

        DichVuDatLich::capNhatHoanThanh($pet->pet_id);

        return response()->json([
            'message' => 'Đã ghi nhận ' . $sv->ten_sanpham . ' cho ' . $pet->ten_thucung . ' (' . number_format($luot->thanhtien, 0, ',', '.') . 'đ, tạm tính).',
            'usage' => $luot,
        ], 201);
    }
}