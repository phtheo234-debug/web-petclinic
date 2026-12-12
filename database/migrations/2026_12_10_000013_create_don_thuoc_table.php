<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('don_thuoc', function (Blueprint $t) {
            $t->id('prescription_id');$t->foreignId('record_id')->constrained('phieu_kham', 'record_id');
            $t->foreignId('item_id')->constrained('kho_hang', 'item_id');$t->foreignId('invoice_id')->nullable()->constrained('hoa_don', 'invoice_id');
            $t->unsignedInteger('soluong');$t->text('huongdan')->nullable();
        });
    }

    public function down(): void { Schema::dropIfExists('don_thuoc'); }
};
