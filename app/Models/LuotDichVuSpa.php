<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuotDichVuSpa extends Model
{
    public $timestamps = false;

    protected $table = 'luot_dich_vu_spa';
    protected $primaryKey = 'spa_usage_id';

    protected $fillable = [
        'pet_id', 'item_id', 'staff_id', 'soluong', 'ten_dichvu',
        'donvitinh', 'dongia', 'thanhtien', 'ghichu', 'invoice_id',
    ];

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function khoHang()
    {
        return $this->belongsTo(KhoHang::class, 'item_id', 'item_id');
    }
}
