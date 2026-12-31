<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $asal_unit_id
 * @property int|null $fakultas_asal_id
 * @property int|null $prodi_asal_id
 * @property int|null $pengirim_pegawai_id
 * @property int|null $operator_pegawai_id
 * @property int|null $tujuan_awal_jabatan_id
 * @property int|null $pemegang_pra_registrasi_jabatan_id
 * @property int $sifat_id
 * @property int|null $klasifikasi_id
 * @property int $status_id
 * @property string $tahap_pra_registrasi
 * @property string|null $tahap_balasan
 * @property int|null $versi_paraf_mengacu_id
 * @property bool $perlu_penugasan_operator
 * @property int $versi
 * @property CarbonInterface|null $tanggal_surat
 * @property CarbonInterface|null $diajukan_pada
 * @property CarbonInterface|null $diterima_awal_pada
 * @property CarbonInterface|null $selesai_pada
 * @property int $total_jeda_detik
 */
class Letter extends Model
{
    public const TAHAP_DRAFT = 'draft';

    public const TAHAP_MENUNGGU_OPERATOR = 'menunggu_operator';

    public const TAHAP_MENUNGGU_PPID = 'menunggu_ppid';

    public const TAHAP_TERDAFTAR = 'terdaftar';

    public const BALASAN_KONSEP = 'konsep';

    public const BALASAN_PARAF = 'paraf';

    public const BALASAN_PERLU_PARAF_ULANG = 'perlu_paraf_ulang';

    public const BALASAN_FINAL = 'final';

    protected $table = 'surat';

    protected $fillable = [
        'asal_unit_id',
        'fakultas_asal_id',
        'prodi_asal_id',
        'pengirim_pegawai_id',
        'operator_pegawai_id',
        'tujuan_awal_jabatan_id',
        'pemegang_pra_registrasi_jabatan_id',
        'sifat_id',
        'klasifikasi_id',
        'status_id',
        'kategori_pengirim',
        'nama_pengirim',
        'instansi_pengirim',
        'nomor_asal',
        'nomor_whatsapp',
        'setuju_whatsapp',
        'tanggal_surat',
        'diajukan_pada',
        'diterima_awal_pada',
        'perihal',
        'catatan_awal',
        'butuh_balasan',
        'tahap_pra_registrasi',
        'tahap_balasan',
        'versi_paraf_mengacu_id',
        'perlu_penugasan_operator',
        'versi',
        'selesai_pada',
        'total_jeda_detik',
    ];

    protected function casts(): array
    {
        return [
            'setuju_whatsapp' => 'boolean',
            'butuh_balasan' => 'boolean',
            'perlu_penugasan_operator' => 'boolean',
            'tanggal_surat' => 'date',
            'diajukan_pada' => 'datetime',
            'diterima_awal_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'versi' => 'integer',
            'total_jeda_detik' => 'integer',
        ];
    }

    public function asalUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'asal_unit_id');
    }

    public function fakultasAsal(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'fakultas_asal_id');
    }

    public function prodiAsal(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'prodi_asal_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pengirim_pegawai_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_pegawai_id');
    }

    public function tujuanAwal(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'tujuan_awal_jabatan_id');
    }

    public function pemegangPraRegistrasi(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'pemegang_pra_registrasi_jabatan_id');
    }

    public function sifat(): BelongsTo
    {
        return $this->belongsTo(LetterProperty::class, 'sifat_id');
    }

    public function klasifikasi(): BelongsTo
    {
        return $this->belongsTo(LetterClassification::class, 'klasifikasi_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LetterStatus::class, 'status_id');
    }

    public function versiParafMengacu(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'versi_paraf_mengacu_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Document::class, 'surat_id')->orderBy('id');
    }

    public function registrasi(): HasMany
    {
        return $this->hasMany(FacultyRegistration::class, 'surat_id')->orderBy('id');
    }

    public function perpindahan(): HasMany
    {
        return $this->hasMany(LetterTransfer::class, 'surat_id')
            ->orderBy('diterima_pada')
            ->orderBy('id');
    }
}
