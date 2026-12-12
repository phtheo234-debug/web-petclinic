@extends('layouts.app')
@section('title', 'Hóa đơn')
@section('heading', 'Tra cứu hóa đơn')

@section('content')
<div id="tb"></div>
<div class="card">
    <div class="card-body">
        <div class="form-row mb-3">
            <div class="col-md-5 mb-2"><input id="q" class="form-control" placeholder="Mã hóa đơn, mã/tên thú cưng, SĐT chủ nuôi"></div>
            <div class="col-md-3 mb-2"><input id="tu" type="date" class="form-control" title="Từ ngày"></div>
            <div class="col-md-3 mb-2"><input id="den" type="date" class="form-control" title="Đến ngày"></div>
            <div class="col-md-1 mb-2"><button id="btnLoc" class="btn btn-primary btn-block"><i class="fas fa-search"></i></button></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Mã HĐ</th><th>Thời gian</th><th>Khách hàng</th><th>Thú cưng</th><th>Thanh toán</th><th class="text-right">Tổng tiền</th><th></th></tr></thead>
                <tbody id="ds"></tbody>
            </table>
        </div>
        <p class="small text-mute mt-3 mb-0">Hóa đơn đã thanh toán là chứng từ kế toán bất biến, hệ thống không cho sửa hoặc xóa.</p>
    </div>
</div>

<div class="modal fade" id="mdHD" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Chi tiết hóa đơn</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body" id="hdBody"></div>
        <div class="modal-footer"><button class="btn btn-outline-primary" id="btnInHD"><i class="fas fa-print mr-1"></i>In hóa đơn</button>
            <button class="btn btn-primary" data-dismiss="modal">Đóng</button></div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
    var $ = window.jQuery, E = PC.esc, id = function (i) { return document.getElementById(i); };

    function tai() {
        var qs = '?q=' + encodeURIComponent(id('q').value.trim()) + '&from=' + id('tu').value + '&to=' + id('den').value;
        PC.api('GET', '/payment/invoices' + qs).then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var ds = res.data.data;
            id('ds').innerHTML = ds.length ? ds.map(function (h) {
                var c = h.chu_nuoi || {}, p = h.thu_cung || {};
                return '<tr><td><strong>' + E(h.mahoadon) + '</strong></td><td>' + PC.gio(h.ngaytao) + '</td>' +
                    '<td>' + (c.ho_ten ? E(c.ho_ten) + '<div class="small text-mute">' + E(c.phone) + '</div>' : '<span class="text-mute">Khách lẻ</span>') + '</td>' +
                    '<td>' + (p.ten_thucung ? E(p.mathucung) + ' · ' + E(p.ten_thucung) : '–') + '</td><td>' + E(PC.pttt[h.phuongthucthanhtoan] || h.phuongthucthanhtoan) + '</td>' +
                    '<td class="text-right">' + PC.tien(h.tongtien) + '</td><td class="text-right"><button class="btn btn-sm btn-outline-primary" data-id="' + h.invoice_id + '">Xem / In</button></td></tr>';
            }).join('') : '<tr><td colspan="7" class="text-center text-mute py-4">Không có hóa đơn nào.</td></tr>';
        });
    }

    id('ds').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]'); if (!b) return;
        PC.api('GET', '/payment/invoices/' + b.dataset.id).then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            id('hdBody').innerHTML = PC.hoaDonHtml(res.data.invoice);
            $('#mdHD').modal('show');
        });
    });

    id('btnInHD').addEventListener('click', function () { PC.inHoaDon(id('hdBody').innerHTML); });
    id('btnLoc').addEventListener('click', tai);
    id('q').addEventListener('keydown', function (e) { if (e.key === 'Enter') tai(); });
    tai();
</script>
@endpush