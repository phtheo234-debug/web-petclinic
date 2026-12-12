<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('danh_muc_phau_thuat', function (Blueprint $t) {
            $t->id('surgery_id');
            $t->string('ma_phauthuat', 30)->unique();$t->string('ten_phauthuat', 150);
            $t->decimal('gia', 12, 0)->default(0);$t->string('trangthai', 20)->default('HOAT_DONG');
        });
    }

    public function down(): void { Schema::dropIfExists('danh_muc_phau_thuat'); }
};
