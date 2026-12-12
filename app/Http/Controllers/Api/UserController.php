<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\MatKhau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const TRUONG = ['user_id', 'username', 'ho_ten', 'email', 'phone', 'vaitro', 'trangthai', 'phai_doimatkhau'];

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->only(self::TRUONG)]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $d = $request->validate([
            'ho_ten' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:120', Rule::unique('nguoi_dung', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => ['required', 'string', 'between:9,20', Rule::unique('nguoi_dung', 'phone')->ignore($user->user_id, 'user_id')],
        ], [
            'email.unique' => 'Email này đã được tài khoản khác sử dụng.',
            'phone.unique' => 'Số điện thoại này đã được tài khoản khác sử dụng.',
            'phone.between' => 'Số điện thoại phải từ 9 đến 20 ký tự.',
        ]);

        $user->update($d);

        return response()->json(['message' => 'Đã cập nhật hồ sơ.', 'user' => $user->only(self::TRUONG)]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        $d = $request->validate([
            'mat_khau_cu' => 'required|string',
            'mat_khau_moi' => 'required|string|confirmed',
        ], [
            'mat_khau_moi.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
        ]);

        if (!Hash::check($d['mat_khau_cu'], $user->mat_khau)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không đúng.'], 400);
        }

        if (!MatKhau::dat($d['mat_khau_moi'])) {
            return response()->json(['message' => MatKhau::THONG_BAO], 422);
        }

        if (Hash::check($d['mat_khau_moi'], $user->mat_khau)) {
            return response()->json(['message' => 'Mật khẩu mới phải khác mật khẩu cũ.'], 422);
        }

        if (MatKhau::trungTaiKhoanKhac($d['mat_khau_moi'], $user->user_id)) {
            return response()->json(['message' => 'Mật khẩu này đã được dùng, vui lòng chọn mật khẩu khác.'], 422);
        }

        $user->mat_khau = $d['mat_khau_moi'];
        $user->phai_doimatkhau = false;
        $user->save();

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }
}
