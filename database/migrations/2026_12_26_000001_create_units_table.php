<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('induk_id')
                ->nullable()
                ->constrained('unit')
                ->restrictOnDelete();
            $table->string('jenis', 32);
            $table->string('kode', 32);
            $table->string('nama', 150);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['jenis', 'kode'], 'uq_unit_jenis_kode');
            $table->index(['induk_id', 'jenis', 'aktif'], 'idx_unit_induk_jenis_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit');
    }
};
