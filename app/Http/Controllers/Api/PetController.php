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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PetController extends Controller
{
    /** Trạng thái khám tính động từ hang_doi_kham (tách biệt trạng thái lưu trú). */
    private function trangThaiKham(?HangDoiKham $h): string
    {
        if (!$h) {
            return 'KHONG_KHAM';
        }
        if (in_array($h->trangthai, ['CHO_KHAM', 'DANG_KHAM'], true)) {
            return $h->trangthai;
        }

        return $h->updated_at && $h->updated_at->isToday() ? 'DA_KHAM' : 'KHONG_KHAM';
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $pets = ThuCung::with('chuNuoi')
            ->when($q !== '', fn ($x) => $x->where(
                fn ($y) => $y->where('mathucung', 'like', "%{$q}%")
                    ->orWhere('ten_thucung', 'like', "%{$q}%")
                    ->orWhereHas('chuNuoi', fn ($o) => $o->where('phone', 'like', "%{$q}%"))
            ))
            ->get();

        $ids = $pets->pluck('pet_id');

        $hang = HangDoiKham::whereIn('pet_id', $ids)->orderByDesc('queue_id')->get()
            ->groupBy('pet_id')->map->first();

        $hen = LichHenKhach::whereIn('pet_id', $ids)
            ->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '>=', today())
            ->orderBy('ngay_hen')->orderBy('gio_bat_dau')->get()
            ->groupBy('pet_id')->map->first();

        $kq = $pets->map(function ($p) use ($hang, $hen) {
            $h = $hang->get($p->pet_id);
            $lh = $hen->get($p->pet_id);
            $tt = $this->trangThaiKham($h);
            $coGhiChu = $h && ($h->ghi_chu || $h->ghi_chu_tiep_nhan);

            // Ưu tiên: lịch hẹn còn hiệu lực > đang khám > chờ khám có ghi chú > còn lại
            $diem = $lh ? 0 : ($tt === 'DANG_KHAM' ? 1 : ($tt === 'CHO_KHAM' && $coGhiChu ? 2 : 3));

            return [
                'diem' => $diem,
                'pet_id' => $p->pet_id,
                'mathucung' => $p->mathucung,
                'ten_thucung' => $p->ten_thucung,
                'loai' => $p->loai,
                'giong' => $p->giong,
                'cannang' => $p->cannang,
                'trangthai' => $p->trangthai,
                'trangthai_kham' => $tt,
                'chu_nuoi' => $p->chuNuoi?->only(['owner_id', 'ho_ten', 'phone']),
                'lich_hen' => $lh ? $lh->only(['ma_lich_hen', 'ngay_hen', 'gio_bat_dau', 'loai_dich_vu']) : null,
            ];
        })->sortBy([['diem', 'asc'], ['pet_id', 'desc']])->values()->take(100);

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
            'pet' => $pet,
            'trangthai_kham' => $this->trangThaiKham($h),
            'hang_doi' => $h,
            'lich_hen' => $hen,
            'phieu_kham' => $phieu,
            'tiem_chung' => LichSuTiemChung::with('loaiVacXin:vaccination_type_id,name')
                ->where('pet_id', $id)->orderByDesc('vaccinated_at')->get(),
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
            'ten_thucung' => 'required|string|max:100',
            'loai' => 'required|string|max:50',
            'giong' => 'nullable|string|max:100',
            'gioitinh' => 'nullable|in:Đực,Cái',
            'ngaysinh' => 'nullable|date|before_or_equal:today',
            'cannang' => 'required|numeric|min:0.1|max:999',
            'kham_benh' => 'nullable|boolean',
            'ghi_chu_tiep_nhan' => 'nullable|string|max:500',
        ], [
            'owner.ho_ten.required_without' => 'Vui lòng nhập họ tên chủ nuôi mới.',
            'owner.phone.required_without' => 'Vui lòng nhập số điện thoại chủ nuôi.',
            'ten_thucung.required' => 'Vui lòng nhập tên thú cưng.',
            'loai.required' => 'Vui lòng chọn loài.',
            'cannang.required' => 'Vui lòng nhập cân nặng.',
            'cannang.min' => 'Cân nặng tối thiểu 0,1 kg.',
        ]);

        $pet = DB::transaction(function () use ($d, $request) {
            $owner = !empty($d['owner_id'])
                ? ChuNuoi::findOrFail($d['owner_id'])
                : TiepNhan::chuNuoi($d['owner'])[0];

            $pet = ThuCung::create([
                'mathucung' => 'TMP' . Str::random(10),
                'owner_id' => $owner->owner_id,
                'ten_thucung' => $d['ten_thucung'],
                'loai' => $d['loai'],
                'giong' => $d['giong'] ?? null,
                'gioitinh' => $d['gioitinh'] ?? null,
                'ngaysinh' => $d['ngaysinh'] ?? null,
                'cannang' => $d['cannang'],
                'trangthai' => 'NGOAI_TRU',
            ]);

            // Mã định danh duy nhất TC0001, TC0002...
            $pet->mathucung = sprintf('TC%04d', $pet->pet_id);
            $pet->save();

            if (!empty($d['kham_benh'])) {
                HangDoiKham::create([
                    'pet_id' => $pet->pet_id,
                    'created_by' => $request->user()->user_id,
                    'ghi_chu_tiep_nhan' => $d['ghi_chu_tiep_nhan'] ?? null,
                    'trangthai' => 'CHO_KHAM',
                ]);
            }

            return $pet;
        });

        return response()->json([
            'message' => 'Đã tạo hồ sơ thú cưng ' . $pet->mathucung . (!empty($d['kham_benh']) ? ' và đưa vào hàng đợi khám.' : '.'),
            'pet' => $pet->load('chuNuoi'),
        ], 201);
    }

    /** FR-PET-04: chỉ cho phép cập nhật cân nặng (trường weight). */
    public function update(Request $request, int $id)
    {
        $pet = ThuCung::findOrFail($id);

        if (array_diff(array_keys($request->all()), ['weight'])) {
            return response()->json(['message' => 'Chỉ được phép cập nhật cân nặng (weight).'], 403);
        }

        $d = $request->validate(
            ['weight' => 'required|numeric|min:0.1|max:999'],
            ['weight.min' => 'Cân nặng tối thiểu 0,1 kg.', 'weight.required' => 'Vui lòng nhập cân nặng.']
        );

        $pet->cannang = $d['weight'];
        $pet->save();

        return response()->json(['message' => 'Đã cập nhật cân nặng.', 'pet' => $pet]);
    }
}