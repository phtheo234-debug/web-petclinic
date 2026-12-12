<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kho_hang', function (Blueprint $t) {
            $t->string('dang_thuoc', 50)->nullable();
            $t->date('ngay_san_xuat')->nullable();
            $t->date('han_su_dung')->nullable();
            $t->text('cong_dung')->nullable();
            $t->text('cach_dung')->nullable();
        });

        Schema::table('hang_doi_kham', function (Blueprint $t) {
            $t->foreignId('invoice_id')->nullable()->constrained('hoa_don', 'invoice_id');
        });

        Schema::table('phieu_kham', function (Blueprint $t) {
            $t->boolean('da_thu_phi_kham')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('phieu_kham', fn (Blueprint $t) => $t->dropColumn('da_thu_phi_kham'));
        Schema::table('hang_doi_kham', fn (Blueprint $t) => $t->dropConstrainedForeignId('invoice_id'));
        Schema::table('kho_hang', fn (Blueprint $t) => $t->dropColumn(['dang_thuoc', 'ngay_san_xuat', 'han_su_dung', 'cong_dung', 'cach_dung']));
    }
};