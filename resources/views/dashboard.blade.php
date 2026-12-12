@extends('layouts.app')
@section('title', 'Tổng quan')
@section('heading', 'Tổng quan phòng khám')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between flex-wrap">
        <div>
            <h4 class="mb-1">Xin chào, {{ auth()->user()->ho_ten }}</h4>
            <p class="text-mute mb-0">Số liệu trong ngày <span id="ngay"></span>, tính trực tiếp từ dữ liệu giao dịch.</p>
        </div>
        <button id="btnLamMoi" class="btn btn-outline-primary align-self-center mt-2 mt-sm-0"><i class="fas fa-sync-alt mr-1"></i>Làm mới</button>
    </div>
</div>

<div id="tb"></div>
<div class="row">
    @foreach ([
        ['ca', 'Ca khám trong ngày', 'fa-stethoscope', '/medical'],
        ['noitru', 'Thú đang nội trú', 'fa-procedures', '/cages'],
        ['long', 'Lồng đang trống', 'fa-door-open', '/cages'],
        ['doanhthu', 'Doanh thu trong ngày', 'fa-coins', '/dashboard'],
    ] as [$id, $nhan, $icon, $link])
        <div class="col-sm-6 col-xl-3 mb-3">
            <a href="{{ $link }}" class="text-decoration-none" style="color:inherit">
                <div class="card pc-stat h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-mute small">{{ $nhan }}</div>
                            <div class="num" id="{{ $id }}">–</div>
                        </div>
                        <div class="pc-icon mb-0"><i class="fas {{ $icon }}"></i></div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    function tai() {
        PC.api('GET', '/api/v1/analytics/dashboard').then(function (res) {
            if (!res.ok) return PC.alert('tb', 'danger', PC.loi(res));
            var d = res.data;
            document.getElementById('ngay').textContent = PC.ngay(d.ngay);
            document.getElementById('ca').textContent = d.ca_kham_trong_ngay;
            document.getElementById('noitru').textContent = d.thu_noi_tru;
            document.getElementById('long').textContent = d.long_trong;
            document.getElementById('doanhthu').textContent = PC.tien(d.doanh_thu_trong_ngay);
        });
    }
    document.getElementById('btnLamMoi').addEventListener('click', tai);
    tai();
    setInterval(tai, 30000);
</script>
@endpush
