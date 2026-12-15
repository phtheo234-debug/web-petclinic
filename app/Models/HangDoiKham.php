<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HangDoiKham extends Model
{
    protected $table = 'hang_doi_kham';
    protected $primaryKey = 'queue_id';

    protected $fillable = [
        'pet_id', 'created_by', 'ghi_chu', 'ghi_chu_tiep_nhan', 'trangthai', 'invoice_id', 'day_cuoi_luc',
    ];

    protected $casts = [
        'day_cuoi_luc' => 'datetime',
    ];

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function nguoiTao()
    {
        return $this->belongsTo(NguoiDung::class, 'created_by', 'user_id');
    }
}
