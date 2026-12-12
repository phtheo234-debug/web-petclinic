<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('thu_cung', function (Blueprint $t) {
            $t->id('pet_id');$t->string('mathucung', 20)->unique();
            $t->foreignId('owner_id')->constrained('chu_nuoi', 'owner_id');$t->foreignId('cage_id')->nullable()->constrained('long_nuoi', 'cage_id');
            $t->string('ten_thucung', 100);$t->string('loai', 50);
            $t->string('giong', 100)->nullable();$t->decimal('cannang', 6, 2)->nullable();
            $t->string('gioitinh', 10)->nullable();$t->date('ngaysinh')->nullable();
            $t->enum('trangthai', ['NGOAI_TRU', 'NOI_TRU', 'DA_XUAT_VIEN', 'CHUYEN_VIEN'])->default('NGOAI_TRU');$t->timestamp('ngaytao')->useCurrent();
        });
    }

    public function down(): void { Schema::dropIfExists('thu_cung'); }
};
