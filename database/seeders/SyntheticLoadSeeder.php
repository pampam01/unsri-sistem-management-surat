<?php

namespace Database\Seeders;

use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\NumberSeries;
use App\Models\Position;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SyntheticLoadSeeder extends Seeder
{
    /**
     * Seed synthetic letters, archive registrations, open transfers, and outgoing entries
     * for performance and N+1 scaling checks. Never run in production.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $count = max(1, (int) env('ESURAT_LOAD_COUNT', 120));
        $this->call(MasterDataSeeder::class);

        $ft = Unit::query()->firstOrCreate(
            ['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT'],
            ['nama' => 'Fakultas Teknik', 'aktif' => true],
        );

        $ppid = Position::query()->firstOrCreate(
            ['unit_id' => $ft->id, 'nama' => 'PPID FT Load'],
            ['jenis_jabatan' => 'ppid', 'aktif' => true],
        );

        $dean = Position::query()->firstOrCreate(
            ['unit_id' => $ft->id, 'nama' => 'Dekan FT Load'],
            ['jenis_jabatan' => 'dean', 'aktif' => true],
        );

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $series = NumberSeries::query()->firstOrCreate(
            [
                'fakultas_id' => $ft->id,
                'jenis' => 'arsip_fakultas',
                'periode' => '2026',
                'ruang_lingkup_bidang' => 'ALL',
            ],
            ['nomor_terakhir' => 0, 'dibekukan' => false],
        );

        $baseTime = now('UTC')->subDays(5);

        DB::transaction(function () use ($count, $ft, $ppid, $dean, $biasa, $inProgress, $series, $baseTime): void {
            $startSeq = $series->nomor_terakhir;

            for ($i = 1; $i <= $count; $i++) {
                $seq = $startSeq + $i;
                $ts = $baseTime->copy()->addMinutes($i)->toDateTimeString();
                $nomorArsip = sprintf('%04d/ARS.FT/2026', $seq);

                $suratId = DB::table('surat')->insertGetId([
                    'fakultas_asal_id' => $ft->id,
                    'sifat_id' => $biasa->id,
                    'status_id' => $inProgress->id,
                    'kategori_pengirim' => 'eksternal',
                    'nama_pengirim' => "Pengirim Sintetis {$seq}",
                    'nomor_asal' => "SYN/{$seq}/2026",
                    'diajukan_pada' => $ts,
                    'perihal' => "Surat Beban Sintetis {$seq}",
                    'tahap_pra_registrasi' => Letter::TAHAP_TERDAFTAR,
                    'versi' => 1,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                $alokasiId = DB::table('alokasi_nomor')->insertGetId([
                    'seri_nomor_id' => $series->id,
                    'nomor_urut' => $seq,
                    'nomor_lengkap' => $nomorArsip,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                DB::table('registrasi_fakultas')->insert([
                    'surat_id' => $suratId,
                    'fakultas_id' => $ft->id,
                    'seri_nomor_id' => $series->id,
                    'alokasi_nomor_id' => $alokasiId,
                    'nomor_arsip' => $nomorArsip,
                    'terdaftar_pada' => $ts,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                DB::table('perpindahan_surat')->insert([
                    'surat_id' => $suratId,
                    'pengirim_jabatan_id' => $ppid->id,
                    'penerima_jabatan_id' => $dean->id,
                    'jenis_aksi' => 'teruskan',
                    'diterima_pada' => $ts,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                DB::table('surat_keluar')->insert([
                    'fakultas_id' => $ft->id,
                    'jenis_register' => 'sk_dekan',
                    'nomor_urut' => $seq,
                    'kode' => 'SK',
                    'nomor_surat' => sprintf('%04d/UN9.FT/SK/2026', $seq),
                    'tanggal_keluar' => '2026-12-20',
                    'tentang' => "SK Sintetis {$seq}",
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);
            }

            $series->update(['nomor_terakhir' => $startSeq + $count]);
        });
    }
}
