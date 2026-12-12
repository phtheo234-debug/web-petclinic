<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuotLuuTru extends Model
{
    public $timestamps = false;

    protected $table = 'luot_luu_tru';

    protected $fillable = ['pet_id', 'cage_id', 'check_in', 'check_out', 'status', 'invoice_id'];

    protected function casts(): array
    {
        return [
            'check_in' => 'datetime',
            'check_out' => 'datetime',
        ];
    }

    public function thuCung()
    {
        return $this->belongsTo(ThuCung::class, 'pet_id', 'pet_id');
    }

    public function longNuoi()
    {
        return $this->belongsTo(LongNuoi::class, 'cage_id', 'cage_id');
    }
}
