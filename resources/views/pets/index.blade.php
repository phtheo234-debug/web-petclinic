@extends('layouts.app')

@section('title', 'Thú cưng')
@section('heading', 'Chủ nuôi và hồ sơ thú cưng')

@section('content')
<div id="tb"></div>
<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-7 mb-2">
                <input id="q" class="form-control" placeholder="Tìm theo SĐT chủ nuôi, mã TCxxxx hoặc tên thú cưng">
            </div>
            <div class="col-md-5 text-md-right mb-2">
                <button id="btnTiepNhan" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Tiếp nhận thú cưng</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Thú cưng</th>
                        <th>Chủ nuôi</th>
                        <th>Cân nặng</th>
                        <th>Khám</th>
                        <th>Lịch hẹn</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="ds"></tbody>
            </table>
        </div>
        <p class="text-mute small mt-3 mb-0">Thứ tự ưu tiên: có lịch hẹn còn hiệu lực, rồi ca đang khám, rồi ca chờ có ghi chú.</p>
    </div>
</div>

{{-- Modal tiếp nhận --}}
<div class="modal fade" id="mdTN" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tiếp nhận thú cưng</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="tbTN"></div>
                <h6 class="text-mute">1. Chủ nuôi</h6>
                <div class="form-group">
                    <label for="o_phone">Số điện thoại chủ nuôi</label>
                    <input id="o_phone" class="form-control" inputmode="tel" placeholder="Nhập SĐT, hệ thống tự nhận diện chủ nuôi cũ">
                </div>
                <div id="o_cu" class="alert alert-success py-2" style="display:none"></div>
                <div id="o_moi">
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="o_ho_ten">Họ tên chủ nuôi mới</label>
                            <input id="o_ho_ten" class="form-control">
                        </div>
                        <div class="col-sm-6 form-group">
                            <label for="o_email">Email (không bắt buộc)</label>
                            <input id="o_email" type="email" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="o_diachi">Địa chỉ (không bắt buộc)</label>
                        <input id="o_diachi" class="form-control">
                    </div>
                </div>

                <h6 class="text-mute mt-2">2. Thú cưng</h6>
                <div class="row">
                    <div class="col-sm-6 form-group">
                        <label for="p_ten">Tên thú cưng</label>
                        <input id="p_ten" class="form-control">
                    </div>
                    <div class="col-sm-3 form-group">
                        <label for="p_loai">Loài</label>
                        <select id="p_loai" class="form-control">
                            <option>Chó</option>
                            <option>Mèo</option>
                            <option>Khác</option>
                        </select>
                    </div>
                    <div class="col-sm-3 form-group">
                        <label for="p_gioitinh">Giới tính</label>
                        <select id="p_gioitinh" class="form-control">
                            <option value="">Chưa rõ</option>
                            <option>Đực</option>
                            <option>Cái</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4 form-group">
                        <label for="p_giong">Giống</label>
                        <input id="p_giong" class="form-control">
                    </div>
                    <div class="col-sm-4 form-group">
                        <label for="p_ngaysinh">Ngày sinh</label>
                        <input id="p_ngaysinh" type="date" class="form-control">
                    </div>
                    <div class="col-sm-4 form-group">
                        <label for="p_cannang">Cân nặng ban đầu (kg)</label>
                        <input id="p_cannang" type="number" min="0.1" step="0.1" class="form-control">
                    </div>
                </div>
                <div class="custom-control custom-checkbox mb-2">
                    <input type="checkbox" class="custom-control-input" id="p_kham">
                    <label class="custom-control-label" for="p_kham">Khám bệnh ngay (đưa vào hàng đợi chờ khám)</label>
                </div>
                <div class="form-group">
                    <label for="p_ghichu">Ghi chú tiếp nhận</label>
                    <textarea id="p_ghichu" class="form-control" rows="2" style="height:auto" placeholder="Triệu chứng, lý do đến khám..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-primary" data-dismiss="modal">Hủy</button>
                <button id="btnLuuTN" class="btn btn-primary">Tạo hồ sơ</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal chi tiết --}}
<div class="modal fade" id="mdCT" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ctTitle">Chi tiết hồ sơ</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="ctBody"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    var VT = @json(auth()->user()->vaitro);
    var CO_TN = VT !== 'BAC_SI';
    var ds = [], ownerId = null;
    var KHAM = {
        KHONG_KHAM: ['secondary', 'Không khám'],
        CHO_KHAM: ['warning', 'Chờ khám'],
        DANG_KHAM: ['info', 'Đang khám'],
        DA_KHAM: ['success', 'Đã khám']
    };
    var LUUTRU = {
        NGOAI_TRU: 'Ngoại trú',
        NOI_TRU: 'Nội trú',
        DA_XUAT_VIEN: 'Đã xuất viện',
        CHUYEN_VIEN: 'Chuyển viện'
    };
    var HUONG = {
        OUTPATIENT: 'Ngoại trú',
        INPATIENT: 'Nội trú',
        SURGERY: 'Phẫu thuật',
        TRANSFER: 'Chuyển viện'
    };
    var DV = {
        MEDICAL: 'Khám',
        SPA: 'Spa',
        BOTH: 'Khám + Spa'
    };
    var $ = window.jQuery, E = PC.esc;

    if (!CO_TN) document.getElementById('btnTiepNhan').style.display = 'none';

    function tai() {
        var q = encodeURIComponent(document.getElementById('q').value.trim());
        PC.api('GET', '/api/v1/pets?q=' + q).then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            ds = res.data.data;
            ve();
        });
    }

    function ve() {
        if (!ds.length) {
            document.getElementById('ds').innerHTML = '<tr><td colspan="7" class="text-center text-mute py-4">Không có hồ sơ phù hợp.</td></tr>';
            return;
        }
        document.getElementById('ds').innerHTML = ds.map(function (p) {
            var k = KHAM[p.trangthai_kham] || ['secondary', p.trangthai_kham];
            var c = p.chu_nuoi || {};
            var hen = p.lich_hen
                ? '<span class="badge badge-primary">' + PC.ngay(p.lich_hen.ngay_hen) + ' ' + E(p.lich_hen.gio_bat_dau || '') + '</span>'
                : '<span class="text-mute">–</span>';
            var hang = (CO_TN && p.trangthai_kham !== 'DANG_KHAM')
                ? '<button class="btn btn-sm btn-outline-primary ml-1" data-act="queue" data-id="' + p.pet_id + '">Vào hàng đợi</button>'
                : '';

            return '<tr>' +
                '<td><strong>' + E(p.mathucung) + '</strong></td>' +
                '<td>' + E(p.ten_thucung) + '<div class="small text-mute">' + E(p.loai) + (p.giong ? ' · ' + E(p.giong) : '') + '</div></td>' +
                '<td>' + E(c.ho_ten) + '<div class="small text-mute">' + E(c.phone) + '</div></td>' +
                '<td>' + (p.cannang != null ? E(p.cannang) + ' kg' : '–') + '</td>' +
                '<td><span class="badge badge-' + k[0] + '">' + k[1] + '</span></td>' +
                '<td>' + hen + '</td>' +
                '<td class="text-right text-nowrap"><button class="btn btn-sm btn-outline-primary" data-act="ct" data-id="' + p.pet_id + '">Chi tiết</button>' + hang + '</td>' +
                '</tr>';
        }).join('');
    }

    /* ---------- Tiếp nhận ---------- */
    function datLaiForm() {
        ownerId = null;
        ['o_phone', 'o_ho_ten', 'o_email', 'o_diachi', 'p_ten', 'p_giong', 'p_ngaysinh', 'p_cannang', 'p_ghichu'].forEach(function (k) {
            document.getElementById(k).value = '';
        });
        document.getElementById('p_loai').value = 'Chó';
        document.getElementById('p_gioitinh').value = '';
        document.getElementById('p_kham').checked = false;
        document.getElementById('o_cu').style.display = 'none';
        document.getElementById('o_moi').style.display = 'block';
        document.getElementById('tbTN').innerHTML = '';
    }

    var traCuuChu = PC.debounce(function () {
        var phone = document.getElementById('o_phone').value.trim();
        ownerId = null;
        document.getElementById('o_cu').style.display = 'none';
        document.getElementById('o_moi').style.display = 'block';
        if (phone.length < 9) return;

        PC.api('GET', '/api/v1/owners?q=' + encodeURIComponent(phone)).then(function (res) {
            if (!res.ok) return;
            var tim = res.data.data.filter(function (o) { return o.phone === phone; })[0];
            if (tim) {
                ownerId = tim.owner_id;
                var box = document.getElementById('o_cu');
                box.textContent = 'Đã có chủ nuôi: ' + tim.ho_ten + ' (' + tim.thu_cung_count + ' thú cưng). Hồ sơ cũ được giữ nguyên, không ghi đè.';
                box.style.display = 'block';
                document.getElementById('o_moi').style.display = 'none';
            }
        });
    }, 400);

    document.getElementById('o_phone').addEventListener('input', traCuuChu);
    document.getElementById('btnTiepNhan').addEventListener('click', function () {
        datLaiForm();
        $('#mdTN').modal('show');
    });

    document.getElementById('btnLuuTN').addEventListener('click', function () {
        var btn = this, v = function (id) { return document.getElementById(id).value.trim(); };
        var body = {
            ten_thucung: v('p_ten'),
            loai: v('p_loai'),
            giong: v('p_giong') || null,
            gioitinh: v('p_gioitinh') || null,
            ngaysinh: v('p_ngaysinh') || null,
            cannang: v('p_cannang'),
            kham_benh: document.getElementById('p_kham').checked,
            ghi_chu_tiep_nhan: v('p_ghichu') || null
        };
        if (ownerId) {
            body.owner_id = ownerId;
        } else {
            body.owner = {
                phone: v('o_phone'),
                ho_ten: v('o_ho_ten'),
                email: v('o_email') || null,
                diachi: v('o_diachi') || null
            };
        }

        PC.nutBan(btn, true, 'Đang tạo...');
        PC.api('POST', '/api/v1/pets', body).then(function (res) {
            PC.nutBan(btn, false, 'Tạo hồ sơ');
            if (!res.ok) return PC.alert('tbTN', 'danger', PC.loi(res));
            $('#mdTN').modal('hide');
            PC.alert('tb', 'success', res.data.message);
            tai();
        });
    });

    /* ---------- Chi tiết ---------- */
    function moCT(id) {
        document.getElementById('ctBody').innerHTML = '<p class="text-mute">Đang tải...</p>';
        $('#mdCT').modal('show');
        PC.api('GET', '/api/v1/pets/' + id).then(function (res) {
            if (!res.ok) {
                document.getElementById('ctBody').innerHTML = '<div class="alert alert-danger">' + E(PC.loi(res)) + '</div>';
                return;
            }
            veCT(res.data);
        });
    }

    function veCT(d) {
        var p = d.pet, c = p.chu_nuoi || {}, k = KHAM[d.trangthai_kham] || ['secondary', d.trangthai_kham];
        document.getElementById('ctTitle').textContent = p.mathucung + ' · ' + p.ten_thucung;

        var hen = (d.lich_hen || []).map(function (h) {
            return '<li>' + PC.ngay(h.ngay_hen) + ' ' + E(h.gio_bat_dau || '') + ' · ' + E(DV[h.loai_dich_vu] || h.loai_dich_vu) + ' (' + E(h.ma_lich_hen) + ')</li>';
        }).join('') || '<li class="text-mute">Không có</li>';

        var phieu = (d.phieu_kham || []).map(function (f) {
            var hd = f.hoa_don ? E(f.hoa_don.mahoadon) + ' · ' + PC.tien(f.hoa_don.tongtien) : '<span class="text-mute">Chưa thanh toán</span>';
            return '<tr>' +
                '<td>' + PC.gio(f.ngaykham) + '</td>' +
                '<td>' + E(f.bac_si ? f.bac_si.ho_ten : '') + '</td>' +
                '<td>' + E(f.chandoan || '') + '</td>' +
                '<td>' + E(HUONG[f.huong_xuly] || f.huong_xuly) + '</td>' +
                '<td>' + (f.cannangkhi_kham != null ? E(f.cannangkhi_kham) + ' kg' : '') + '</td>' +
                '<td>' + hd + '</td>' +
                '</tr>';
        }).join('') || '<tr><td colspan="6" class="text-center text-mute">Chưa có phiếu khám.</td></tr>';

        var capNhat = (VT === 'BAC_SI' || VT === 'NHAN_VIEN' || VT === 'QUAN_TRI')
            ? '<div class="form-inline mt-2">' +
              '<label class="mr-2 mb-0">Cập nhật cân nặng (kg)</label>' +
              '<input id="ct_w" type="number" min="0.1" step="0.1" class="form-control form-control-sm mr-2" style="width:110px" value="' + E(p.cannang || '') + '">' +
              '<button class="btn btn-sm btn-primary" id="btnW" data-id="' + p.pet_id + '">Lưu</button>' +
              '</div><div id="tbW" class="mt-2"></div>'
            : '';

        document.getElementById('ctBody').innerHTML =
            '<div class="row">' +
                '<div class="col-md-6">' +
                    '<h6 class="text-mute">Thú cưng</h6>' +
                    '<div>' + E(p.ten_thucung) + ' · ' + E(p.loai) + (p.giong ? ' · ' + E(p.giong) : '') + '</div>' +
                    '<div class="small text-mute">Giới tính: ' + E(p.gioitinh || 'chưa rõ') + ' · Ngày sinh: ' + (PC.ngay(p.ngaysinh) || 'chưa rõ') + '</div>' +
                    '<div class="mt-1">Cân nặng hiện tại: <strong>' + (p.cannang != null ? E(p.cannang) + ' kg' : '–') + '</strong></div>' +
                    capNhat +
                '</div>' +
                '<div class="col-md-6">' +
                    '<h6 class="text-mute">Chủ nuôi</h6>' +
                    '<div>' + E(c.ho_ten) + '</div>' +
                    '<div class="small text-mute">' + E(c.phone) + (c.email ? ' · ' + E(c.email) : '') + '</div>' +
                    '<div class="small text-mute">' + E(c.diachi || '') + '</div>' +
                '</div>' +
            '</div><hr>' +
            '<div class="row">' +
                '<div class="col-md-6">' +
                    '<h6 class="text-mute">Trạng thái</h6>' +
                    '<div>Khám: <span class="badge badge-' + k[0] + '">' + k[1] + '</span></div>' +
                    '<div>Lưu trú: ' + E(LUUTRU[p.trangthai] || p.trangthai) + (p.long_nuoi ? ' (' + E(p.long_nuoi.ten_long) + ')' : '') + '</div>' +
                '</div>' +
                '<div class="col-md-6">' +
                    '<h6 class="text-mute">Lịch hẹn còn hiệu lực</h6>' +
                    '<ul class="pl-3 mb-0">' + hen + '</ul>' +
                '</div>' +
            '</div><hr>' +
            '<h6 class="text-mute">Tiểu sử các lần khám</h6>' +
            '<div class="table-responsive">' +
                '<table class="table table-sm">' +
                    '<thead><tr><th>Ngày khám</th><th>Bác sĩ</th><th>Chẩn đoán</th><th>Hướng xử lý</th><th>Cân nặng</th><th>Hóa đơn</th></tr></thead>' +
                    '<tbody>' + phieu + '</tbody>' +
                '</table>' +
            '</div>';
    }

    document.getElementById('ctBody').addEventListener('click', function (e) {
        var b = e.target.closest('#btnW');
        if (!b) return;
        PC.nutBan(b, true, 'Đang lưu...');
        PC.api('PUT', '/api/v1/pets/' + b.dataset.id, { weight: document.getElementById('ct_w').value }).then(function (res) {
            PC.nutBan(b, false, 'Lưu');
            PC.alert('tbW', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
            if (res.ok) tai();
        });
    });

    /* ---------- Bảng ---------- */
    document.getElementById('ds').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        if (b.dataset.act === 'ct') return moCT(b.dataset.id);
        if (b.dataset.act === 'queue') {
            var ghiChu = prompt('Ghi chú ưu tiên cho ca khám (có thể để trống):', '');
            if (ghiChu === null) return;
            PC.api('POST', '/medical/queue', { pet_id: b.dataset.id, ghi_chu: ghiChu || null }).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok) tai();
            });
        }
    });

    document.getElementById('q').addEventListener('input', PC.debounce(tai, 300));
    tai();
</script>
@endpush
