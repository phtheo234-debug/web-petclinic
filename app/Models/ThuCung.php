<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThuCung extends Model
{
    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'thu_cung';
    protected $primaryKey = 'pet_id';

    protected $fillable = [
        'mathucung', 'owner_id', 'cage_id', 'ten_thucung', 'loai', 'giong',
        'cannang', 'gioitinh', 'ngaysinh', 'trangthai',
    ];

    protected function casts(): array
    {
        return [
            'cannang' => 'decimal:2',
            'ngaysinh' => 'date:Y-m-d',
        ];
    }

    public function chuNuoi()
    {
        return $this->belongsTo(ChuNuoi::class, 'owner_id', 'owner_id');
    }

    public function longNuoi()
    {
        return $this->belongsTo(LongNuoi::class, 'cage_id', 'cage_id');
    }

    public function phieuKham()
    {
        return $this->hasMany(PhieuKham::class, 'pet_id', 'pet_id');
    }

    public function lichSuTiemChung()
    {
        return $this->hasMany(LichSuTiemChung::class, 'pet_id', 'pet_id');
    }

    public function hangDoiKham()
    {
        return $this->hasMany(HangDoiKham::class, 'pet_id', 'pet_id');
    }
}

