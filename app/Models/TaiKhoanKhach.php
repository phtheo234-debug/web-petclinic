<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class TaiKhoanKhach extends Authenticatable
{
    use HasApiTokens;

    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'tai_khoan_khach';
    protected $primaryKey = 'account_id';

    protected $fillable = [
        'owner_id', 'mat_khau', 'email', 'phone',
        'trangthai', 'email_xac_thuc_luc', 'diem_tich_luy',
    ];

    protected $hidden = ['mat_khau'];

    protected function casts(): array
    {
        return [
            'mat_khau' => 'hashed',
            'email_xac_thuc_luc' => 'datetime',
            'diem_tich_luy' => 'integer',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->mat_khau;
    }

    public function chuNuoi()
    {
        return $this->belongsTo(ChuNuoi::class, 'owner_id', 'owner_id');
    }

    public function lichSuDiem()
    {
        return $this->hasMany(LichSuDiem::class, 'account_id', 'account_id');
    }
}
