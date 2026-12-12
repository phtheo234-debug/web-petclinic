<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hoa_don', function (Blueprint $t) {
            $t->id('invoice_id');$t->string('mahoadon', 20)->unique();
            $t->foreignId('pet_id')->nullable()->constrained('thu_cung', 'pet_id');$t->foreignId('owner_id')->nullable()->constrained('chu_nuoi', 'owner_id');
            $t->decimal('tongtien', 12, 0)->default(0);$t->enum('phuongthucthanhtoan', ['TIEN_MAT', 'CHUYEN_KHOAN', 'THE'])->default('TIEN_MAT');
            $t->string('trangthai', 20)->default('DA_THANH_TOAN');$t->timestamp('ngaytao')->useCurrent();
        });
    }

    public function down(): void { Schema::dropIfExists('hoa_don'); }
};
