<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asal_unit_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->foreignId('fakultas_asal_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->foreignId('prodi_asal_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->foreignId('pengirim_pegawai_id')->nullable()->constrained('pegawai')->restrictOnDelete();
            $table->foreignId('operator_pegawai_id')->nullable()->constrained('pegawai')->restrictOnDelete();
            $table->foreignId('tujuan_awal_jabatan_id')->nullable()->constrained('jabatan')->restrictOnDelete();
            // Holds pre-registration custody only; post-registration single holder uses perpindahan_surat (T12).
            $table->foreignId('pemegang_pra_registrasi_jabatan_id')->nullable()->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('sifat_id')->constrained('sifat_surat')->restrictOnDelete();
            $table->foreignId('klasifikasi_id')->nullable()->constrained('klasifikasi_surat')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('status_surat')->restrictOnDelete();

            $table->string('kategori_pengirim', 40)->default('internal_prodi');
            $table->string('nama_pengirim', 150);
            $table->string('instansi_pengirim', 150)->nullable();
            $table->string('nomor_asal', 100)->nullable();
            $table->string('nomor_whatsapp', 30)->nullable();
            $table->boolean('setuju_whatsapp')->default(false);

            // Real letter date from source document; NEVER used for global age calculation.
            $table->date('tanggal_surat')->nullable();
            // UTC timestamps used as start anchor for global letter age (Spec §3).
            $table->timestamp('diajukan_pada')->nullable();
            $table->timestamp('diterima_awal_pada')->nullable();

            $table->string('perihal', 255);
            $table->text('catatan_awal')->nullable();
            $table->boolean('butuh_balasan')->default(false);
            $table->string('tahap_pra_registrasi', 32)->default('draft');
            $table->boolean('perlu_penugasan_operator')->default(false);
            $table->unsignedInteger('versi')->default(1);
            $table->timestamp('selesai_pada')->nullable();
            $table->unsignedBigInteger('total_jeda_detik')->default(0);
            $table->timestamps();

            $table->index(['fakultas_asal_id', 'tahap_pra_registrasi', 'id'], 'idx_surat_pra_registrasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};
