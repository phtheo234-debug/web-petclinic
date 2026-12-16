<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Phòng khám thú cưng') | {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/petclinic.css') }}">
</head>
<body>
    <div class="pc-topbar">
        <div class="container d-flex flex-wrap justify-content-between">
            <span><i class="fas fa-phone-alt mr-1"></i> Hotline: <a href="tel:0900000000">0961 072 317</a></span>
            <span class="d-none d-md-inline"><i class="far fa-clock mr-1"></i> Ca sáng 07:00–11:00 · Ca chiều 14:00–17:00</span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg pc-navbar">
        <div class="container">
            <a class="navbar-brand pc-brand" href="/">
                <span class="pc-logo"><i class="fas fa-paw"></i></span>{{ config('app.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#menu" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="/#dich-vu">Dịch vụ</a></li>
                    <li class="nav-item"><a class="nav-link" href="/#bang-gia">Bảng giá</a></li>
                    <li class="nav-item"><a class="nav-link" href="/#quy-trinh">Quy trình</a></li>
                    <li class="nav-item"><a class="nav-link" href="/#lien-he">Liên hệ</a></li>
                </ul>
                <a class="btn btn-sun mr-lg-2 mb-2 mb-lg-0" href="/#dat-lich"><i class="far fa-calendar-check mr-1"></i>Đặt lịch</a>
                <a id="btnKhachMenu" id="btnKhachMenu" class="btn btn-outline-primary mr-lg-2 mb-2 mb-lg-0" href="/login-khach">Khách hàng</a> <a class="btn btn-outline-primary" href="/login">Nhân sự</a>
            </div>
        </div>
    </nav>

    @yield('content')

    <footer class="pc-footer" id="lien-he">
        <div class="container">
            <div class="row">
                <div class="col-md-5 mb-3">
                    <h5 class="text-white"><i class="fas fa-paw mr-2"></i>{{ config('app.name') }}</h5>
                    <p class="mb-0">Chăm sóc sức khỏe thú cưng tận tâm: khám bệnh, tiêm phòng, nội trú, phẫu thuật và Spa.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6 class="text-white">Liên hệ</h6>
                    <div><i class="fas fa-map-marker-alt mr-2"></i>Trâu Quỳ, Gia Lâm, Hà Nội</div>
                    <div><i class="fas fa-phone-alt mr-2"></i>0961 072 317</div>
                    <div><i class="far fa-envelope mr-2"></i>petclinc29@gmail.com</div>
                </div>
                <div class="col-md-3 mb-3">
                    <h6 class="text-white">Giờ làm việc</h6>
                    <div>Ca sáng: 07:00 – 11:00</div>
                    <div>Ca chiều: 14:00 – 17:00</div>
                </div>
            </div>
            <hr style="border-color:rgba(255,255,255,.15)">
            <small>&copy; {{ date('Y') }} {{ config('app.name') }}. Đồ án hệ thống quản lý phòng khám thú cưng.</small>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>document.addEventListener('DOMContentLoaded',function(){if(localStorage.getItem('customer_token')){var b=document.getElementById('btnKhachMenu');if(b){b.href='/account';b.innerHTML='<i class="fas fa-user mr-1"></i>Tài khoản của tôi';}}});</script>
@stack('scripts')
        <style>
        .pc-top{position:fixed;right:22px;bottom:26px;width:52px;height:52px;border-radius:50%;border:0;background:#f4b400;color:#3b2a00;font-size:1.25rem;box-shadow:0 6px 18px rgba(11,63,69,.3);cursor:pointer;display:none;align-items:center;justify-content:center;z-index:1050;transition:transform .15s}
        .pc-top:hover{transform:translateY(-3px)}
        .pc-top.show{display:flex}
    </style>
    <button type="button" id="pcTop" class="pc-top" aria-label="Lên đầu trang" title="Lên đầu trang"><i class="fas fa-arrow-up"></i></button>
    <script>
        (function () {
            var b = document.getElementById('pcTop');
            if (!b) return;
            function toggleTop() { b.classList.toggle('show', (window.scrollY || document.documentElement.scrollTop) > 250); }
            window.addEventListener('scroll', toggleTop, { passive: true });
            toggleTop();
            b.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
        })();
    </script>
</body>
</html>