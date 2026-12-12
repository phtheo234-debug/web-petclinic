@extends('layouts.public')
@section('title', 'Tài khoản khách hàng')

@section('content')
<section class="pc-section"><div class="container" style="max-width:880px">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <div><h3 class="mb-0" id="chao">Xin chào</h3><div class="text-mute" id="sdt"></div></div>
        <button class="btn btn-outline-primary" id="btnThoat"><i class="fas fa-sign-out-alt mr-1"></i>Đăng xuất</button>
    </div>
    <div id="tb"></div>

    <div class="card pc-stat mb-3"><div class="d-flex justify-content-between align-items-center">
        <div><div class="text-mute small">Điểm tích lũy</div><div class="num" id="diem">–</div><div class="small text-mute">10.000đ thanh toán = 1 điểm</div></div>
        <div class="pc-icon mb-0"><i class="fas fa-star"></i></div></div></div>

    <ul class="nav nav-pills mb-3" id="navK">
        <li class="nav-item"><a class="nav-link active" href="#" data-p="dat">Đặt lịch</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-p="lich">Lịch hẹn của tôi</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-p="diem">Lịch sử điểm</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-p="hs">Hồ sơ</a></li>
    </ul>

    {{-- Đặt lịch --}}
    <div class="card" id="p-dat"><div class="card-body">
        <div id="tbD"></div>
        <div class="form-group"><label>Thú cưng</label><select id="b_pet" class="form-control"></select></div>
        <div id="boxPetMoi" class="row" style="display:none">
            <div class="col-sm-4 form-group"><label>Tên thú cưng</label><input id="np_ten" class="form-control"></div>
            <div class="col-sm-3 form-group"><label>Loài</label><select id="np_loai" class="form-control"><option>Chó</option><option>Mèo</option><option>Khác</option></select></div>
            <div class="col-sm-3 form-group"><label>Giống</label><input id="np_giong" class="form-control"></div>
            <div class="col-sm-2 form-group"><label>Cân nặng (kg)</label><input id="np_cn" type="number" min="0.1" step="0.1" class="form-control"></div>
        </div>
        <label>Dịch vụ</label>
        <div class="mb-2">
            <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv1" name="dv" value="MEDICAL" class="custom-control-input" checked><label class="custom-control-label" for="dv1">Khám bệnh</label></div>
            <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv2" name="dv" value="SPA" class="custom-control-input"><label class="custom-control-label" for="dv2">Spa</label></div>
            <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv3" name="dv" value="BOTH" class="custom-control-input"><label class="custom-control-label" for="dv3">Khám và Spa</label></div>
        </div>
        <div id="boxSpa" class="border rounded p-2 mb-3" style="display:none"></div>
        <div class="form-group"><label>Ngày hẹn (từ ngày kia trở đi)</label><input id="b_ngay" type="date" class="form-control"></div>
        <label>Khung giờ <span class="text-mute small">(mỗi khung nhận tối đa 3 lịch)</span></label>
        <div id="slots" class="mb-3"></div>
        <div class="form-group"><label>Ghi chú (không bắt buộc)</label><input id="b_gc" class="form-control"></div>
        <p class="small text-mute">Hủy được chậm nhất lúc 17:00 ngày hôm trước ngày hẹn.</p>
        <button class="btn btn-primary btn-block" id="btnDat"><i class="far fa-calendar-check mr-1"></i>Xác nhận đặt lịch</button>
    </div></div>

    {{-- Lịch hẹn --}}
    <div class="card" id="p-lich" style="display:none"><div class="card-body"><div id="tbL"></div><div id="dsLich"></div></div></div>

    {{-- Điểm --}}
    <div class="card" id="p-diem" style="display:none"><div class="card-body"><div id="dsDiem"></div></div></div>

    {{-- Hồ sơ --}}
    <div class="card" id="p-hs" style="display:none"><div class="card-body">
        <div id="tbH"></div>
        <h6 class="text-mute">Thông tin liên hệ</h6>
        <div class="row">
            <div class="col-sm-6 form-group"><label>Họ tên</label><input id="h_ten" class="form-control" disabled></div>
            <div class="col-sm-6 form-group"><label>Số điện thoại</label><input id="h_phone" class="form-control" disabled></div>
        </div>
        <div class="row">
            <div class="col-sm-6 form-group"><label>Email</label><input id="h_email" type="email" class="form-control"></div>
            <div class="col-sm-6 form-group"><label>Địa chỉ</label><input id="h_dc" class="form-control"></div>
        </div>
        <button class="btn btn-primary mb-4" id="btnHs">Lưu thay đổi</button>
        <h6 class="text-mute">Đổi mật khẩu</h6>
        <div class="row">
            <div class="col-sm-4 form-group"><label>Mật khẩu hiện tại</label><input id="m_cu" type="password" class="form-control"></div>
            <div class="col-sm-4 form-group"><label>Mật khẩu mới</label><input id="m_moi" type="password" class="form-control"></div>
            <div class="col-sm-4 form-group"><label>Nhập lại</label><input id="m_xn" type="password" class="form-control"></div>
        </div>
        <button class="btn btn-outline-primary" id="btnMk">Đổi mật khẩu</button>
    </div></div>
</div></section>
@endsection

@push('scripts')
<script>
    var K = PC.kapi, E = PC.esc, id = function (i) { return document.getElementById(i); };
    if (!PC.ktoken()) window.location.href = '/login-khach';
    var slot = null, caChon = null, spaDaTai = false;
    var DV = { MEDICAL: 'Khám bệnh', SPA: 'Spa', BOTH: 'Khám và Spa' };
    var TT = { DA_XAC_NHAN: ['primary', 'Đã xác nhận'], DA_HUY: ['secondary', 'Đã hủy'], DA_HOAN_THANH: ['success', 'Hoàn thành'] };

    /* ----- chuyển tab ----- */
    document.getElementById('navK').addEventListener('click', function (e) {
        var a = e.target.closest('a[data-p]'); if (!a) return; e.preventDefault();
        Array.prototype.forEach.call(document.querySelectorAll('#navK .nav-link'), function (x) { x.classList.toggle('active', x === a); });
        ['dat', 'lich', 'diem', 'hs'].forEach(function (p) { id('p-' + p).style.display = p === a.dataset.p ? 'block' : 'none'; });
        if (a.dataset.p === 'lich') taiLich();
        if (a.dataset.p === 'diem') taiDiem();
    });
    id('btnThoat').addEventListener('click', PC.kLogout);

    /* ----- thông tin tài khoản ----- */
    function taiMe() {
        K('GET', '/api/v1/customer/me').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var a = res.data.account;
            id('chao').textContent = 'Xin chào, ' + a.ho_ten; id('sdt').textContent = a.phone + ' · ' + a.email;
            id('diem').textContent = a.diem_tich_luy;
            id('h_ten').value = a.ho_ten || ''; id('h_phone').value = a.phone; id('h_email').value = a.email; id('h_dc').value = a.diachi || '';
        });
    }

    /* ----- đặt lịch ----- */
    function homSau() { var d = new Date(); d.setDate(d.getDate() + 2); var m = d.getMonth() + 1, x = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (x < 10 ? '0' : '') + x; }
    id('b_ngay').min = homSau(); id('b_ngay').value = homSau();

    function taiPets() {
        K('GET', '/api/v1/customer/pets').then(function (res) {
            var ds = res.ok ? res.data.data : [];
            id('b_pet').innerHTML = ds.map(function (p) { return '<option value="' + p.pet_id + '">' + E(p.ten_thucung) + ' (' + E(p.loai) + ')</option>'; }).join('') + '<option value="">+ Thú cưng mới</option>';
            petMoi();
        });
    }
    function petMoi() { id('boxPetMoi').style.display = id('b_pet').value === '' ? 'flex' : 'none'; }
    id('b_pet').addEventListener('change', petMoi);

    function dongBoDV() {
        var dv = document.querySelector('input[name="dv"]:checked').value;
        id('boxSpa').style.display = dv === 'MEDICAL' ? 'none' : 'block';
        if (dv !== 'MEDICAL' && !spaDaTai) {
            spaDaTai = true;
            PC.api('GET', '/api/v1/public/spa-services').then(function (res) {
                if (!res.ok) return;
                id('boxSpa').innerHTML = res.data.data.map(function (s) {
                    return '<div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input spa-cb" id="sp' + s.item_id + '" value="' + s.item_id + '">' +
                        '<label class="custom-control-label" for="sp' + s.item_id + '">' + E(s.ten_sanpham) + ' <span class="text-mute">· ' + PC.tien(s.dongia) + '</span></label></div>';
                }).join('');
            });
        }
    }
    Array.prototype.forEach.call(document.querySelectorAll('input[name="dv"]'), function (r) { r.addEventListener('change', dongBoDV); });

    function taiSlots() {
        slot = null; caChon = null;
        PC.api('GET', '/api/v1/public/bookings/slots?ngay_hen=' + id('b_ngay').value).then(function (res) {
            if (!res.ok) return (id('slots').innerHTML = '<div class="text-danger small">' + E(PC.loi(res)) + '</div>');
            var ten = { SANG: 'Ca sáng (07:00 – 11:00)', CHIEU: 'Ca chiều (14:00 – 17:00)' };
            id('slots').innerHTML = ['SANG', 'CHIEU'].map(function (ca) {
                return '<div class="small text-mute mb-1 mt-2">' + ten[ca] + '</div><div class="pc-slots">' + res.data.data[ca].map(function (s) {
                    return '<button type="button" class="pc-slot" data-ca="' + ca + '" data-gio="' + s.gio + '"' + (s.con_lai <= 0 ? ' disabled' : '') + '>' + s.gio +
                        '<small>' + (s.con_lai <= 0 ? 'Đã đầy' : 'Còn ' + s.con_lai + ' chỗ') + '</small></button>';
                }).join('') + '</div>';
            }).join('');
        });
    }
    id('b_ngay').addEventListener('change', taiSlots);
    id('slots').addEventListener('click', function (e) {
        var b = e.target.closest('.pc-slot'); if (!b || b.disabled) return;
        Array.prototype.forEach.call(document.querySelectorAll('.pc-slot.on'), function (x) { x.classList.remove('on'); });
        b.classList.add('on'); slot = b.dataset.gio; caChon = b.dataset.ca;
    });

    id('btnDat').addEventListener('click', function () {
        var btn = this, pid = id('b_pet').value;
        if (!slot) return PC.alert('tbD', 'danger', 'Vui lòng chọn một khung giờ.');
        var body = {
            loai_dich_vu: document.querySelector('input[name="dv"]:checked').value, ngay_hen: id('b_ngay').value, ca_hen: caChon, gio_bat_dau: slot,
            ghi_chu_kham: id('b_gc').value || null,
            spa_ids: Array.prototype.map.call(document.querySelectorAll('.spa-cb:checked'), function (c) { return +c.value; })
        };
        if (pid) body.pet_id = +pid;
        else body.pet = { ten_thucung: id('np_ten').value, loai: id('np_loai').value, giong: id('np_giong').value || null, cannang: id('np_cn').value || null };

        PC.nutBan(btn, true, 'Đang đặt lịch...');
        K('POST', '/api/v1/customer/bookings', body).then(function (res) {
            PC.nutBan(btn, false, 'Xác nhận đặt lịch');
            if (!res.ok) { taiSlots(); return PC.alert('tbD', 'danger', PC.loi(res)); }
            PC.alert('tbD', 'success', res.data.message + ' Hạn hủy: ' + res.data.booking.han_huy + '.');
            taiSlots(); taiPets();
        });
    });

    /* ----- lịch hẹn ----- */
    function taiLich() {
        K('GET', '/api/v1/customer/bookings').then(function (res) {
            if (!res.ok) return PC.alert('tbL', 'danger', PC.loi(res));
            var ds = res.data.data;
            id('dsLich').innerHTML = ds.length ? ds.map(function (b) {
                var t = TT[b.trang_thai] || ['secondary', b.trang_thai];
                return '<div class="border rounded p-3 mb-2 d-flex justify-content-between flex-wrap"><div>' +
                    '<strong>' + E(b.ma_lich_hen) + '</strong> <span class="badge badge-' + t[0] + '">' + t[1] + '</span>' +
                    '<div>' + E(b.ten_thucung) + ' · ' + E(DV[b.loai_dich_vu]) + ' · ' + E(b.gio_bat_dau) + ' ngày ' + PC.ngay(b.ngay_hen) + '</div>' +
                    (b.trang_thai === 'DA_XAC_NHAN' ? '<div class="small text-mute">Hủy được tới ' + E(b.han_huy) + '</div>' : '') + '</div>' +
                    (b.trang_thai === 'DA_XAC_NHAN' ? '<div class="align-self-center"><button class="btn btn-sm btn-outline-danger" data-id="' + b.id + '"' + (b.co_the_huy ? '' : ' disabled') + '>' + (b.co_the_huy ? 'Hủy lịch' : 'Quá hạn hủy') + '</button></div>' : '') + '</div>';
            }).join('') : '<p class="text-mute mb-0">Bạn chưa có lịch hẹn nào.</p>';
        });
    }
    id('dsLich').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]'); if (!b) return;
        if (!confirm('Hủy lịch hẹn này?')) return;
        K('POST', '/api/v1/customer/bookings/' + b.dataset.id + '/cancel').then(function (res) {
            PC.alert('tbL', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
            if (res.ok) { taiLich(); taiSlots(); }
        });
    });

    /* ----- điểm ----- */
    function taiDiem() {
        K('GET', '/api/v1/customer/points').then(function (res) {
            if (!res.ok) return;
            id('diem').textContent = res.data.diem_tich_luy;
            var ds = res.data.lich_su;
            id('dsDiem').innerHTML = ds.length ? '<div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Ngày</th><th>Hóa đơn</th><th class="text-right">Giá trị</th><th class="text-right">Điểm</th></tr></thead><tbody>' +
                ds.map(function (x) { return '<tr><td>' + PC.gio(x.ngay) + '</td><td>' + E(x.mahoadon || '') + '</td><td class="text-right">' + PC.tien(x.tongtien) + '</td><td class="text-right"><b>+' + x.diem + '</b></td></tr>'; }).join('') + '</tbody></table></div>'
                : '<p class="text-mute mb-0">Chưa có hóa đơn nào được tích điểm.</p>';
        });
    }

    /* ----- hồ sơ ----- */
    id('btnHs').addEventListener('click', function () {
        K('PUT', '/api/v1/customer/profile', { email: id('h_email').value.trim(), diachi: id('h_dc').value || null }).then(function (res) {
            PC.alert('tbH', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
            if (res.ok) taiMe();
        });
    });
    id('btnMk').addEventListener('click', function () {
        K('PUT', '/api/v1/customer/change-password', { mat_khau_cu: id('m_cu').value, mat_khau_moi: id('m_moi').value, mat_khau_moi_confirmation: id('m_xn').value }).then(function (res) {
            PC.alert('tbH', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
            if (res.ok) { id('m_cu').value = id('m_moi').value = id('m_xn').value = ''; }
        });
    });

    taiMe(); taiPets(); taiSlots();
</script>
@endpush