@extends('layouts.app')
@section('title', 'Kho hàng')
@section('heading', 'Kho hàng và dịch vụ Spa')

@section('content')
<div id="tb"></div>
<div id="canhBao"></div>

<div class="card">
    <div class="card-body">
        <ul class="nav nav-pills mb-3" id="tabs">
            <li class="nav-item"><a class="nav-link active" href="#" data-dm="THUOC">Thuốc</a></li>
            <li class="nav-item"><a class="nav-link" href="#" data-dm="VAC_XIN">Vắc-xin</a></li>
            <li class="nav-item"><a class="nav-link" href="#" data-dm="THUC_AN">Thức ăn</a></li>
            <li class="nav-item"><a class="nav-link" href="#" data-dm="DO_DUNG">Đồ dùng</a></li>
            <li class="nav-item"><a class="nav-link" href="#" data-dm="DICH_VU_SPA">Dịch vụ Spa</a></li>
        </ul>
        <div class="row mb-3">
            <div class="col-md-7 mb-2"><input id="q" class="form-control" placeholder="Tìm theo mã hoặc tên"></div>
            <div class="col-md-5 text-md-right mb-2"><button id="btnThem" class="btn btn-primary" style="display:none"><i class="fas fa-plus mr-1"></i>Thêm</button></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Mã</th><th>Tên</th><th>ĐVT</th><th class="text-right">Đơn giá</th><th class="text-right col-ton">Tồn</th><th></th></tr></thead>
                <tbody id="ds"></tbody>
            </table>
        </div>
        <p class="text-mute small mt-3 mb-0">Cảnh báo tồn thấp khi còn từ 5 đơn vị trở xuống. Dịch vụ Spa không quản lý tồn kho.</p>
    </div>
</div>

{{-- Modal thêm/sửa --}}
<div class="modal fade" id="mdForm" tabindex="-1" role="dialog">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="mdTitle"></h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div id="tbForm"></div>
            <input type="hidden" id="f_id">
            <div class="form-group"><label>Mã (để trống để hệ thống tự sinh)</label><input id="f_ma" class="form-control" placeholder="vd: THUOC-20261210-A1B2C3"></div>
            <div class="form-group"><label>Tên</label><input id="f_ten" class="form-control"></div>
            <div class="row">
                <div class="col-sm-4 form-group"><label>Đơn vị tính</label><input id="f_dv" class="form-control"></div>
                <div class="col-sm-4 form-group"><label>Đơn giá (đ)</label><input id="f_gia" type="number" min="0" step="1000" class="form-control"></div>
                <div class="col-sm-4 form-group" id="boxTon"><label>Số lượng tồn</label><input id="f_ton" type="number" min="0" class="form-control"></div>
                <div class="col-12" id="boxThuoc" style="display:none"><div class="row">
                    <div class="col-sm-4 form-group" id="gDang"><label>Dạng thuốc</label><input id="f_dang_thuoc" class="form-control" placeholder="Viên nén, siro, tiêm..."></div>
                    <div class="col-sm-4 form-group"><label>Ngày sản xuất</label><input id="f_ngay_san_xuat" type="date" class="form-control"></div>
                    <div class="col-sm-4 form-group"><label>Hạn sử dụng</label><input id="f_han_su_dung" type="date" class="form-control"></div>
                    <div class="col-12 form-group" id="gCongDung"><label>Công dụng</label><input id="f_cong_dung" class="form-control"></div>
                    <div class="col-12 form-group" id="gCachDung"><label>Cách dùng</label><input id="f_cach_dung" class="form-control"></div>
                </div></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline-primary" data-dismiss="modal">Hủy</button>
            <button id="btnLuu" class="btn btn-primary">Lưu</button>
        </div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
    var VT = @json(auth()->user()->vaitro);
    var QUAN_TRI = VT === 'QUAN_TRI', XUAT = VT === 'QUAN_TRI' || VT === 'NHAN_VIEN';
    var $ = window.jQuery, E = PC.esc, cur = 'THUOC', ds = [];
    var TEN = { THUOC: 'Thuốc', VAC_XIN: 'Vắc-xin', THUC_AN: 'Thức ăn', DO_DUNG: 'Đồ dùng', DICH_VU_SPA: 'Dịch vụ Spa' };
    var SPA = function () { return cur === 'DICH_VU_SPA'; };

    if (QUAN_TRI) document.getElementById('btnThem').style.display = 'inline-block';

    function hom() { var d = new Date(), m = d.getMonth() + 1, x = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (x < 10 ? '0' : '') + x; }

    function thongTin(i) {
        if (['THUOC', 'VAC_XIN', 'THUC_AN'].indexOf(i.danhmuc) < 0) return '';
        var h = PC.hsdTrangThai(i.han_su_dung) || {}, het = !!h.cam, dong = [];
        if (i.dang_thuoc) dong.push(E(i.dang_thuoc));
        if (i.ngay_san_xuat) dong.push('NSX ' + PC.ngay(i.ngay_san_xuat));
        if (i.han_su_dung) dong.push('<span class="' + (het ? 'text-danger font-weight-bold' : (h.sap ? 'text-warning font-weight-bold' : '')) + '">HSD ' + PC.ngay(i.han_su_dung) + (h.het ? ' (đã hết hạn)' : (h.cam ? ' (còn ' + h.con + ' ngày, không được dùng)' : (h.sap ? ' (sắp hết hạn)' : ''))) + '</span>');
        return '<div class="small text-mute">' + dong.join(' · ') + '</div>' +
            (i.cong_dung ? '<div class="small">Công dụng: ' + E(i.cong_dung) + '</div>' : '') +
            (i.cach_dung ? '<div class="small">Cách dùng: ' + E(i.cach_dung) + '</div>' : '');
    }

    function tai() {
        var q = encodeURIComponent(document.getElementById('q').value.trim());
        var url = SPA() ? '/api/v1/spa-services?q=' + q : '/api/v1/inventory?danhmuc=' + cur + '&q=' + q;
        PC.api('GET', url).then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            ds = res.data.data; ve();
        });
    }

    function ve() {
        var spa = SPA();
        Array.prototype.forEach.call(document.querySelectorAll('.col-ton'), function (e) { e.style.display = spa ? 'none' : ''; });
        if (!ds.length) {
            document.getElementById('ds').innerHTML = '<tr><td colspan="6" class="text-center text-mute py-4">Không có dữ liệu.</td></tr>';
            return;
        }
        document.getElementById('ds').innerHTML = ds.map(function (i) {
            var thap = !spa && i.soluongton <= 5;
            var ton = spa ? '' : '<td class="text-right"><span class="badge badge-' + (thap ? 'danger' : 'light') + '" style="font-size:.9rem">' + i.soluongton + '</span></td>';
            var nut = '';
            if (!spa && XUAT) nut += '<button class="btn btn-sm btn-outline-primary mr-1" data-act="xuat" data-id="' + i.item_id + '">Xuất kho</button>';
            if (QUAN_TRI) nut += '<button class="btn btn-sm btn-outline-primary mr-1" data-act="sua" data-id="' + i.item_id + '">Sửa</button>' +
                '<button class="btn btn-sm btn-outline-danger" data-act="xoa" data-id="' + i.item_id + '">Xóa</button>';
            return '<tr><td><code>' + E(i.masanpham) + '</code></td><td>' + E(i.ten_sanpham) + thongTin(i) + '</td><td>' + E(i.donvitinh) +
                '</td><td class="text-right">' + PC.tien(i.dongia) + '</td>' + ton + '<td class="text-right text-nowrap">' + nut + '</td></tr>';
        }).join('');
    }

    function taiCanhBao() {
        if (!XUAT) return;
        PC.api('GET', '/api/v1/analytics/inventory-alerts').then(function (res) {
            var box = document.getElementById('canhBao');
            if (!res.ok || !res.data.tong) return (box.innerHTML = '');
            var dong = res.data.data.filter(function (k) { return k.so_mat_hang > 0; }).map(function (k) {
                return '<div><strong>' + E(TEN[k.danhmuc]) + ' (' + k.so_mat_hang + '):</strong> ' +
                    k.items.map(function (i) { return E(i.ten_sanpham) + ' còn ' + i.soluongton; }).join('; ') + '</div>';
            }).join('');
            box.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-1"></i><strong>' + res.data.tong +
                ' mặt hàng sắp hết (từ ' + res.data.nguong + ' trở xuống)</strong>' + dong + '</div>';
        });
    }

    function lamMoi() { tai(); taiCanhBao(); }
    function tim(id) { return ds.filter(function (x) { return x.item_id == id; })[0]; }

    document.getElementById('tabs').addEventListener('click', function (e) {
        var a = e.target.closest('a[data-dm]'); if (!a) return;
        e.preventDefault();
        Array.prototype.forEach.call(document.querySelectorAll('#tabs .nav-link'), function (x) { x.classList.remove('active'); });
        a.classList.add('active');
        cur = a.dataset.dm; tai();
    });

    document.getElementById('q').addEventListener('input', PC.debounce(tai, 300));

    function moForm(i) {
        document.getElementById('tbForm').innerHTML = '';
        document.getElementById('mdTitle').textContent = (i ? 'Sửa: ' : 'Thêm: ') + TEN[cur];
        document.getElementById('f_id').value = i ? i.item_id : '';
        document.getElementById('f_ma').value = i ? i.masanpham : '';
        document.getElementById('f_ma').disabled = !!i;
        document.getElementById('f_ten').value = i ? i.ten_sanpham : '';
        document.getElementById('f_dv').value = i ? i.donvitinh : (SPA() ? 'lượt' : '');
        document.getElementById('f_gia').value = i ? i.dongia : '';
        document.getElementById('f_ton').value = i ? i.soluongton : 0;
        document.getElementById('boxTon').style.display = SPA() ? 'none' : 'block';
        var coDate = cur === 'THUOC' || cur === 'VAC_XIN' || cur === 'THUC_AN', laThuoc = cur !== 'THUC_AN';
        document.getElementById('boxThuoc').style.display = coDate ? 'block' : 'none';
        ['gDang', 'gCongDung', 'gCachDung'].forEach(function (g) { document.getElementById(g).style.display = laThuoc ? '' : 'none'; });
        ['dang_thuoc', 'ngay_san_xuat', 'han_su_dung', 'cong_dung', 'cach_dung'].forEach(function (k) {
            var v = i && i[k] ? String(i[k]) : '';
            if (k === 'ngay_san_xuat' || k === 'han_su_dung') v = v.slice(0, 10);
            document.getElementById('f_' + k).value = v;
        });
        $('#mdForm').modal('show');
    }

    document.getElementById('btnThem').addEventListener('click', function () { moForm(null); });

    document.getElementById('btnLuu').addEventListener('click', function () {
        var btn = this, id = document.getElementById('f_id').value, spa = SPA();
        var body = {
            ten_sanpham: document.getElementById('f_ten').value, donvitinh: document.getElementById('f_dv').value,
            dongia: document.getElementById('f_gia').value
        };
        if (!spa) body.soluongton = document.getElementById('f_ton').value;
        if (cur === 'THUOC' || cur === 'VAC_XIN' || cur === 'THUC_AN') {
            ['dang_thuoc', 'ngay_san_xuat', 'han_su_dung', 'cong_dung', 'cach_dung'].forEach(function (k) {
                body[k] = document.getElementById('f_' + k).value || null;
            });
        }
        if (!id) {
            body.masanpham = document.getElementById('f_ma').value.trim() || null;
            if (!spa) body.danhmuc = cur;
        }
        var goc = spa ? '/api/v1/admin/spa-services' : '/api/v1/admin/inventory';
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api(id ? 'PUT' : 'POST', goc + (id ? '/' + id : ''), body).then(function (res) {
            PC.nutBan(btn, false, 'Lưu');
            if (!res.ok) return PC.alert('tbForm', 'danger', PC.loi(res));
            $('#mdForm').modal('hide');
            PC.alert('tb', 'success', res.data.message);
            lamMoi();
        });
    });

    document.getElementById('ds').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]'); if (!b) return;
        var i = tim(b.dataset.id); if (!i) return;
        if (b.dataset.act === 'sua') return moForm(i);
        if (b.dataset.act === 'xoa') {
            if (!confirm('Xóa "' + i.ten_sanpham + '"?')) return;
            return PC.api('DELETE', (SPA() ? '/api/v1/admin/spa-services/' : '/api/v1/admin/inventory/') + i.item_id).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok) lamMoi();
            });
        }
        if (b.dataset.act === 'xuat') {
            var sl = prompt('Xuất bao nhiêu ' + i.donvitinh + ' "' + i.ten_sanpham + '"? (đang tồn ' + i.soluongton + ')', '1');
            if (sl === null) return;
            PC.api('POST', '/api/v1/inventory/export', { medicine_id: i.item_id, required_qty: sl }).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                lamMoi();
            });
        }
    });

    lamMoi();
</script>
@endpush