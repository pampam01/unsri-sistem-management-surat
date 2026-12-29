<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karantina_impor_lama', function (Blueprint $table): void {
            $table->id();
            $table->string('tabel_asal', 80);
            $table->string('id_lama', 80);
            $table->string('nomor_asli', 120)->nullable();
            $table->char('checksum_berkas', 64)->nullable();
            $table->string('alasan_karantina', 255);
            $table->json('payload_json');
            $table->string('status', 24)->default('dikarantina');
            $table->timestamp('ditemukan_pada');
            $table->timestamps();

            $table->unique(['tabel_asal', 'id_lama'], 'uq_karantina_asal_id_lama');
            $table->index(['tabel_asal', 'status'], 'idx_karantina_asal_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karantina_impor_lama');
    }
};
