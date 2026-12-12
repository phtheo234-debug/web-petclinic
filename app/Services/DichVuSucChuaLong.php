<?php

namespace App\Services;

use App\Models\LongNuoi;
use App\Models\ThuCung;

class DichVuSucChuaLong
{
    /** Đếm thú thực tế trong thu_cung, cập nhật soluonghientai và trạng thái lồng. */
    public static function sync(?int $cageId = null): void
    {
        $ds = LongNuoi::query()
            ->when($cageId, fn ($q) => $q->where('cage_id', $cageId))
            ->lockForUpdate()
            ->get();

        foreach ($ds as $c) {
            $n = ThuCung::where('cage_id', $c->cage_id)
                ->where('trangthai', 'NOI_TRU')
                ->count();

            $c->soluonghientai = $n;

            if (!in_array($c->trangthai, ['DANG_VE_SINH', 'BAO_TRI'], true)) {
                $c->trangthai = $n > 0 ? 'DA_CO_THU' : 'CON_TRONG';
            }

            $c->save();
        }
    }
}
