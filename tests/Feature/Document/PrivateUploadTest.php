<?php

namespace Tests\Feature\Document;

use App\Actions\Document\StorePrivateDocumentVersion;
use App\Actions\Letter\RegisterFacultyArchive;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\LetterProperty;
use App\Models\LetterStatus;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class PrivateUploadTest extends TestCase
{
    use RefreshDatabase;

    private Unit $ft;

    private Unit $fe;

    private Position $ppidFt;

    private Position $ppidFe;

    private User $ppidFtUser;

    private User $ppidFeUser;

    private Letter $letter;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $this->ft = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $this->fe = Unit::create(['jenis' => Unit::JENIS_FAKULTAS, 'kode' => 'FE', 'nama' => 'Fakultas Ekonomi']);
        $role = Role::create(['kode' => 'ppid', 'nama' => 'PPID']);

        [$this->ppidFt, $this->ppidFtUser] = $this->createHolder($this->ft, 'PPID FT 1', 'ppid_ft_18', $role);
        [$this->ppidFe, $this->ppidFeUser] = $this->createHolder($this->fe, 'PPID FE 1', 'ppid_fe_18', $role);

        $biasa = LetterProperty::query()->where('kode', 'biasa')->firstOrFail();
        $inProgress = LetterStatus::query()->where('kode', 'in_progress')->firstOrFail();

        $this->letter = Letter::create([
            'fakultas_asal_id' => $this->ft->id,
            'sifat_id' => $biasa->id,
            'status_id' => $inProgress->id,
            'kategori_pengirim' => 'eksternal',
            'nama_pengirim' => 'Pengirim Uji',
            'diajukan_pada' => now('UTC'),
            'perihal' => 'Surat Dengan Lampiran Privat',
            'tahap_pra_registrasi' => Letter::TAHAP_MENUNGGU_PPID,
            'versi' => 1,
        ]);

        (new RegisterFacultyArchive)->handle($this->letter->id, $this->ppidFtUser, $this->ppidFt, 1, 'reg-t18', [], '2026');

        $this->document = Document::create([
            'surat_id' => $this->letter->id,
            'jenis' => Document::JENIS_LAMPIRAN_AWAL,
            'judul' => 'Lampiran Utama',
        ]);
    }

    public function test_stores_immutable_private_versions_and_blocks_cross_faculty_downloads(): void
    {
        $action = new StorePrivateDocumentVersion;

        $v1 = $action->handle(
            $this->document,
            UploadedFile::fake()->create('lampiran-v1.pdf', 120, 'application/pdf'),
            $this->ppidFtUser,
            $this->ppidFt,
        );

        $v2 = $action->handle(
            $this->document,
            UploadedFile::fake()->create('lampiran-v2.pdf', 140, 'application/pdf'),
            $this->ppidFtUser,
            $this->ppidFt,
        );

        $this->assertSame(1, $v1->nomor_versi);
        $this->assertSame(2, $v2->nomor_versi);
        $this->assertNotSame($v1->path_privat, $v2->path_privat);
        Storage::disk('local')->assertExists($v1->path_privat);
        Storage::disk('local')->assertExists($v2->path_privat);

        // Authorized FT user can download; cross-faculty FE user is denied (403).
        $this->actingAs($this->ppidFtUser)
            ->get(route('documents.download', $v1))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->actingAs($this->ppidFeUser)
            ->get(route('documents.download', $v1))
            ->assertForbidden();

        // Missing file on disk returns 404 (not 500 or broken public leak).
        Storage::disk('local')->delete($v1->path_privat);
        $this->actingAs($this->ppidFtUser)
            ->get(route('documents.download', $v1))
            ->assertNotFound();
    }

    public function test_rejects_invalid_format_and_cleans_orphan_file_on_db_failure(): void
    {
        $action = new StorePrivateDocumentVersion;

        $invalidExt = false;
        try {
            $action->handle(
                $this->document,
                UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream'),
                $this->ppidFtUser,
                $this->ppidFt,
            );
        } catch (InvalidArgumentException) {
            $invalidExt = true;
        }
        $this->assertTrue($invalidExt, 'Expected disallowed extension to be rejected.');

        // Simulate DB failure after staging private file: orphan must be deleted.
        Event::listen('eloquent.creating: '.DocumentVersion::class, function (): void {
            throw new RuntimeException('Simulated DB failure');
        });

        $failed = false;
        try {
            $action->handle(
                $this->document,
                UploadedFile::fake()->create('interrupted.pdf', 100, 'application/pdf'),
                $this->ppidFtUser,
                $this->ppidFt,
            );
        } catch (RuntimeException) {
            $failed = true;
        } finally {
            Event::forget('eloquent.creating: '.DocumentVersion::class);
        }

        $this->assertTrue($failed);
        $this->assertSame(0, DocumentVersion::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array{0: Position, 1: User}
     */
    private function createHolder(Unit $unit, string $nama, string $username, Role $role): array
    {
        $pos = Position::create(['unit_id' => $unit->id, 'nama' => $nama, 'jenis_jabatan' => 'ppid', 'aktif' => true]);
        $emp = Employee::create(['nama_lengkap' => $nama.' Holder', 'aktif' => true]);
        $user = User::create([
            'pegawai_id' => $emp->id,
            'name' => $emp->nama_lengkap,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('synthetic-password-only'),
            'aktif' => true,
            'jabatan_aktif_id' => $pos->id,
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
