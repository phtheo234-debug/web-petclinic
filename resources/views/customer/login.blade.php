@extends('layouts.auth')
@section('title', 'Khách hàng đăng nhập')

@section('content')
<h1 class="h3 mb-1">Đăng nhập khách hàng</h1>
<p class="text-mute mb-4">Dành cho chủ nuôi đã có tài khoản.</p>
<div id="tb"></div>
<div id="frm">
    <div class="form-group"><label for="dd">Số điện thoại hoặc email</label><input id="dd" class="form-control" autofocus></div>
    <div class="form-group"><label for="mk">Mật khẩu</label><input id="mk" type="password" class="form-control" autocomplete="current-password"><small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small></div>
    <button id="btn" class="btn btn-primary btn-block">Đăng nhập</button>
</div>
<p class="text-center mt-3 mb-0">Chưa có tài khoản? <a href="/register">Đăng ký</a></p>
@endsection

@push('scripts')
<script>
    if (PC.ktoken()) window.location.href = '/account';
    var id = function (i) { return document.getElementById(i); };
    function vao() {
        var btn = id('btn'); PC.nutBan(btn, true, 'Đang đăng nhập...');
        PC.api('POST', '/api/v1/public/customer/login', { dinh_danh: id('dd').value, mat_khau: id('mk').value }).then(function (res) {
            PC.nutBan(btn, false, 'Đăng nhập');
            if (!res.ok) return PC.alert('tb', 'danger', res.status === 429 ? 'Bạn thử quá nhiều lần, vui lòng đợi 1 phút.' : PC.loi(res));
            PC.kSave(res.data.token); window.location.href = '/account';
        });
    }
    id('btn').addEventListener('click', vao);
    id('frm').addEventListener('keydown', function (e) { if (e.key === 'Enter') vao(); });
</script>
@endpush