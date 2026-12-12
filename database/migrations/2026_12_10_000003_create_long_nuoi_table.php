<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('long_nuoi', function (Blueprint $t) {
            $t->id('cage_id');
            $t->string('malong', 20)->unique();$t->string('ten_long', 100);
            $t->enum('loailong', ['THUONG', 'CAP_CUU_ICU', 'CACH_LY']);$t->unsignedInteger('succhua')->default(1);
            $t->unsignedInteger('soluonghientai')->default(0);$t->decimal('tai_trong_toi_da', 6, 2)->nullable();
            $t->string('loai_ap_dung', 50)->nullable();$t->string('trangthai', 20)->default('HOAT_DONG');
        });
    }

    public function down(): void { Schema::dropIfExists('long_nuoi'); }
};
