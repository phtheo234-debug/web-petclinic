<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BatBuocDoiMatKhau
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->dangHoatDong()) {
            return response()->json(['message' => 'Tài khoản đã bị khóa hoặc tạm ngưng.'], 403);
        }

        if ($user && $user->phai_doimatkhau) {
            return response()->json([
                'message' => 'Bạn cần đổi mật khẩu lần đầu trước khi sử dụng chức năng này.',
                'phai_doimatkhau' => true,
            ], 403);
        }

        return $next($request);
    }
}
