<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('phieu_kham', function (Blueprint $t) {
            $t->id('record_id');$t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');
            $t->foreignId('doctor_id')->constrained('nguoi_dung', 'user_id');$t->dateTime('ngaykham');
            $t->text('trieuchung')->nullable();$t->text('chandoan')->nullable();
            $t->decimal('cannangkhi_kham', 6, 2)->nullable();$t->enum('huong_xuly', ['OUTPATIENT', 'INPATIENT', 'SURGERY', 'TRANSFER']);
            $t->boolean('yeu_cau_cach_ly')->default(false);$t->foreignId('invoice_id')->nullable()->constrained('hoa_don', 'invoice_id');
            $t->foreignId('surgery_id')->nullable()->constrained('danh_muc_phau_thuat', 'surgery_id');$t->decimal('surgery_price', 12, 0)->nullable();
        });
    }

    public function down(): void { Schema::dropIfExists('phieu_kham'); }
};
