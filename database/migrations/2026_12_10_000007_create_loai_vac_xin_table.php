<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loai_vac_xin', function (Blueprint $t) {
            $t->id('vaccination_type_id');$t->string('name', 100)->unique();
            $t->boolean('is_active')->default(true);$t->foreignId('inventory_item_id')->nullable()->constrained('kho_hang', 'item_id');
        });
    }

    public function down(): void { Schema::dropIfExists('loai_vac_xin'); }
};
