<?php

namespace Tests\Feature\Letter;

use App\Actions\Letter\RegisterFacultyArchive;
use App\Actions\Letter\TransferLetter;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterCopy;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\LetterTransfer;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class LetterCopiesTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt;

    private Position $deanFt;

    private Position $wd1Ft;

    private Position $wd2Ft;

    private Position $deanFe;

    private User $ppidFtUser;

    private User $wd1FtUser;

    private User $wd2FtUser;

    private Letter $letter;

    private DocumentVersion $docVersion;

    private int $version;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'staff', 'nama' => 'Pejabat']);

        [$this->ppidFt, $this->ppidFtUser] = $this->createHolder($this->ft, 'PPID FT 1', 'ppid', 'ppid_ft_15', $role);
        [$this->deanFt] = $this->createHolder($this->ft, 'Dekan FT', 'dean', 'dean_ft_15', $role);
        [$this->wd1Ft, $this->wd1FtUser] = $this->createHolder($this->ft, 'Wakil Dekan 1', 'vice_dean', 'wd1_ft_15', $role);
        [$this->wd2Ft, $this->wd2FtUser] = $this->createHolder($this->ft, 'Wakil Dekan 2', 'vice_dean', 'wd2_ft_15', $role);
        [$this->deanFe] = $this->createHolder($this->fe, 'Dekan FE', 'dean', 'dean_fe_15', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Dengan Tembusan',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        $reg = (new RegisterFacultyArchive)->handle($this->letter->id, $this->ppidFtUser, $this->ppidFt, 1, 'reg-t15', [], '2026');
        $this->version = $reg['versi'];

        $document = Document::create([
            'surat_id' => $this->letter->id,
            'jenis' => Document::JENIS_LAMPIRAN_AWAL,
            'judul' => 'Lampiran Uji',
        ]);

        $this->docVersion = DocumentVersion::create([
            'dokumen_id' => $document->id,
            'nomor_versi' => 1,
            'path_privat' => 'surat/'.$this->letter->id.'/lampiran-uji.pdf',
            'nama_asli' => 'lampiran-uji.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'sha256' => hash('sha256', 'lampiran-uji'),
            'diunggah_oleh_user_id' => $this->ppidFtUser->id,
            'diunggah_jabatan_id' => $this->ppidFt->id,
            'status_pindai' => 'bersih',
            'diunggah_pada' => now('UTC'),
        ]);
    }

    public function test_u06_deduplicates_copies_excludes_primary_and_blocks_unregistered_faculty_cc(): void
    {
        $action = new TransferLetter;

        // CC to unregistered faculty (FE) must be rejected so PPID is never bypassed.
        $unregisteredCc = false;
        try {
            $action->handle(
                suratId: $this->letter->id,
                aktor: $this->ppidFtUser,
                jabatanAktor: $this->ppidFt,
                jabatanPenerima: $this->deanFt,
                expectedVersion: $this->version,
                idempotencyKey: 'cc-unreg-fe',
                tembusanJabatanIds: [$this->deanFe->id],
            );
        } catch (DomainException) {
            $unregisteredCc = true;
        }
        $this->assertTrue($unregisteredCc, 'Expected CC to unregistered faculty to be rejected.');

        // Duplicate WD1, plus primary recipient Dekan FT (must be excluded), plus WD2.
        $sent = $action->handle(
            suratId: $this->letter->id,
            aktor: $this->ppidFtUser,
            jabatanAktor: $this->ppidFt,
            jabatanPenerima: $this->deanFt,
            expectedVersion: $this->version,
            idempotencyKey: 'cc-valid',
            tembusanJabatanIds: [$this->wd1Ft->id, $this->wd1Ft->id, $this->deanFt->id, $this->wd2Ft->id],
            versiDokumenTembusanId: $this->docVersion->id,
        );

        $this->assertSame(1, LetterTransfer::query()->where('surat_id', $this->letter->id)->terbuka()->count());

        $copies = LetterCopy::query()->where('perpindahan_id', $sent['perpindahan_id'])->orderBy('jabatan_penerima_id')->get();
        $this->assertCount(2, $copies);
        $this->assertSame([$this->wd1Ft->id, $this->wd2Ft->id], $copies->pluck('jabatan_penerima_id')->all());
        $this->assertSame($this->docVersion->id, $copies[0]->versi_dokumen_id);
        $this->assertNull($copies[0]->dibaca_pertama_pada);
    }

    public function test_u07_copy_recipient_has_read_only_access_and_cannot_mutate_from_copy_context(): void
    {
        $sent = (new TransferLetter)->handle(
            suratId: $this->letter->id,
            aktor: $this->ppidFtUser,
            jabatanAktor: $this->ppidFt,
            jabatanPenerima: $this->deanFt,
            expectedVersion: $this->version,
            idempotencyKey: 'cc-u07',
            tembusanJabatanIds: [$this->wd1Ft->id],
            versiDokumenTembusanId: $this->docVersion->id,
        );

        $copy = LetterCopy::query()->where('perpindahan_id', $sent['perpindahan_id'])->firstOrFail();

        $this->assertTrue(Gate::forUser($this->wd1FtUser)->allows('view', $copy));
        $this->assertFalse(Gate::forUser($this->wd2FtUser)->allows('view', $copy));

        $this->assertFalse(Gate::forUser($this->wd1FtUser)->allows('transfer', $copy));
        $this->assertFalse(Gate::forUser($this->wd1FtUser)->allows('updateStatus', $copy));
        $this->assertFalse(Gate::forUser($this->wd1FtUser)->allows('upload', $copy));
        $this->assertFalse(Gate::forUser($this->wd1FtUser)->allows('complete', $copy));

        // Direct TransferLetter attempt by CC recipient also fails (not active holder).
        $denied = false;
        try {
            (new TransferLetter)->handle(
                suratId: $this->letter->id,
                aktor: $this->wd1FtUser,
                jabatanAktor: $this->wd1Ft,
                jabatanPenerima: $this->wd2Ft,
                expectedVersion: $sent['versi'],
                idempotencyKey: 'cc-hijack',
            );
        } catch (DomainException) {
            $denied = true;
        }
        $this->assertTrue($denied, 'Expected CC recipient forwarding attempt to be denied.');
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(Unit $unit, string $nama, string $jenis, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => $jenis, 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
        ]);

        Assignment::create([
            'pegawai_id' => $emp->id,
            'jabatan_id' => $pos->id,
            'peran_id' => $role->id,
            'utama' => true,
            'mulai_pada' => now('UTC')->subMonth(),
        ]);

        return [$pos, $user];
    }
}
