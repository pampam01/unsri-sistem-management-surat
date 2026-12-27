<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perpindahan_surat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->restrictOnDelete();
            $table->foreignId('pengirim_jabatan_id')->nullable()->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('penerima_jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('aktor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('aktor_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('jenis_aksi', 32)->default('teruskan');
            $table->text('catatan')->nullable();
            $table->timestamp('diterima_pada');
            $table->timestamp('dibaca_pertama_pada')->nullable();
            $table->timestamp('keluar_pada')->nullable();
            $table->timestamps();

            $table->index(['penerima_jabatan_id', 'keluar_pada', 'diterima_pada', 'id'], 'idx_perpindahan_penerima_terbuka');
            $table->index(['surat_id', 'diterima_pada', 'id'], 'idx_perpindahan_surat_waktu');
        });

        // MySQL stored generated column enforces at most one open holder per letter.
        DB::statement('
            ALTER TABLE perpindahan_surat
            ADD COLUMN surat_terbuka_id BIGINT UNSIGNED
                GENERATED ALWAYS AS (CASE WHEN keluar_pada IS NULL THEN surat_id ELSE NULL END) STORED,
            ADD UNIQUE KEY uq_perpindahan_surat_terbuka (surat_terbuka_id)
        ');

        Schema::create('perpindahan_instruksi', function (Blueprint $table): void {
            $table->foreignId('perpindahan_id')->constrained('perpindahan_surat')->cascadeOnDelete();
            $table->foreignId('instruksi_id')->constrained('instruksi_disposisi')->restrictOnDelete();
            $table->primary(['perpindahan_id', 'instruksi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perpindahan_instruksi');
        Schema::dropIfExists('perpindahan_surat');
    }
};
