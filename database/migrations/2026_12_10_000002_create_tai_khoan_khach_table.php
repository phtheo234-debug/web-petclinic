<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tai_khoan_khach', function (Blueprint $t) {
            $t->id('account_id');
            $t->foreignId('owner_id')->unique()->constrained('chu_nuoi', 'owner_id');$t->string('mat_khau');
            $t->string('email', 120)->unique();$t->string('phone', 15)->unique();
            $t->enum('trangthai', ['HOAT_DONG', 'KHOA'])->default('HOAT_DONG');$t->timestamp('email_xac_thuc_luc')->nullable();
            $t->unsignedInteger('diem_tich_luy')->default(0);$t->timestamp('ngaytao')->useCurrent();
        });
    }

    public function down(): void { Schema::dropIfExists('tai_khoan_khach'); }
};
