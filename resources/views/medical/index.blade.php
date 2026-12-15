@extends('layouts.app')

@section('title', 'Khám bệnh')
@section('heading', 'Khám bệnh')

@section('content')
<div id="tb"></div>

{{-- Phiếu khám: chỉ hiện cho Bác sĩ/Quản trị khi có ca đang khám --}}
<div id="khuKham" class="card mb-4" style="display:none;border-color:var(--pc-500);border-width:2px"></div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0">Hàng đợi khám</h5>
    <span class="text-mute small" id="capNhat"></span>
</div>
<div id="ds"></div>

<div class="d-flex justify-content-between align-items-center mt-4 mb-2">
    <h5 class="mb-0">Lịch nhắc tiêm phòng</h5>
    <select id="locTiem" class="form-control form-control-sm" style="width:auto">
        <option value="">Tất cả</option>
        <option value="QUA_HAN">Quá hạn</option>
        <option value="SAP_DEN_HAN">Sắp đến hạn (30 ngày)</option>
        <option value="CON_HAN">Còn hạn</option>
    </select>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Thú cưng</th>
                    <th>Chủ nuôi</th>
                    <th>Vắc-xin</th>
                    <th>Ngày tiêm</th>
                    <th>Hẹn nhắc</th>
                    <th>Tình trạng</th>
                </tr>
            </thead>
            <tbody id="dsTiem"></tbody>
        </table>
    </div>
</div>

{{-- Modal xem/in phiếu khám --}}
<div class="modal fade" id="mdPhieu" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Phiếu khám bệnh</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="phieuBody"></div>
            <div class="modal-footer">
                <button class="btn btn-outline-primary" id="btnIn"><i class="fas fa-print mr-1"></i>In phiếu</button>
                <button class="btn btn-primary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    var VT = @json(auth()->user()->vaitro);
    var LAM_SAN = VT === 'BAC_SI' || VT === 'QUAN_TRI';
    var CO_GHI_CHU = VT !== 'BAC_SI', CO_BAT_DAU = VT !== 'NHAN_VIEN';
    var $ = window.jQuery, E = PC.esc;
    var thuoc = [], loaiVX = [], phauThuat = [], dang = null, formQ = null;
    var HUONG = { OUTPATIENT: 'Ngoại trú', INPATIENT: 'Nội trú', SURGERY: 'Phẫu thuật', TRANSFER: 'Chuyển viện' };

    /* ================= Hàng đợi ================= */
    function tai() {
        PC.api('GET', '/medical/queue').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var ds = res.data.data;
            dang = ds.filter(function (h) { return h.trangthai === 'DANG_KHAM'; })[0] || null;
            veHang(ds);
            veForm();
            document.getElementById('capNhat').textContent = 'Cập nhật ' + new Date().toLocaleTimeString('vi-VN', { hour12: false });
        });
    }

    function veHang(ds) {
        var box = document.getElementById('ds');
        if (!ds.length) {
            box.innerHTML = '<div class="card"><div class="card-body text-center text-mute py-5">Hàng đợi đang trống.</div></div>';
            return;
        }
        box.innerHTML = ds.map(function (h) {
            var p = h.pet || {}, c = h.chu_nuoi || {}, dk = h.trangthai === 'DANG_KHAM';
            var nhan = (dk ? '<span class="badge badge-info mr-1">Đang khám</span>' : '<span class="badge badge-warning mr-1">Chờ khám</span>') +
                (h.co_lich_hen ? '<span class="badge badge-primary mr-1">Có lịch hẹn</span>' : '') +
                (h.da_thu_phi ? '<span class="badge badge-success mr-1">Đã thu phí khám</span>' : '') +
                ((h.ghi_chu || h.ghi_chu_tiep_nhan) ? '<span class="badge badge-danger">Ưu tiên</span>' : '') +
                (h.da_day_cuoi ? '<span class="badge badge-secondary">Đã chuyển xuống cuối</span>' : '');
            var ghi = (h.ghi_chu_tiep_nhan ? '<div class="small"><i class="far fa-clipboard mr-1"></i>Tiếp nhận: ' + E(h.ghi_chu_tiep_nhan) + '</div>' : '') +
                (h.ghi_chu ? '<div class="small"><i class="fas fa-exclamation-circle mr-1 text-danger"></i>Ưu tiên: ' + E(h.ghi_chu) + '</div>' : '');
            var nut = (CO_GHI_CHU ? '<button class="btn btn-sm btn-outline-primary mr-1" data-act="note" data-id="' + h.queue_id + '" data-note="' + E(h.ghi_chu || '') + '">Ghi chú</button>' : '') +
                ((CO_GHI_CHU && !dk) ? '<button class="btn btn-sm btn-outline-danger mr-1" title="Chỉ sử dụng khi đã gọi khám nhưng khách không có mặt" data-act="day-cuoi" data-id="' + h.queue_id + '">Đưa xuống cuối hàng đợi</button>' : '') +
                ((CO_BAT_DAU && !dk) ? '<button class="btn btn-sm btn-primary" data-act="start" data-id="' + h.queue_id + '">Bắt đầu khám</button>' : '');
            return '<div class="card mb-2"><div class="card-body d-flex justify-content-between flex-wrap">' +
                '<div><div><strong>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</strong> <span class="text-mute">(' + E(p.loai) + (p.cannang != null ? ', ' + p.cannang + ' kg' : '') + ')</span></div>' +
                '<div class="small text-mute">Chủ nuôi: ' + E(c.ho_ten) + ' · ' + E(c.phone) + ' · Đến lúc ' + PC.gio(h.den_luc) + '</div>' +
                '<div class="my-1">' + nhan + '</div>' + ghi + '</div>' +
                '<div class="align-self-center text-nowrap mt-2">' + nut + '</div></div></div>';
        }).join('');
    }

    document.getElementById('ds').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]'); if (!b) return;
        if (b.dataset.act === 'note') {
            var g = prompt('Ghi chú ưu tiên:', b.dataset.note || '');
            if (g === null) return;
            PC.api('PUT', '/medical/queue/' + b.dataset.id + '/note', { ghi_chu: g || null }).then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok) tai();
            });
        }
        if (b.dataset.act === 'day-cuoi') {
            if (!confirm('Thú cưng đã được gọi khám nhưng không có mặt?\n\nCa khám sẽ được giữ nguyên và chuyển xuống cuối hàng đợi.')) return;
            return PC.api('POST', '/medical/queue/' + b.dataset.id + '/move-to-end').then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                if (res.ok) tai();
            });
        }
        if (b.dataset.act === 'start') {
            if (!confirm('Bắt đầu khám ca này?')) return;
            PC.api('POST', '/medical/queue/' + b.dataset.id + '/start').then(function (res) {
                PC.alert('tb', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
                tai();
            });
        }
    });

    /* ================= Form phiếu khám ================= */
    function optThuoc(sel, vx) {
        var dsOpt = thuoc.filter(function (i) { return vx ? i.danhmuc === 'VAC_XIN' : i.danhmuc === 'THUOC'; });
        return '<option value="">' + (vx ? '-- Vắc-xin --' : '-- Chọn thuốc --') + '</option>' + dsOpt.map(function (i) {
            return '<option value="' + i.item_id + '"' + (String(sel) === String(i.item_id) ? ' selected' : '') + (i.cam_dung ? ' disabled' : '') + '>' +
                E(i.ten_sanpham) + (i.dang_thuoc ? ' [' + E(i.dang_thuoc) + ']' : '') + ' (' + (i.danhmuc === 'VAC_XIN' ? 'Vắc-xin' : 'Thuốc') + (i.han_su_dung ? ', HSD ' + PC.ngay(i.han_su_dung) + (i.cam_dung ? ' – KHÔNG DÙNG (dưới 15 ngày)' : '') : '') + ', tồn ' + i.soluongton + ' ' + E(i.donvitinh) + ')</option>';
        }).join('');
    }

    function veForm() {
        var box = document.getElementById('khuKham');
        if (!LAM_SAN || !dang) { box.style.display = 'none'; formQ = null; return; }
        box.style.display = 'block';
        if (formQ === dang.queue_id) return; // giữ nguyên dữ liệu bác sĩ đang nhập khi tự làm mới
        formQ = dang.queue_id;
        var p = dang.pet || {}, c = dang.chu_nuoi || {};
        box.innerHTML = '<div class="card-body">' +
            '<h5 class="mb-1"><i class="fas fa-notes-medical mr-2"></i>Phiếu khám: ' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</h5>' +
            '<div class="text-mute small mb-3">' + E(p.loai) + (p.giong ? ' · ' + E(p.giong) : '') + ' · Chủ nuôi: ' + E(c.ho_ten) + ' (' + E(c.phone) + ')' +
            (dang.ghi_chu_tiep_nhan ? ' · Tiếp nhận: ' + E(dang.ghi_chu_tiep_nhan) : '') + '</div>' +
            '<button class="btn btn-sm btn-outline-primary mb-2" id="btnHoSo" type="button"><i class="fas fa-folder-open mr-1"></i>Xem hồ sơ thú cưng</button>' +
            '<div id="hoSo" class="border rounded p-3 mb-3" style="display:none"></div>' +
            '<div id="tbK"></div>' +
            '<div class="row">' +
            '<div class="col-md-3 form-group"><label>Cân nặng lúc khám (kg)</label><input id="k_cn" type="number" min="0.1" step="0.1" class="form-control" value="' + E(p.cannang || '') + '"></div>' +
            '<div class="col-md-5 form-group"><label>Hướng xử lý</label><select id="k_huong" class="form-control">' +
            '<option value="OUTPATIENT">Ngoại trú (về nhà)</option><option value="INPATIENT">Nội trú</option>' +
            '<option value="SURGERY">Phẫu thuật</option><option value="TRANSFER">Chuyển viện tuyến trên</option></select></div>' +
            '<div class="col-md-4 form-group d-flex align-items-end"><div class="custom-control custom-checkbox mb-2">' +
            '<input type="checkbox" class="custom-control-input" id="k_cachly"><label class="custom-control-label" for="k_cachly">Cần cách ly</label></div></div></div>' +
            '<div class="form-group" id="boxPT" style="display:none"><label>Loại phẫu thuật</label><select id="k_pt" class="form-control">' +
            '<option value="">-- Chọn phẫu thuật --</option>' + phauThuat.map(function (s) {
                return '<option value="' + s.surgery_id + '">' + E(s.ten_phauthuat) + ' (' + PC.tien(s.gia) + ')</option>';
            }).join('') + '</select><small class="text-mute">Giá niêm yết được chốt vào phiếu tại thời điểm chỉ định.</small></div>' +
            '<div class="form-group"><label>Triệu chứng lâm sàng</label><textarea id="k_tc" class="form-control" rows="2" style="height:auto"></textarea></div>' +
            '<div class="form-group"><label>Chẩn đoán</label><textarea id="k_cd" class="form-control" rows="2" style="height:auto"></textarea></div>' +
            '<div id="boxThuoc"><h6 class="text-mute mt-3">Đơn thuốc (trừ tồn kho khi lưu)</h6><div id="dsThuoc"></div>' +
            '<button class="btn btn-sm btn-outline-primary mb-3" id="btnThemThuoc"><i class="fas fa-plus mr-1"></i>Thêm thuốc</button>' +
            '<div class="border rounded p-3 mb-3"><div class="custom-control custom-checkbox">' +
            '<input type="checkbox" class="custom-control-input" id="vxBat"><label class="custom-control-label" for="vxBat">Ghi nhận tiêm phòng trong lượt khám này</label></div>' +
            '<div id="vxBox" style="display:none" class="row mt-2">' +
            '<div class="col-md-5 form-group"><label>Loại vắc-xin</label><select id="vxLoai" class="form-control"><option value="">-- Chọn --</option>' +
            loaiVX.map(function (v) { return '<option value="' + v.vaccination_type_id + '">' + E(v.name) + '</option>'; }).join('') + '</select></div>' +
            '<div class="col-md-3 form-group"><label>Hẹn tiêm nhắc lại</label><input id="vxHen" type="date" class="form-control"></div>' +
            '<div class="col-md-4 form-group"><label>Ghi chú</label><input id="vxGhi" class="form-control"></div>' +
            '<div class="col-12 small text-mute">Hệ thống tự thêm đúng 1 liều vắc-xin tương ứng vào đơn.</div></div></div></div>' +
            '<button class="btn btn-primary" id="btnLuuPhieu"><i class="fas fa-save mr-1"></i>Lưu phiếu khám và kết thúc lượt khám</button> ' +
            '</div>';
        themDong();
    }

    function themDong(itemId, sl, hd, auto) {
        var d = document.createElement('div');
        d.className = 'form-row mb-2 dong-thuoc';
        if (auto) d.dataset.auto = '1';
        d.innerHTML = '<div class="col-md-5"><select class="form-control form-control-sm t-item"' + (auto ? ' disabled' : '') + '>' + optThuoc(itemId, !!auto) + '</select></div>' +
            '<div class="col-md-2"><input type="number" min="1" step="1" class="form-control form-control-sm t-sl" value="' + (sl || 1) + '"' + (auto ? ' readonly' : '') + '></div>' +
            '<div class="col-md-4"><input class="form-control form-control-sm t-hd" placeholder="Hướng dẫn (liều, cách dùng...)" value="' + E(hd || '') + '"></div>' +
            '<div class="col-md-1">' + (auto ? '' : '<button class="btn btn-sm btn-outline-danger xoa-thuoc" type="button">&times;</button>') + '</div>';
        document.getElementById('dsThuoc').appendChild(d);
    }

    function dongBoVacXin() {
        Array.prototype.forEach.call(document.querySelectorAll('.dong-thuoc[data-auto]'), function (r) { r.remove(); });
        var bat = document.getElementById('vxBat').checked;
        document.getElementById('vxBox').style.display = bat ? 'flex' : 'none';
        var id = document.getElementById('vxLoai').value;
        if (!bat || !id) return;
        var lv = loaiVX.filter(function (v) { return v.vaccination_type_id == id; })[0];
        if (lv && lv.inventory_item_id) themDong(lv.inventory_item_id, 1, '', true);
    }

    function theoHuong() {
        var h = document.getElementById('k_huong').value;
        document.getElementById('boxPT').style.display = h === 'SURGERY' ? 'block' : 'none';
        document.getElementById('boxThuoc').style.display = h === 'TRANSFER' ? 'none' : 'block';
    }

    document.getElementById('khuKham').addEventListener('change', function (e) {
        if (e.target.id === 'k_huong') theoHuong();
        if (e.target.classList.contains('t-item')) goiYCachDung(e.target);
        if (e.target.id === 'vxBat' || e.target.id === 'vxLoai') dongBoVacXin();
    });

    document.getElementById('khuKham').addEventListener('click', function (e) {
        if (e.target.closest('#btnHoSo')) return hoSo();
        if (e.target.closest('#btnThemThuoc')) return themDong();
        var x = e.target.closest('.xoa-thuoc');
        if (x) return x.closest('.dong-thuoc').remove();
        if (e.target.closest('#btnLuuPhieu')) luuPhieu(e.target.closest('#btnLuuPhieu'));
    });

    function luuPhieu(btn, inLuon) {
        var huong = document.getElementById('k_huong').value;
        var items = [];
        if (huong !== 'TRANSFER') {
            Array.prototype.forEach.call(document.querySelectorAll('.dong-thuoc'), function (r) {
                var id = r.querySelector('.t-item').value;
                if (id) items.push({ item_id: +id, soluong: +r.querySelector('.t-sl').value, huongdan: r.querySelector('.t-hd').value || null });
            });
        }
        var body = {
            pet_id: dang.pet.pet_id,
            cannangkhi_kham: document.getElementById('k_cn').value,
            trieuchung: document.getElementById('k_tc').value || null,
            chandoan: document.getElementById('k_cd').value,
            huong_xuly: huong,
            yeu_cau_cach_ly: document.getElementById('k_cachly').checked,
            items: items
        };
        if (huong === 'SURGERY') body.surgery_id = document.getElementById('k_pt').value || null;
        if (huong !== 'TRANSFER' && document.getElementById('vxBat').checked) {
            body.vaccination = {
                vaccination_type_id: document.getElementById('vxLoai').value || null,
                next_due_date: document.getElementById('vxHen').value || null,
                notes: document.getElementById('vxGhi').value || null
            };
        }
        PC.nutBan(btn, true, 'Đang lưu...');
        PC.api('POST', '/api/v1/medical/records', body).then(function (res) {
            PC.nutBan(btn, false, inLuon ? 'Lưu và in phiếu khám' : 'Lưu phiếu khám và kết thúc lượt khám');
            if (!res.ok) return PC.alert('tbK', 'danger', PC.loi(res));
            formQ = null; dang = null;
            PC.alert('tb', 'success', res.data.message);
            nap(); // tải lại tồn kho, hàng đợi, lịch nhắc
            hienPhieu(res.data.record);
            if (inLuon) setTimeout(function () { document.getElementById('btnIn').click(); }, 400);
        });
    }

    function goiYCachDung(sel) {
        var it = thuoc.filter(function (x) { return String(x.item_id) === sel.value; })[0];
        var hd = sel.closest('.dong-thuoc').querySelector('.t-hd');
        if (it && it.cach_dung && !hd.value) hd.value = it.cach_dung;
    }

    function hoSo() {
        var box = document.getElementById('hoSo');
        if (box.style.display === 'block') { box.style.display = 'none'; return; }
        box.style.display = 'block';
        box.innerHTML = '<span class="text-mute">Đang tải hồ sơ...</span>';
        PC.api('GET', '/api/v1/pets/' + dang.pet.pet_id).then(function (res) {
            if (!res.ok) return (box.innerHTML = '<div class="text-danger">' + E(PC.loi(res)) + '</div>');
            var p = res.data.pet, c = p.chu_nuoi || {};
            var tiem = (res.data.tiem_chung || []).map(function (v) {
                return '<tr><td>' + E(v.loai_vac_xin ? v.loai_vac_xin.name : '') + '</td><td>' + PC.ngay(v.vaccinated_at) + '</td><td>' + (PC.ngay(v.next_due_date) || '–') + '</td></tr>';
            }).join('') || '<tr><td colspan="3" class="text-mute">Chưa có mũi tiêm nào.</td></tr>';
            var lan = (res.data.phieu_kham || []).map(function (f) {
                var thuocDa = (f.don_thuoc || []).map(function (t) { var k = t.kho_hang || {}; return E(k.ten_sanpham) + ' x' + t.soluong; }).join('; ');
                return '<tr><td>' + PC.gio(f.ngaykham) + '</td><td>' + E(f.chandoan || '') + '</td><td>' + E(HUONG[f.huong_xuly] || f.huong_xuly) + '</td><td>' +
                    (f.cannangkhi_kham != null ? E(f.cannangkhi_kham) + ' kg' : '') + '</td><td>' + (thuocDa || '–') + '</td></tr>';
            }).join('') || '<tr><td colspan="5" class="text-mute">Chưa có lần khám nào trước đó.</td></tr>';
            box.innerHTML = '<div class="row"><div class="col-md-6"><h6 class="text-mute">Thú cưng</h6>' +
                '<div>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + ' (' + E(p.loai) + (p.giong ? ', ' + E(p.giong) : '') + ')</div>' +
                '<div class="small text-mute">Giới tính: ' + E(p.gioitinh || 'chưa rõ') + ' · Ngày sinh: ' + (PC.ngay(p.ngaysinh) || 'chưa rõ') + ' · Cân nặng: ' + (p.cannang != null ? E(p.cannang) + ' kg' : '–') + '</div>' +
                '<div class="small text-mute">Lưu trú: ' + E(p.trangthai) + (p.long_nuoi ? ' (' + E(p.long_nuoi.ten_long) + ')' : '') + '</div></div>' +
                '<div class="col-md-6"><h6 class="text-mute">Chủ nuôi</h6><div>' + E(c.ho_ten) + ' · ' + E(c.phone) + '</div>' +
                '<div class="small text-mute">' + E(c.email || '') + ' ' + E(c.diachi || '') + '</div></div></div>' +
                '<h6 class="text-mute mt-3">Lịch sử tiêm chủng</h6><div class="table-responsive"><table class="table table-sm mb-2"><thead><tr><th>Vắc-xin</th><th>Ngày tiêm</th><th>Hẹn nhắc lại</th></tr></thead><tbody>' + tiem + '</tbody></table></div>' +
                '<h6 class="text-mute">Các lần khám trước</h6><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Ngày khám</th><th>Chẩn đoán</th><th>Hướng xử lý</th><th>Cân nặng</th><th>Thuốc đã kê</th></tr></thead><tbody>' + lan + '</tbody></table></div>';
        });
    }

    /* ================= Xem và in phiếu ================= */
    function hienPhieu(r) {
        var p = r.thu_cung || {}, c = p.chu_nuoi || {};
        var thuocHtml = (r.don_thuoc || []).map(function (t) {
            var k = t.kho_hang || {};
            return '<tr><td>' + E(k.ten_sanpham) + '</td><td>' + t.soluong + ' ' + E(k.donvitinh) + '</td><td>' + E(t.huongdan || '') + '</td></tr>';
        }).join('') || '<tr><td colspan="3" class="text-center text-mute">Không kê thuốc.</td></tr>';
        document.getElementById('phieuBody').innerHTML =
            '<h5 class="text-center mb-3">PHIẾU KHÁM BỆNH #' + r.record_id + '</h5>' +
            '<p class="mb-1"><strong>Thú cưng:</strong> ' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + ' (' + p.loai + (p.giong ? ', ' + p.giong : '') + ')</p>' +
            '<p class="mb-1"><strong>Chủ nuôi:</strong> ' + E(c.ho_ten) + ' · ' + E(c.phone) + '</p>' +
            '<p class="mb-1"><strong>Bác sĩ:</strong> ' + E(r.bac_si ? r.bac_si.ho_ten : '') + ' · <strong>Ngày khám:</strong> ' + PC.gio(r.ngaykham) + '</p>' +
            '<p class="mb-1"><strong>Cân nặng lúc khám:</strong> ' + E(r.cannangkhi_kham) + ' kg</p>' +
            '<p class="mb-1"><strong>Triệu chứng:</strong> ' + E(r.trieuchung || '') + '</p>' +
            '<p class="mb-1"><strong>Chẩn đoán:</strong> ' + E(r.chandoan) + '</p>' +
            '<p class="mb-2"><strong>Hướng xử lý:</strong> ' + E(HUONG[r.huong_xuly] || r.huong_xuly) + (r.yeu_cau_cach_ly ? ' (cần cách ly)' : '') +
            (r.phau_thuat ? ' · ' + E(r.phau_thuat.ten_phauthuat) + ' (' + PC.tien(r.surgery_price) + ')' : '') + '</p>' +
            '<table class="table table-sm"><thead><tr><th>Thuốc / vắc-xin</th><th>Số lượng</th><th>Hướng dẫn</th></tr></thead><tbody>' + thuocHtml + '</tbody></table>';
        $('#mdPhieu').modal('show');
    }

    document.getElementById('btnIn').addEventListener('click', function () {
        var w = window.open('', '_blank');
        w.document.write('<html><head><title>Phiếu khám</title><style>body{font-family:serif;padding:28px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #444;padding:6px;text-align:left}</style></head><body>' +
            document.getElementById('phieuBody').innerHTML + '</body></html>');
        w.document.close(); w.print();
    });

    /* ================= Lịch nhắc tiêm ================= */
    var PL = { QUA_HAN: ['danger', 'Quá hạn'], SAP_DEN_HAN: ['warning', 'Sắp đến hạn'], CON_HAN: ['success', 'Còn hạn'] };
    function taiTiem() {
        var f = document.getElementById('locTiem').value;
        PC.api('GET', '/api/v1/vaccinations/schedule' + (f ? '?phan_loai=' + f : '')).then(function (res) {
            var box = document.getElementById('dsTiem');
            if (!res.ok) return (box.innerHTML = '<tr><td colspan="6" class="text-danger">' + E(PC.loi(res)) + '</td></tr>');
            var ds = res.data.data;
            if (!ds.length) return (box.innerHTML = '<tr><td colspan="6" class="text-center text-mute py-3">Chưa có lịch nhắc tiêm.</td></tr>');
            box.innerHTML = ds.map(function (v) {
                var t = PL[v.phan_loai] || ['secondary', v.phan_loai], p = v.pet || {}, c = v.chu_nuoi || {};
                var ngay = v.con_lai < 0 ? 'trễ ' + (-v.con_lai) + ' ngày' : (v.con_lai === 0 ? 'hôm nay' : 'còn ' + v.con_lai + ' ngày');
                return '<tr><td>' + E(p.mathucung) + ' · ' + E(p.ten_thucung) + '</td><td>' + E(c.ho_ten) + '<div class="small text-mute">' + E(c.phone) + '</div></td>' +
                    '<td>' + E(v.vac_xin) + '</td><td>' + PC.ngay(v.ngay_tiem) + '</td><td>' + PC.ngay(v.ngay_nhac) + '</td>' +
                    '<td><span class="badge badge-' + t[0] + '">' + t[1] + '</span> <span class="small text-mute">' + ngay + '</span></td></tr>';
            }).join('');
        });
    }
    document.getElementById('locTiem').addEventListener('change', taiTiem);

    /* ================= Khởi động ================= */
    function nap() {
        if (!LAM_SAN) { tai(); taiTiem(); return; }
        Promise.all([
            PC.api('GET', '/api/v1/inventory'),
            PC.api('GET', '/api/v1/vaccination-types'),
            PC.api('GET', '/api/v1/surgeries')
        ]).then(function (r) {
            thuoc = ((r[0].data || {}).data || []).filter(function (i) { return i.danhmuc === 'THUOC' || i.danhmuc === 'VAC_XIN'; })
                .map(function (i) { var h = PC.hsdTrangThai(i.han_su_dung) || {}; i.cam_dung = !!h.cam; return i; })
                .sort(function (a, b) { return (+a.cam_dung - +b.cam_dung) || String(a.han_su_dung || '9999-12-31').localeCompare(String(b.han_su_dung || '9999-12-31')); });
            loaiVX = ((r[1].data || {}).data || []).map(function (v) {
                return { vaccination_type_id: v.vaccination_type_id, name: v.name, inventory_item_id: v.inventory_item_id };
            });
            phauThuat = (r[2].data || {}).data || [];
            tai(); taiTiem();
        });
    }

    nap();
    setInterval(tai, 15000);
</script>
@endpush
