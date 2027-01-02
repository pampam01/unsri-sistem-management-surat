<?php

namespace App\Models;

use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $fakultas_id
 * @property string $jenis_register
 * @property int|null $surat_asal_id
 * @property int|null $alokasi_nomor_id
 * @property int|null $versi_final_id
 * @property string|null $berkas_disk
 * @property string|null $berkas_path
 * @property string|null $berkas_nama_asli
 * @property string|null $berkas_mime
 * @property int|null $berkas_ukuran_byte
 * @property string|null $berkas_sha256
 * @property CarbonInterface|null $berkas_diunggah_pada
 * @property int|null $nomor_urut
 * @property string|null $kode
 * @property string|null $nomor_surat
 * @property CarbonInterface $tanggal_keluar
 * @property string $tentang
 * @property int|null $pengambil_nomor_pegawai_id
 * @property int|null $pembuat_naskah_pegawai_id
 * @property string|null $atas_permintaan
 * @property int|null $penandatangan_jabatan_id
 * @property string|null $tujuan_teks
 * @property CarbonInterface|null $dibatalkan_pada
 * @property string|null $alasan_batal
 */
class OutgoingLetter extends Model
{
    protected $table = 'surat_keluar';

    protected $fillable = [
        'fakultas_id',
        'jenis_register',
        'surat_asal_id',
        'alokasi_nomor_id',
        'versi_final_id',
        'berkas_disk',
        'berkas_path',
        'berkas_nama_asli',
        'berkas_mime',
        'berkas_ukuran_byte',
        'berkas_sha256',
        'berkas_diunggah_pada',
        'nomor_urut',
        'kode',
        'nomor_surat',
        'tanggal_keluar',
        'tentang',
        'pengambil_nomor_pegawai_id',
        'pembuat_naskah_pegawai_id',
        'atas_permintaan',
        'penandatangan_jabatan_id',
        'tujuan_teks',
        'dibatalkan_pada',
        'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut' => 'integer',
            'berkas_ukuran_byte' => 'integer',
            'berkas_diunggah_pada' => 'datetime',
            'tanggal_keluar' => 'date',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $record): void {
            $originalNumber = $record->getOriginal('nomor_surat');
            if ($originalNumber !== null && $record->isDirty('nomor_surat')) {
                throw new DomainException('Nomor surat keluar yang sudah diterbitkan tidak dapat diubah secara bebas.');
            }
        });
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'fakultas_id');
    }

    public function suratAsal(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'surat_asal_id');
    }

    public function alokasiNomor(): BelongsTo
    {
        return $this->belongsTo(NumberAllocation::class, 'alokasi_nomor_id');
    }

    public function versiFinal(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'versi_final_id');
    }

    public function pengambilNomor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pengambil_nomor_pegawai_id');
    }

    public function pembuatNaskah(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pembuat_naskah_pegawai_id');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'penandatangan_jabatan_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function capabilityConfig(): array
    {
        $types = config('outgoing_registers.types', []);

        return $types[$this->jenis_register] ?? [
            'label' => $this->jenis_register,
            'kode_default' => '',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ];
    }
}
