<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KiemTraVaiTro
{
    public function handle(Request $request, Closure $next, string ...$vaiTro): Response
    {
        $user = $request->user();

        if (!$user || !$user->coVaiTro(...$vaiTro)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
            }
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        return $next($request);
    }
}
