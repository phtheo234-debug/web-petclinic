<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietHoaDon extends Model
{
    public $timestamps = false;

    protected $table = 'chi_tiet_hoa_don';
    protected $primaryKey = 'detail_id';

    protected $fillable = [
        'invoice_id', 'prescription_id', 'loai_chiphi', 'ten_sanpham',
        'donvitinh', 'soluong', 'dongia', 'thanhtien', 'ghichu',
    ];

    public function hoaDon()
    {
        return $this->belongsTo(HoaDon::class, 'invoice_id', 'invoice_id');
    }
}
