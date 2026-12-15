@extends('layouts.app')
@section('title', 'Thanh toán')
@section('heading', 'Thanh toán và bán lẻ')

@section('content')
<div id="tb"></div>
<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link active" href="#" id="nvTT">Thanh toán và xuất viện</a></li>
    <li class="nav-item"><a class="nav-link" href="#" id="nvPOS">Bán lẻ POS</a></li>
    <li class="nav-item"><a class="nav-link" href="#" id="nvTruoc">Thu phí khám trước</a></li>
</ul>

{{-- Tab 1 --}}
<div id="tabTT" class="row">
    <div class="col-lg-4 mb-3">
        <div class="card"><div class="card-body">
            <h6 class="text-mute">Thú cưng đủ điều kiện thanh toán</h6>
            <div id="dsPet"></div>
            <p class="small text-mute mb-0 mt-2">Đã loại trừ: thú đang chờ khám hoặc đang khám, chờ xếp lồng, đã xuất viện hoặc chuyển viện.</p>
        </div></div>
    </div>
    <div class="col-lg-8 mb-3"><div class="card"><div class="card-body" id="pnPreview">
        <p class="text-mute mb-0">Chọn một thú cưng ở danh sách bên trái để xem bảng kê chi phí.</p>
    </div></div></div>
</div>

{{-- Tab 2 --}}
<div id="tabPOS" class="row" style="display:none">
    <div class="col-lg-7 mb-3"><div class="card"><div class="card-body">
        <input id="posQ" class="form-control mb-3" placeholder="Tìm thức ăn, đồ dùng, dịch vụ Spa">
        <div id="posDs" style="max-height:480px;overflow:auto"></div>
        <p class="small text-mute mb-0 mt-2">Bán lẻ chỉ áp dụng cho thức ăn, đồ dùng và Spa. Thuốc và vắc-xin bắt buộc qua đơn của bác sĩ.</p>
    </div></div></div>
    <div class="col-lg-5 mb-3"><div class="card"><div class="card-body">
        <h6 class="text-mute">Giỏ hàng</h6>
        <div id="posGio"></div>
        <div class="form-group mt-3"><label>Số điện thoại khách</label><input id="posPhone" class="form-control" inputmode="tel"></div>
        <div class="form-group"><label>Phương thức thanh toán</label>
            <select id="posPt" class="form-control"><option value="TIEN_MAT">Tiền mặt</option><option value="CHUYEN_KHOAN">Chuyển khoản</option><option value="THE">Thẻ</option></select></div>
        <button id="posBtn" class="btn btn-primary btn-block">Thanh toán</button>
    </div></div></div>
</div>

{{-- Tab 3 --}}
<div id="tabTruoc" style="display:none"><div class="card"><div class="card-body">
    <h6 class="text-mute">Thanh toán trước, khám sau</h6>
    <div class="form-inline mb-3"><label class="mr-2">Phương thức</label>
        <select id="truocPt" class="form-control form-control-sm"><option value="TIEN_MAT">Tiền mặt</option><option value="CHUYEN_KHOAN">Chuyển khoản</option><option value="THE">Thẻ</option></select></div>
    <div id="dsTruoc"></div>
    <p class="small text-mute mb-0 mt-2">Phí khám đã thu trước sẽ được trừ khỏi bảng kê sau khi khám xong. Ca đã thu phí trước không thể hủy. Thu xong, vào trang Thú cưng và chủ nuôi bấm Vào hàng đợi để bác sĩ nhận ca.</p>
</div></div></div>

{{-- Modal hóa đơn --}}
<div class="modal fade" id="mdHD" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Hóa đơn</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body" id="hdBody"></div>
        <div class="modal-footer"><button class="btn btn-outline-primary" id="btnInHD"><i class="fas fa-print mr-1"></i>In hóa đơn</button>
            <button class="btn btn-primary" data-dismiss="modal">Đóng</button></div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
    var $ = window.jQuery, E = PC.esc, id = function (i) { return document.getElementById(i); };
    var pv = null, curPet = null, cat = [], gio = {};
    var LOAI = { THUOC: 'Thuốc', VAC_XIN: 'Vắc-xin', PHI_KHAM: 'Phí khám', PHAU_THUAT: 'Phẫu thuật', LUU_TRU: 'Lưu trú', DICH_VU_SPA: 'Spa', THUC_AN: 'Thức ăn', DO_DUNG: 'Đồ dùng' };
    var HUONG = { OUTPATIENT: 'Ngoại trú', INPATIENT: 'Nội trú', SURGERY: 'Phẫu thuật' };

    function hienHD(hd) { id('hdBody').innerHTML = PC.hoaDonHtml(hd); $('#mdHD').modal('show'); }
    id('btnInHD').addEventListener('click', function () { PC.inHoaDon(id('hdBody').innerHTML); });

    function tab(pos) {
        id('tabTruoc').style.display = 'none'; id('nvTruoc').classList.remove('active');
        id('tabTT').style.display = pos ? 'none' : 'flex';
        id('tabPOS').style.display = pos ? 'flex' : 'none';
        id('nvTT').classList.toggle('active', !pos); id('nvPOS').classList.toggle('active', pos);
    }
    id('nvTT').addEventListener('click', function (e) { e.preventDefault(); tab(false); });
    id('nvPOS').addEventListener('click', function (e) { e.preventDefault(); tab(true); });

    /* ===== Tab 1: thanh toán ===== */
    function taiDS() {
        PC.api('GET', '/payment/eligible-pets').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var ds = res.data.data;
            id('dsPet').innerHTML = ds.length ? ds.map(function (p) {
                var c = p.chu_nuoi || {};
                return '<button class="btn btn-block text-left border mb-2 ' + (curPet === p.pet_id ? 'btn-primary' : 'btn-light') + '" data-id="' + p.pet_id + '">' +
                    '<strong>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</strong>' + (p.trangthai === 'NOI_TRU' ? ' <span class="badge badge-info">Nội trú</span>' : '') +
                    '<div class="small">' + E(c.ho_ten) + ' · ' + E(c.phone) + '</div></button>';
            }).join('') : '<p class="text-mute mb-0">Không có thú cưng nào cần thanh toán.</p>';
        });
    }
    id('dsPet').addEventListener('click', function (e) { var b = e.target.closest('button[data-id]'); if (b) xem(+b.dataset.id); });

    function xem(petId) {
        curPet = petId;
        PC.api('GET', '/payment/pets/' + petId + '/preview').then(function (res) {
            if (!res.ok) { pv = null; id('pnPreview').innerHTML = '<div class="alert alert-warning mb-0">' + E(PC.loi(res)) + '</div>'; return taiDS(); }
            pv = res.data; ve(); taiDS();
        });
    }

    function ve() {
        var p = pv.pet, c = p.chu_nuoi || {};
        var dong = pv.dong.map(function (d) {
            return '<tr><td>' + E(LOAI[d.loai] || d.loai) + '</td><td>' + E(d.ten) + '</td><td class="text-right">' + d.sl + ' ' + E(d.dvt || '') +
                '</td><td class="text-right">' + PC.tien(d.gia) + '</td><td class="text-right">' + PC.tien(d.thanhtien) + '</td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-center text-mute">Chưa có khoản nào cần thanh toán.</td></tr>';

        var rieng = pv.phieu.filter(function (f) { return f.huong_xuly === 'OUTPATIENT'; }).map(function (f) {
            return '<button class="btn btn-sm btn-outline-primary mr-1 mb-1" data-visit="' + f.record_id + '">Thu riêng lượt khám #' + f.record_id + ' (' + PC.ngay(f.ngaykham) + ')</button>';
        }).join('');

        var nhom = {};
        pv.danh_muc.forEach(function (i) { (nhom[i.danhmuc] = nhom[i.danhmuc] || []).push(i); });
        var ngoai = Object.keys(nhom).map(function (k) {
            return '<div class="small text-mute mt-2">' + E(LOAI[k]) + '</div>' + nhom[k].map(function (i) {
                var het = k !== 'DICH_VU_SPA' && i.soluongton <= 0;
                return '<div class="form-row align-items-center mb-1"><div class="col-8"><div class="custom-control custom-checkbox">' +
                    '<input type="checkbox" class="custom-control-input ex-cb" id="ex' + i.item_id + '" data-id="' + i.item_id + '" data-gia="' + i.dongia + '"' + (het ? ' disabled' : '') + '>' +
                    '<label class="custom-control-label" for="ex' + i.item_id + '">' + E(i.ten_sanpham) + ' <span class="text-mute">· ' + PC.tien(i.dongia) + (k !== 'DICH_VU_SPA' ? ' · tồn ' + i.soluongton : '') + '</span></label></div></div>' +
                    '<div class="col-4"><input type="number" min="1" value="1" class="form-control form-control-sm ex-sl" data-id="' + i.item_id + '"></div></div>';
            }).join('');
        }).join('');

        id('pnPreview').innerHTML = '<h5>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</h5>' +
            '<div class="text-mute small mb-3">Chủ nuôi: ' + E(c.ho_ten) + ' · ' + E(c.phone) + (p.trangthai === 'NOI_TRU' ? ' · Đang nội trú (thanh toán xong sẽ xuất viện)' : '') + '</div>' +
            '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Loại</th><th>Khoản mục</th><th class="text-right">SL</th><th class="text-right">Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead><tbody>' + dong + '</tbody></table></div>' +
            (rieng ? '<div class="mb-3"><div class="small text-mute">Khám ngoại trú, thu riêng không xuất viện:</div>' + rieng + '</div>' : '') +
            '<details class="mb-3"><summary>Thêm dịch vụ, thức ăn, đồ dùng ngoài khám (mỗi mục chọn tối đa 1 lần)</summary>' + ngoai + '</details>' +
            '<div class="d-flex justify-content-between align-items-center mb-3"><span>Tổng thanh toán</span><span class="h4 mb-0 text-primary" id="tong"></span></div>' +
            '<div class="form-row"><div class="col-md-5"><select id="ttPt" class="form-control"><option value="TIEN_MAT">Tiền mặt</option><option value="CHUYEN_KHOAN">Chuyển khoản</option><option value="THE">Thẻ</option></select></div>' +
            '<div class="col-md-7"><button class="btn btn-primary btn-block" id="btnThu">Đã nhận tiền, lập hóa đơn</button></div></div>';
        tinhTong();
    }

    function ngoai() {
        return Array.prototype.map.call(document.querySelectorAll('.ex-cb:checked'), function (cb) {
            var sl = +document.querySelector('.ex-sl[data-id="' + cb.dataset.id + '"]').value || 1;
            return { item_id: +cb.dataset.id, soluong: sl, gia: +cb.dataset.gia };
        });
    }

    function tinhTong() {
        var t = pv.tong; ngoai().forEach(function (x) { t += x.gia * x.soluong; });
        id('tong').textContent = PC.tien(t);
        id('btnThu').disabled = t <= 0;
    }

    id('pnPreview').addEventListener('input', function (e) { if (e.target.classList.contains('ex-cb') || e.target.classList.contains('ex-sl')) tinhTong(); });
    id('pnPreview').addEventListener('click', function (e) {
        var v = e.target.closest('button[data-visit]');
        if (v) {
            if (!confirm('Lập hóa đơn riêng cho lượt khám này?')) return;
            return PC.api('POST', '/payment/visits/checkout', { record_id: +v.dataset.visit, phuongthucthanhtoan: id('ttPt').value }).then(function (res) {
                if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
                PC.alert('tb', 'success', res.data.message); hienHD(res.data.invoice); xem(curPet);
            });
        }
        var b = e.target.closest('#btnThu'); if (!b) return;
        if (!confirm('Xác nhận đã nhận tiền? Hóa đơn đã lập không thể sửa hoặc xóa.')) return;
        PC.nutBan(b, true, 'Đang xử lý...');
        PC.api('POST', '/api/v1/payment/checkout', {
            pet_id: curPet, phuongthucthanhtoan: id('ttPt').value,
            items: ngoai().map(function (x) { return { item_id: x.item_id, soluong: x.soluong }; })
        }).then(function (res) {
            PC.nutBan(b, false, 'Đã nhận tiền, lập hóa đơn');
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            PC.alert('tb', 'success', res.data.message); hienHD(res.data.invoice);
            curPet = null; pv = null;
            id('pnPreview').innerHTML = '<p class="text-mute mb-0">Chọn một thú cưng ở danh sách bên trái để xem bảng kê chi phí.</p>';
            taiDS(); taiPOS();
        });
    });

    /* ===== Tab 2: POS ===== */
    function taiPOS() {
        Promise.all([PC.api('GET', '/api/v1/inventory'), PC.api('GET', '/api/v1/spa-services')]).then(function (r) {
            var kho = ((r[0].data || {}).data || []).filter(function (i) { return i.danhmuc === 'THUC_AN' || i.danhmuc === 'DO_DUNG'; });
            cat = kho.concat(((r[1].data || {}).data || []).map(function (s) { s.danhmuc = 'DICH_VU_SPA'; return s; }));
            vePOS();
        });
    }

    function vePOS() {
        var q = id('posQ').value.trim().toLowerCase();
        id('posDs').innerHTML = cat.filter(function (i) { return !q || i.ten_sanpham.toLowerCase().indexOf(q) >= 0; }).map(function (i) {
            var spa = i.danhmuc === 'DICH_VU_SPA', het = !spa && i.soluongton <= 0;
            return '<div class="d-flex justify-content-between align-items-center border-bottom py-2"><div>' + E(i.ten_sanpham) +
                '<div class="small text-mute">' + E(LOAI[i.danhmuc]) + ' · ' + PC.tien(i.dongia) + (spa ? '' : ' · tồn ' + i.soluongton) + '</div></div>' +
                '<button class="btn btn-sm btn-outline-primary" data-add="' + i.item_id + '"' + (het ? ' disabled' : '') + '>Thêm</button></div>';
        }).join('') || '<p class="text-mute">Không có mặt hàng.</p>';
    }

    function veGio() {
        var ids = Object.keys(gio), tong = 0;
        id('posGio').innerHTML = ids.length ? ids.map(function (k) {
            var i = cat.filter(function (x) { return x.item_id == k; })[0], tt = i.dongia * gio[k]; tong += tt;
            return '<div class="d-flex align-items-center mb-2"><div class="flex-grow-1">' + E(i.ten_sanpham) + '<div class="small text-mute">' + PC.tien(i.dongia) + '</div></div>' +
                '<input type="number" min="1" value="' + gio[k] + '" class="form-control form-control-sm mx-2" style="width:70px" data-sl="' + k + '">' +
                '<button class="btn btn-sm btn-outline-danger" data-del="' + k + '">&times;</button></div>';
        }).join('') + '<div class="d-flex justify-content-between border-top pt-2"><b>Tổng</b><b class="text-primary">' + PC.tien(tong) + '</b></div>'
            : '<p class="text-mute mb-0">Giỏ hàng đang trống.</p>';
    }

    id('posQ').addEventListener('input', PC.debounce(vePOS, 200));
    id('posDs').addEventListener('click', function (e) { var b = e.target.closest('[data-add]'); if (b) { gio[b.dataset.add] = (gio[b.dataset.add] || 0) + 1; veGio(); } });
    id('posGio').addEventListener('click', function (e) { var b = e.target.closest('[data-del]'); if (b) { delete gio[b.dataset.del]; veGio(); } });
    id('posGio').addEventListener('change', function (e) { var k = e.target.dataset.sl; if (k) { gio[k] = Math.max(1, +e.target.value || 1); veGio(); } });
    id('posBtn').addEventListener('click', function () {
        var btn = this, items = Object.keys(gio).map(function (k) { return { item_id: +k, soluong: gio[k] }; });
        PC.nutBan(btn, true, 'Đang xử lý...');
        PC.api('POST', '/payment/pos/checkout', { items: items, phuongthucthanhtoan: id('posPt').value, phone: id('posPhone').value.trim() || null }).then(function (res) {
            PC.nutBan(btn, false, 'Thanh toán');
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            PC.alert('tb', 'success', res.data.message); hienHD(res.data.invoice);
            gio = {}; veGio(); id('posPhone').value = ''; taiPOS();
        });
    });

    function taiTruoc() {
        PC.api('GET', '/payment/prepay-candidates').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var ds = res.data.data;
            id('dsTruoc').innerHTML = ds.length ? ds.map(function (h) {
                var p = h.pet || {}, c = h.chu_nuoi || {}, dk = h.trangthai === 'DANG_KHAM';
                return '<div class="border rounded p-3 mb-2 d-flex justify-content-between flex-wrap align-items-center"><div>' +
                    '<strong>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</strong> <span class="badge badge-' + ({ DANG_KHAM: 'info', CHO_KHAM: 'warning', CHO_DONG_PHI: 'secondary' }[h.trangthai] || 'secondary') + '">' + ({ DANG_KHAM: 'Đang khám', CHO_KHAM: 'Chờ khám', CHO_DONG_PHI: 'Chờ đóng phí' }[h.trangthai] || h.trangthai) + '</span>' +
                    '<div class="small text-mute">' + E(c.ho_ten) + ' · ' + E(c.phone) + (h.lich_hen ? ' · <span class="badge badge-primary">Lịch hẹn ' + PC.ngay(h.lich_hen.ngay_hen) + ' ' + E(h.lich_hen.gio_bat_dau || '') + '</span>' : '') + '</div></div>' +
                    '<button class="btn btn-primary" data-pet="' + p.pet_id + '">Thu phí khám ' + PC.tien(h.phi) + '</button></div>';
            }).join('') : '<p class="text-mute mb-0">Không có ca nào đang chờ thu phí khám trước.</p>';
        });
    }
    id('nvTruoc').addEventListener('click', function (e) {
        e.preventDefault();
        id('tabTT').style.display = 'none'; id('tabPOS').style.display = 'none'; id('tabTruoc').style.display = 'block';
        id('nvTT').classList.remove('active'); id('nvPOS').classList.remove('active'); id('nvTruoc').classList.add('active');
        taiTruoc();
    });
    id('dsTruoc').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-pet]'); if (!b) return;
        PC.nutBan(b, true, 'Đang xử lý...');
        PC.api('POST', '/payment/prepay', { pet_id: +b.dataset.pet, phuongthucthanhtoan: id('truocPt').value }).then(function (res) {
            if (!res.ok) { PC.nutBan(b, false, 'Thu phí khám'); return PC.alert('tb', 'danger', PC.loi(res)); }
            PC.alert('tb', 'success', res.data.message); hienHD(res.data.invoice); taiTruoc();
        });
    });

    taiDS(); taiPOS(); veGio();
</script>
@endpush