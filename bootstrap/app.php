<?php

use App\Http\Middleware\BatBuocDoiMatKhau;
use App\Http\Middleware\ChiNhanSu;
use App\Http\Middleware\KhachDangNhap;
use App\Http\Middleware\KiemTraVaiTro;
use App\Http\Middleware\XacThucWebToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['petclinic_token']);

        
        $middleware->validateCsrfTokens(except: ['medical/*', 'payment/*']);
$middleware->alias([
            'web.token' => XacThucWebToken::class,
            'web.role' => KiemTraVaiTro::class,
            'role' => KiemTraVaiTro::class,
            'doi.mat.khau' => BatBuocDoiMatKhau::class,
            'nhan.su' => ChiNhanSu::class,
            'khach' => KhachDangNhap::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
