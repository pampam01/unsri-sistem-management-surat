<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Outgoing Register Capability Matrix (Spec §4)
    |--------------------------------------------------------------------------
    |
    | 11 legacy outgoing register types with explicit observed permissions.
    | Unverified legacy actions stay disabled until confirmed by SOP.
    |
    */
    'types' => [
        'sk_dekan' => [
            'label' => 'SK Dekan FT',
            'kode_default' => 'SK',
            'aksi_posisi' => 'after_no',
            'can_view' => true,
            'can_edit_meta' => true,
            'can_cancel' => true,
            'sop_status' => 'Terverifikasi (hapus/batal diamati pada sistem lama)',
        ],
        'surat_tugas' => [
            'label' => 'Surat Tugas Biasa',
            'kode_default' => 'ST',
            'aksi_posisi' => 'after_no',
            'can_view' => true,
            'can_edit_meta' => true,
            'can_cancel' => true,
            'sop_status' => 'Terverifikasi (hapus/batal diamati pada sistem lama)',
        ],
        'surat_edaran' => [
            'label' => 'Surat Edaran',
            'kode_default' => 'SE',
            'aksi_posisi' => 'after_no',
            'can_view' => true,
            'can_edit_meta' => true,
            'can_cancel' => false,
            'sop_status' => 'Terverifikasi (lihat dan ubah metadata saja)',
        ],
        'surat_keterangan' => [
            'label' => 'Surat Keterangan',
            'kode_default' => 'KET',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
        'surat_biasa_rektorat' => [
            'label' => 'Surat Biasa ke Rektorat',
            'kode_default' => 'SB.R',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
        'surat_biasa_internal' => [
            'label' => 'Surat Biasa Internal dalam Fakultas',
            'kode_default' => 'SB.I',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
        'surat_biasa_eksternal' => [
            'label' => 'Surat Biasa Eksternal',
            'kode_default' => 'SB.E',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
        'surat_undangan' => [
            'label' => 'Surat Undangan',
            'kode_default' => 'UND',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
        'berita_acara' => [
            'label' => 'Berita Acara',
            'kode_default' => 'BA',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => true,
            'can_cancel' => false,
            'sop_status' => 'Terverifikasi (lihat dan ubah metadata saja)',
        ],
        'skpi' => [
            'label' => 'SKPI',
            'kode_default' => 'SKPI',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => true,
            'can_cancel' => false,
            'sop_status' => 'Terverifikasi (lihat dan ubah metadata saja)',
        ],
        'legalisir_ijazah' => [
            'label' => 'Legalisir Ijazah',
            'kode_default' => 'LEG',
            'aksi_posisi' => 'end',
            'can_view' => true,
            'can_edit_meta' => false,
            'can_cancel' => false,
            'sop_status' => 'Menunggu konfirmasi SOP',
        ],
    ],
];
