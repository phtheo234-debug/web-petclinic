@extends('layouts.auth')
@section('title', 'Quên mật khẩu khách hàng')
@section('content')
<h1 class="h3 mb-1">Quên mật khẩu</h1>
<p class="text-mute mb-4">Nhập email đã đăng ký tài khoản khách hàng. Hệ thống sẽ gửi mã OTP 6 số (hiệu lực 5 phút).</p>
<div id="tb"></div>
<div id="buoc1">
    <div class="form-group">
        <label for="email">Email</label>
        <input id="email" type="email" class="form-control" autocomplete="email">
    </div>
    <button id="btnGui" class="btn btn-primary btn-block">Gửi mã OTP</button>
</div>
<div id="buoc2" style="display:none">
    <div class="form-group">
        <label for="otp">Mã OTP</label>
        <input id="otp" class="form-control" inputmode="numeric" maxlength="6">
    </div>
    <div class="form-group">
        <label for="mk">Mật khẩu mới</label>
        <input id="mk" type="password" class="form-control" autocomplete="new-password">
        <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small>
    </div>
    <div class="form-group">
        <label for="mk2">Nhập lại mật khẩu mới</label>
        <input id="mk2" type="password" class="form-control" autocomplete="new-password">
        <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small>
    </div>
    <button id="btnDat" class="btn btn-primary btn-block">Đặt lại mật khẩu</button>
    <button id="btnLai" class="btn btn-link btn-block">Gửi lại mã</button>
</div>
<p class="text-center mt-3 mb-0"><a href="/login-khach">Quay lại đăng nhập khách hàng</a></p>
@endsection

@push('scripts')
<script>
    var emailDaGui = '';
    function guiMa() {
        var btn = document.getElementById('btnGui');
        emailDaGui = document.getElementById('email').value.trim();
        PC.nutBan(btn, true, 'Đang gửi...');
        PC.api('POST', '/api/v1/public/customer/forgot-password', { email: emailDaGui }).then(function (res) {
            PC.nutBan(btn, false, 'Gửi mã OTP');
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            PC.alert('tb', 'info', res.data.message || 'Đã gửi yêu cầu.');
            document.getElementById('buoc1').style.display = 'none';
            document.getElementById('buoc2').style.display = 'block';
        });
    }
    function datLai() {
        var btn = document.getElementById('btnDat');
        PC.nutBan(btn, true, 'Đang xử lý...');
        PC.api('POST', '/api/v1/public/customer/reset-password', {
            email: emailDaGui,
            otp: document.getElementById('otp').value.trim(),
            mat_khau_moi: document.getElementById('mk').value,
            mat_khau_moi_confirmation: document.getElementById('mk2').value
        }).then(function (res) {
            PC.nutBan(btn, false, 'Đặt lại mật khẩu');
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            PC.alert('tb', 'success', res.data.message);
            setTimeout(function () { window.location.href = '/login-khach'; }, 1500);
        });
    }
    document.getElementById('btnGui').addEventListener('click', guiMa);
    document.getElementById('btnDat').addEventListener('click', datLai);
    document.getElementById('btnLai').addEventListener('click', function () {
        document.getElementById('buoc2').style.display = 'none';
        document.getElementById('buoc1').style.display = 'block';
    });
</script>
@endpush
