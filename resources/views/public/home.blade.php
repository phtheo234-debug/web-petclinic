@extends('layouts.public')
@section('title', 'Chăm sóc thú cưng tận tâm')
@section('content')
<section class="pc-hero">
    <div class="container">
        <span class="pc-chip"><i class="fas fa-shield-alt"></i>Bác sĩ thú y giàu kinh nghiệm</span>
        <span class="pc-chip"><i class="far fa-calendar-check"></i>Đặt lịch theo khung giờ</span>
        <h1 class="mt-3 mb-3">Chăm sóc thú cưng như người thân trong gia đình</h1>
        <p class="lead mb-4">Khám bệnh, tiêm phòng, Spa, nội trú và phẫu thuật. Tạo tài khoản để đặt lịch, hủy lịch đúng hạn và tích điểm sau mỗi lần thanh toán.</p>
        <a href="#dat-lich" class="btn btn-sun btn-lg mr-2 mb-2"><i class="far fa-calendar-check mr-1"></i>Đặt lịch hẹn</a>
        <a href="#dich-vu" class="btn btn-outline-light btn-lg mb-2">Xem dịch vụ</a>
    </div>
</section>

<section class="pc-section" id="dich-vu">
    <div class="container">
        <div class="pc-title"><small>Dịch vụ</small><h2>Mọi thứ thú cưng cần, trong một nơi</h2></div>
        <div class="row">
            @foreach ([
                ['fa-stethoscope', 'Khám và điều trị', 'Khám tổng quát, chẩn đoán, kê đơn và theo dõi hồ sơ bệnh án đầy đủ cho từng thú cưng.'],
                ['fa-syringe', 'Tiêm phòng', 'Vắc xin 5 bệnh, 7 bệnh cho chó, 4 bệnh cho mèo và vắc xin dại, có nhắc lịch tiêm nhắc lại.'],
                ['fa-bath', 'Spa và Grooming', 'Tắm vệ sinh, tắm cạo, tắm cắt tỉa theo cân nặng, nhẹ nhàng và an toàn.'],
                ['fa-procedures', 'Nội trú và ICU', 'Lồng thường, lồng cấp cứu ICU và lồng cách ly, theo dõi sát và xuất viện có hóa đơn rõ ràng.'],
                ['fa-user-md', 'Phẫu thuật', 'Triệt sản và các thủ thuật theo chỉ định của bác sĩ, báo giá minh bạch trước khi thực hiện.'],
                ['fa-bone', 'Thuốc, thức ăn, đồ dùng', 'Thuốc kê đơn, thức ăn hạt và phụ kiện chăm sóc có sẵn tại quầy.'],
            ] as [$icon, $ten, $mota])
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card pc-service">
                        <div class="pc-icon"><i class="fas {{ $icon }}"></i></div>
                        <h5>{{ $ten }}</h5>
                        <p class="text-mute mb-0">{{ $mota }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pc-section pc-section-alt" id="bang-gia">
    <div class="container">
        <div class="pc-title"><small>Bảng giá tham khảo</small><h2>Chi phí công khai, rõ ràng</h2></div>
        <div class="row">
            @foreach ([
                'Khám và tiêm phòng' => [
                    ['Phí khám', '50.000đ'],
                    ['Vắc xin 5 bệnh chó', '180.000đ'],
                    ['Vắc xin 7 bệnh chó', '200.000đ'],
                    ['Vắc xin 4 bệnh mèo', '250.000đ'],
                    ['Vắc xin dại (1 năm / 3 năm)', '80.000đ / 120.000đ'],
                ],
                'Spa và phẫu thuật' => [
                    ['Tắm vệ sinh (dưới 3kg)', '140.000đ'],
                    ['Tắm + Cạo (dưới 3kg)', '220.000đ'],
                    ['Tắm + Cắt (dưới 3kg)', '280.000đ'],
                    ['Triệt sản mèo đực', '500.000đ'],
                    ['Triệt sản mèo cái', '600.000đ'],
                ],
            ] as $nhom => $dong)
                <div class="col-lg-6 mb-4">
                    <div class="card"><div class="table-responsive">
                        <table class="table pc-price mb-0">
                            <thead><tr><th>{{ $nhom }}</th><th>Đơn giá</th></tr></thead>
                            <tbody>
                            @foreach ($dong as [$ten, $gia])
                                <tr><td>{{ $ten }}</td><td>{{ $gia }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div></div>
                </div>
            @endforeach
        </div>
        <p class="text-center text-mute mb-0">Giá mang tính tham khảo, chi phí cuối cùng tùy tình trạng và cân nặng của thú cưng.</p>
    </div>
</section>

<section class="pc-section" id="quy-trinh">
    <div class="container">
        <div class="pc-title"><small>Quy trình</small><h2>Từ đặt lịch đến khi thú cưng về nhà</h2></div>
        <div class="row">
            @foreach ([
                ['Đặt lịch', 'Chọn dịch vụ, ngày và khung giờ 30 phút còn trống.'],
                ['Tiếp nhận', 'Nhân viên đón thú cưng và đưa vào hàng đợi khám.'],
                ['Khám và điều trị', 'Bác sĩ chẩn đoán, kê đơn hoặc chỉ định nội trú, phẫu thuật.'],
                ['Thanh toán', 'Hóa đơn chi tiết từng khoản, khách có tài khoản được tích điểm.'],
            ] as $i => [$ten, $mota])
                <div class="col-6 col-lg-3 mb-4">
                    <div class="pc-step">
                        <div class="pc-step-num">{{ $i + 1 }}</div>
                        <h6>{{ $ten }}</h6>
                        <p class="text-mute small mb-0">{{ $mota }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pc-section pc-section-alt" id="dat-lich">
    <div class="container">
        <div class="pc-title"><small>Đặt lịch</small><h2>Đặt lịch hẹn trực tuyến</h2></div>
        <div class="card mx-auto" style="max-width:760px"><div class="card-body">
            <ul class="nav nav-pills mb-3">
                <li class="nav-item"><a class="nav-link active" href="#" id="nvDat">Đặt lịch</a></li>
                <li class="nav-item"><a class="nav-link" href="#" id="nvTra">Tra cứu và hủy lịch</a></li>
            </ul>

            {{-- Đặt lịch --}}
            <div id="tabDat">
                <div id="tbB"></div>
                <label for="b_phone" class="req">Số điện thoại</label>
                <div class="input-group mb-2">
                    <input id="b_phone" class="form-control" inputmode="tel" placeholder="Nhập số điện thoại để bắt đầu">
                    <div class="input-group-append"><button class="btn btn-primary" id="btnKiemTra">Tiếp tục</button></div>
                </div>
                <div id="formDat" style="display:none">
                    <div id="chuCu" class="alert alert-success py-2" style="display:none"></div>
                    <div id="boxChuMoi" class="row" style="display:none">
                        <div class="col-sm-6 form-group"><label class="req">Họ tên chủ nuôi</label><input id="b_ten" class="form-control"></div>
                        <div class="col-sm-6 form-group"><label>Email</label><input id="b_email" type="email" class="form-control"></div>
                    </div>
                    <div class="form-group"><label class="req">Thú cưng</label><select id="b_pet" class="form-control"></select></div>
                    <div id="boxPetMoi" class="row" style="display:none">
                        <div class="col-sm-4 form-group"><label class="req">Tên thú cưng</label><input id="np_ten" class="form-control"></div>
                        <div class="col-sm-3 form-group"><label class="req">Loài</label>
                            <select id="np_loai" class="form-control"><option>Chó</option><option>Mèo</option><option>Khác</option></select>
                        </div>
                        <div class="col-sm-3 form-group"><label>Giống</label><input id="np_giong" class="form-control"></div>
                        <div class="col-sm-2 form-group"><label>Cân nặng (kg)</label><input id="np_cn" type="number" min="0.1" step="0.1" class="form-control"></div>
                    </div>
                    <label class="req">Dịch vụ</label>
                    <div class="mb-2">
                        <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv1" name="dv" value="MEDICAL" class="custom-control-input" checked><label class="custom-control-label" for="dv1">Khám bệnh</label></div>
                        <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv2" name="dv" value="SPA" class="custom-control-input"><label class="custom-control-label" for="dv2">Spa</label></div>
                        <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="dv3" name="dv" value="BOTH" class="custom-control-input"><label class="custom-control-label" for="dv3">Khám và Spa</label></div>
                    </div>
                    <div id="boxSpa" class="border rounded p-2 mb-3" style="display:none"></div>
                    <div class="form-group"><label for="b_ngay" class="req">Ngày hẹn (từ ngày kia trở đi)</label><input id="b_ngay" type="date" class="form-control"></div>
                    <label class="req">Khung giờ <span class="text-mute small">(mỗi khung nhận tối đa 3 lịch)</span></label>
                    <div id="slots" class="mb-3"></div>
                    {{-- đã bỏ ô ghi chú --}}
                    <p class="small text-mute">Lịch được xác nhận tự động. Bạn có thể hủy chậm nhất lúc 17:00 ngày hôm trước ngày hẹn.</p>
                    <button class="btn btn-primary btn-block" id="btnDat"><i class="far fa-calendar-check mr-1"></i>Xác nhận đặt lịch</button>
                </div>
            </div>

            {{-- Tra cứu --}}
            <div id="tabTra" style="display:none">
                <div id="tbT"></div>
                <label for="t_phone">Số điện thoại đã đặt lịch</label>
                <div class="input-group mb-3">
                    <input id="t_phone" class="form-control" inputmode="tel">
                    <div class="input-group-append"><button class="btn btn-primary" id="btnTra">Tra cứu</button></div>
                </div>
                <div id="dsTra"></div>
            </div>
        </div></div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function () {
    var E = PC.esc, id = function (i) { return document.getElementById(i); };
    var slot = null, caChon = null, spaDaTai = false;
    var DV = { MEDICAL: 'Khám bệnh', SPA: 'Spa', BOTH: 'Khám và Spa' };
    var TT = { DA_XAC_NHAN: ['primary', 'Đã xác nhận'], DA_HUY: ['secondary', 'Đã hủy'], DA_HOAN_THANH: ['success', 'Hoàn thành'] };

    function homSau() {
        var d = new Date(); d.setDate(d.getDate() + 2);
        var m = d.getMonth() + 1, x = d.getDate();
        return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (x < 10 ? '0' : '') + x;
    }
    id('b_ngay').min = homSau(); id('b_ngay').value = homSau();

    /* ----- chuyển tab ----- */
    function chuyen(tra) {
        id('tabDat').style.display = tra ? 'none' : 'block';
        id('tabTra').style.display = tra ? 'block' : 'none';
        id('nvDat').classList.toggle('active', !tra);
        id('nvTra').classList.toggle('active', tra);
    }
    id('nvDat').addEventListener('click', function (e) { e.preventDefault(); chuyen(false); });
    id('nvTra').addEventListener('click', function (e) { e.preventDefault(); chuyen(true); });

    /* ----- bước 1: nhận diện chủ nuôi ----- */
    function petMoi() { id('boxPetMoi').style.display = id('b_pet').value === '' ? 'flex' : 'none'; }
    id('btnKiemTra').addEventListener('click', function () {
        var phone = id('b_phone').value.trim();
        PC.api('GET', '/api/v1/public/owners?phone=' + encodeURIComponent(phone)).then(function (res) {
            if (!res.ok) return PC.alert('tbB', 'danger', PC.loi(res));
            var d = res.data;
            id('tbB').innerHTML = '';
            id('boxChuMoi').style.display = d.found ? 'none' : 'flex';
            id('chuCu').style.display = d.found ? 'block' : 'none';
            if (d.found) id('chuCu').textContent = 'Xin chào ' + d.owner.ho_ten + '! Chọn thú cưng của bạn hoặc thêm thú cưng mới.';
            id('b_pet').innerHTML = d.pets.map(function (p) {
                return '<option value="' + p.pet_id + '">' + E(p.ten_thucung) + ' (' + E(p.loai) + ')</option>';
            }).join('') + '<option value="">+ Thú cưng mới</option>';
            petMoi();
            id('formDat').style.display = 'block';
            taiSlots();
        });
    });
    id('b_pet').addEventListener('change', petMoi);

    /* ----- bước 2: dịch vụ Spa ----- */
    function dongBoDichVu() {
        var dv = document.querySelector('input[name="dv"]:checked').value;
        id('boxSpa').style.display = dv === 'MEDICAL' ? 'none' : 'block';
        if (dv !== 'MEDICAL' && !spaDaTai) {
            spaDaTai = true;
            PC.api('GET', '/api/v1/public/spa-services').then(function (res) {
                if (!res.ok) return;
                id('boxSpa').innerHTML = res.data.data.map(function (s) {
                    return '<div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input spa-cb" id="sp' + s.item_id + '" value="' + s.item_id + '">' +
                        '<label class="custom-control-label" for="sp' + s.item_id + '">' + E(s.ten_sanpham) + ' <span class="text-mute">· ' + PC.tien(s.dongia) + '</span></label></div>';
                }).join('') || '<span class="text-mute">Chưa có dịch vụ Spa.</span>';
            });
        }
    }
    Array.prototype.forEach.call(document.querySelectorAll('input[name="dv"]'), function (r) { r.addEventListener('change', dongBoDichVu); });

    /* ----- bước 3: khung giờ ----- */
    function taiSlots() {
        slot = null; caChon = null;
        var ngay = id('b_ngay').value;
        if (!ngay) return;
        PC.api('GET', '/api/v1/public/bookings/slots?ngay_hen=' + ngay).then(function (res) {
            if (!res.ok) return (id('slots').innerHTML = '<div class="text-danger small">' + E(PC.loi(res)) + '</div>');
            var tenCa = { SANG: 'Ca sáng (07:00 – 11:00)', CHIEU: 'Ca chiều (14:00 – 17:00)' };
            id('slots').innerHTML = ['SANG', 'CHIEU'].map(function (ca) {
                return '<div class="small text-mute mb-1 mt-2">' + tenCa[ca] + '</div><div class="pc-slots">' +
                    res.data.data[ca].map(function (s) {
                        return '<button type="button" class="pc-slot" data-ca="' + ca + '" data-gio="' + s.gio + '"' + (s.con_lai <= 0 ? ' disabled' : '') + '>' +
                            s.gio + '<small>' + (s.con_lai <= 0 ? 'Đã đầy' : 'Còn ' + s.con_lai + ' chỗ') + '</small></button>';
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

    /* ----- bước 4: gửi ----- */
    id('btnDat').addEventListener('click', function () {
        var btn = this, dv = document.querySelector('input[name="dv"]:checked').value, pid = id('b_pet').value;
        var thieu = [];
        if (!id('b_phone').value.trim()) thieu.push('b_phone');
        if (id('boxChuMoi').style.display !== 'none' && !id('b_ten').value.trim()) thieu.push('b_ten');
        if (!pid && !id('np_ten').value.trim()) thieu.push('np_ten');
        ['b_phone', 'b_ten', 'np_ten'].forEach(function (k) { id(k).classList.remove('is-invalid'); });
        thieu.forEach(function (k) { id(k).classList.add('is-invalid'); });
        if (thieu.length || !slot) return PC.alert('tbB', 'danger', 'Vui lòng nhập đầy đủ thông tin cần thiết.');
        var body = {
            phone: id('b_phone').value.trim(), ho_ten: id('b_ten').value || null, email: id('b_email').value || null,
            loai_dich_vu: dv, ngay_hen: id('b_ngay').value, ca_hen: caChon, gio_bat_dau: slot,
            ghi_chu_kham: null,
            spa_ids: Array.prototype.map.call(document.querySelectorAll('.spa-cb:checked'), function (c) { return +c.value; })
        };
        if (pid) body.pet_id = +pid;
        else body.pet = { ten_thucung: id('np_ten').value, loai: id('np_loai').value, giong: id('np_giong').value || null, cannang: id('np_cn').value || null };
        PC.nutBan(btn, true, 'Đang đặt lịch...');
        PC.api('POST', '/api/v1/public/bookings', body).then(function (res) {
            PC.nutBan(btn, false, 'Xác nhận đặt lịch');
            if (!res.ok) { taiSlots(); return PC.alert('tbB', 'danger', PC.loi(res)); }
            var b = res.data.booking;
            id('tabDat').innerHTML = '<div class="text-center py-3"><div class="pc-icon mx-auto" style="background:#d6f0dd;color:#1b7a3a"><i class="fas fa-check"></i></div>' +
                '<h4>Đặt lịch thành công</h4><p class="mb-1">Mã lịch hẹn: <strong>' + E(b.ma_lich_hen) + '</strong></p>' +
                '<p class="mb-1">' + E(b.ten_thucung) + ' · ' + E(DV[b.loai_dich_vu]) + ' · ' + b.gio_bat_dau + ' ngày ' + PC.ngay(b.ngay_hen) + '</p>' +
                '<p class="text-mute small mb-3">Có thể hủy chậm nhất lúc ' + E(b.han_huy) + '. Hãy lưu lại mã lịch hẹn.</p>' +
                '<a href="/" class="btn btn-outline-primary">Đặt thêm lịch</a></div>';
        });
    });

    /* ----- tra cứu và hủy ----- */
    function tra() {
        var phone = id('t_phone').value.trim();
        PC.api('GET', '/api/v1/public/bookings/lookup?phone=' + encodeURIComponent(phone)).then(function (res) {
            if (!res.ok) return PC.alert('tbT', 'danger', PC.loi(res));
            id('tbT').innerHTML = '';
            var ds = res.data.data;
            id('dsTra').innerHTML = ds.length ? ds.map(function (b) {
                var t = TT[b.trang_thai] || ['secondary', b.trang_thai];
                return '<div class="border rounded p-3 mb-2 d-flex justify-content-between flex-wrap"><div>' +
                    '<strong>' + E(b.ma_lich_hen) + '</strong> <span class="badge badge-' + t[0] + '">' + t[1] + '</span>' +
                    '<div>' + E(b.ten_thucung) + ' · ' + E(DV[b.loai_dich_vu]) + ' · ' + b.gio_bat_dau + ' ngày ' + PC.ngay(b.ngay_hen) + '</div>' +
                    (b.trang_thai === 'DA_XAC_NHAN' ? '<div class="small text-mute">Hủy được tới ' + E(b.han_huy) + '</div>' : '') + '</div>' +
                    (b.trang_thai === 'DA_XAC_NHAN' ? '<div class="align-self-center"><button class="btn btn-sm btn-outline-danger" data-ma="' + E(b.ma_lich_hen) + '"' + (b.co_the_huy ? '' : ' disabled') + '>' + (b.co_the_huy ? 'Hủy lịch' : 'Quá hạn hủy') + '</button></div>' : '') + '</div>';
            }).join('') : '<p class="text-mute">Không tìm thấy lịch hẹn nào với số điện thoại này.</p>';
        });
    }
    id('btnTra').addEventListener('click', tra);
    id('dsTra').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-ma]'); if (!b) return;
        if (!confirm('Hủy lịch hẹn ' + b.dataset.ma + '?')) return;
        PC.api('POST', '/api/v1/public/bookings/cancel', { phone: id('t_phone').value.trim(), ma_lich_hen: b.dataset.ma }).then(function (res) {
            PC.alert('tbT', res.ok ? 'success' : 'danger', res.ok ? res.data.message : PC.loi(res));
            if (res.ok) tra();
        });
    });
})();
</script>
@endpush