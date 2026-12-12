<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YeuCauLuuTru extends Model
{
    public $timestamps = false;

    protected $table = 'yeu_cau_luu_tru';
    protected $primaryKey = 'request_id';

    protected $fillable = [
        'pet_id', 'medical_record_id', 'loai_long_yeu_cau', 'yeu_cau_cach_ly',
        'ghi_chu', 'status', 'suggested_cage_id', 'confirmed_by', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'yeu_cau_cach_ly' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function phieuKham()
    {
        return $this->belongsTo(PhieuKham::class, 'medical_record_id', 'record_id');
    }

    public function longGoiY()
    {
        return $this->belongsTo(LongNuoi::class, 'suggested_cage_id', 'cage_id');
    }
}
