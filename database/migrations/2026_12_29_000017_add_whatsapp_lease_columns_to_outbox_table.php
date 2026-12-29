<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbox', function (Blueprint $table): void {
            $table->unsignedInteger('maks_percobaan')->default(3)->after('percobaan');
            $table->timestamp('diambil_pada')->nullable()->after('diproses_pada');
            $table->string('id_pesan_penyedia', 120)->nullable()->after('diambil_pada');
        });
    }

    public function down(): void
    {
        Schema::table('outbox', function (Blueprint $table): void {
            $table->dropColumn(['maks_percobaan', 'diambil_pada', 'id_pesan_penyedia']);
        });
    }
};
