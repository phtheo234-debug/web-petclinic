<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('yeu_cau_luu_tru', function (Blueprint $t) {
            $t->id('request_id');$t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');
            $t->foreignId('medical_record_id')->unique()->constrained('phieu_kham', 'record_id');$t->string('loai_long_yeu_cau', 30);
            $t->boolean('yeu_cau_cach_ly')->default(false);$t->text('ghi_chu')->nullable();
            $t->enum('status', ['pending', 'checked_in', 'completed', 'cancelled'])->default('pending');$t->foreignId('suggested_cage_id')->nullable()->constrained('long_nuoi', 'cage_id');
            $t->foreignId('confirmed_by')->nullable()->constrained('nguoi_dung', 'user_id');$t->timestamp('confirmed_at')->nullable();
        });
    }

    public function down(): void { Schema::dropIfExists('yeu_cau_luu_tru'); }
};
