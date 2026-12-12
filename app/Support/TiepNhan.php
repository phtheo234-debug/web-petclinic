<?php

namespace App\Support;

use App\Models\ChuNuoi;

class TiepNhan
{
    /** @return array{0: ChuNuoi, 1: bool} [chủ nuôi, có phải vừa tạo mới] */
    public static function chuNuoi(array $d): array
    {
        $owner = ChuNuoi::where('phone', $d['phone'])->first();
        if ($owner) {
            return [$owner, false];
        }

        return [ChuNuoi::create([
            'ho_ten' => $d['ho_ten'],
            'phone' => $d['phone'],
            'diachi' => $d['diachi'] ?? null,
            'email' => $d['email'] ?? null,
        ]), true];
    }
}