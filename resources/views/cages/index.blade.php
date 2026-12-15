@extends('layouts.app')
@section('title', 'Lồng lưu trú')
@section('heading', 'Lồng lưu trú và nội trú')

@section('content')
<div id="tb"></div>

<div id="khuXep" style="display:none" class="card mb-4">
    <div class="card-body">
        <h5>Yêu cầu lưu trú chờ xếp lồng</h5>
        <div id="dsYC"></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0">Danh mục lồng</h5>
    <button id="btnThem" class="btn btn-primary" style="display:none"><i class="fas fa-plus mr-1"></i>Thêm lồng</button>
</div>
<input id="qLong" class="form-control mb-3" placeholder="Tìm lồng theo tên, mã lồng hoặc tên, mã thú cưng đang ở trong lồng">
<div class="row" id="dsLong"></div>

{{-- Modal thêm/sửa lồng --}}
<div class="modal fade" id="mdLong" tabindex="-1" role="dialog">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="mdTitle">Thêm lồng</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div id="tbForm"></div>
            <input type="hidden" id="f_id">
            <div class="form-group"><label>Tên lồng</label><input id="f_ten" class="form-control"></div>
            <div class="row">
                <div class="col-sm-6 form-group"><label>Loại lồng</label>
                    <select id="f_loai" class="form-control">
                        <option value="THUONG">Thường</option>
                        <option value="CAP_CUU_ICU">Cấp cứu ICU</option>
                        <option value="CACH_LY">Cách ly</option>
                    </select></div>
                <div class="col-sm-6 form-group"><label>Loài áp dụng</label>
                    <select id="f_ap" class="form-control">
                        <option value="TAT_CA">Tất cả</option>
                        <option value="CHO">Chó</option>
                        <option value="MEO">Mèo</option>
                    </select></div>
            </div>
            <div class="row">
                <div class="col-sm-6 form-group"><label>Sức chứa</label><input id="f_sc" type="number" min="1" class="form-control"></div>
                <div class="col-sm-6 form-group"><label>Tải trọng tối đa (kg)</label><input id="f_tt" type="number" min="0.1" step="0.1" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline-primary" data-dismiss="modal">Hủy</button>
            <button id="btnLuu" class="btn btn-primary">Lưu</button>
        </div>
    </div></div>
</div>
{{-- Modal ghi nhận Spa --}}
<div class="modal fade" id="mdSpa" tabindex="-1" role="dialog">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="spaTitle">Ghi nhận Spa</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div id="tbSpa"></div>
            <input type="hidden" id="s_pet">
            <div class="form-group"><label>Dịch vụ Spa</label><select id="s_dv" class="form-control"></select></div>
            <div class="row">
                <div class="col-4 form-group"><label>Số lượng</label><input id="s_sl" type="number" min="1" value="1" class="form-control"></div>
                <div class="col-8 form-group"><label>Ghi chú</label><input id="s_gc" class="form-control"></div>
            </div>
            <p class="small text-mute mb-0">Chi phí được cộng dồn vào hóa đơn xuất viện, không trừ tồn kho.</p>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-primary" data-dismiss="modal">Hủy</button>
            <button class="btn btn-primary" id="btnSpa">Ghi nhận</button></div>
    </div></div>
</div>

@endsection

@push('scripts')
<script>
    var VT = @json(auth()->user()->vaitro);
    var QUAN_TRI = VT === 'QUAN_TRI', XEP = VT === 'QUAN_TRI' || VT === 'NHAN_VIEN';
    var $ = window.jQuery, E = PC.esc, longs = [];
    var TT = {
        CON_TRONG: ['success', 'Trống'],
        DA_CO_THU: ['info', 'Có thú'],
        DANG_VE_SINH: ['warning', 'Đang vệ sinh'],
        BAO_TRI: ['secondary', 'Bảo trì']
    };
    var LOAI = { THUONG: 'Thường', CAP_CUU_ICU: 'Cấp cứu ICU', CACH_LY: 'Cách ly' };
    var AP = { TAT_CA: 'Tất cả loài', CHO: 'Chó', MEO: 'Mèo' };

    if (XEP) document.getElementById('khuXep').style.display = 'block';
    if (QUAN_TRI) document.getElementById('btnThem').style.display = 'inline-block';

    function taiLong() {
        PC.api('GET', '/api/v1/cages').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            longs = res.data.data;
            veLong();
        });
    }

    function khopLong(c) {
        var q = document.getElementById('qLong').value.trim().toLowerCase();
        if (!q) return true;
        var chuoi = [c.malong, c.ten_long].concat((c.thu_cung || []).map(function (p) { return p.mathucung + ' ' + p.ten_thucung; })).join(' ').toLowerCase();
        return chuoi.indexOf(q) >= 0;
    }

    function veLong() {
        document.getElementById('dsLong').innerHTML = longs.filter(khopLong).map(function (c) {
            var t = TT[c.trangthai] || ['secondary', c.trangthai];
            var thu = (c.thu_cung || []).map(function (p) {
                return '<div class="small">' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + ' (' + E(p.loai) + ', ' + E(p.cannang) + ' kg)</div>';
            }).join('') || '<div class="small text-mute">Chưa có thú</div>';

            var qt = '';
            if (QUAN_TRI) {
                qt = '<div class="mt-2 text-nowrap">' +
                    '<button class="btn btn-sm btn-outline-primary mr-1" data-act="sua" data-id="' + c.cage_id + '">Sửa</button>' +
                    (c.trangthai === 'DANG_VE_SINH' || c.trangthai === 'BAO_TRI'
                        ? '<button class="btn btn-sm btn-outline-primary mr-1" data-act="tt" data-v="CON_TRONG" data-id="' + c.cage_id + '">Sẵn sàng</button>'
                        : '<button class="btn btn-sm btn-outline-primary mr-1" data-act="tt" data-v="DANG_VE_SINH" data-id="' + c.cage_id + '">Vệ sinh</button>' +
                          '<button class="btn btn-sm btn-outline-primary mr-1" data-act="tt" data-v="BAO_TRI" data-id="' + c.cage_id + '">Bảo trì</button>') +
                    '<button class="btn btn-sm btn-outline-danger" data-act="xoa" data-id="' + c.cage_id + '">Xóa</button></div>';
            }

            return '<div class="col-md-6 col-xl-4 mb-3"><div class="card h-100"><div class="card-body">' +
                '<div class="d-flex justify-content-between"><strong>' + E(c.malong) + ' · ' + E(c.ten_long) + '</strong>' +
                '<span class="badge badge-' + t[0] + '">' + t[1] + '</span></div>' +
                '<div class="small text-mute mb-2">' + E(LOAI[c.loailong] || c.loailong) + ' · ' + E(AP[c.loai_ap_dung] || c.loai_ap_dung) +
                ' · Tối đa ' + E(c.tai_trong_toi_da) + ' kg · ' + c.soluonghientai + '/' + c.succhua + ' chỗ</div>' + thu + qt + '</div></div></div>';
        }).join('');
    }

    function taiYeuCau() {
        if (!XEP) return;
        PC.api('GET', '/api/v1/boarding/requests').then(function (res) {
            var box = document.getElementById('dsYC');
            if (!res.ok) return (box.innerHTML = '<div class="alert alert-danger">' + E(PC.loi(res)) + '</div>');
            var ds = res.data.data;
            if (!ds.length) return (box.innerHTML = '<p class="text-mute mb-0">Không có yêu cầu nào đang chờ.</p>');

            box.innerHTML = ds.map(function (r) {
                var opts = r.long_hop_le.map(function (c) {
                    return '<option value="' + c.cage_id + '"' + (r.goi_y && r.goi_y.cage_id === c.cage_id ? ' selected' : '') + '>' + E(c.malong + ' · ' + c.ten_long) + '</option>';
                }).join('');
                var p = r.pet;

                return '<div class="border rounded p-3 mb-2"><div class="d-flex justify-content-between flex-wrap">' +
                    '<div><strong>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</strong> <span class="text-mute">(' + E(p.loai) + (p.giong ? ', ' + E(p.giong) : '') + ', ' + E(p.cannang) + ' kg)</span>' +
                    '<div class="small text-mute">Chỉ định: ' + E(LOAI[r.loai_long_yeu_cau] || r.loai_long_yeu_cau) + (r.yeu_cau_cach_ly ? ' · Cần cách ly' : '') +
                    (r.chan_doan ? ' · Chẩn đoán: ' + E(r.chan_doan) : '') + (r.dang_o_long ? ' · Đang ở lồng khác (chuyển lồng)' : '') + '</div></div>' +
                    '<div class="form-inline mt-2">' +
                    (opts ? '<select class="form-control form-control-sm mr-2" id="sel' + r.request_id + '">' + opts + '</select>' +
                        '<button class="btn btn-sm btn-primary" data-act="xep" data-id="' + r.request_id + '">Xác nhận xếp lồng</button>'
                        : '<span class="text-danger small">Hiện không có lồng phù hợp</span>') +
                    '</div></div></div>';
            }).join('');
        });
    }

    function lamMoi() { taiLong(); taiYeuCau(); }
    function tim(id) { return longs.filter(function (c) { return c.cage_id == id; })[0]; }

    function moForm(c) {
        document.getElementById('tbForm').innerHTML = '';
        document.getElementById('mdTitle').textContent = c ? 'Sửa lồng ' + c.malong : 'Thêm lồng';
        document.getElementById('f_id').value = c ? c.cage_id : '';
        document.getElementById('f_ten').value = c ? c.ten_long : '';
        document.getElementById('f_loai').value = c ? c.loailong : 'THUONG';
        document.getElementById('f_ap').value = c ? c.loai_ap_dung : 'TAT_CA';
        document.getElementById('f_sc').value = c ? c.succhua : 1;
        document.getElementById('f_tt').value = c ? c.tai_trong_toi_da : '';
        $('#mdLong').modal('show');
    }

    document.getElementById('btnThem').addEventListener('click', function () { moForm(null); });

    document.getElementById('btnLuu').addEventListener('click', function () {
        var btn = this, id = document.getElementById('f_id').value;
        var body = {
            ten_long: document.getElementById('f_ten').value,
            loailong: document.getElementById('f_loai').value,
            loai_ap_dung: document.getElementById('f_ap').value,
            succhua: document.getElementById('f_sc').value,
            tai_trong_toi_da: document.getElementById('f_tt').value
        };
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api(id ? 'PUT' : 'POST', '/api/v1/admin/cages' + (id ? '/' + id : ''), body).then(function (res) {
            PC.nutBan(btn, false, 'Lưu');
            if (!res.ok) return PC.alert('tbForm', 'danger', PC.loi(res));
            $('#mdLong').modal('hide');
            PC.alert('tb', 'success', res.data.message);
                var dsSpa = null;
    function moSpa(petId, ten) {
        document.getElementById('tbSpa').innerHTML = '';
        document.getElementById('s_pet').value = petId;
        document.getElementById('spaTitle').textContent = 'Ghi nhận Spa cho ' + ten;
        document.getElementById('s_sl').value = 1; document.getElementById('s_gc').value = '';
        var mo = function () { $('#mdSpa').modal('show'); };
        if (dsSpa) return mo();
        PC.api('GET', '/api/v1/spa-services').then(function (res) {
            dsSpa = res.ok ? res.data.data : [];
            document.getElementById('s_dv').innerHTML = dsSpa.map(function (s) {
                return '<option value="' + s.item_id + '">' + E(s.ten_sanpham) + ' (' + PC.tien(s.dongia) + ')</option>';
            }).join('');
            mo();
        });
    }
    document.getElementById('btnSpa').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/spa/usages', {
            pet_id: document.getElementById('s_pet').value, item_id: document.getElementById('s_dv').value,
            soluong: document.getElementById('s_sl').value, ghichu: document.getElementById('s_gc').value || null
        }).then(function (res) {
            PC.nutBan(btn, false, 'Ghi nhận');
            if (!res.ok) return PC.alert('tbSpa', 'danger', PC.loi(res));
            $('#mdSpa').modal('hide');
            PC.alert('tb', 'success', res.data.message);
        });
    });

    lamMoi();
        });
    });

    document.getElementById('dsLong').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        var c = tim(b.dataset.id);
        if (!c) return;

        if (b.dataset.act === 'sua') return moForm(c);
        if (b.dataset.act === 'tt') {
            return PC.api('PUT', '/api/v1/admin/cages/' + c.cage_id + '/status', { trangthai: b.dataset.v }).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                    var dsSpa = null;
    function moSpa(petId, ten) {
        document.getElementById('tbSpa').innerHTML = '';
        document.getElementById('s_pet').value = petId;
        document.getElementById('spaTitle').textContent = 'Ghi nhận Spa cho ' + ten;
        document.getElementById('s_sl').value = 1; document.getElementById('s_gc').value = '';
        var mo = function () { $('#mdSpa').modal('show'); };
        if (dsSpa) return mo();
        PC.api('GET', '/api/v1/spa-services').then(function (res) {
            dsSpa = res.ok ? res.data.data : [];
            document.getElementById('s_dv').innerHTML = dsSpa.map(function (s) {
                return '<option value="' + s.item_id + '">' + E(s.ten_sanpham) + ' (' + PC.tien(s.dongia) + ')</option>';
            }).join('');
            mo();
        });
    }
    document.getElementById('btnSpa').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/spa/usages', {
            pet_id: document.getElementById('s_pet').value, item_id: document.getElementById('s_dv').value,
            soluong: document.getElementById('s_sl').value, ghichu: document.getElementById('s_gc').value || null
        }).then(function (res) {
            PC.nutBan(btn, false, 'Ghi nhận');
            if (!res.ok) return PC.alert('tbSpa', 'danger', PC.loi(res));
            $('#mdSpa').modal('hide');
            PC.alert('tb', 'success', res.data.message);
        });
    });

    lamMoi();
            });
        }
        if (b.dataset.act === 'xoa') {
            if (!confirm('Xóa lồng ' + c.malong + '?')) return;
            PC.api('DELETE', '/api/v1/admin/cages/' + c.cage_id).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok)     var dsSpa = null;
    function moSpa(petId, ten) {
        document.getElementById('tbSpa').innerHTML = '';
        document.getElementById('s_pet').value = petId;
        document.getElementById('spaTitle').textContent = 'Ghi nhận Spa cho ' + ten;
        document.getElementById('s_sl').value = 1; document.getElementById('s_gc').value = '';
        var mo = function () { $('#mdSpa').modal('show'); };
        if (dsSpa) return mo();
        PC.api('GET', '/api/v1/spa-services').then(function (res) {
            dsSpa = res.ok ? res.data.data : [];
            document.getElementById('s_dv').innerHTML = dsSpa.map(function (s) {
                return '<option value="' + s.item_id + '">' + E(s.ten_sanpham) + ' (' + PC.tien(s.dongia) + ')</option>';
            }).join('');
            mo();
        });
    }
    document.getElementById('btnSpa').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/spa/usages', {
            pet_id: document.getElementById('s_pet').value, item_id: document.getElementById('s_dv').value,
            soluong: document.getElementById('s_sl').value, ghichu: document.getElementById('s_gc').value || null
        }).then(function (res) {
            PC.nutBan(btn, false, 'Ghi nhận');
            if (!res.ok) return PC.alert('tbSpa', 'danger', PC.loi(res));
            $('#mdSpa').modal('hide');
            PC.alert('tb', 'success', res.data.message);
        });
    });

    lamMoi();
            });
        }
    });

    document.getElementById('dsYC').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act="xep"]');
        if (!b) return;
        var sel = document.getElementById('sel' + b.dataset.id);
        PC.nutBan(b, true, 'Đang xếp...');
        PC.api('POST', '/api/v1/boarding/requests/' + b.dataset.id + '/confirm', { cage_id: sel ? sel.value : null }).then(function (res) {
            PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                var dsSpa = null;
    function moSpa(petId, ten) {
        document.getElementById('tbSpa').innerHTML = '';
        document.getElementById('s_pet').value = petId;
        document.getElementById('spaTitle').textContent = 'Ghi nhận Spa cho ' + ten;
        document.getElementById('s_sl').value = 1; document.getElementById('s_gc').value = '';
        var mo = function () { $('#mdSpa').modal('show'); };
        if (dsSpa) return mo();
        PC.api('GET', '/api/v1/spa-services').then(function (res) {
            dsSpa = res.ok ? res.data.data : [];
            document.getElementById('s_dv').innerHTML = dsSpa.map(function (s) {
                return '<option value="' + s.item_id + '">' + E(s.ten_sanpham) + ' (' + PC.tien(s.dongia) + ')</option>';
            }).join('');
            mo();
        });
    }
    document.getElementById('btnSpa').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/spa/usages', {
            pet_id: document.getElementById('s_pet').value, item_id: document.getElementById('s_dv').value,
            soluong: document.getElementById('s_sl').value, ghichu: document.getElementById('s_gc').value || null
        }).then(function (res) {
            PC.nutBan(btn, false, 'Ghi nhận');
            if (!res.ok) return PC.alert('tbSpa', 'danger', PC.loi(res));
            $('#mdSpa').modal('hide');
            PC.alert('tb', 'success', res.data.message);
        });
    });

    lamMoi();
        });
    });

        var dsSpa = null;
    function moSpa(petId, ten) {
        document.getElementById('tbSpa').innerHTML = '';
        document.getElementById('s_pet').value = petId;
        document.getElementById('spaTitle').textContent = 'Ghi nhận Spa cho ' + ten;
        document.getElementById('s_sl').value = 1; document.getElementById('s_gc').value = '';
        var mo = function () { $('#mdSpa').modal('show'); };
        if (dsSpa) return mo();
        PC.api('GET', '/api/v1/spa-services').then(function (res) {
            dsSpa = res.ok ? res.data.data : [];
            document.getElementById('s_dv').innerHTML = dsSpa.map(function (s) {
                return '<option value="' + s.item_id + '">' + E(s.ten_sanpham) + ' (' + PC.tien(s.dongia) + ')</option>';
            }).join('');
            mo();
        });
    }
    document.getElementById('btnSpa').addEventListener('click', function () {
        var btn = this;
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/spa/usages', {
            pet_id: document.getElementById('s_pet').value, item_id: document.getElementById('s_dv').value,
            soluong: document.getElementById('s_sl').value, ghichu: document.getElementById('s_gc').value || null
        }).then(function (res) {
            PC.nutBan(btn, false, 'Ghi nhận');
            if (!res.ok) return PC.alert('tbSpa', 'danger', PC.loi(res));
            $('#mdSpa').modal('hide');
            PC.alert('tb', 'success', res.data.message);
        });
    });

    document.getElementById('qLong').addEventListener('input', PC.debounce(veLong, 200));
    lamMoi();
</script>
@endpush
