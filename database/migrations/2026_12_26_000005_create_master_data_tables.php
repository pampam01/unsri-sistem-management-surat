<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruksi_disposisi', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->nullable();
            $table->string('nama', 120)->unique('uq_instruksi_disposisi_nama');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('id_lama', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sifat_surat', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique('uq_sifat_surat_kode');
            $table->string('nama', 60);
            $table->boolean('rahasia')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('id_lama', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('status_surat', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique('uq_status_surat_kode');
            $table->string('nama', 60);
            // Spec §3: legacy transfer dialog exposes only the last four statuses.
            $table->boolean('bisa_dipilih_kirim')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('id_lama', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('klasifikasi_surat', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->unique('uq_klasifikasi_surat_kode');
            $table->string('nama', 150);
            $table->string('id_lama', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('asal_surat', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->nullable();
            $table->string('nama', 150)->unique('uq_asal_surat_nama');
            $table->string('kategori', 40)->default('eksternal');
            $table->string('id_lama', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asal_surat');
        Schema::dropIfExists('klasifikasi_surat');
        Schema::dropIfExists('status_surat');
        Schema::dropIfExists('sifat_surat');
        Schema::dropIfExists('instruksi_disposisi');
    }
};
