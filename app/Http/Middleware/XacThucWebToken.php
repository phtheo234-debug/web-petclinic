<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class XacThucWebToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('petclinic_token') ?: $request->bearerToken();
        $pat = $token ? PersonalAccessToken::findToken($token) : null;
        $user = $pat?->tokenable instanceof \App\Models\NguoiDung ? $pat->tokenable : null;

        if (!$user || !$user->dangHoatDong()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Phiên đăng nhập đã hết hạn.'], 401);
            }
            return redirect('/login');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        if ($user->phai_doimatkhau && !$request->is('change-password', 'logout')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Bạn cần đổi mật khẩu lần đầu.', 'phai_doimatkhau' => true], 403);
            }
            return redirect('/change-password');
        }

        return $next($request);
    }
}
