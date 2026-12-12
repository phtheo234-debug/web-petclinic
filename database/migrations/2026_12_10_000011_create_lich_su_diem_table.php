<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lich_su_diem', function (Blueprint $t) {
            $t->id();$t->foreignId('account_id')->constrained('tai_khoan_khach', 'account_id');
            $t->foreignId('invoice_id')->unique()->constrained('hoa_don', 'invoice_id');$t->unsignedInteger('diem');
            $t->string('ghi_chu')->nullable();$t->timestamp('ngaytao')->useCurrent();
        });
    }

    public function down(): void { Schema::dropIfExists('lich_su_diem'); }
};
