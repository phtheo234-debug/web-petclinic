<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KhoHang extends Model
{
    public $timestamps = false;

    protected $table = 'kho_hang';
    protected $primaryKey = 'item_id';

    protected $fillable = [
        'masanpham', 'ten_sanpham', 'danhmuc', 'donvitinh', 'dongia', 'soluongton',
        'dang_thuoc', 'ngay_san_xuat', 'han_su_dung', 'cong_dung', 'cach_dung',
    ];

    protected function casts(): array
    {
        return [
            'dongia' => 'integer', 'soluongton' => 'integer',
            'ngay_san_xuat' => 'date:Y-m-d', 'han_su_dung' => 'date:Y-m-d',
        ];
    }
}
