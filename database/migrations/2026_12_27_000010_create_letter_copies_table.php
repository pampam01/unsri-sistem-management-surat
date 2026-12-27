<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tembusan_surat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perpindahan_id')->constrained('perpindahan_surat')->cascadeOnDelete();
            $table->foreignId('jabatan_penerima_id')->constrained('jabatan')->restrictOnDelete();
            // Nullable until T18 adds versi_dokumen; FK will be attached once dokumen tables exist.
            $table->unsignedBigInteger('versi_dokumen_id')->nullable();
            $table->timestamp('dibaca_pertama_pada')->nullable();
            $table->timestamp('dibagikan_pada');
            $table->timestamps();

            $table->unique(['perpindahan_id', 'jabatan_penerima_id'], 'uq_tembusan_perpindahan_jabatan');
            $table->index(['jabatan_penerima_id', 'dibagikan_pada', 'id'], 'idx_tembusan_penerima_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tembusan_surat');
    }
};
