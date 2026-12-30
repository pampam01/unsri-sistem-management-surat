<?php

namespace App\Actions\Document;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Letter;
use App\Models\Position;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class UploadReplyStage
{
    /**
     * @var array<string, array{izin: string, ekstensi: list<string>, judul: string}>
     */
    private const STAGE_RULES = [
        Document::JENIS_KONSEP => [
            'izin' => 'reply.draft',
            'ekstensi' => ['docx'],
            'judul' => 'Konsep Balasan',
        ],
        Document::JENIS_PARAF => [
            'izin' => 'reply.initial',
            'ekstensi' => ['pdf'],
            'judul' => 'Paraf Balasan',
        ],
        Document::JENIS_FINAL => [
            'izin' => 'letter.sign',
            'ekstensi' => ['pdf'],
            'judul' => 'Balasan Final',
        ],
    ];

    public function __construct(
        private readonly StorePrivateDocumentVersion $storeVersion = new StorePrivateDocumentVersion,
    ) {}

    public function handle(
        int $suratId,
        string $tahap,
        UploadedFile $file,
        User $aktor,
        Position $jabatanAktor,
        ?string $judul = null,
    ): DocumentVersion {
        if (! isset(self::STAGE_RULES[$tahap])) {
            throw new InvalidArgumentException("Tahap balasan '{$tahap}' tidak valid.");
        }

        $rule = self::STAGE_RULES[$tahap];

        if (! $aktor->punyaIzinAktif($rule['izin'], $jabatanAktor)) {
            throw new DomainException("Jabatan aktif Anda belum memiliki kewenangan untuk mengunggah {$rule['judul']}.");
        }

        $snapshot = Letter::query()->findOrFail($suratId);
        $latestDraftId = $this->latestDraftVersionId($snapshot->id);

        if ($tahap === Document::JENIS_PARAF && $latestDraftId === null) {
            throw new DomainException('Konsep balasan (DOCX) wajib diunggah sebelum paraf.');
        }

        if ($tahap === Document::JENIS_FINAL) {
            $bolehFinal = in_array($snapshot->tahap_balasan, [Letter::BALASAN_PARAF, Letter::BALASAN_FINAL], true);
            if (! $bolehFinal || $latestDraftId === null || $snapshot->versi_paraf_mengacu_id !== $latestDraftId) {
                throw new DomainException('Balasan final hanya dapat diunggah setelah paraf terbaru untuk konsep saat ini.');
            }
        }

        $dokumen = Document::query()->firstOrCreate(
            ['surat_id' => $snapshot->id, 'jenis' => $tahap],
            ['judul' => $judul ?? $rule['judul']],
        );

        $versi = $this->storeVersion->handle(
            dokumen: $dokumen,
            file: $file,
            aktor: $aktor,
            jabatanAktor: $jabatanAktor,
            allowedExtensions: $rule['ekstensi'],
        );

        try {
            DB::transaction(function () use ($snapshot, $tahap, $versi, $latestDraftId, $aktor, $jabatanAktor): void {
                $locked = Letter::query()->whereKey($snapshot->id)->lockForUpdate()->firstOrFail();

                $sebelum = [
                    'tahap_balasan' => $locked->tahap_balasan,
                    'versi_paraf_mengacu_id' => $locked->versi_paraf_mengacu_id,
                    'versi' => $locked->versi,
                ];

                $tahapBaru = match ($tahap) {
                    Document::JENIS_KONSEP => in_array($locked->tahap_balasan, [
                        Letter::BALASAN_PARAF,
                        Letter::BALASAN_PERLU_PARAF_ULANG,
                        Letter::BALASAN_FINAL,
                    ], true) ? Letter::BALASAN_PERLU_PARAF_ULANG : Letter::BALASAN_KONSEP,
                    Document::JENIS_PARAF => Letter::BALASAN_PARAF,
                    Document::JENIS_FINAL => Letter::BALASAN_FINAL,
                };

                $locked->tahap_balasan = $tahapBaru;

                if ($tahap === Document::JENIS_PARAF) {
                    $currentDraftId = $this->latestDraftVersionId($locked->id);
                    if ($currentDraftId === null || $currentDraftId !== $latestDraftId) {
                        throw new DomainException('Konsep berubah saat paraf diunggah. Silakan paraf ulang konsep terbaru.');
                    }

                    $locked->versi_paraf_mengacu_id = $currentDraftId;
                }

                if ($tahap === Document::JENIS_FINAL) {
                    $currentDraftId = $this->latestDraftVersionId($locked->id);
                    if ($currentDraftId === null || $locked->versi_paraf_mengacu_id !== $currentDraftId) {
                        throw new DomainException('Konsep telah berubah setelah paraf. Wajib paraf ulang sebelum unggah final.');
                    }
                }

                $locked->versi = $locked->versi + 1;
                $locked->save();

                AuditEvent::create([
                    'tabel_sasaran' => 'surat',
                    'sasaran_id' => $locked->id,
                    'aksi' => 'reply.stage.uploaded',
                    'aktor_user_id' => $aktor->id,
                    'aktor_jabatan_id' => $jabatanAktor->id,
                    'alasan' => "Unggah tahap {$tahap} versi {$versi->nomor_versi}",
                    'data_sebelum_json' => $sebelum,
                    'data_sesudah_json' => [
                        'tahap_balasan' => $locked->tahap_balasan,
                        'versi_paraf_mengacu_id' => $locked->versi_paraf_mengacu_id,
                        'versi_dokumen_id' => $versi->id,
                        'nomor_versi' => $versi->nomor_versi,
                        'versi' => $locked->versi,
                    ],
                    'terjadi_pada' => now('UTC'),
                ]);
            }, 3);
        } catch (Throwable $e) {
            Storage::disk($versi->disk)->delete($versi->path_privat);
            $versi->delete();
            throw $e;
        }

        return $versi;
    }

    private function latestDraftVersionId(int $suratId): ?int
    {
        $id = DocumentVersion::query()
            ->whereHas('dokumen', function ($q) use ($suratId): void {
                $q->where('surat_id', $suratId)
                    ->where('jenis', Document::JENIS_KONSEP);
            })
            ->orderByDesc('nomor_versi')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }
}
