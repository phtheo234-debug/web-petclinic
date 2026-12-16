<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/petclinic.css') }}">
<style>.pc-brand,.pc-auth-side a{color:#fff!important}</style>
</head>
<body>
<div class="pc-auth">
    <aside class="pc-auth-side">
        <a class="pc-brand text-white" href="/" style="color:#fff" style="color:#fff">
            <span class="pc-logo" style="background:var(--pc-sun);color:#3b2a00"><i class="fas fa-paw"></i></span>{{ config('app.name') }}
        </a>
        <div>
            <h2 class="text-white mb-3" style="font-size:2rem">Hệ thống quản lý<br>phòng khám thú cưng</h2>
            <p style="color:#d6eeeb;max-width:420px">Tiếp nhận, khám bệnh, nội trú, kho và thanh toán trong một nơi, giúp đội ngũ tập trung chăm sóc thú cưng.</p>
        </div>
    </aside>
    <main class="pc-auth-main">
        <div class="pc-auth-box">
            @yield('content')
            <p class="text-center mt-4 mb-0"><a href="/"><i class="fas fa-arrow-left mr-1"></i>Về trang chủ</a></p>
        </div>
    </main>
</div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
