<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LongNuoi extends Model
{
    public $timestamps = false;

    protected $table = 'long_nuoi';
    protected $primaryKey = 'cage_id';

    protected $fillable = [
        'malong', 'ten_long', 'loailong', 'succhua', 'soluonghientai',
        'tai_trong_toi_da', 'loai_ap_dung', 'trangthai',
    ];

    protected function casts(): array
    {
        return ['tai_trong_toi_da' => 'decimal:2'];
    }

    public function thuCung()
    {
        return $this->hasMany(ThuCung::class, 'cage_id', 'cage_id');
    }
}
