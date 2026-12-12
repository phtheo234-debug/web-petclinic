<?php

namespace App\Http\Middleware;

use App\Models\TaiKhoanKhach;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KhachDangNhap
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();

        if (!($u instanceof TaiKhoanKhach) || !$u->tokenCan('customer')) {
            return response()->json(['message' => 'Chức năng này chỉ dành cho tài khoản khách hàng.'], 403);
        }
        if ($u->trangthai !== 'HOAT_DONG') {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        return $next($request);
    }
}