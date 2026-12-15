<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KhoHang extends Model
{
    public $timestamps = false;

    protected $table = 'kho_hang';
    protected $primaryKey = 'item_id';

    public const NGAY_CAM_DUNG = 15; // còn dưới 15 ngày hạn sử dụng thì không được sử dụng

    public function khongDuocSuDung(): bool
    {
        return $this->han_su_dung !== null
            && \Carbon\Carbon::parse($this->han_su_dung)->startOfDay()->lt(today()->addDays(self::NGAY_CAM_DUNG));
    }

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
