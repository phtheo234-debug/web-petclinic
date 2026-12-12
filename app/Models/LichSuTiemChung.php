<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LichSuTiemChung extends Model
{
    public $timestamps = false;

    protected $table = 'lich_su_tiem_chung';
    protected $primaryKey = 'vaccination_id';

    protected $fillable = [
        'pet_id', 'vaccination_type_id', 'vaccinated_at',
        'next_due_date', 'notes', 'administered_by',
    ];

    protected function casts(): array
    {
        return [
            'vaccinated_at' => 'datetime',
            'next_due_date' => 'date',
        ];
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function loaiVacXin()
    {
        return $this->belongsTo(LoaiVacXin::class, 'vaccination_type_id', 'vaccination_type_id');
    }

    public function nguoiTiem()
    {
        return $this->belongsTo(NguoiDung::class, 'administered_by', 'user_id');
    }
}
