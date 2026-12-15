<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChuNuoi;
use App\Models\HangDoiKham;
use App\Models\LichHenKhach;
use App\Models\LichSuTiemChung;
use App\Models\PhieuKham;
use App\Models\ThuCung;
use App\Support\TiepNhan;
use App\Services\DichVuThanhToan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PetController extends Controller
{
    private const DANG_XU_LY = ['CHO_DONG_PHI', 'CHO_KHAM', 'DANG_KHAM'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $pets = ThuCung::with('chuNuoi')
            ->when($q !== '', fn ($x) => $x->where(
                fn ($y) => $y->where('mathucung', 'like', "%{$q}%")
                    ->orWhere('ten_thucung', 'like', "%{$q}%")
                    ->orWhereHas('chuNuoi', fn ($o) => $o->where('phone', 'like', "%{$q}%"))
            ))->get();

        $ids = $pets->pluck('pet_id');
        $tuongLai = LichHenKhach::whereNotNull('queue_id')->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '>', today())->pluck('queue_id')->all();

        $dangXuLy = HangDoiKham::whereIn('pet_id', $ids)->whereIn('trangthai', self::DANG_XU_LY)->get()
            ->groupBy('pet_id')
            ->map(fn ($g) => $g->sortBy(fn ($h) => (in_array($h->queue_id, $tuongLai) ? 1 : 0) * 1000000000 - $h->queue_id)->first());

        $cuoiCung = HangDoiKham::whereIn('pet_id', $ids)->orderByDesc('queue_id')->get()->groupBy('pet_id')->map->first();
        $hen = LichHenKhach::whereIn('pet_id', $ids)->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '>=', today())->orderBy('ngay_hen')->orderBy('gio_bat_dau')->get()
            ->groupBy('pet_id')->map->first();
        $coHenGanVoiHang = LichHenKhach::whereIn('queue_id', $dangXuLy->pluck('queue_id'))
            ->where('trang_thai', 'DA_XAC_NHAN')->pluck('queue_id')->flip();
        $now = now();

        $kq = $pets->map(function ($p) use ($dangXuLy, $cuoiCung, $hen, $coHenGanVoiHang, $now) {
            $act = $dangXuLy->get($p->pet_id);
            $lh = $hen->get($p->pet_id);
            $slot = $lh ? Carbon::parse($lh->ngay_hen->toDateString() . ' ' . ($lh->gio_bat_dau ?: '00:00')) : null;

            if ($act && $act->trangthai === 'DANG_KHAM') {
                $nhom = 0; $khoa = 0;
            } elseif ($lh && $lh->ngay_hen->isToday()) {
                $nhom = 1; $khoa = $slot->timestamp; // lịch hẹn hôm nay: theo giờ hẹn
            } elseif ($act && !$coHenGanVoiHang->has($act->queue_id)) {
                $nhom = 1; $khoa = $act->created_at?->timestamp ?? 0; // tiếp nhận không hẹn: theo giờ tiếp nhận, xếp chung nhóm với lịch hẹn hôm nay
            } elseif ($lh) {
                $nhom = 3; $khoa = $slot->timestamp;
            } else {
                $nhom = 4; $khoa = -$p->pet_id;
            }

            $cuoi = $cuoiCung->get($p->pet_id);
            $daKham = !$act && $cuoi && $cuoi->trangthai === 'DA_KHAM';
            // Chỉ trở về "Không khám" khi lượt khám đã hoàn tất và mọi khoản phí của thú cưng đã được thanh toán.
            $conKhoanPhaiThu = $daKham && !empty(DichVuThanhToan::tongHop($p)['dong']);
            $tt = $act
                ? $act->trangthai
                : (($daKham && $conKhoanPhaiThu) ? 'DA_KHAM' : 'KHONG_KHAM');

            return [
                'nhom' => $nhom, 'khoa' => $khoa, 'pet_id' => $p->pet_id, 'mathucung' => $p->mathucung,
                'ten_thucung' => $p->ten_thucung, 'loai' => $p->loai, 'giong' => $p->giong, 'cannang' => $p->cannang,
                'trangthai' => $p->trangthai, 'trangthai_kham' => $tt, 'queue_id' => $act?->queue_id, 'queue_trangthai' => $act?->trangthai,
                'phi_truoc' => $act ? ($act->invoice_id ? 'DA_DONG' : 'CHUA_DONG') : null,
                'chu_nuoi' => $p->chuNuoi?->only(['owner_id', 'ho_ten', 'phone']),
                'lich_hen' => $lh ? ['ma_lich_hen' => $lh->ma_lich_hen, 'ngay_hen' => $lh->ngay_hen->toDateString(), 'gio_bat_dau' => $lh->gio_bat_dau, 'loai_dich_vu' => $lh->loai_dich_vu] : null,
            ];
        })->sortBy([['nhom', 'asc'], ['khoa', 'asc']])->values()->take(100);

        return response()->json(['data' => $kq]);
    }

    public function show(int $id)
    {
        $pet = ThuCung::with(['chuNuoi', 'longNuoi'])->findOrFail($id);
        $phieu = PhieuKham::where('pet_id', $id)
            ->with(['bacSi:user_id,ho_ten', 'hoaDon:invoice_id,mahoadon,tongtien,trangthai', 'donThuoc.khoHang:item_id,ten_sanpham,donvitinh'])
            ->orderByDesc('ngaykham')->get();
        $h = HangDoiKham::where('pet_id', $id)->orderByDesc('queue_id')->first();
        $hen = LichHenKhach::where('pet_id', $id)->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '>=', today())->orderBy('ngay_hen')->get();

        return response()->json([
            'pet' => $pet, 'trangthai_kham' => $h ? $h->trangthai : 'KHONG_KHAM', 'hang_doi' => $h, 'lich_hen' => $hen,
            'phieu_kham' => $phieu,
            'tiem_chung' => LichSuTiemChung::with('loaiVacXin:vaccination_type_id,name')->where('pet_id', $id)->orderByDesc('vaccinated_at')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'owner_id' => 'nullable|exists:chu_nuoi,owner_id',
            'owner.ho_ten' => 'required_without:owner_id|nullable|string|max:100',
            'owner.phone' => 'required_without:owner_id|nullable|digits_between:9,15',
            'owner.diachi' => 'nullable|string|max:255',
            'owner.email' => 'nullable|email|max:120',
            'ten_thucung' => 'required|string|max:100', 'loai' => 'required|string|max:50',
            'giong' => 'nullable|string|max:100', 'gioitinh' => 'nullable|in:Đực,Cái',
            'ngaysinh' => 'nullable|date|before_or_equal:today', 'cannang' => 'required|numeric|min:0.1|max:999',
            'kham_benh' => 'nullable|boolean', 'ghi_chu_tiep_nhan' => 'nullable|string|max:500',
        ], [
            'owner.ho_ten.required_without' => 'Vui lòng nhập đầy đủ thông tin cần thiết.',
            'owner.phone.required_without' => 'Vui lòng nhập đầy đủ thông tin cần thiết.',
            'ten_thucung.required' => 'Vui lòng nhập đầy đủ thông tin cần thiết.',
            'loai.required' => 'Vui lòng nhập đầy đủ thông tin cần thiết.',
            'cannang.required' => 'Vui lòng nhập đầy đủ thông tin cần thiết.',
            'cannang.min' => 'Cân nặng tối thiểu 0,1 kg.',
        ]);

        $pet = DB::transaction(function () use ($d, $request) {
            $owner = !empty($d['owner_id']) ? ChuNuoi::findOrFail($d['owner_id']) : TiepNhan::chuNuoi($d['owner'])[0];
            $pet = ThuCung::create([
                'mathucung' => 'TMP' . Str::random(10), 'owner_id' => $owner->owner_id,
                'ten_thucung' => $d['ten_thucung'], 'loai' => $d['loai'], 'giong' => $d['giong'] ?? null,
                'gioitinh' => $d['gioitinh'] ?? null, 'ngaysinh' => $d['ngaysinh'] ?? null,
                'cannang' => $d['cannang'], 'trangthai' => 'NGOAI_TRU',
            ]);
            $pet->mathucung = sprintf('TC%04d', $pet->pet_id);
            $pet->save();

            if (!empty($d['kham_benh'])) {
                HangDoiKham::create([
                    'pet_id' => $pet->pet_id, 'created_by' => $request->user()->user_id,
                    'ghi_chu_tiep_nhan' => $d['ghi_chu_tiep_nhan'] ?? null, 'trangthai' => 'CHO_DONG_PHI',
                ]);
            }
            return $pet;
        });

        return response()->json([
            'message' => 'Đã tạo hồ sơ thú cưng ' . $pet->mathucung . (!empty($d['kham_benh']) ? ' và đăng ký khám, chờ thu phí khám trước.' : '.'),
            'pet' => $pet->load('chuNuoi'),
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $pet = ThuCung::findOrFail($id);
        if (array_diff(array_keys($request->all()), ['weight'])) {
            return response()->json(['message' => 'Chỉ được phép cập nhật cân nặng (weight).'], 403);
        }
        $d = $request->validate(['weight' => 'required|numeric|min:0.1|max:999'], ['weight.min' => 'Cân nặng tối thiểu 0,1 kg.', 'weight.required' => 'Vui lòng nhập cân nặng.']);
        $pet->cannang = $d['weight'];
        $pet->save();
        return response()->json(['message' => 'Đã cập nhật cân nặng.', 'pet' => $pet]);
    }
}