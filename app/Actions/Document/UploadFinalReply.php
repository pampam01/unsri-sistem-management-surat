<?php

namespace App\Actions\Document;

use App\Actions\Numbering\AllocateOfficialNumber;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Letter;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use App\Queries\DashboardSummaryQuery;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadFinalReply
{
    public function __construct(
        private readonly UploadReplyStage $uploadReplyStage = new UploadReplyStage,
        private readonly AllocateOfficialNumber $allocateNumber = new AllocateOfficialNumber,
    ) {}

    /**
     * Upload a final signed PDF reply and link it to a single outgoing register row.
     * Repeated uploads/revisions reuse the existing surat_keluar and alokasi_nomor
     * without allocating duplicate numbers or copying files.
     *
     * @return array{versi: DocumentVersion, surat_keluar: OutgoingLetter, alokasi_baru: bool}
     */
    public function handle(
        int $suratId,
        UploadedFile $file,
        User $aktor,
        Position $jabatanAktor,
        string $jenisRegister = 'surat_biasa_eksternal',
        string $ruangLingkupBidang = 'ALL',
        ?string $tanggalKeluar = null,
        ?string $tujuanTeks = null,
    ): array {
        // UploadReplyStage enforces letter.sign, PDF ext, valid paraf (rejects perlu_paraf_ulang),
        // immutable private versioning, and audit logging.
        $versi = $this->uploadReplyStage->handle(
            suratId: $suratId,
            tahap: Document::JENIS_FINAL,
            file: $file,
            aktor: $aktor,
            jabatanAktor: $jabatanAktor,
        );

        return DB::transaction(function () use (
            $suratId,
            $versi,
            $aktor,
            $jabatanAktor,
            $jenisRegister,
            $ruangLingkupBidang,
            $tanggalKeluar,
            $tujuanTeks,
        ): array {
            $lockedLetter = Letter::query()->whereKey($suratId)->lockForUpdate()->firstOrFail();

            $existing = OutgoingLetter::query()
                ->where('surat_asal_id', $lockedLetter->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $sebelum = ['versi_final_id' => $existing->versi_final_id];
                $existing->versi_final_id = $versi->id;
                $existing->save();

                AuditEvent::create([
                    'tabel_sasaran' => 'surat_keluar',
                    'sasaran_id' => $existing->id,
                    'aksi' => 'final_reply.version_updated',
                    'aktor_user_id' => $aktor->id,
                    'aktor_jabatan_id' => $jabatanAktor->id,
                    'alasan' => "Memperbarui versi balasan final ke v{$versi->nomor_versi}",
                    'data_sebelum_json' => $sebelum,
                    'data_sesudah_json' => ['versi_final_id' => $versi->id],
                    'terjadi_pada' => now('UTC'),
                ]);

                return [
                    'versi' => $versi,
                    'surat_keluar' => $existing,
                    'alokasi_baru' => false,
                ];
            }

            $fakultasId = $lockedLetter->fakultas_asal_id;
            if ($fakultasId === null) {
                throw new DomainException('Surat asal belum memiliki fakultas untuk penerbitan nomor surat keluar.');
            }

            $fakultas = Unit::query()->findOrFail($fakultasId);
            $types = config('outgoing_registers.types', []);
            $meta = $types[$jenisRegister] ?? null;
            if ($meta === null) {
                throw new DomainException("Jenis register '{$jenisRegister}' tidak valid.");
            }

            $tglKeluar = $tanggalKeluar ?? now((string) config('esurat.display_timezone', 'Asia/Jakarta'))->toDateString();
            $periode = substr($tglKeluar, 0, 4);
            $kodeDefault = (string) ($meta['kode_default'] ?? 'SK');

            $alokasi = $this->allocateNumber->handle(
                fakultas: $fakultas,
                jenis: $jenisRegister,
                periode: $periode,
                aktor: $aktor,
                ruangLingkupBidang: $ruangLingkupBidang,
                kodeKlasifikasi: $kodeDefault,
            );

            $outgoing = OutgoingLetter::create([
                'fakultas_id' => $fakultas->id,
                'jenis_register' => $jenisRegister,
                'surat_asal_id' => $lockedLetter->id,
                'alokasi_nomor_id' => $alokasi->id,
                'versi_final_id' => $versi->id,
                'nomor_urut' => $alokasi->nomor_urut,
                'kode' => $kodeDefault,
                'nomor_surat' => $alokasi->nomor_lengkap,
                'tanggal_keluar' => $tglKeluar,
                'tentang' => $lockedLetter->perihal,
                'pengambil_nomor_pegawai_id' => $aktor->pegawai_id,
                'penandatangan_jabatan_id' => $jabatanAktor->id,
                'tujuan_teks' => $tujuanTeks ?? $lockedLetter->nama_pengirim,
            ]);

            AuditEvent::create([
                'tabel_sasaran' => 'surat_keluar',
                'sasaran_id' => $outgoing->id,
                'aksi' => 'final_reply.linked',
                'aktor_user_id' => $aktor->id,
                'aktor_jabatan_id' => $jabatanAktor->id,
                'alasan' => "Menautkan balasan final {$outgoing->nomor_surat}",
                'data_sebelum_json' => null,
                'data_sesudah_json' => [
                    'surat_asal_id' => $lockedLetter->id,
                    'alokasi_nomor_id' => $alokasi->id,
                    'versi_final_id' => $versi->id,
                ],
                'terjadi_pada' => now('UTC'),
            ]);

            $fakultasIdOut = $fakultas->id;
            DB::afterCommit(static function () use ($fakultasIdOut): void {
                DashboardSummaryQuery::invalidateUnit($fakultasIdOut);
            });

            return [
                'versi' => $versi,
                'surat_keluar' => $outgoing,
                'alokasi_baru' => true,
            ];
        }, 3);
    }
}
