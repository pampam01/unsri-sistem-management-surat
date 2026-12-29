<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembar Disposisi - {{ $registrasi->nomor_arsip }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #20252D; background: #fff; margin: 0; padding: 24px; line-height: 1.4; }
        .sheet { max-width: 820px; margin: 0 auto; border: 1px solid #20252D; padding: 20px; }
        .header { display: flex; align-items: center; gap: 16px; border-bottom: 2px solid #20252D; padding-bottom: 12px; margin-bottom: 16px; }
        .header img { width: 56px; height: 56px; object-fit: contain; }
        .header h1 { font-size: 16px; margin: 0; }
        .header p { font-size: 12px; margin: 2px 0 0; color: #515B68; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        th, td { border: 1px solid #20252D; padding: 8px; vertical-align: top; text-align: left; }
        th { background: #F7F8FA; width: 22%; }
        .actions { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: space-between; gap: 8px; }
        .btn { display: inline-block; padding: 8px 16px; border: 1px solid #20252D; background: #fff; color: #20252D; text-decoration: none; cursor: pointer; font-size: 13px; }
        .btn-primary { background: #D8B447; font-weight: 600; }
        @media print {
            body { padding: 0; }
            .actions { display: none; }
            .sheet { border: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('reports.recap') }}" class="btn">Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak</button>
    </div>

    <div class="sheet">
        <div class="header">
            <img src="{{ asset('images/logo-unsri.png') }}" alt="Logo Universitas Sriwijaya">
            <div>
                <h1>LEMBAR DISPOSISI - {{ strtoupper($fakultas->nama) }}</h1>
                <p>Universitas Sriwijaya · Waktu ditampilkan dalam WIB (Asia/Jakarta)</p>
            </div>
        </div>

        <table>
            <tr>
                <th>Nomor Arsip</th>
                <td>{{ $registrasi->nomor_arsip }}</td>
                <th>Terdaftar (WIB)</th>
                <td>{{ \App\Support\LetterTiming::formatWib($registrasi->terdaftar_pada) }}</td>
            </tr>
            <tr>
                <th>Nomor Surat Asal</th>
                <td>{{ $surat->nomor_asal ?? '-' }}</td>
                <th>Tanggal Surat</th>
                <td>{{ $surat->tanggal_surat?->format('d/m/Y') ?? '-' }}</td>
            </tr>
            <tr>
                <th>Pengirim</th>
                <td>{{ $surat->nama_pengirim }}</td>
                <th>Sifat / Status</th>
                <td>{{ $surat->sifat?->nama ?? '-' }} / {{ $surat->status?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <th>Perihal</th>
                <td colspan="3">{{ $surat->perihal }}</td>
            </tr>
        </table>

        <h2 style="font-size: 14px; margin: 18px 0 6px;">Riwayat Disposisi</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 18%;">Waktu (WIB)</th>
                    <th style="width: 22%;">Dari / Kepada</th>
                    <th style="width: 25%;">Instruksi</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($surat->perpindahan as $row)
                    <tr>
                        <td>{{ \App\Support\LetterTiming::formatWib($row->diterima_pada) }}</td>
                        <td>
                            {{ $row->pengirimJabatan?->nama ?? '-' }}<br>
                            &rarr; {{ $row->penerimaJabatan?->nama ?? '-' }}
                        </td>
                        <td>
                            {{ $row->instruksi->pluck('nama')->implode(', ') ?: '-' }}
                        </td>
                        <td>{{ $row->catatan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Belum ada riwayat disposisi setelah registrasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
