<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('luot_dich_vu_spa', function (Blueprint $t) {
            $t->id('spa_usage_id');
            $t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');$t->foreignId('item_id')->constrained('kho_hang', 'item_id');
            $t->foreignId('staff_id')->constrained('nguoi_dung', 'user_id');$t->unsignedInteger('soluong')->default(1);
            $t->string('ten_dichvu', 150);$t->string('donvitinh', 30)->nullable();
            $t->decimal('dongia', 12, 0)->default(0);$t->decimal('thanhtien', 12, 0)->default(0);
            $t->text('ghichu')->nullable();$t->foreignId('invoice_id')->nullable()->constrained('hoa_don', 'invoice_id');
        });
    }

    public function down(): void { Schema::dropIfExists('luot_dich_vu_spa'); }
};
