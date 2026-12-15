<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Support\MatKhau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private function thongTin(NguoiDung $u): array
    {
        return $u->only(['user_id', 'username', 'ho_ten', 'email', 'phone', 'vaitro', 'trangthai', 'phai_doimatkhau']);
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->input('username'));
        $matKhau = (string) $request->input('mat_khau');

        if ($username === '' || $matKhau === '') {
            return response()->json(['message' => 'Vui lòng nhập tên đăng nhập và mật khẩu.'], 401);
        }

        $user = NguoiDung::where('username', $username)->first();

        if (!$user || !Hash::check($matKhau, $user->mat_khau)) {
            return response()->json(['message' => 'Sai tên đăng nhập hoặc mật khẩu.'], 401);
        }

        if (!$user->dangHoatDong()) {
            return response()->json(['message' => 'Tài khoản đã bị khóa hoặc tạm ngưng.'], 403);
        }

        if (!$user->phai_doimatkhau
            && (!MatKhau::dat($matKhau) || MatKhau::trungTaiKhoanKhac($matKhau, $user->user_id))) {
            $user->phai_doimatkhau = true;
            $user->save();
        }

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $user->createToken('web')->plainTextToken,
            'user' => $this->thongTin($user),
            'phai_doimatkhau' => (bool) $user->phai_doimatkhau,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }

    public function forgotPassword(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $user = $email !== '' ? NguoiDung::where('email', $email)->first() : null;

        if ($user && $user->dangHoatDong()) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put('otp_quen_mk:' . sha1($email), Hash::make($otp), 60);

            try {
                Mail::raw(
                    "Mã OTP đặt lại mật khẩu Pet Clinic của bạn là: {$otp}. Mã có hiệu lực trong 1 phút.",
                    fn ($m) => $m->to($user->email)->subject('Mã OTP đặt lại mật khẩu')
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'message' => 'Nếu email hợp lệ, mã OTP đã được gửi. Mã có hiệu lực trong 1 phút.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $d = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
            'mat_khau_moi' => 'required|string|confirmed',
        ], [
            'otp.digits' => 'Mã OTP gồm 6 chữ số.',
            'mat_khau_moi.confirmed' => 'Nhập lại mật khẩu mới chưa khớp.',
        ]);

        $email = strtolower(trim($d['email']));
        $bamOtp = Cache::get('otp_quen_mk:' . sha1($email));
        $user = NguoiDung::where('email', $email)->first();

        if (!$bamOtp || !Hash::check($d['otp'], $bamOtp) || !$user || !$user->dangHoatDong()) {
            return response()->json(['message' => 'Mã OTP không đúng hoặc đã hết hạn.'], 422);
        }

        if (!MatKhau::dat($d['mat_khau_moi'])) {
            return response()->json(['message' => MatKhau::THONG_BAO], 422);
        }

        if (MatKhau::trungTaiKhoanKhac($d['mat_khau_moi'], $user->user_id)) {
            return response()->json(['message' => 'Mật khẩu này đã được dùng, vui lòng chọn mật khẩu khác.'], 422);
        }

        $user->mat_khau = $d['mat_khau_moi'];
        $user->phai_doimatkhau = false;
        $user->save();
        $user->tokens()->delete();
        Cache::forget('otp_quen_mk:' . sha1($email));

        return response()->json(['message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.']);
    }
}
