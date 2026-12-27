<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->restrictOnDelete();
            $table->string('jenis', 32); // lampiran_awal, konsep, paraf, final
            $table->string('judul', 180);
            $table->timestamps();

            $table->index(['surat_id', 'jenis', 'id'], 'idx_dokumen_surat_jenis');
        });

        Schema::create('versi_dokumen', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dokumen_id')->constrained('dokumen')->restrictOnDelete();
            $table->unsignedInteger('nomor_versi');
            $table->string('disk', 32)->default('local');
            $table->string('path_privat', 255);
            $table->string('nama_asli', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('ukuran_byte');
            $table->string('sha256', 64);
            $table->foreignId('diunggah_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diunggah_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('status_pindai', 32)->default('bersih');
            $table->timestamp('dipindai_pada')->nullable();
            $table->timestamp('diunggah_pada');
            $table->boolean('aktif_publik')->default(false);
            $table->timestamps();

            $table->unique(['dokumen_id', 'nomor_versi'], 'uq_versi_dokumen_nomor');
        });

        Schema::table('tembusan_surat', function (Blueprint $table): void {
            $table->foreign('versi_dokumen_id', 'fk_tembusan_versi_dokumen')
                ->references('id')
                ->on('versi_dokumen')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tembusan_surat', function (Blueprint $table): void {
            $table->dropForeign('fk_tembusan_versi_dokumen');
        });

        Schema::dropIfExists('versi_dokumen');
        Schema::dropIfExists('dokumen');
    }
};
