<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chu_nuoi', function (Blueprint $t) {
            $t->id('owner_id');
            $t->string('ho_ten', 100);
            $t->string('phone', 15)->unique();
            $t->string('diachi')->nullable();
            $t->string('email', 120)->nullable();
            $t->timestamp('ngaytao')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chu_nuoi');
    }
};