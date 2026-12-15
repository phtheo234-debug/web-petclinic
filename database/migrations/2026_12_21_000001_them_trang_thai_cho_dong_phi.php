<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE hang_doi_kham MODIFY trangthai ENUM('CHO_DONG_PHI','CHO_KHAM','DANG_KHAM','DA_KHAM') NOT NULL DEFAULT 'CHO_KHAM'");
    }

    public function down(): void
    {
        DB::statement("UPDATE hang_doi_kham SET trangthai = 'CHO_KHAM' WHERE trangthai = 'CHO_DONG_PHI'");
        DB::statement("ALTER TABLE hang_doi_kham MODIFY trangthai ENUM('CHO_KHAM','DANG_KHAM','DA_KHAM') NOT NULL DEFAULT 'CHO_KHAM'");
    }
};