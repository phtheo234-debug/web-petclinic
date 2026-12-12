<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Support\MatKhau;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private const TRUONG = ['user_id', 'username', 'ho_ten', 'email', 'phone', 'vaitro', 'trangthai', 'phai_doimatkhau', 'ngaytao'];

    private function chan(NguoiDung $u, Request $request): ?JsonResponse
    {
        if ($u->vaitro === 'QUAN_TRI') {
            return response()->json(['message' => 'Không được sửa, khóa hoặc xóa tài khoản Quản trị viên.'], 422);
        }
        if ($u->user_id === $request->user()->user_id) {
            return response()->json(['message' => 'Không thể thao tác trên tài khoản đang đăng nhập.'], 422);
        }
        return null;
    }

    public function index()
    {
        $ds = NguoiDung::orderBy('user_id')->get()->map(fn ($u) => $u->only(self::TRUONG));

        return response()->json(['data' => $ds]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9_.]{4,50}$/', 'unique:nguoi_dung,username'],
            'ho_ten' => 'required|string|max:100',
            'email' => 'required|email|max:120|unique:nguoi_dung,email',
            'phone' => 'required|string|between:9,20|unique:nguoi_dung,phone',
            'vaitro' => ['required', Rule::in(['BAC_SI', 'NHAN_VIEN'])],
            'trangthai' => ['nullable', Rule::in(['HOAT_DONG', 'TAM_NGUNG', 'KHOA'])],
        ], [
            'username.regex' => 'Tên đăng nhập gồm 4–50 ký tự chữ, số, dấu chấm hoặc gạch dưới.',
            'username.unique' => 'Tên đăng nhập đã tồn tại.',
            'email.unique' => 'Email đã tồn tại.',
            'phone.unique' => 'Số điện thoại đã tồn tại.',
        ]);

        $tam = MatKhau::sinhTam();
        $user = NguoiDung::create($d + [
            'trangthai' => $d['trangthai'] ?? 'HOAT_DONG',
            'phai_doimatkhau' => true,
            'mat_khau' => $tam,
        ]);

        return response()->json([
            'message' => 'Đã tạo tài khoản. Mật khẩu tạm chỉ hiển thị một lần.',
            'user' => $user->only(self::TRUONG),
            'mat_khau_tam' => $tam,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $user = NguoiDung::findOrFail($id);
        if ($loi = $this->chan($user, $request)) {
            return $loi;
        }

        $d = $request->validate([
            'ho_ten' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:120', Rule::unique('nguoi_dung', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => ['required', 'string', 'between:9,20', Rule::unique('nguoi_dung', 'phone')->ignore($user->user_id, 'user_id')],
            'vaitro' => ['required', Rule::in(['BAC_SI', 'NHAN_VIEN'])],
            'trangthai' => ['required', Rule::in(['HOAT_DONG', 'TAM_NGUNG', 'KHOA'])],
        ]);

        $user->update($d);

        if ($user->trangthai !== 'HOAT_DONG') {
            $user->tokens()->delete();
        }

        return response()->json(['message' => 'Đã cập nhật tài khoản.', 'user' => $user->only(self::TRUONG)]);
    }

    public function destroy(Request $request, int $id)
    {
        $user = NguoiDung::findOrFail($id);
        if ($loi = $this->chan($user, $request)) {
            return $loi;
        }

        try {
            DB::transaction(function () use ($user) {
                $user->tokens()->delete();
                $user->delete();
            });
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Tài khoản đã phát sinh dữ liệu nghiệp vụ nên không thể xóa. Hãy chuyển sang trạng thái KHOA.',
            ], 409);
        }

        return response()->json(['message' => 'Đã xóa tài khoản.']);
    }

    public function resetPassword(Request $request, int $id)
    {
        $user = NguoiDung::findOrFail($id);
        if ($loi = $this->chan($user, $request)) {
            return $loi;
        }

        $tam = MatKhau::sinhTam();
        $user->mat_khau = $tam;
        $user->phai_doimatkhau = true;
        $user->save();
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Đã cấp lại mật khẩu tạm. Mật khẩu chỉ hiển thị một lần.',
            'mat_khau_tam' => $tam,
        ]);
    }
}
