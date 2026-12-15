@extends('layouts.app')
@section('title', 'Thống kê doanh thu')
@section('heading', 'Thống kê doanh thu')

@section('content')
<div id="tb"></div>

<div class="card mb-3"><div class="card-body">
    <div class="form-row align-items-end">
        <div class="col-md-2 mb-2"><label>Kỳ báo cáo</label>
            <select id="ky" class="form-control">
                <option value="NGAY">Ngày</option><option value="TUAN">Tuần (Thứ 2 – Chủ nhật)</option>
                <option value="THANG" selected>Tháng</option><option value="NAM">Năm</option><option value="KHOANG">Từ ngày – đến ngày</option>
            </select></div>
        <div class="col-md-3 mb-2" id="gNgay" style="display:none"><label id="lbNgay">Chọn ngày</label><input id="ngay" type="date" class="form-control"></div>
        <div class="col-md-3 mb-2" id="gThang"><label>Chọn tháng</label><input id="thang" type="month" class="form-control"></div>
        <div class="col-md-2 mb-2" id="gNam" style="display:none"><label>Chọn năm</label><input id="nam" type="number" min="2000" max="2100" class="form-control"></div>
        <div class="col-md-3 mb-2" id="gTu" style="display:none"><label>Từ ngày</label><input id="tu" type="date" class="form-control"></div>
        <div class="col-md-3 mb-2" id="gDen" style="display:none"><label>Đến ngày</label><input id="den" type="date" class="form-control"></div>
        <div class="col-md-2 mb-2"><button id="btnXem" class="btn btn-primary btn-block"><i class="fas fa-chart-bar mr-1"></i>Xem báo cáo</button></div>
    </div>
    <div class="small text-mute" id="kyText"></div>
</div></div>

<div class="row">
    @foreach ([['dt', 'Tổng doanh thu', 'fa-coins'], ['hd', 'Số hóa đơn đã thanh toán', 'fa-file-invoice-dollar'], ['ck', 'Số ca khám', 'fa-stethoscope'], ['tt', 'So với kỳ trước', 'fa-chart-line']] as [$i, $n, $ic])
        <div class="col-sm-6 col-xl-3 mb-3"><div class="card pc-stat h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="text-mute small">{{ $n }}</div><div class="num" id="{{ $i }}">–</div><div class="small text-mute" id="{{ $i }}2"></div></div>
                <div class="pc-icon mb-0"><i class="fas {{ $ic }}"></i></div>
            </div></div></div>
    @endforeach
</div>

<div class="row">
    <div class="col-lg-8 mb-3"><div class="card h-100"><div class="card-body">
        <h6 class="text-mute">Doanh thu theo thời gian</h6>
        <div style="position:relative;height:300px"><canvas id="cLine"></canvas></div>
    </div></div></div>
    <div class="col-lg-4 mb-3"><div class="card h-100"><div class="card-body">
        <h6 class="text-mute">Cơ cấu theo nhóm chi phí</h6>
        <div style="position:relative;height:300px"><canvas id="cPie"></canvas></div>
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <h6 class="text-mute">Chi tiết theo nhóm chi phí</h6>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Nhóm chi phí</th><th class="text-right">Doanh thu</th><th class="text-right">Tỷ trọng</th></tr></thead>
        <tbody id="dsCC"></tbody>
        <tfoot><tr><th>Tổng</th><th class="text-right" id="ccTong"></th><th></th></tr></tfoot>
    </table></div>
</div></div>

<div class="card mb-3"><div class="card-body">
    <h6 class="text-mute">Cảnh báo tồn kho thấp (từ <span id="ng">5</span> đơn vị trở xuống)</h6>
    <div id="dsKho"></div>
</div></div>

<div class="card mb-3"><div class="card-body">
    <h6 class="text-mute">Cảnh báo sản phẩm sắp hết hạn sử dụng (dưới 3 tháng)</h6>
    <p class="small text-mute">Sản phẩm còn dưới <span id="ngc">15</span> ngày hạn sử dụng không được kê hay bán nữa; hệ thống ưu tiên gợi ý sản phẩm có hạn gần nhất.</p>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Mã</th><th>Sản phẩm</th><th>Kho</th><th class="text-right">Tồn</th><th>Hạn sử dụng</th><th>Còn lại</th><th>Tình trạng</th></tr></thead>
        <tbody id="dsHan"></tbody>
    </table></div>
</div></div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
    var E = PC.esc, id = function (i) { return document.getElementById(i); };
    var chLine = null, chPie = null;
    var TEN = { PHI_KHAM: 'Phí khám', PHAU_THUAT: 'Phẫu thuật', THUOC: 'Thuốc', VAC_XIN: 'Vắc-xin', LUU_TRU: 'Lưu trú', DICH_VU_SPA: 'Dịch vụ Spa', THUC_AN: 'Thức ăn', DO_DUNG: 'Đồ dùng' };
    var KHO = { THUOC: 'Thuốc', VAC_XIN: 'Vắc-xin', THUC_AN: 'Thức ăn', DO_DUNG: 'Đồ dùng' };
    var MAU = ['#0f5c63', '#1a8a8f', '#f2b84b', '#e76f51', '#7cc6b8', '#d99a2b', '#5b8def', '#a78bfa'];

    function hom(d) { var m = d.getMonth() + 1, x = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (x < 10 ? '0' : '') + x; }
    var now = new Date();
    id('ngay').value = hom(now); id('tu').value = hom(new Date(now.getFullYear(), now.getMonth(), 1)); id('den').value = hom(now);
    id('thang').value = hom(now).slice(0, 7); id('nam').value = now.getFullYear();

    function doiKy() {
        var k = id('ky').value;
        id('gNgay').style.display = (k === 'NGAY' || k === 'TUAN') ? 'block' : 'none';
        id('lbNgay').textContent = k === 'TUAN' ? 'Chọn một ngày trong tuần' : 'Chọn ngày';
        id('gThang').style.display = k === 'THANG' ? 'block' : 'none';
        id('gNam').style.display = k === 'NAM' ? 'block' : 'none';
        id('gTu').style.display = id('gDen').style.display = k === 'KHOANG' ? 'block' : 'none';
    }
    id('ky').addEventListener('change', doiKy); doiKy();

    function xem() {
        var k = id('ky').value, qs = 'ky=' + k;
        if (k === 'NGAY' || k === 'TUAN') qs += '&ngay=' + id('ngay').value;
        if (k === 'THANG') qs += '&ngay=' + id('thang').value + '-01';
        if (k === 'NAM') qs += '&ngay=' + id('nam').value + '-01-01';
        if (k === 'KHOANG') qs += '&tu=' + id('tu').value + '&den=' + id('den').value;

        PC.api('GET', '/api/v1/analytics/revenue?' + qs).then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            id('tb').innerHTML = ''; ve(res.data);
        });
    }

    function ve(d) {
        id('kyText').textContent = 'Kỳ báo cáo: ' + PC.ngay(d.tu) + ' – ' + PC.ngay(d.den) + ' · Kỳ trước: ' + PC.ngay(d.ky_truoc.tu) + ' – ' + PC.ngay(d.ky_truoc.den);
        id('dt').textContent = PC.tien(d.doanh_thu);
        id('hd').textContent = d.so_hoa_don;
        id('ck').textContent = d.so_ca_kham;
        id('dt2').textContent = ''; id('hd2').textContent = d.so_hoa_don ? 'TB ' + PC.tien(Math.round(d.doanh_thu / d.so_hoa_don)) + '/hóa đơn' : '';
        id('ck2').textContent = '';
        if (d.tang_truong === null) { id('tt').textContent = '–'; id('tt2').textContent = 'Kỳ trước chưa có doanh thu'; }
        else {
            id('tt').innerHTML = '<span style="color:' + (d.tang_truong >= 0 ? '#1b7a3a' : '#b3261e') + '">' + (d.tang_truong >= 0 ? '+' : '') + d.tang_truong + '%</span>';
            id('tt2').textContent = 'Kỳ trước: ' + PC.tien(d.ky_truoc.doanh_thu);
        }

        if (chLine) chLine.destroy();
        chLine = new Chart(id('cLine'), {
            type: d.chuoi.length > 31 ? 'line' : 'bar',
            data: { labels: d.chuoi.map(function (x) { return x.nhan; }),
                datasets: [{ label: 'Doanh thu (đ)', data: d.chuoi.map(function (x) { return x.doanh_thu; }), backgroundColor: '#1a8a8f', borderColor: '#0f5c63', tension: .25 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return PC.tien(c.parsed.y); } } } },
                scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return v.toLocaleString('vi-VN'); } } } } }
        });

        var cc = d.co_cau, tong = cc.reduce(function (s, x) { return s + x.so_tien; }, 0);
        if (chPie) chPie.destroy();
        chPie = new Chart(id('cPie'), {
            type: 'doughnut',
            data: { labels: cc.map(function (x) { return TEN[x.loai]; }), datasets: [{ data: cc.map(function (x) { return x.so_tien; }), backgroundColor: MAU }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } },
                tooltip: { callbacks: { label: function (c) { return c.label + ': ' + PC.tien(c.parsed); } } } } }
        });

        id('dsCC').innerHTML = cc.map(function (x, i) {
            var pt = tong ? (x.so_tien / tong * 100).toFixed(1) : '0.0';
            return '<tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' + MAU[i] + ';margin-right:8px"></span>' + E(TEN[x.loai]) +
                '</td><td class="text-right">' + PC.tien(x.so_tien) + '</td><td class="text-right">' + pt + '%</td></tr>';
        }).join('');
        id('ccTong').textContent = PC.tien(tong);
    }

    function taiKho() {
        PC.api('GET', '/api/v1/analytics/inventory-alerts').then(function (res) {
            if (!res.ok) return (id('dsKho').innerHTML = '<div class="alert alert-danger">' + E(PC.loi(res)) + '</div>');
            id('ng').textContent = res.data.nguong;
            id('dsKho').innerHTML = res.data.tong === 0
                ? '<div class="text-mute">Tất cả mặt hàng đều đủ tồn kho.</div>'
                : '<div class="row">' + res.data.data.map(function (k) {
                    return '<div class="col-md-6 col-xl-3 mb-3"><div class="border rounded p-2 h-100"><strong>' + E(KHO[k.danhmuc]) +
                        '</strong> <span class="badge badge-' + (k.so_mat_hang ? 'danger' : 'success') + '">' + k.so_mat_hang + '</span>' +
                        (k.items.length ? k.items.map(function (i) {
                            return '<div class="small mt-1">' + E(i.ten_sanpham) + ' <span class="text-danger">còn ' + i.soluongton + ' ' + E(i.donvitinh) + '</span></div>';
                        }).join('') : '<div class="small text-mute mt-1">Đủ hàng</div>') + '</div></div>';
                }).join('') + '</div>';
        });
    }

    function taiHetHan() {
        PC.api('GET', '/api/v1/analytics/expiry-alerts').then(function (res) {
            var box = id('dsHan');
            if (!res.ok) return (box.innerHTML = '<tr><td colspan="7" class="text-danger">' + E(PC.loi(res)) + '</td></tr>');
            id('ngc').textContent = res.data.ngay_cam_dung;
            var TT = { DA_HET_HAN: ['danger', 'Đã hết hạn'], KHONG_DUOC_DUNG: ['danger', 'Không được dùng (dưới 15 ngày)'], SAP_HET_HAN: ['warning', 'Sắp hết hạn (dưới 3 tháng)'] };
            box.innerHTML = res.data.data.length ? res.data.data.map(function (x) {
                var t = TT[x.tinh_trang];
                return '<tr><td><code>' + E(x.masanpham) + '</code></td><td>' + E(x.ten_sanpham) + '</td><td>' + E(KHO[x.danhmuc] || x.danhmuc) + '</td>' +
                    '<td class="text-right">' + x.soluongton + ' ' + E(x.donvitinh) + '</td><td>' + PC.ngay(x.han_su_dung) + '</td>' +
                    '<td>' + (x.con_lai < 0 ? 'quá ' + (-x.con_lai) + ' ngày' : x.con_lai + ' ngày') + '</td><td><span class="badge badge-' + t[0] + '">' + t[1] + '</span></td></tr>';
            }).join('') : '<tr><td colspan="7" class="text-center text-mute py-3">Không có sản phẩm nào sắp hết hạn.</td></tr>';
        });
    }

    id('btnXem').addEventListener('click', xem);
    xem(); taiKho(); taiHetHan();
</script>
@endpush