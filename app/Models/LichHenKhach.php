<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LichHenKhach extends Model
{
    protected $table = 'lich_hen_khach';

    protected $fillable = [
        'ma_lich_hen', 'owner_id', 'pet_id', 'queue_id', 'account_id',
        'loai_dich_vu', 'ngay_hen', 'ca_hen', 'gio_mong_muon', 'gio_bat_dau',
        'ghi_chu_kham', 'dich_vu_spa', 'trang_thai', 'huy_luc',
    ];

    protected function casts(): array
    {
        return [
            'ngay_hen' => 'date:Y-m-d',
            'dich_vu_spa' => 'array',
            'huy_luc' => 'datetime',
        ];
    }

    public function chuNuoi()
    {
        return $this->belongsTo(ChuNuoi::class, 'owner_id', 'owner_id');
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function hangDoi()
    {
        return $this->belongsTo(HangDoiKham::class, 'queue_id', 'queue_id');
    }

    public function taiKhoan()
    {
        return $this->belongsTo(TaiKhoanKhach::class, 'account_id', 'account_id');
    }
}

