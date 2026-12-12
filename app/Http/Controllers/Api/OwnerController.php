<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChuNuoi;
use App\Support\TiepNhan;
use Illuminate\Http\Request;

class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $ds = ChuNuoi::withCount('thuCung')
            ->when($q !== '', fn ($x) => $x->where(
                fn ($y) => $y->where('phone', 'like', "%{$q}%")->orWhere('ho_ten', 'like', "%{$q}%")
            ))
            ->orderByDesc('owner_id')
            ->limit(50)
            ->get();

        return response()->json(['data' => $ds]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'ho_ten' => 'required|string|max:100',
            'phone' => 'required|digits_between:9,15',
            'diachi' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:120',
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên chủ nuôi.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.digits_between' => 'Số điện thoại gồm 9–15 chữ số.',
        ]);

        [$owner, $moi] = TiepNhan::chuNuoi($d);

        return response()->json([
            'message' => $moi ? 'Đã tạo hồ sơ chủ nuôi mới.' : 'Số điện thoại đã tồn tại, đã liên kết với chủ nuôi hiện có.',
            'owner' => $owner,
            'moi' => $moi,
        ], $moi ? 201 : 200);
    }
}