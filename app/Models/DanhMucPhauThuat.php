<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhMucPhauThuat extends Model
{
    public $timestamps = false;

    protected $table = 'danh_muc_phau_thuat';
    protected $primaryKey = 'surgery_id';

    protected $fillable = ['ma_phauthuat', 'ten_phauthuat', 'gia', 'trangthai'];

    protected function casts(): array
    {
        return ['gia' => 'integer'];
    }
}
