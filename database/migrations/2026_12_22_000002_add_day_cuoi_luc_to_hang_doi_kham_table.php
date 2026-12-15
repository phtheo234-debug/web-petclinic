<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('hang_doi_kham', function (Blueprint $table) {
            $table->dateTime('day_cuoi_luc', 6)->nullable()->after('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::table('hang_doi_kham', function (Blueprint $table) {
            $table->dropColumn('day_cuoi_luc');
        });
    }
};
