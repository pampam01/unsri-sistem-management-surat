<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seri_nomor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fakultas_id')->constrained('unit')->restrictOnDelete();
            $table->string('jenis', 50);
            $table->string('periode', 20);
            // Non-null field scope (e.g. 'ALL', 'AF1') prevents MySQL NULL unique-key loopholes.
            $table->string('ruang_lingkup_bidang', 30)->default('ALL');
            $table->unsignedBigInteger('nomor_terakhir')->default(0);
            $table->boolean('dibekukan')->default(false);
            $table->timestamps();

            $table->unique(
                ['fakultas_id', 'jenis', 'periode', 'ruang_lingkup_bidang'],
                'uq_seri_nomor_kunci'
            );
        });

        Schema::create('alokasi_nomor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seri_nomor_id')->constrained('seri_nomor')->restrictOnDelete();
            $table->unsignedBigInteger('nomor_urut');
            $table->string('nomor_lengkap', 120);
            $table->foreignId('dialokasikan_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->unique(['seri_nomor_id', 'nomor_urut'], 'uq_alokasi_seri_urut');
        });

        Schema::create('registrasi_fakultas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->restrictOnDelete();
            $table->foreignId('fakultas_id')->constrained('unit')->restrictOnDelete();
            $table->foreignId('seri_nomor_id')->constrained('seri_nomor')->restrictOnDelete();
            $table->foreignId('alokasi_nomor_id')->constrained('alokasi_nomor')->restrictOnDelete();
            $table->string('nomor_arsip', 120);
            $table->timestamp('terdaftar_pada');
            $table->foreignId('didaftarkan_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('didaftarkan_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->timestamps();

            $table->unique(['surat_id', 'fakultas_id'], 'uq_registrasi_surat_fakultas');
            $table->unique(['seri_nomor_id', 'nomor_arsip'], 'uq_registrasi_seri_nomor');
            $table->index(['fakultas_id', 'terdaftar_pada', 'id'], 'idx_registrasi_fak_waktu');
        });

        Schema::create('kunci_idempotensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->cascadeOnDelete();
            $table->string('operasi', 64);
            $table->string('kunci', 120);
            $table->string('hash_payload', 64);
            $table->json('hasil_json')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'jabatan_id', 'operasi', 'kunci'], 'uq_idempotensi_aktor_kunci');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_idempotensi');
        Schema::dropIfExists('registrasi_fakultas');
        Schema::dropIfExists('alokasi_nomor');
        Schema::dropIfExists('seri_nomor');
    }
};
