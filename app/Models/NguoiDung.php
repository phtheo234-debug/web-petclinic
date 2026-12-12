<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class NguoiDung extends Authenticatable
{
    use HasApiTokens;

    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'nguoi_dung';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'username', 'mat_khau', 'ho_ten', 'email', 'phone',
        'vaitro', 'trangthai', 'phai_doimatkhau',
    ];

    protected $hidden = ['mat_khau'];

    protected function casts(): array
    {
        return [
            'mat_khau' => 'hashed',
            'phai_doimatkhau' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->mat_khau;
    }

    public function coVaiTro(string ...$vaiTro): bool
    {
        return in_array($this->vaitro, $vaiTro, true);
    }

    public function dangHoatDong(): bool
    {
        return $this->trangthai === 'HOAT_DONG';
    }

    public function phieuKham()
    {
        return $this->hasMany(PhieuKham::class, 'doctor_id', 'user_id');
    }
}
