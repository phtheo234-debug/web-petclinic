<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('luot_luu_tru', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');$t->foreignId('cage_id')->constrained('long_nuoi', 'cage_id');
            $t->dateTime('check_in');$t->dateTime('check_out')->nullable();
            $t->enum('status', ['checked_in', 'checked_out'])->default('checked_in');$t->foreignId('invoice_id')->nullable()->constrained('hoa_don', 'invoice_id');
        });
    }

    public function down(): void { Schema::dropIfExists('luot_luu_tru'); }
};
