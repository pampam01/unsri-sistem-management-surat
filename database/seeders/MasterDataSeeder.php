<?php

namespace Database\Seeders;

use App\Models\DispositionInstruction;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $instructions = [
            'Untuk Diproses Segera',
            'Untuk Diproses Sesuai Aturan',
            'Untuk Ditelaah dan Dipelajari',
            'Untuk Diselesaikan',
            'Untuk Dijawab',
            'Untuk Disimpan',
            'Untuk Dipedomani',
            'Untuk Dilaksanakan',
            'Untuk Diperhatikan',
            'Untuk Diketahui',
            'Siapkan Konsep Jawaban',
            'Setuju',
            'Untuk Dimanfaatkan',
            'Dihadiri',
            'Ucapan Selamat',
            'Harap Tanggapan',
            'Untuk Diedarkan',
            'Untuk Diolah',
            'Mewakili',
        ];

        foreach ($instructions as $index => $nama) {
            DispositionInstruction::updateOrCreate(
                ['nama' => $nama],
                [
                    'kode' => sprintf('INS-%02d', $index + 1),
                    'urutan' => $index + 1,
                    'aktif' => true,
                ],
            );
        }

        $properties = [
            ['kode' => 'biasa', 'nama' => 'Biasa', 'rahasia' => false, 'urutan' => 1],
            ['kode' => 'penting', 'nama' => 'Penting', 'rahasia' => false, 'urutan' => 2],
            ['kode' => 'rahasia', 'nama' => 'Rahasia', 'rahasia' => true, 'urutan' => 3],
            ['kode' => 'segera', 'nama' => 'Segera', 'rahasia' => false, 'urutan' => 4],
        ];

        foreach ($properties as $property) {
            LetterProperty::updateOrCreate(
                ['kode' => $property['kode']],
                [
                    'nama' => $property['nama'],
                    'rahasia' => $property['rahasia'],
                    'urutan' => $property['urutan'],
                    'aktif' => true,
                ],
            );
        }

        $statuses = [
            ['kode' => 'in_progress', 'nama' => 'Dalam Proses', 'bisa_dipilih_kirim' => false, 'urutan' => 1],
            ['kode' => 'forwarded', 'nama' => 'Diteruskan', 'bisa_dipilih_kirim' => true, 'urutan' => 2],
            ['kode' => 'archived', 'nama' => 'Diarsipkan', 'bisa_dipilih_kirim' => true, 'urutan' => 3],
            ['kode' => 'completed', 'nama' => 'Selesai', 'bisa_dipilih_kirim' => true, 'urutan' => 4],
            ['kode' => 'returned', 'nama' => 'Dikembalikan', 'bisa_dipilih_kirim' => true, 'urutan' => 5],
        ];

        foreach ($statuses as $status) {
            LetterStatus::updateOrCreate(
                ['kode' => $status['kode']],
                [
                    'nama' => $status['nama'],
                    'bisa_dipilih_kirim' => $status['bisa_dipilih_kirim'],
                    'urutan' => $status['urutan'],
                    'aktif' => true,
                ],
            );
        }
    }
}
