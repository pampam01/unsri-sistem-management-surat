<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_audit', function (Blueprint $table): void {
            $table->id();
            $table->string('tabel_sasaran', 64);
            $table->unsignedBigInteger('sasaran_id');
            $table->string('aksi', 64);
            $table->foreignId('aktor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('aktor_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('alasan', 255)->nullable();
            $table->json('data_sebelum_json')->nullable();
            $table->json('data_sesudah_json')->nullable();
            $table->timestamp('terjadi_pada');

            $table->index(['tabel_sasaran', 'sasaran_id', 'terjadi_pada'], 'idx_log_audit_sasaran_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
    }
};
