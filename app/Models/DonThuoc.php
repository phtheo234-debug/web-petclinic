<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonThuoc extends Model
{
    public $timestamps = false;

    protected $table = 'don_thuoc';
    protected $primaryKey = 'prescription_id';

    protected $fillable = ['record_id', 'item_id', 'invoice_id', 'soluong', 'huongdan'];

    public function phieuKham()
    {
        return $this->belongsTo(PhieuKham::class, 'record_id', 'record_id');
    }

    public function khoHang()
    {
        return $this->belongsTo(KhoHang::class, 'item_id', 'item_id');
    }
}
