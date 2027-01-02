<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table): void {
            $table->string('berkas_disk', 20)->nullable()->after('versi_final_id');
            $table->string('berkas_path', 255)->nullable()->after('berkas_disk');
            $table->string('berkas_nama_asli', 255)->nullable()->after('berkas_path');
            $table->string('berkas_mime', 120)->nullable()->after('berkas_nama_asli');
            $table->unsignedBigInteger('berkas_ukuran_byte')->nullable()->after('berkas_mime');
            $table->char('berkas_sha256', 64)->nullable()->after('berkas_ukuran_byte');
            $table->timestamp('berkas_diunggah_pada')->nullable()->after('berkas_sha256');
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table): void {
            $table->dropColumn([
                'berkas_disk',
                'berkas_path',
                'berkas_nama_asli',
                'berkas_mime',
                'berkas_ukuran_byte',
                'berkas_sha256',
                'berkas_diunggah_pada',
            ]);
        });
    }
};
