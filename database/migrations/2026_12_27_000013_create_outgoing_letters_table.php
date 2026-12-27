<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_keluar', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fakultas_id')->constrained('unit')->restrictOnDelete();
            $table->string('jenis_register', 40);
            $table->foreignId('surat_asal_id')->nullable()->constrained('surat')->nullOnDelete();
            $table->foreignId('alokasi_nomor_id')->nullable()->constrained('alokasi_nomor')->nullOnDelete();
            $table->foreignId('versi_final_id')->nullable()->constrained('versi_dokumen')->nullOnDelete();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->string('kode', 40)->nullable();
            $table->string('nomor_surat', 120)->nullable();
            $table->date('tanggal_keluar');
            $table->string('tentang', 255);
            $table->foreignId('pengambil_nomor_pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('pembuat_naskah_pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->string('atas_permintaan', 180)->nullable();
            $table->foreignId('penandatangan_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('tujuan_teks', 255)->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->index(['fakultas_id', 'jenis_register', 'tanggal_keluar', 'id'], 'idx_surat_keluar_fakultas_jenis');
            $table->unique('surat_asal_id', 'uq_surat_keluar_surat_asal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_keluar');
    }
};
