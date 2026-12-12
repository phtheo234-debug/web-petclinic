<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hang_doi_kham', function (Blueprint $t) {
            $t->id('queue_id');
            $t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');$t->foreignId('created_by')->nullable()->constrained('nguoi_dung', 'user_id');
            $t->text('ghi_chu')->nullable();$t->text('ghi_chu_tiep_nhan')->nullable();
            $t->enum('trangthai', ['CHO_KHAM', 'DANG_KHAM', 'DA_KHAM'])->default('CHO_KHAM');$t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('hang_doi_kham'); }
};
