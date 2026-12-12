<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lich_hen_khach', function (Blueprint $t) {
            $t->id();
            $t->string('ma_lich_hen', 20)->unique();$t->foreignId('owner_id')->constrained('chu_nuoi', 'owner_id');
            $t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');$t->foreignId('queue_id')->nullable()->constrained('hang_doi_kham', 'queue_id');
            $t->foreignId('account_id')->nullable()->constrained('tai_khoan_khach', 'account_id');$t->enum('loai_dich_vu', ['MEDICAL', 'SPA', 'BOTH']);
            $t->date('ngay_hen');$t->enum('ca_hen', ['SANG', 'CHIEU']);
            $t->string('gio_mong_muon', 10)->nullable();$t->string('gio_bat_dau', 5)->nullable();
            $t->text('ghi_chu_kham')->nullable();$t->json('dich_vu_spa')->nullable();
            $t->enum('trang_thai', ['DA_XAC_NHAN', 'DA_HOAN_THANH', 'DA_HUY'])->default('DA_XAC_NHAN');$t->timestamp('huy_luc')->nullable();
            $t->timestamps();$t->index(['ngay_hen', 'gio_bat_dau']);
        });
    }

    public function down(): void { Schema::dropIfExists('lich_hen_khach'); }
};
