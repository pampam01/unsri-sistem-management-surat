<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox', function (Blueprint $table): void {
            $table->id();
            $table->string('kunci_kejadian', 120);
            $table->char('kunci_dedup', 64)->unique('uq_outbox_kunci_dedup');
            $table->string('kanal', 24)->default('web');
            $table->foreignId('penerima_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('penerima_jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('jenis_event', 80);
            $table->json('payload_minimal_json')->nullable();
            $table->string('status', 24)->default('menunggu');
            $table->unsignedInteger('percobaan')->default(0);
            $table->text('terakhir_error')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['penerima_jabatan_id', 'kanal', 'dibaca_pada'], 'idx_outbox_jabatan_belum_dibaca');
            $table->index(['status', 'kanal', 'id'], 'idx_outbox_status_kanal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox');
    }
};
