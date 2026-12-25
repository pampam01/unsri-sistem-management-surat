<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table): void {
            $table->id();
            $table->string('nip', 40)->nullable()->unique('uq_pegawai_nip');
            $table->string('nama_lengkap', 150);
            $table->string('nomor_telepon', 30)->nullable();
            $table->boolean('setuju_whatsapp')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('pegawai_id')
                ->nullable()
                ->after('id')
                ->constrained('pegawai')
                ->restrictOnDelete();
            $table->string('username', 80)->nullable()->unique('uq_users_username')->after('name');
            $table->boolean('aktif')->default(true)->after('password');
            $table->foreignId('jabatan_aktif_id')
                ->nullable()
                ->after('aktif')
                ->constrained('jabatan')
                ->nullOnDelete();
        });

        Schema::create('peran', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->unique('uq_peran_kode');
            $table->string('nama', 100);
            $table->boolean('admin_sistem')->default(false);
            $table->timestamps();
        });

        Schema::create('izin', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 80)->unique('uq_izin_kode');
            $table->string('nama', 120);
            $table->timestamps();
        });

        Schema::create('peran_izin', function (Blueprint $table): void {
            $table->foreignId('peran_id')->constrained('peran')->cascadeOnDelete();
            $table->foreignId('izin_id')->constrained('izin')->cascadeOnDelete();
            $table->primary(['peran_id', 'izin_id']);
        });

        Schema::create('penugasan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('peran_id')->constrained('peran')->restrictOnDelete();
            $table->boolean('utama')->default(false);
            $table->timestamp('mulai_pada');
            $table->timestamp('berakhir_pada')->nullable();
            $table->timestamp('dicabut_pada')->nullable();
            $table->timestamps();

            $table->index(['pegawai_id', 'jabatan_id', 'dicabut_pada', 'berakhir_pada'], 'idx_penugasan_peg_jab_aktif');
            $table->index(['jabatan_id', 'dicabut_pada', 'berakhir_pada'], 'idx_penugasan_jab_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan');
        Schema::dropIfExists('peran_izin');
        Schema::dropIfExists('izin');
        Schema::dropIfExists('peran');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('jabatan_aktif_id');
            $table->dropConstrainedForeignId('pegawai_id');
            $table->dropUnique('uq_users_username');
            $table->dropColumn(['username', 'aktif']);
        });

        Schema::dropIfExists('pegawai');
    }
};
