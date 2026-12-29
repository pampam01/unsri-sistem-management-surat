<?php

namespace App\Console\Commands;

use App\Models\LegacyImportQuarantine;
use App\Models\NumberSeries;
use App\Models\OutgoingLetter;
use App\Models\Unit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLegacyCommand extends Command
{
    protected $signature = 'esurat:import-legacy
        {file : Path berkas JSON snapshot data lama}
        {--dry-run : Simulasi rekonsiliasi tanpa menulis ke database}';

    protected $description = 'Impor idempoten snapshot data lama ke staging/karantina tanpa mengirim notifikasi.';

    public function handle(): int
    {
        $filePath = (string) $this->argument('file');
        $dryRun = (bool) $this->option('dry-run');

        if (! is_file($filePath) || ! is_readable($filePath)) {
            $this->error("Berkas snapshot tidak ditemukan atau tidak dapat dibaca: {$filePath}");

            return self::FAILURE;
        }

        $raw = file_get_contents($filePath);
        if ($raw === false) {
            $this->error('Gagal membaca berkas snapshot.');

            return self::FAILURE;
        }

        $snapshot = json_decode($raw, true);
        if (! is_array($snapshot)) {
            $this->error('Format JSON snapshot tidak valid.');

            return self::FAILURE;
        }

        $stats = [
            'diterima' => 0,
            'diimpor' => 0,
            'dilewati_duplikat' => 0,
            'dikarantina' => 0,
            'seri_dibekukan' => 0,
            'notifikasi_dikirim' => 0,
        ];

        $process = function () use ($snapshot, $dryRun, &$stats): void {
            $this->importPositions($snapshot['jabatan'] ?? [], $dryRun, $stats);
            $this->importNumberSeries($snapshot['seri_nomor'] ?? [], $dryRun, $stats);
            $this->importOutgoingLetters($snapshot['surat_keluar'] ?? [], $dryRun, $stats);
        };

        if ($dryRun) {
            $process();
        } else {
            DB::transaction($process, 3);
        }

        $modeLabel = $dryRun ? 'DRY-RUN' : 'EXEC';
        $this->line("[$modeLabel] Rekonsiliasi impor data lama:");
        $this->line("  Diterima          : {$stats['diterima']}");
        $this->line("  Diimpor           : {$stats['diimpor']}");
        $this->line("  Dilewati duplikat : {$stats['dilewati_duplikat']}");
        $this->line("  Dikarantina       : {$stats['dikarantina']}");
        $this->line("  Seri dibekukan    : {$stats['seri_dibekukan']}");
        $this->line("  Notifikasi dikirim: {$stats['notifikasi_dikirim']}");

        return self::SUCCESS;
    }

    /**
     * Never merge legacy positions sharing a code (e.g. P-10 for PPID FT 2 and Kehumasan).
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, int>  $stats
     */
    private function importPositions(array $rows, bool $dryRun, array &$stats): void
    {
        $codeCounts = [];
        foreach ($rows as $row) {
            $kode = trim((string) ($row['kode'] ?? ''));
            if ($kode !== '') {
                $codeCounts[$kode] = ($codeCounts[$kode] ?? 0) + 1;
            }
        }

        foreach ($rows as $row) {
            $stats['diterima']++;
            $idLama = trim((string) ($row['id_lama'] ?? ''));
            $kode = trim((string) ($row['kode'] ?? ''));

            if ($kode !== '' && ($codeCounts[$kode] ?? 0) > 1) {
                $stats['dikarantina']++;
                if (! $dryRun) {
                    $this->quarantine(
                        tabelAsal: 'jabatan',
                        idLama: $idLama !== '' ? $idLama : $kode.'-'.md5((string) json_encode($row)),
                        nomorAsli: $kode,
                        checksum: null,
                        alasan: "Kode jabatan ganda '{$kode}' (jangan digabung otomatis).",
                        payload: $row,
                    );
                }

                continue;
            }

            $stats['dilewati_duplikat']++;
        }
    }

    /**
     * Preserve highest known allocation (including cancelled numbers) and freeze ambiguous series.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, int>  $stats
     */
    private function importNumberSeries(array $rows, bool $dryRun, array &$stats): void
    {
        foreach ($rows as $row) {
            $stats['diterima']++;
            $idLama = trim((string) ($row['id_lama'] ?? ''));
            $fakultasKode = strtoupper(trim((string) ($row['fakultas_kode'] ?? '')));
            $jenis = trim((string) ($row['jenis'] ?? ''));
            $periode = trim((string) ($row['periode'] ?? ''));
            $ruang = strtoupper(trim((string) ($row['ruang_lingkup_bidang'] ?? 'ALL')));
            $nomorTertinggi = max(0, (int) ($row['nomor_tertinggi'] ?? 0));
            $ambigu = (bool) ($row['ambigu'] ?? false);

            $fakultas = Unit::query()
                ->where('jenis', Unit::JENIS_FAKULTAS)
                ->where('kode', $fakultasKode)
                ->first();

            if ($fakultas === null || $jenis === '' || $periode === '') {
                $stats['dikarantina']++;
                if (! $dryRun) {
                    $this->quarantine(
                        tabelAsal: 'seri_nomor',
                        idLama: $idLama !== '' ? $idLama : md5((string) json_encode($row)),
                        nomorAsli: $jenis !== '' ? "{$jenis}/{$periode}" : null,
                        checksum: null,
                        alasan: 'Data seri nomor tidak lengkap atau fakultas tidak ditemukan.',
                        payload: $row,
                    );
                }

                continue;
            }

            if ($ambigu) {
                $stats['dikarantina']++;
                $stats['seri_dibekukan']++;
                if (! $dryRun) {
                    $this->quarantine(
                        tabelAsal: 'seri_nomor',
                        idLama: $idLama !== '' ? $idLama : "{$fakultasKode}:{$jenis}:{$periode}:{$ruang}",
                        nomorAsli: "{$jenis}/{$ruang}/{$periode}",
                        checksum: null,
                        alasan: 'Seri nomor ambigu; dibekukan hingga direkonsiliasi.',
                        payload: $row,
                    );
                }
            }

            if ($dryRun) {
                $stats['diimpor']++;

                continue;
            }

            $existing = NumberSeries::query()
                ->where('fakultas_id', $fakultas->id)
                ->where('jenis', $jenis)
                ->where('periode', $periode)
                ->where('ruang_lingkup_bidang', $ruang !== '' ? $ruang : 'ALL')
                ->first();

            if ($existing === null) {
                NumberSeries::create([
                    'fakultas_id' => $fakultas->id,
                    'jenis' => $jenis,
                    'periode' => $periode,
                    'ruang_lingkup_bidang' => $ruang !== '' ? $ruang : 'ALL',
                    'nomor_terakhir' => $nomorTertinggi,
                    'dibekukan' => $ambigu,
                ]);
                $stats['diimpor']++;

                continue;
            }

            $changed = false;
            if ($nomorTertinggi > $existing->nomor_terakhir) {
                $existing->nomor_terakhir = $nomorTertinggi;
                $changed = true;
            }
            if ($ambigu && ! $existing->dibekukan) {
                $existing->dibekukan = true;
                $changed = true;
            }

            if ($changed) {
                $existing->save();
                $stats['diimpor']++;
            } else {
                $stats['dilewati_duplikat']++;
            }
        }
    }

    /**
     * Preserve leading zeros verbatim and quarantine missing files or invalid faculties.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, int>  $stats
     */
    private function importOutgoingLetters(array $rows, bool $dryRun, array &$stats): void
    {
        foreach ($rows as $row) {
            $stats['diterima']++;
            $idLama = trim((string) ($row['id_lama'] ?? ''));
            $fakultasKode = strtoupper(trim((string) ($row['fakultas_kode'] ?? '')));
            $nomorSurat = isset($row['nomor_surat']) ? (string) $row['nomor_surat'] : null;
            $checksum = isset($row['checksum_berkas']) && $row['checksum_berkas'] !== ''
                ? (string) $row['checksum_berkas']
                : null;
            $fileExists = (bool) ($row['file_exists'] ?? true);

            $fakultas = Unit::query()
                ->where('jenis', Unit::JENIS_FAKULTAS)
                ->where('kode', $fakultasKode)
                ->first();

            if ($fakultas === null || ! $fileExists || $idLama === '') {
                $stats['dikarantina']++;
                if (! $dryRun) {
                    $alasan = ! $fileExists
                        ? 'Berkas lampiran lama tidak ditemukan saat impor.'
                        : 'Data surat keluar tidak lengkap atau fakultas tidak ditemukan.';

                    $this->quarantine(
                        tabelAsal: 'surat_keluar',
                        idLama: $idLama !== '' ? $idLama : md5((string) json_encode($row)),
                        nomorAsli: $nomorSurat,
                        checksum: $checksum,
                        alasan: $alasan,
                        payload: $row,
                    );
                }

                continue;
            }

            if ($dryRun) {
                $stats['diimpor']++;

                continue;
            }

            $existing = OutgoingLetter::query()
                ->where('fakultas_id', $fakultas->id)
                ->where('jenis_register', (string) ($row['jenis_register'] ?? 'surat_biasa_eksternal'))
                ->where('nomor_surat', $nomorSurat)
                ->first();

            if ($existing !== null) {
                $stats['dilewati_duplikat']++;

                continue;
            }

            OutgoingLetter::create([
                'fakultas_id' => $fakultas->id,
                'jenis_register' => (string) ($row['jenis_register'] ?? 'surat_biasa_eksternal'),
                'nomor_urut' => isset($row['nomor_urut']) ? (int) $row['nomor_urut'] : null,
                'kode' => isset($row['kode']) ? (string) $row['kode'] : null,
                'nomor_surat' => $nomorSurat,
                'tanggal_keluar' => (string) ($row['tanggal_keluar'] ?? '2026-01-01'),
                'tentang' => (string) ($row['tentang'] ?? '-'),
            ]);
            $stats['diimpor']++;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function quarantine(
        string $tabelAsal,
        string $idLama,
        ?string $nomorAsli,
        ?string $checksum,
        string $alasan,
        array $payload,
    ): void {
        LegacyImportQuarantine::query()->updateOrCreate(
            ['tabel_asal' => $tabelAsal, 'id_lama' => $idLama],
            [
                'nomor_asli' => $nomorAsli,
                'checksum_berkas' => $checksum,
                'alasan_karantina' => $alasan,
                'payload_json' => $payload,
                'status' => LegacyImportQuarantine::STATUS_DIKARANTINA,
                'ditemukan_pada' => now('UTC'),
            ],
        );
    }
}
