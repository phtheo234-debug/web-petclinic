<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoaiVacXin extends Model
{
    public $timestamps = false;

    protected $table = 'loai_vac_xin';
    protected $primaryKey = 'vaccination_type_id';

    protected $fillable = ['name', 'is_active', 'inventory_item_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function khoHang()
    {
        return $this->belongsTo(KhoHang::class, 'inventory_item_id', 'item_id');
    }
}
