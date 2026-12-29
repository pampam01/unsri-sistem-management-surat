<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_pelacakan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->restrictOnDelete();
            $table->char('hash_token', 64)->unique('uq_token_pelacakan_hash');
            $table->foreignId('diterbitkan_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dicabut_pada')->nullable();
            $table->string('alasan_cabut', 255)->nullable();
            $table->timestamp('terakhir_dipindai_pada')->nullable();
            $table->timestamps();

            $table->index(['surat_id', 'dicabut_pada'], 'idx_token_pelacakan_surat_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_pelacakan');
    }
};
