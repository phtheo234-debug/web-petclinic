<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chi_tiet_hoa_don', function (Blueprint $t) {
            $t->id('detail_id');$t->foreignId('invoice_id')->constrained('hoa_don', 'invoice_id')->cascadeOnDelete();
            $t->foreignId('prescription_id')->nullable()->unique()->constrained('don_thuoc', 'prescription_id');$t->enum('loai_chiphi', ['PHI_KHAM', 'PHAU_THUAT', 'THUOC', 'VAC_XIN', 'LUU_TRU', 'DICH_VU_SPA', 'THUC_AN', 'DO_DUNG']);
            $t->string('ten_sanpham', 150);$t->string('donvitinh', 30)->nullable();
            $t->unsignedInteger('soluong')->default(1);$t->decimal('dongia', 12, 0)->default(0);
            $t->decimal('thanhtien', 12, 0)->default(0);$t->text('ghichu')->nullable();
        });
    }

    public function down(): void { Schema::dropIfExists('chi_tiet_hoa_don'); }
};
