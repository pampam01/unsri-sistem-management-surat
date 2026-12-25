<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')
                ->constrained('unit')
                ->restrictOnDelete();
            $table->foreignId('atasan_jabatan_id')
                ->nullable()
                ->constrained('jabatan')
                ->restrictOnDelete();
            // Sengaja non-unik: data lama memakai ulang kode seperti P-10 untuk jabatan berbeda.
            $table->string('kode', 50)->nullable();
            $table->string('nama', 150);
            $table->string('jenis_jabatan', 40);
            $table->string('ruang_lingkup_bidang', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['unit_id', 'nama'], 'uq_jabatan_unit_nama');
            $table->index(['unit_id', 'aktif'], 'idx_jabatan_unit_aktif');
            $table->index('kode', 'idx_jabatan_kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan');
    }
};
