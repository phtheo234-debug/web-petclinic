<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $t) {
            $t->id('user_id');
            $t->string('username', 50)->unique();
            $t->string('mat_khau');
            $t->string('ho_ten', 100);
            $t->string('email', 120)->unique();
            $t->string('phone', 15)->unique();
            $t->enum('vaitro', ['QUAN_TRI', 'BAC_SI', 'NHAN_VIEN']);
            $t->enum('trangthai', ['HOAT_DONG', 'TAM_NGUNG', 'KHOA'])->default('HOAT_DONG');
            $t->boolean('phai_doimatkhau')->default(true);
            $t->timestamp('ngaytao')->useCurrent();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('nguoi_dung');
    }
};