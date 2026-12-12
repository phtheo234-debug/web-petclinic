<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kho_hang', function (Blueprint $t) {
            $t->id('item_id');
            $t->string('masanpham', 30)->unique();$t->string('ten_sanpham', 150);
            $t->enum('danhmuc', ['THUOC', 'VAC_XIN', 'THUC_AN', 'DO_DUNG', 'DICH_VU_SPA']);$t->string('donvitinh', 30);
            $t->decimal('dongia', 12, 0)->default(0);$t->unsignedInteger('soluongton')->default(0);
        });
    }

    public function down(): void { Schema::dropIfExists('kho_hang'); }
};
