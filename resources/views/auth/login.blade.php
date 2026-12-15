@extends('layouts.auth')
@section('title', 'Đăng nhập')
@section('content')
<h1 class="h3 mb-1">Đăng nhập nhân sự</h1>
<p class="text-mute mb-4">Dành cho Quản trị viên, Bác sĩ và Nhân viên.</p>
<div id="tb"></div>
<div id="frm">
    <div class="form-group">
        <label for="username">Tên đăng nhập</label>
        <input id="username" class="form-control" autocomplete="username" autofocus>
    </div>
    <div class="form-group">
        <label for="mat_khau">Mật khẩu</label>
        <input id="mat_khau" type="password" class="form-control" autocomplete="current-password">
        <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small>
    </div>
    <button id="btn" class="btn btn-primary btn-block">Đăng nhập</button>
    <p class="text-center mt-3 mb-0"><a href="/forgot-password">Quên mật khẩu?</a></p>
</div>
@endsection

@push('scripts')
<script>
    if (PC.token()) { /* đã có phiên: thử vào dashboard, middleware sẽ tự đẩy về /login nếu token hỏng */ }
    function dangNhap() {
        var btn = document.getElementById('btn');
        PC.nutBan(btn, true, 'Đang đăng nhập...');
        PC.api('POST', '/api/v1/auth/login', {
            username: document.getElementById('username').value,
            mat_khau: document.getElementById('mat_khau').value
        }).then(function (res) {
            PC.nutBan(btn, false, 'Đăng nhập');
            if (!res.ok) { return PC.alert('tb', 'danger', PC.loi(res)); }
            PC.saveSession(res.data.token, res.data.user);
            window.location.href = res.data.phai_doimatkhau ? '/change-password' : '/dashboard';
        });
    }
    document.getElementById('btn').addEventListener('click', dangNhap);
    document.getElementById('frm').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') dangNhap();
    });
</script>
@endpush
