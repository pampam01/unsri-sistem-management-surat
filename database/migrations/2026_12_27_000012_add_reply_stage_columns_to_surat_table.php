<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table): void {
            $table->string('tahap_balasan', 32)->nullable()->after('tahap_pra_registrasi');
            $table->foreignId('versi_paraf_mengacu_id')
                ->nullable()
                ->after('tahap_balasan')
                ->constrained('versi_dokumen')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('versi_paraf_mengacu_id');
            $table->dropColumn('tahap_balasan');
        });
    }
};
