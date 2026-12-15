@extends('layouts.app')
@section('title', 'Đổi mật khẩu')
@section('heading', 'Đổi mật khẩu')
@section('content')
<div class="card" style="max-width:520px">
    <div class="card-body">
        @if (auth()->user()->phai_doimatkhau)
            <div class="alert alert-warning">Bạn cần đổi mật khẩu trước khi sử dụng hệ thống.</div>
        @endif
        <div id="tb"></div>
        <div class="form-group">
            <label for="cu">Mật khẩu hiện tại</label>
            <input id="cu" type="password" class="form-control" autocomplete="current-password">
            <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small>
        </div>
        <div class="form-group">
            <label for="moi">Mật khẩu mới</label>
            <input id="moi" type="password" class="form-control" autocomplete="new-password">
            <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !). Mật khẩu mới phải khác mật khẩu cũ và không trùng mật khẩu tài khoản khác.</small>
        </div>
        <div class="form-group">
            <label for="xn">Nhập lại mật khẩu mới</label>
            <input id="xn" type="password" class="form-control" autocomplete="new-password">
            <small class="text-mute">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</small>
        </div>
        <button id="btn" class="btn btn-primary">Đổi mật khẩu</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('btn').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang xử lý...');
        PC.api('PUT', '/api/v1/users/change-password', {
            mat_khau_cu: document.getElementById('cu').value,
            mat_khau_moi: document.getElementById('moi').value,
            mat_khau_moi_confirmation: document.getElementById('xn').value
        }).then(function (res) {
            PC.nutBan(btn, false, 'Đổi mật khẩu');
            if (!res.ok) { return PC.alert('tb', 'danger', PC.loi(res)); }
            var u = PC.user(); if (u) { u.phai_doimatkhau = false; PC.saveUser(u); }
            PC.alert('tb', 'success', 'Đổi mật khẩu thành công, đang chuyển trang...');
            setTimeout(function () { window.location.href = '/dashboard'; }, 1000);
        });
    });
</script>
@endpush
