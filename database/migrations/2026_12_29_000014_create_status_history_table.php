<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->restrictOnDelete();
            $table->unsignedInteger('siklus')->default(1);
            $table->foreignId('status_dari_id')->nullable()->constrained('status_surat')->restrictOnDelete();
            $table->foreignId('status_ke_id')->constrained('status_surat')->restrictOnDelete();
            $table->text('alasan');
            $table->foreignId('aktor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('aktor_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->timestamp('dibuka_kembali_pada')->nullable();
            $table->unsignedBigInteger('jeda_ditambahkan_detik')->default(0);
            $table->timestamp('terjadi_pada');

            $table->index(['surat_id', 'siklus', 'id'], 'idx_riwayat_status_surat_siklus');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
    }
};
