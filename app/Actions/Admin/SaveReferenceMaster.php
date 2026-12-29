<?php

namespace App\Actions\Admin;

use App\Models\DispositionInstruction;
use App\Models\LetterClassification;
use App\Models\LetterOrigin;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaveReferenceMaster
{
    /**
     * @var array<string, array{label: string, model: class-string}>
     */
    public const REGISTRY = [
        'asal' => ['label' => 'Asal Surat', 'model' => LetterOrigin::class],
        'disposisi' => ['label' => 'Instruksi Disposisi', 'model' => DispositionInstruction::class],
        'klasifikasi' => ['label' => 'Klasifikasi', 'model' => LetterClassification::class],
        'sifat' => ['label' => 'Sifat Surat', 'model' => LetterProperty::class],
        'status' => ['label' => 'Status Surat', 'model' => LetterStatus::class],
    ];

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(string $jenis, array $input): object
    {
        $data = $this->payload($jenis, $input);
        $data['aktif'] = true;

        $modelClass = self::REGISTRY[$jenis]['model'];

        return DB::transaction(static function () use ($modelClass, $data): object {
            return $modelClass::create($data);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(string $jenis, int $id, array $input): object
    {
        $data = $this->payload($jenis, $input);
        $modelClass = self::REGISTRY[$jenis]['model'];

        return DB::transaction(static function () use ($modelClass, $id, $data): object {
            $item = $modelClass::query()->findOrFail($id);
            $item->update($data);

            return $item;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function payload(string $jenis, array $input): array
    {
        if (! isset(self::REGISTRY[$jenis])) {
            throw new InvalidArgumentException("Jenis master data '{$jenis}' tidak dikenal.");
        }

        $data = [
            'kode' => trim((string) $input['kode']),
            'nama' => trim((string) $input['nama']),
        ];

        if ($jenis === 'asal') {
            $data['kategori'] = trim((string) ($input['kategori'] ?? 'eksternal')) ?: 'eksternal';
        } elseif ($jenis === 'disposisi') {
            $data['urutan'] = (int) ($input['urutan'] ?? 0);
        } elseif ($jenis === 'sifat') {
            $data['urutan'] = (int) ($input['urutan'] ?? 0);
            $data['rahasia'] = (bool) ($input['rahasia'] ?? false);
        } elseif ($jenis === 'status') {
            $data['urutan'] = (int) ($input['urutan'] ?? 0);
            $data['bisa_dipilih_kirim'] = (bool) ($input['bisa_dipilih_kirim'] ?? false);
        }

        return $data;
    }
}
