<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChuNuoi extends Model
{
    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'chu_nuoi';
    protected $primaryKey = 'owner_id';

    protected $fillable = ['ho_ten', 'phone', 'diachi', 'email'];

    public function thuCung()
    {
        return $this->hasMany(ThuCung::class, 'owner_id', 'owner_id');
    }

    public function taiKhoan()
    {
        return $this->hasOne(TaiKhoanKhach::class, 'owner_id', 'owner_id');
    }

    public function lichHen()
    {
        return $this->hasMany(LichHenKhach::class, 'owner_id', 'owner_id');
    }

    public function hoaDon()
    {
        return $this->hasMany(HoaDon::class, 'owner_id', 'owner_id');
    }
}
