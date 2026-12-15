<?php

namespace App\Services;

use App\Models\ChuNuoi;
use App\Models\HangDoiKham;
use App\Models\KhoHang;
use App\Models\LichHenKhach;
use App\Models\LuotDichVuSpa;
use App\Models\ThuCung;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DichVuDatLich
{
    public const CA = [
        'SANG' => ['07:00', '07:30', '08:00', '08:30', '09:00', '09:30', '10:00', '10:30'],
        'CHIEU' => ['14:00', '14:30', '15:00', '15:30', '16:00', '16:30'],
    ];

    public const SUC_CHUA = 3; // số lịch tối đa mỗi khung giờ (BR-12)

    private static function loi(string $truong, string $msg): never
    {
        throw ValidationException::withMessages([$truong => $msg]);
    }

    /** Số chỗ còn trống của từng khung giờ trong một ngày. */
    public static function slots(string $ngay): array
    {
        $da = LichHenKhach::where('ngay_hen', $ngay)
            ->where('trang_thai', 'DA_XAC_NHAN')
            ->selectRaw('gio_bat_dau, COUNT(*) AS so')
            ->groupBy('gio_bat_dau')
            ->pluck('so', 'gio_bat_dau');

        $kq = [];
        foreach (self::CA as $ca => $gios) {
            $kq[$ca] = array_map(fn ($g) => [
                'gio' => $g,
                'con_lai' => max(0, self::SUC_CHUA - (int) ($da[$g] ?? 0)),
            ], $gios);
        }

        return $kq;
    }

    /** Hạn hủy cố định: 17:00 ngày liền trước ngày hẹn (BR-13). */
    public static function hanHuy(LichHenKhach $b): Carbon
    {
        return Carbon::parse($b->ngay_hen->toDateString() . ' 17:00:00')->subDay();
    }

    public static function choPhepHuy(LichHenKhach $b): bool
    {
        return $b->trang_thai === 'DA_XAC_NHAN' && now()->lt(self::hanHuy($b));
    }

    /** FR-LOG-01 và FR-CUS-03: tạo lịch hẹn, kiểm tra sức chứa và trùng lịch trong Transaction. */
    public static function tao(array $d, ?int $accountId = null): LichHenKhach
    {
        $ca = $d['ca_hen'];
        $gio = $d['gio_bat_dau'];

        if (!in_array($gio, self::CA[$ca], true)) {
            self::loi('gio_bat_dau', 'Giờ hẹn nằm ngoài ca đã chọn.');
        }

        $dv = $d['loai_dich_vu'];
        $coKham = $dv !== 'SPA';
        $coSpa = $dv !== 'MEDICAL';
        $spa = [];

        if ($coSpa) {
            $ids = array_values(array_unique(array_map('intval', $d['spa_ids'] ?? [])));
            if (!$ids) {
                self::loi('spa_ids', 'Vui lòng chọn ít nhất một dịch vụ Spa.');
            }
            $ds = KhoHang::where('danhmuc', 'DICH_VU_SPA')->whereIn('item_id', $ids)->get();
            if ($ds->count() !== count($ids)) {
                self::loi('spa_ids', 'Có dịch vụ Spa không hợp lệ.');
            }
            $spa = $ds->map(fn ($s) => [
                'item_id' => $s->item_id,
                'ten' => $s->ten_sanpham,
                'dongia' => (int) $s->dongia,
            ])->values()->all();
        }

        return DB::transaction(function () use ($d, $ca, $gio, $dv, $coKham, $spa, $accountId) {
            // Chủ nuôi: nhận diện theo SĐT, không ghi đè hồ sơ cũ
            $owner = ChuNuoi::where('phone', $d['phone'])->first();
            if (!$owner) {
                if (trim((string) ($d['ho_ten'] ?? '')) === '') {
                    self::loi('ho_ten', 'Vui lòng nhập họ tên chủ nuôi.');
                }
                $owner = ChuNuoi::create([
                    'ho_ten' => trim($d['ho_ten']),
                    'phone' => $d['phone'],
                    'email' => $d['email'] ?? null,
                    'diachi' => $d['diachi'] ?? null,
                ]);
            }

            // Thú cưng: có sẵn của chủ này hoặc tạo mới
            if (!empty($d['pet_id'])) {
                $pet = ThuCung::where('pet_id', $d['pet_id'])->where('owner_id', $owner->owner_id)->first();
                if (!$pet) {
                    self::loi('pet_id', 'Thú cưng không thuộc chủ nuôi này.');
                }
            } else {
                $p = $d['pet'] ?? null;
                if (!$p || empty($p['ten_thucung']) || empty($p['loai'])) {
                    self::loi('pet', 'Vui lòng nhập tên và loài thú cưng.');
                }
                $pet = ThuCung::create([
                    'mathucung' => 'TMP' . Str::random(10),
                    'owner_id' => $owner->owner_id,
                    'ten_thucung' => $p['ten_thucung'],
                    'loai' => $p['loai'],
                    'giong' => $p['giong'] ?? null,
                    'cannang' => $p['cannang'] ?? null,
                    'trangthai' => 'NGOAI_TRU',
                ]);
                $pet->mathucung = sprintf('TC%04d', $pet->pet_id);
                $pet->save();
            }

            // Khóa các lịch cùng ngày để chống đặt vượt sức chứa khi nhiều người đặt cùng lúc
            $cungNgay = LichHenKhach::where('ngay_hen', $d['ngay_hen'])
                ->where('trang_thai', 'DA_XAC_NHAN')
                ->lockForUpdate()
                ->get();

            $cungKhung = $cungNgay->where('gio_bat_dau', $gio);

            if ($cungKhung->count() >= self::SUC_CHUA) {
                self::loi('gio_bat_dau', 'Khung giờ này vừa đầy, vui lòng chọn khung giờ khác.');
            }
            if ($cungKhung->where('pet_id', $pet->pet_id)->isNotEmpty()) {
                self::loi('gio_bat_dau', 'Thú cưng này đã có lịch ở đúng khung giờ đó.');
            }
            if ($cungKhung->where('owner_id', $owner->owner_id)->isNotEmpty()) {
                self::loi('gio_bat_dau', 'Bạn đã có một lịch khác ở khung giờ này, vui lòng chọn khung giờ khác.');
            }
            if ($coKham && $cungNgay->where('pet_id', $pet->pet_id)->where('loai_dich_vu', '!=', 'SPA')->isNotEmpty()) {
                self::loi('ngay_hen', 'Thú cưng này đã có lịch khám trong ngày. Hãy chọn ngày khác hoặc đặt Spa.');
            }

            do {
                $ma = 'PC' . now()->format('ymd') . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            } while (LichHenKhach::where('ma_lich_hen', $ma)->exists());

            // Có khám bệnh thì đẩy thú vào hàng đợi (CHO_KHAM), hàng đợi chỉ hiện vào đúng ngày hẹn
            $queueId = null;
            if ($coKham) {
                $queueId = HangDoiKham::create([
                    'pet_id' => $pet->pet_id,
                    'created_by' => null,
                    'ghi_chu_tiep_nhan' => 'Lịch hẹn ' . $ma . ' lúc ' . $gio . ' ngày ' . Carbon::parse($d['ngay_hen'])->format('d/m/Y')
                        . (!empty($d['ghi_chu_kham']) ? ': ' . $d['ghi_chu_kham'] : ''),
                    'trangthai' => 'CHO_DONG_PHI',
                ])->queue_id;
            }

            return LichHenKhach::create([
                'ma_lich_hen' => $ma,
                'owner_id' => $owner->owner_id,
                'pet_id' => $pet->pet_id,
                'queue_id' => $queueId,
                'account_id' => $accountId,
                'loai_dich_vu' => $dv,
                'ngay_hen' => $d['ngay_hen'],
                'ca_hen' => $ca,
                'gio_mong_muon' => $gio,
                'gio_bat_dau' => $gio,
                'ghi_chu_kham' => $d['ghi_chu_kham'] ?? null,
                'dich_vu_spa' => $spa ?: null,
                'trang_thai' => 'DA_XAC_NHAN',
            ])->load('thuCung:pet_id,mathucung,ten_thucung');
        });
    }

    /** Hủy lịch: chỉ khi còn DA_XAC_NHAN, chưa khám và chưa quá hạn hủy. */
    public static function huy(LichHenKhach $b): void
    {
        DB::transaction(function () use ($b) {
            $b = LichHenKhach::lockForUpdate()->findOrFail($b->id);
            if ($b->trang_thai !== 'DA_XAC_NHAN') {
                self::loi('ma_lich_hen', 'Chỉ hủy được lịch ở trạng thái đã xác nhận.');
            }
            $hang = $b->queue_id ? HangDoiKham::lockForUpdate()->find($b->queue_id) : null;
            if ($hang && $hang->invoice_id) {
                self::loi('ma_lich_hen', 'Lịch này đã thu phí khám trước nên không thể hủy qua hệ thống. Vui lòng liên hệ phòng khám.');
            }
            if ($hang && !in_array($hang->trangthai, ['CHO_DONG_PHI', 'CHO_KHAM'], true)) {
                self::loi('ma_lich_hen', 'Bác sĩ đã bắt đầu khám, không thể hủy lịch.');
            }
            if (!self::choPhepHuy($b)) {
                self::loi('ma_lich_hen', 'Đã quá hạn hủy lịch (' . self::hanHuy($b)->format('H:i d/m/Y') . '). Vui lòng liên hệ phòng khám.');
            }
            $b->update(['trang_thai' => 'DA_HUY', 'huy_luc' => now(), 'queue_id' => null]);
            $hang?->delete(); // tự xóa hàng đợi chờ tương ứng
        });
    }

    /** Chuyển lịch sang DA_HOAN_THANH khi mọi dịch vụ (khám, Spa) đã thực hiện xong. */
    public static function capNhatHoanThanh(int $petId): void
    {
        $ds = LichHenKhach::where('pet_id', $petId)
            ->where('trang_thai', 'DA_XAC_NHAN')
            ->whereDate('ngay_hen', '<=', today())
            ->get();

        foreach ($ds as $b) {
            $khamXong = $b->loai_dich_vu === 'SPA'
                || ($b->queue_id && HangDoiKham::where('queue_id', $b->queue_id)->where('trangthai', 'DA_KHAM')->exists());
            $spaXong = $b->loai_dich_vu === 'MEDICAL'
                || LuotDichVuSpa::where('pet_id', $petId)->whereDate('thuchien_luc', '>=', $b->ngay_hen)->exists();

            if ($khamXong && $spaXong) {
                $b->update(['trang_thai' => 'DA_HOAN_THANH']);
            }
        }
    }
}