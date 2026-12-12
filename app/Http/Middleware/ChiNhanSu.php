<?php

namespace App\Http\Middleware;

use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChiNhanSu
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!($request->user() instanceof NguoiDung)) {
            return response()->json(['message' => 'Tài khoản khách hàng không có quyền truy cập khu vực nội bộ.'], 403);
        }

        return $next($request);
    }
}