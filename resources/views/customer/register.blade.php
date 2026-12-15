@extends('layouts.auth')
@section('title', 'Đăng ký tài khoản')

@section('content')
<h1 class="h3 mb-1">Đăng ký tài khoản khách hàng</h1>
<p class="text-mute mb-4">Đặt lịch nhanh, hủy lịch đúng hạn và tích điểm sau mỗi lần thanh toán.</p>
<div id="tb"></div>

<div id="b1">
    <div class="form-group"><label for="phone" class="req">Số điện thoại</label><input id="phone" class="form-control" inputmode="tel" autocomplete="tel"></div>
    <div class="form-group"><label for="email" class="req">Email (nhận mã OTP)</label><input id="email" type="email" class="form-control" autocomplete="email"></div>
    <div class="form-group"><label for="ho_ten" class="req">Họ và tên</label><input id="ho_ten" class="form-control" autocomplete="name"></div>
    <div class="form-group"><label for="mk" class="req">Mật khẩu</label><input id="mk" type="password" class="form-control" autocomplete="new-password">
        <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small></div>
    <div class="form-group"><label for="mk2" class="req">Nhập lại mật khẩu</label><input id="mk2" type="password" class="form-control" autocomplete="new-password"><small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small></div>
    <button id="btnGui" class="btn btn-primary btn-block">Gửi mã OTP</button>
</div>

<div id="b2" style="display:none">
    <div class="form-group"><label for="otp" class="req">Mã OTP 6 số</label><input id="otp" class="form-control" inputmode="numeric" maxlength="6"></div>
    <button id="btnXn" class="btn btn-primary btn-block">Xác nhận và tạo tài khoản</button>
    <button id="btnLai" class="btn btn-link btn-block">Quay lại sửa thông tin</button>
</div>
<p class="text-center mt-3 mb-0">Đã có tài khoản? <a href="/login-khach">Đăng nhập</a></p>
@endsection

@push('scripts')
<script>
    var id = function (i) { return document.getElementById(i); }, phone = '';
    id('btnGui').addEventListener('click', function () {
        var btn = this; phone = id('phone').value.trim();
        PC.nutBan(btn, true, 'Đang gửi...');
        PC.api('POST', '/api/v1/public/customer/register', {
            phone: phone, email: id('email').value.trim(), ho_ten: id('ho_ten').value.trim(),
            mat_khau: id('mk').value, mat_khau_confirmation: id('mk2').value
        }).then(function (res) {
            PC.nutBan(btn, false, 'Gửi mã OTP');
            if (!res.ok) return PC.alert('tb', res.status === 429 ? 'warning' : 'danger', res.status === 429 ? 'Bạn thao tác quá nhanh, vui lòng thử lại sau 1 phút.' : PC.loi(res));
            PC.alert('tb', 'info', res.data.message);
            id('b1').style.display = 'none'; id('b2').style.display = 'block';
        });
    });
    id('btnXn').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang xác nhận...');
        PC.api('POST', '/api/v1/public/customer/verify', { phone: phone, otp: id('otp').value.trim() }).then(function (res) {
            PC.nutBan(btn, false, 'Xác nhận và tạo tài khoản');
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            PC.kSave(res.data.token);
            window.location.href = '/account';
        });
    });
    id('btnLai').addEventListener('click', function () { id('b2').style.display = 'none'; id('b1').style.display = 'block'; id('tb').innerHTML = ''; });
</script>
@endpush