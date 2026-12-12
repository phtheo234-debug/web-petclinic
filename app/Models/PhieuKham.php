<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhieuKham extends Model
{
    public $timestamps = false;

    protected $table = 'phieu_kham';
    protected $primaryKey = 'record_id';

    protected $fillable = [
        'pet_id', 'doctor_id', 'ngaykham', 'trieuchung', 'chandoan',
        'cannangkhi_kham', 'huong_xuly', 'yeu_cau_cach_ly',
        'invoice_id', 'surgery_id', 'surgery_price', 'da_thu_phi_kham',
    ];

    protected function casts(): array
    {
        return [
            'ngaykham' => 'datetime',
            'cannangkhi_kham' => 'decimal:2',
            'yeu_cau_cach_ly' => 'boolean',
            'da_thu_phi_kham' => 'boolean',
            'surgery_price' => 'integer',
        ];
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function bacSi()
    {
        return $this->belongsTo(NguoiDung::class, 'doctor_id', 'user_id');
    }

    public function donThuoc()
    {
        return $this->hasMany(DonThuoc::class, 'record_id', 'record_id');
    }

    public function phauThuat()
    {
        return $this->belongsTo(DanhMucPhauThuat::class, 'surgery_id', 'surgery_id');
    }

    public function hoaDon()
    {
        return $this->belongsTo(HoaDon::class, 'invoice_id', 'invoice_id');
    }

    public function yeuCauLuuTru()
    {
        return $this->hasOne(YeuCauLuuTru::class, 'medical_record_id', 'record_id');
    }
}
