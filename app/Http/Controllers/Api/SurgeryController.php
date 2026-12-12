<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DanhMucPhauThuat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SurgeryController extends Controller
{
    /** Bác sĩ chỉ thấy các loại đang áp dụng. */
    public function danhSach()
    {
        return response()->json([
            'data' => DanhMucPhauThuat::where('trangthai', 'HOAT_DONG')->orderBy('ten_phauthuat')->get(),
        ]);
    }

    public function adminIndex()
    {
        return response()->json(['data' => DanhMucPhauThuat::orderBy('ma_phauthuat')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'ten_phauthuat' => 'required|string|max:150',
            'gia' => 'required|integer|min:0',
        ], ['gia.min' => 'Đơn giá không được âm.', 'ten_phauthuat.required' => 'Vui lòng nhập tên phẫu thuật.']);

        $pt = DB::transaction(function () use ($d) {
            $p = DanhMucPhauThuat::create($d + ['ma_phauthuat' => 'TMP' . Str::random(10), 'trangthai' => 'HOAT_DONG']);
            $p->ma_phauthuat = sprintf('PT%04d', $p->surgery_id);
            $p->save();

            return $p;
        });

        return response()->json(['message' => 'Đã thêm phẫu thuật ' . $pt->ma_phauthuat . '.', 'surgery' => $pt], 201);
    }

    /** Không xóa cứng: bật/tắt trạng thái để bảo toàn lịch sử phiếu khám. */
    public function update(Request $request, int $id)
    {
        $pt = DanhMucPhauThuat::findOrFail($id);
        $d = $request->validate([
            'ten_phauthuat' => 'required|string|max:150',
            'gia' => 'required|integer|min:0',
            'trangthai' => ['required', Rule::in(['HOAT_DONG', 'NGUNG_AP_DUNG'])],
        ], ['gia.min' => 'Đơn giá không được âm.']);
        $pt->update($d);

        return response()->json(['message' => 'Đã cập nhật phẫu thuật.', 'surgery' => $pt]);
    }
}
