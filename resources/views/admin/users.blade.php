@extends('layouts.app')
@section('title', 'Tài khoản nhân sự')
@section('heading', 'Quản lý tài khoản nhân sự')

@section('content')
<div id="tb"></div>
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-mute">Tài khoản Quản trị viên và tài khoản đang đăng nhập không thể sửa, khóa hoặc xóa.</span>
            <button id="btnThem" class="btn btn-primary"><i class="fas fa-user-plus mr-1"></i>Thêm nhân sự</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Vai trò</th><th>Trạng thái</th><th></th></tr>
                </thead>
                <tbody id="ds"></tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal thêm/sửa --}}
<div class="modal fade" id="mdForm" tabindex="-1" role="dialog">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="mdTitle">Thêm nhân sự</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div id="tbForm"></div>
            <input type="hidden" id="f_id">
            <div class="form-group"><label>Tên đăng nhập</label><input id="f_username" class="form-control" placeholder="vd: bacsi02"></div>
            <div class="form-group"><label>Họ và tên</label><input id="f_ho_ten" class="form-control"></div>
            <div class="row">
                <div class="col-sm-7 form-group"><label>Email</label><input id="f_email" type="email" class="form-control"></div>
                <div class="col-sm-5 form-group"><label>Số điện thoại</label><input id="f_phone" class="form-control"></div>
            </div>
            <div class="row">
                <div class="col-sm-6 form-group"><label>Vai trò</label>
                    <select id="f_vaitro" class="form-control"><option value="BAC_SI">Bác sĩ</option><option value="NHAN_VIEN">Nhân viên</option></select></div>
                <div class="col-sm-6 form-group"><label>Trạng thái</label>
                    <select id="f_trangthai" class="form-control"><option value="HOAT_DONG">Hoạt động</option><option value="TAM_NGUNG">Tạm ngưng</option><option value="KHOA">Khóa</option></select></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline-primary" data-dismiss="modal">Hủy</button>
            <button id="btnLuu" class="btn btn-primary">Lưu</button>
        </div>
    </div></div>
</div>

{{-- Modal mật khẩu tạm --}}
<div class="modal fade" id="mdTam" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Mật khẩu tạm</h5></div>
        <div class="modal-body">
            <p class="mb-1">Bàn giao mật khẩu này cho <strong id="tamTen"></strong>. Mật khẩu <u>chỉ hiển thị một lần</u>, nhân sự phải đổi ở lần đăng nhập đầu.</p>
            <p class="small text-mute mb-0">Tối thiểu 6 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt (vd: @, #, $, !).</p>
            <h3 class="text-center my-3"><code id="tamMk"></code></h3>
        </div>
        <div class="modal-footer"><button class="btn btn-primary" data-dismiss="modal">Đã ghi lại</button></div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
    var ME = (PC.user() || {}).user_id, ds = [];
    var NHAN = { QUAN_TRI: 'Quản trị', BAC_SI: 'Bác sĩ', NHAN_VIEN: 'Nhân viên' };
    var TT = { HOAT_DONG: ['success', 'Hoạt động'], TAM_NGUNG: ['warning', 'Tạm ngưng'], KHOA: ['danger', 'Khóa'] };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function tai() {
        PC.api('GET', '/api/v1/admin/users').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            ds = res.data.data; ve();
        });
    }

    function ve() {
        document.getElementById('ds').innerHTML = ds.map(function (u) {
            var khoa = u.vaitro === 'QUAN_TRI' || u.user_id === ME;
            var t = TT[u.trangthai] || ['secondary', u.trangthai];
            var hd = khoa ? '<span class="text-mute small">Không thể thao tác</span>' :
                '<button class="btn btn-sm btn-outline-primary mr-1" data-act="sua" data-id="' + u.user_id + '">Sửa</button>' +
                '<button class="btn btn-sm btn-outline-primary mr-1" data-act="mk" data-id="' + u.user_id + '">Cấp lại MK</button>' +
                '<button class="btn btn-sm btn-outline-danger" data-act="xoa" data-id="' + u.user_id + '">Xóa</button>';
            return '<tr><td>' + esc(u.username) + '</td><td>' + esc(u.ho_ten) + '</td><td>' + esc(u.email) + '</td><td>' + esc(u.phone) +
                '</td><td><span class="pc-role">' + esc(NHAN[u.vaitro] || u.vaitro) + '</span></td>' +
                '<td><span class="badge badge-' + t[0] + '">' + t[1] + '</span></td><td class="text-right text-nowrap">' + hd + '</td></tr>';
        }).join('');
    }

    function mo(u) {
        document.getElementById('tbForm').innerHTML = '';
        document.getElementById('mdTitle').textContent = u ? 'Sửa nhân sự' : 'Thêm nhân sự';
        document.getElementById('f_id').value = u ? u.user_id : '';
        var u0 = u || { username: '', ho_ten: '', email: '', phone: '', vaitro: 'BAC_SI', trangthai: 'HOAT_DONG' };
        ['username', 'ho_ten', 'email', 'phone', 'vaitro', 'trangthai'].forEach(function (k) {
            document.getElementById('f_' + k).value = u0[k];
        });
        document.getElementById('f_username').disabled = !!u;
        $('#mdForm').modal('show');
    }

    function hienTam(ten, mk) {
        document.getElementById('tamTen').textContent = ten;
        document.getElementById('tamMk').textContent = mk;
        $('#mdTam').modal('show');
    }

    function tim(id) { return ds.filter(function (x) { return x.user_id == id; })[0]; }

    document.getElementById('btnThem').addEventListener('click', function () { mo(null); });

    document.getElementById('btnLuu').addEventListener('click', function () {
        var btn = this, id = document.getElementById('f_id').value;
        var body = {
            ho_ten: document.getElementById('f_ho_ten').value,
            email: document.getElementById('f_email').value,
            phone: document.getElementById('f_phone').value,
            vaitro: document.getElementById('f_vaitro').value,
            trangthai: document.getElementById('f_trangthai').value
        };
        if (!id) body.username = document.getElementById('f_username').value;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api(id ? 'PUT' : 'POST', '/api/v1/admin/users' + (id ? '/' + id : ''), body).then(function (res) {
            PC.nutBan(btn, false, 'Lưu');
            if (!res.ok) return PC.alert('tbForm', 'danger', PC.loi(res));
            $('#mdForm').modal('hide');
            PC.alert('tb', 'success', res.data.message);
            tai();
            if (res.data.mat_khau_tam) {
                setTimeout(function () { hienTam(res.data.user.ho_ten, res.data.mat_khau_tam); }, 400);
            }
        });
    });

    document.getElementById('ds').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]'); if (!b) return;
        var u = tim(b.dataset.id); if (!u) return;
        if (b.dataset.act === 'sua') return mo(u);
        if (b.dataset.act === 'mk') {
            if (!confirm('Cấp lại mật khẩu tạm cho ' + u.ho_ten + '? Mọi phiên đăng nhập cũ sẽ bị thu hồi.')) return;
            return PC.api('POST', '/api/v1/admin/users/' + u.user_id + '/reset-password').then(function (res) {
                if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
                hienTam(u.ho_ten, res.data.mat_khau_tam);
            });
        }
        if (b.dataset.act === 'xoa') {
            if (!confirm('Xóa tài khoản ' + u.username + '?')) return;
            PC.api('DELETE', '/api/v1/admin/users/' + u.user_id).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok) tai();
            });
        }
    });

    tai();
</script>
@endpush