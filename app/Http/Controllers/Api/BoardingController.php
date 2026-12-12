<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LongNuoi;
use App\Models\LuotLuuTru;
use App\Models\ThuCung;
use App\Models\YeuCauLuuTru;
use App\Services\DichVuSucChuaLong;
use App\Services\DichVuXepLong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoardingController extends Controller
{
    public function index()
    {
        $tatCaLong = LongNuoi::orderBy('cage_id')->get();

        $ds = YeuCauLuuTru::with(['thuCung.chuNuoi', 'phieuKham'])
            ->where('status', 'pending')
            ->orderBy('request_id')
            ->get()
            ->map(function ($r) use ($tatCaLong) {
                $pet = $r->thuCung;
                $hopLe = $tatCaLong->filter(fn ($c) => DichVuXepLong::kiemTra($c, $pet, $r) === null)->values();
                $goiY = DichVuXepLong::findSuitableCage($pet, $r);

                return [
                    'request_id' => $r->request_id,
                    'loai_long_yeu_cau' => $r->loai_long_yeu_cau,
                    'yeu_cau_cach_ly' => (bool) $r->yeu_cau_cach_ly,
                    'ghi_chu' => $r->ghi_chu,
                    'chan_doan' => $r->phieuKham?->chandoan,
                    'huong_xuly' => $r->phieuKham?->huong_xuly,
                    'dang_o_long' => $pet->trangthai === 'NOI_TRU' ? $pet->cage_id : null,
                    'pet' => $pet->only(['pet_id', 'mathucung', 'ten_thucung', 'loai', 'giong', 'gioitinh', 'cannang']),
                    'chu_nuoi' => $pet->chuNuoi?->only(['ho_ten', 'phone']),
                    'goi_y' => $goiY?->only(['cage_id', 'malong', 'ten_long']),
                    'long_hop_le' => $hopLe->map->only(['cage_id', 'malong', 'ten_long', 'loailong']),
                ];
            });

        return response()->json(['data' => $ds]);
    }

    public function confirm(Request $request, int $id)
    {
        $d = $request->validate(['cage_id' => 'nullable|exists:long_nuoi,cage_id']);

        $kq = DB::transaction(function () use ($id, $d, $request) {
            $req = YeuCauLuuTru::lockForUpdate()->findOrFail($id);
            if ($req->status !== 'pending') {
                return ['loi' => 'Yêu cầu này đã được xử lý.'];
            }

            $pet = ThuCung::lockForUpdate()->findOrFail($req->pet_id);

            if (!empty($d['cage_id'])) {
                $cage = LongNuoi::lockForUpdate()->findOrFail($d['cage_id']);
            } else {
                $goiY = DichVuXepLong::findSuitableCage($pet, $req);
                if (!$goiY) {
                    return ['loi' => 'Hiện không có lồng phù hợp để xếp.'];
                }
                $cage = LongNuoi::lockForUpdate()->findOrFail($goiY->cage_id);
            }

            // Thẩm định lại toàn bộ điều kiện trong Transaction, không tin dữ liệu từ trình duyệt
            if ($loi = DichVuXepLong::kiemTra($cage, $pet, $req)) {
                return ['loi' => $loi];
            }

            $longCu = null;
            $cu = LuotLuuTru::where('pet_id', $pet->pet_id)
                ->where('status', 'checked_in')
                ->lockForUpdate()
                ->first();

            if ($cu) {
                $cu->update(['check_out' => now(), 'status' => 'checked_out']);
                $longCu = $cu->cage_id;
            }

            LuotLuuTru::create([
                'pet_id' => $pet->pet_id,
                'cage_id' => $cage->cage_id,
                'check_in' => now(),
                'status' => 'checked_in',
            ]);

            YeuCauLuuTru::where('pet_id', $pet->pet_id)
                ->where('status', 'checked_in')
                ->where('request_id', '!=', $req->request_id)
                ->update(['status' => 'completed']);

            $pet->update(['cage_id' => $cage->cage_id, 'trangthai' => 'NOI_TRU']);

            $req->update([
                'status' => 'checked_in',
                'suggested_cage_id' => $cage->cage_id,
                'confirmed_by' => $request->user()->user_id,
                'confirmed_at' => now(),
            ]);

            if ($longCu) {
                DichVuSucChuaLong::sync($longCu);
            }
            DichVuSucChuaLong::sync($cage->cage_id);

            return ['cage' => $cage->fresh()];
        });

        if (isset($kq['loi'])) {
            return response()->json(['message' => $kq['loi']], 422);
        }

        return response()->json([
            'message' => 'Đã xếp thú cưng vào ' . $kq['cage']->ten_long . '.',
            'cage' => $kq['cage'],
        ]);
    }
}
