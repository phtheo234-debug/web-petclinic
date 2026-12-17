@php
    $u = auth()->user();
    $nhanVaiTro = ['QUAN_TRI' => 'Quản trị viên', 'BAC_SI' => 'Bác sĩ', 'NHAN_VIEN' => 'Nhân viên'][$u->vaitro] ?? $u->vaitro;
    $tatCa = ['QUAN_TRI', 'BAC_SI', 'NHAN_VIEN'];
    // Mỗi module sau này thêm một dòng vào đây: [đường dẫn, icon, nhãn, vai trò được thấy]
    $menu = [
        ['/dashboard', 'fa-chart-pie', 'Tổng quan', $tatCa],
        ['/pets', 'fa-paw', 'Thú cưng và chủ nuôi', $tatCa],
        ['/medical', 'fa-stethoscope', 'Khám bệnh', ['QUAN_TRI', 'BAC_SI']],
        ['/cages', 'fa-procedures', 'Lồng lưu trú', $tatCa],
        ['/inventory', 'fa-boxes', 'Kho hàng và Spa', $tatCa],
        ['/payment', 'fa-cash-register', 'Thanh toán', ['QUAN_TRI', 'NHAN_VIEN']],
        ['/invoices', 'fa-file-invoice-dollar', 'Hóa đơn', ['QUAN_TRI', 'NHAN_VIEN']],
        ['/admin/users', 'fa-users-cog', 'Tài khoản nhân sự', ['QUAN_TRI']],
        ['/admin/statistics', 'fa-chart-line', 'Thống kê doanh thu', ['QUAN_TRI']],
        ['/profile', 'fa-user-circle', 'Hồ sơ cá nhân', $tatCa],
    ];
@endphp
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
</head>
<body>
<div class="pc-app">
    <aside class="pc-sidebar">
        <a class="pc-brand" href="/dashboard"><span class="pc-logo"><i class="fas fa-paw"></i></span>{{ config('app.name') }}</a>
        @if (!$u->phai_doimatkhau)
            @foreach ($menu as [$url, $icon, $nhan, $vaiTro])
                @if (in_array($u->vaitro, $vaiTro, true))
                    <a class="pc-link {{ request()->is(ltrim($url, '/') . '*') ? 'active' : '' }}" href="{{ $url }}">
                        <i class="fas {{ $icon }}"></i>{{ $nhan }}
                    </a>
                @endif
            @endforeach
        @endif
    </aside>
    <div class="pc-main">
        <header class="pc-appbar">
            <strong>@yield('heading')</strong>
            <div class="d-flex align-items-center">
                <div class="text-right mr-3 d-none d-sm-block" style="line-height:1.2">
                    <div>{{ $u->ho_ten }}</div>
                    <span class="pc-role">{{ $nhanVaiTro }}</span>
                </div>
                <button class="btn btn-sm btn-outline-primary" id="btnLogout"><i class="fas fa-sign-out-alt mr-1"></i>Đăng xuất</button>
            </div>
        </header>
        <div class="pc-content">
            @yield('content')
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script>
    PC.requireLogin();
    document.getElementById('btnLogout').addEventListener('click', PC.logout);
</script>
@stack('scripts')
</body>
</html>