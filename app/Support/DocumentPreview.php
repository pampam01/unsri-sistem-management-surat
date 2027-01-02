<?php

namespace App\Support;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Letter;
use App\Models\OutgoingLetter;

class DocumentPreview
{
    /**
     * @var array<string, string>
     */
    private const JENIS_LABELS = [
        Document::JENIS_LAMPIRAN_AWAL => 'Lampiran Surat',
        Document::JENIS_KONSEP => 'Konsep Balasan',
        Document::JENIS_PARAF => 'Paraf Balasan',
        Document::JENIS_FINAL => 'Balasan Final',
    ];

    /**
     * Build preview payload items for every version attached to an incoming letter.
     *
     * @return list<array{id: int, label: string, name: string, mime: string, previewUrl: string, downloadUrl: string}>
     */
    public static function forLetter(?Letter $surat): array
    {
        if ($surat === null) {
            return [];
        }

        $items = [];
        foreach ($surat->dokumen ?? [] as $dokumen) {
            $baseLabel = self::JENIS_LABELS[$dokumen->jenis] ?? ($dokumen->judul ?: 'Dokumen');
            foreach ($dokumen->versi ?? [] as $versi) {
                $items[] = self::formatVersion($versi, "{$baseLabel} (v{$versi->nomor_versi})");
            }
        }

        return $items;
    }

    /**
     * Build preview payload items for a single version (e.g. OutgoingLetter::versiFinal).
     *
     * @return list<array{id: int, label: string, name: string, mime: string, previewUrl: string, downloadUrl: string}>
     */
    public static function forVersion(?DocumentVersion $versi, string $label = 'Dokumen Final'): array
    {
        if ($versi === null) {
            return [];
        }

        return [self::formatVersion($versi, "{$label} (v{$versi->nomor_versi})")];
    }

    /**
     * Build preview payload items for an outgoing letter (linked final version or standalone upload).
     *
     * @return list<array{id: int, label: string, name: string, mime: string, previewUrl: string, downloadUrl: string}>
     */
    public static function forOutgoing(OutgoingLetter $outgoing): array
    {
        $items = self::forVersion($outgoing->versiFinal, 'Dokumen Final');

        if ($outgoing->berkas_path !== null && $outgoing->berkas_disk !== null) {
            $items[] = [
                'id' => (int) $outgoing->id,
                'label' => 'Berkas Surat Keluar',
                'name' => (string) ($outgoing->berkas_nama_asli ?: basename($outgoing->berkas_path)),
                'mime' => strtolower((string) ($outgoing->berkas_mime ?: 'application/octet-stream')),
                'previewUrl' => route('outgoing.file.preview', ['outgoing' => $outgoing->id]),
                'downloadUrl' => route('outgoing.file.download', ['outgoing' => $outgoing->id]),
            ];
        }

        return $items;
    }

    /**
     * @return array{id: int, label: string, name: string, mime: string, previewUrl: string, downloadUrl: string}
     */
    private static function formatVersion(DocumentVersion $versi, string $label): array
    {
        return [
            'id' => (int) $versi->id,
            'label' => $label,
            'name' => (string) $versi->nama_asli,
            'mime' => strtolower((string) $versi->mime_type),
            'previewUrl' => route('documents.preview', ['versi' => $versi->id]),
            'downloadUrl' => route('documents.download', ['versi' => $versi->id]),
        ];
    }
}
