<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delegasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('pemberi_pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->foreignId('pengganti_pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->json('izin_terbatas');
            $table->timestamp('mulai_pada');
            $table->timestamp('berakhir_pada');
            $table->string('alasan', 255);
            $table->foreignId('dibuat_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dicabut_pada')->nullable();
            $table->timestamps();

            $table->index(['jabatan_id', 'dicabut_pada', 'mulai_pada', 'berakhir_pada'], 'idx_delegasi_jabatan_periode');
            $table->index(['pengganti_pegawai_id', 'dicabut_pada', 'mulai_pada', 'berakhir_pada'], 'idx_delegasi_pengganti_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delegasi');
    }
};
