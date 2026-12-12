<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('luot_dich_vu_spa', function (Blueprint $t) {
            $t->timestamp('thuchien_luc')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::table('luot_dich_vu_spa', function (Blueprint $t) {
            $t->dropColumn('thuchien_luc');
        });
    }
};