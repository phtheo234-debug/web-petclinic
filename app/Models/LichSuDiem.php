<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LichSuDiem extends Model
{
    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'lich_su_diem';

    protected $fillable = ['account_id', 'invoice_id', 'diem', 'ghi_chu'];

    public function taiKhoan()
    {
        return $this->belongsTo(TaiKhoanKhach::class, 'account_id', 'account_id');
    }

    public function hoaDon()
    {
        return $this->belongsTo(HoaDon::class, 'invoice_id', 'invoice_id');
    }
}
