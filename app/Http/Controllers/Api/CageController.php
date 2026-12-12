<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LongNuoi;
use App\Models\LuotLuuTru;
use App\Models\ThuCung;
use App\Services\DichVuSucChuaLong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CageController extends Controller
{
    private function luat(): array
    {
        return [
            'ten_long' => 'required|string|max:100',
            'loailong' => ['required', Rule::in(['THUONG', 'CAP_CUU_ICU', 'CACH_LY'])],
            'succhua' => 'required|integer|min:1|max:50',
            'tai_trong_toi_da' => 'required|numeric|gt:0|max:999',
            'loai_ap_dung' => ['required', Rule::in(['TAT_CA', 'CHO', 'MEO'])],
        ];
    }

    private const THONG_BAO = [
        'ten_long.required' => 'Vui lòng nhập tên lồng.',
        'succhua.min' => 'Sức chứa phải lớn hơn 0.',
        'succhua.required' => 'Vui lòng nhập sức chứa.',
        'tai_trong_toi_da.gt' => 'Tải trọng tối đa phải lớn hơn 0.',
        'tai_trong_toi_da.required' => 'Vui lòng nhập tải trọng tối đa.',
    ];

    private function coThu(int $id): bool
    {
        return ThuCung::where('cage_id', $id)->where('trangthai', 'NOI_TRU')->exists();
    }

    public function index()
    {
        $ds = LongNuoi::with(['thuCung' => fn ($q) => $q->where('trangthai', 'NOI_TRU')
            ->select('pet_id', 'cage_id', 'mathucung', 'ten_thucung', 'loai', 'giong', 'gioitinh', 'cannang')])
            ->orderBy('cage_id')->get();

        return response()->json(['data' => $ds]);
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->luat(), self::THONG_BAO);

        $cage = DB::transaction(function () use ($d) {
            $c = LongNuoi::create($d + [
                'malong' => 'TMP' . Str::random(10),
                'soluonghientai' => 0,
                'trangthai' => 'CON_TRONG',
            ]);
            $c->malong = sprintf('LONG%03d', $c->cage_id);
            $c->save();

            return $c;
        });

        return response()->json(['message' => 'Đã thêm lồng ' . $cage->malong . '.', 'cage' => $cage], 201);
    }

    public function update(Request $request, int $id)
    {
        $cage = LongNuoi::findOrFail($id);

        if ($this->coThu($id)) {
            return response()->json(['message' => 'Lồng đang có thú lưu trú, không thể sửa cấu hình.'], 409);
        }

        $cage->update($request->validate($this->luat(), self::THONG_BAO));

        return response()->json(['message' => 'Đã cập nhật lồng.', 'cage' => $cage]);
    }

    public function destroy(int $id)
    {
        $cage = LongNuoi::findOrFail($id);

        if ($this->coThu($id)) {
            return response()->json(['message' => 'Lồng đang có thú lưu trú, không thể xóa.'], 409);
        }

        if (LuotLuuTru::where('cage_id', $id)->exists()) {
            return response()->json(['message' => 'Lồng đã có lịch sử lưu trú, không được xóa để bảo toàn dữ liệu hóa đơn.'], 409);
        }

        $cage->delete();

        return response()->json(['message' => 'Đã xóa lồng.']);
    }

    public function doiTrangThai(Request $request, int $id)
    {
        $d = $request->validate([
            'trangthai' => ['required', Rule::in(['CON_TRONG', 'DANG_VE_SINH', 'BAO_TRI'])],
        ]);

        $loi = DB::transaction(function () use ($id, $d) {
            $c = LongNuoi::lockForUpdate()->findOrFail($id);

            if ($d['trangthai'] !== 'CON_TRONG' && $this->coThu($id)) {
                return 'Lồng đang có thú cưng, không thể chuyển sang vệ sinh hoặc bảo trì.';
            }

            $c->trangthai = $d['trangthai'];
            $c->save();

            DichVuSucChuaLong::sync($id); // đồng bộ soluonghientai và CON_TRONG / DA_CO_THU

            return null;
        });

        if ($loi) {
            return response()->json(['message' => $loi], 422);
        }

        return response()->json(['message' => 'Đã đổi trạng thái lồng.', 'cage' => LongNuoi::find($id)]);
    }
}
