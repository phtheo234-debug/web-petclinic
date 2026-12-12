<?php

namespace App\Services;

use App\Models\LongNuoi;
use App\Models\ThuCung;
use App\Models\YeuCauLuuTru;

class DichVuXepLong
{
    public static function nhomLoai(?string $loai): string
    {
        $l = mb_strtolower(trim((string) $loai));

        return match (true) {
            in_array($l, ['chó', 'cho'], true) => 'CHO',
            in_array($l, ['mèo', 'meo'], true) => 'MEO',
            default => 'KHAC',
        };
    }

    /** Trả về thông báo lỗi nếu lồng KHÔNG hợp lệ, null nếu hợp lệ. */
    public static function kiemTra(LongNuoi $cage, ThuCung $pet, YeuCauLuuTru $req, bool $choPhepLongHienTai = false): ?string
    {
        if (in_array($cage->trangthai, ['DANG_VE_SINH', 'BAO_TRI'], true)) {
            return 'Lồng đang vệ sinh hoặc bảo trì.';
        }

        if (!$choPhepLongHienTai && $pet->trangthai === 'NOI_TRU' && (int) $pet->cage_id === (int) $cage->cage_id) {
            return 'Thú cưng đang ở lồng này.';
        }

        if ($cage->loailong !== $req->loai_long_yeu_cau) {
            return 'Sai loại lồng so với chỉ định của bác sĩ.';
        }

        $ap = $cage->loai_ap_dung ?: 'TAT_CA';
        if ($ap !== 'TAT_CA' && $ap !== self::nhomLoai($pet->loai)) {
            return 'Lồng không áp dụng cho loài này.';
        }

        if ((float) $cage->tai_trong_toi_da < (float) $pet->cannang) {
            return 'Cân nặng thú cưng vượt tải trọng tối đa của lồng.';
        }

        $trong = ThuCung::where('cage_id', $cage->cage_id)
            ->where('trangthai', 'NOI_TRU')
            ->where('pet_id', '!=', $pet->pet_id)
            ->get();

        if ($trong->count() >= $cage->succhua) {
            return 'Lồng đã hết chỗ.';
        }

        if ($req->yeu_cau_cach_ly && $trong->isNotEmpty()) {
            return 'Thú cần cách ly phải ở lồng trống hoàn toàn.';
        }

        if ($trong->isNotEmpty()) {
            $coThuCachLy = YeuCauLuuTru::whereIn('pet_id', $trong->pluck('pet_id'))
                ->where('status', 'checked_in')
                ->where('yeu_cau_cach_ly', true)
                ->exists();

            if ($coThuCachLy) {
                return 'Lồng đang có thú cần cách ly, không ghép chung.';
            }

            $c = fn ($v) => mb_strtolower(trim((string) $v));
            foreach ($trong as $t) {
                if ($c($t->loai) !== $c($pet->loai) || $c($t->giong) !== $c($pet->giong) || $c($t->gioitinh) !== $c($pet->gioitinh)) {
                    return 'Chỉ ghép chung thú cùng loài, cùng giống và cùng giới tính.';
                }
            }
        }

        return null;
    }

    /** Ưu tiên lồng trống hoàn toàn trước. */
    public static function findSuitableCage(ThuCung $pet, YeuCauLuuTru $req): ?LongNuoi
    {
        foreach (LongNuoi::orderBy('soluonghientai')->orderBy('cage_id')->get() as $c) {
            if (self::kiemTra($c, $pet, $req) === null) {
                return $c;
            }
        }

        return null;
    }
}
