<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoaDon extends Model
{
    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = null;

    protected $table = 'hoa_don';
    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'mahoadon', 'pet_id', 'owner_id', 'tongtien',
        'phuongthucthanhtoan', 'trangthai',
    ];

    protected function casts(): array
    {
        return ['tongtien' => 'integer'];
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function chuNuoi()
    {
        return $this->belongsTo(ChuNuoi::class, 'owner_id', 'owner_id');
    }

    public function chiTiet()
    {
        return $this->hasMany(ChiTietHoaDon::class, 'invoice_id', 'invoice_id');
    }

    public function lichSuDiem()
    {
        return $this->hasOne(LichSuDiem::class, 'invoice_id', 'invoice_id');
    }
}
