@extends('layouts.app')
@section('title', 'Hồ sơ cá nhân')
@section('heading', 'Hồ sơ cá nhân')
@section('content')
<div class="card" style="max-width:620px">
    <div class="card-body">
        <div id="tb"></div>
        <div class="row">
            <div class="col-sm-6 form-group">
                <label>Tên đăng nhập</label>
                <input id="username" class="form-control" disabled>
            </div>
            <div class="col-sm-6 form-group">
                <label>Vai trò</label>
                <input id="vaitro" class="form-control" disabled>
            </div>
        </div>
        <div class="form-group">
            <label for="ho_ten">Họ và tên</label>
            <input id="ho_ten" class="form-control">
        </div>
        <div class="row">
            <div class="col-sm-7 form-group">
                <label for="email">Email</label>
                <input id="email" type="email" class="form-control">
            </div>
            <div class="col-sm-5 form-group">
                <label for="phone">Số điện thoại</label>
                <input id="phone" class="form-control">
            </div>
        </div>
        <button id="btn" class="btn btn-primary mr-2">Lưu thay đổi</button>
        <a href="/change-password" class="btn btn-outline-primary">Đổi mật khẩu</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function dien(u) {
        ['username', 'vaitro', 'ho_ten', 'email', 'phone'].forEach(function (k) {
            document.getElementById(k).value = u[k] || '';
        });
    }
    PC.api('GET', '/api/v1/users/me').then(function (res) {
        if (res.ok) dien(res.data.user);
    });
    document.getElementById('btn').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('PUT', '/api/v1/users/profile', {
            ho_ten: document.getElementById('ho_ten').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value
        }).then(function (res) {
            PC.nutBan(btn, false, 'Lưu thay đổi');
            if (!res.ok) { return PC.alert('tb', 'danger', PC.loi(res)); }
            PC.saveUser(res.data.user);
            dien(res.data.user);
            PC.alert('tb', 'success', res.data.message);
        });
    });
</script>
@endpush
