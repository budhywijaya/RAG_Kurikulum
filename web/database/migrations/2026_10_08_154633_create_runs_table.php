<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('runs', function (Blueprint $table) {
            $table->id();
            $table->string('tahap');                       // index | cpl | pemetaan | cpmk | subcpmk | rps
            $table->string('mk')->nullable();              // nama mata kuliah (tahap 3-5)
            $table->boolean('dry_run')->default(false);
            $table->string('status')->default('antri');    // antri | berjalan | selesai | gagal
            $table->longText('log')->nullable();
            $table->integer('exit_code')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('runs');
    }
};
