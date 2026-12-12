<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lich_su_tiem_chung', function (Blueprint $t) {
            $t->id('vaccination_id');
            $t->foreignId('pet_id')->constrained('thu_cung', 'pet_id');$t->foreignId('vaccination_type_id')->constrained('loai_vac_xin', 'vaccination_type_id');
            $t->dateTime('vaccinated_at');$t->date('next_due_date')->nullable();
            $t->text('notes')->nullable();$t->foreignId('administered_by')->constrained('nguoi_dung', 'user_id');
        });
    }

    public function down(): void { Schema::dropIfExists('lich_su_tiem_chung'); }
};
