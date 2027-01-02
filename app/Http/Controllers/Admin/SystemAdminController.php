<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateSystemUser;
use App\Actions\Admin\SaveOrganizationEntity;
use App\Actions\Admin\SyncRolePermissions;
use App\Actions\Auth\ManageTwoFactor;
use App\Actions\Delegation\CreateDelegation;
use App\Actions\Notification\RetryFailedWhatsappOutbox;
use App\Http\Controllers\Controller;
use App\Models\Delegation;
use App\Models\Employee;
use App\Models\OutboxMessage;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SystemAdminController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const TABS = [
        'unit' => 'Unit',
        'jabatan' => 'Jabatan',
        'pegawai' => 'Pegawai',
        'users' => 'Pengguna',
        'peran' => 'Peran & Izin',
        'delegasi' => 'Delegasi',
        'antrean_wa' => 'Antrean WA',
    ];

    public function index(Request $request, string $tab = 'unit'): View
    {
        $this->authorizeAdmin($request);

        if (! isset(self::TABS[$tab])) {
            abort(404, 'Tab administrasi tidak dikenal.');
        }

        return view('admin.system', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'units' => Unit::query()->with('induk:id,kode,nama')->orderBy('jenis')->orderBy('id')->get(),
            'faculties' => Unit::query()->where('jenis', Unit::JENIS_FAKULTAS)->where('aktif', true)->orderBy('nama')->get(),
            'positions' => Position::query()->with('unit:id,kode,nama')->orderBy('unit_id')->orderBy('id')->get(),
            'employees' => Employee::query()->orderBy('nama_lengkap')->get(),
            'users' => User::query()->with(['pegawai:id,nama_lengkap', 'jabatanAktif:id,nama'])->orderBy('id')->get(),
            'activeUsersCount' => User::query()->where('aktif', true)->count(),
            'inactiveUsersCount' => User::query()->where('aktif', false)->count(),
            'roles' => Role::query()->with('izin:id,kode,nama')->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('kode')->get(['id', 'kode', 'nama']),
            'delegations' => Delegation::query()->with(['jabatan:id,nama', 'pemberi:id,nama_lengkap', 'pengganti:id,nama_lengkap'])->orderByDesc('id')->limit(50)->get(),
            'waQueue' => OutboxMessage::query()->where('kanal', OutboxMessage::KANAL_WHATSAPP)->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    public function storeUnit(Request $request, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'jenis' => ['required', 'in:fakultas,prodi'],
            'kode' => ['required', 'string', 'max:32'],
            'nama' => ['required', 'string', 'max:150'],
            'induk_id' => ['nullable', 'exists:unit,id'],
        ]);

        try {
            $action->createUnit($validated);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Unit gagal disimpan (periksa duplikasi jenis & kode).');
        }

        return back()->with('status', 'Unit berhasil ditambahkan.');
    }

    public function updateUnit(Request $request, Unit $unit, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'jenis' => ['required', 'in:fakultas,prodi'],
            'kode' => ['required', 'string', 'max:32'],
            'nama' => ['required', 'string', 'max:150'],
            'induk_id' => ['nullable', 'exists:unit,id'],
        ]);

        try {
            $action->updateUnit($unit, $validated);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Unit gagal diperbarui (periksa duplikasi jenis & kode).');
        }

        return back()->with('status', 'Unit berhasil diperbarui.');
    }

    public function toggleUnit(Request $request, Unit $unit, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $action->toggleUnit($unit);

        return back()->with('status', "Status unit {$unit->kode} berhasil diperbarui.");
    }

    public function storePosition(Request $request, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'unit_id' => ['required', 'exists:unit,id'],
            'kode' => ['nullable', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_jabatan' => ['required', 'string', 'max:40'],
        ]);

        try {
            $action->createPosition($validated);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Jabatan gagal disimpan (nama jabatan mungkin sudah ada di unit tersebut).');
        }

        return back()->with('status', 'Jabatan berhasil ditambahkan.');
    }

    public function updatePosition(Request $request, Position $position, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'unit_id' => ['required', 'exists:unit,id'],
            'kode' => ['nullable', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_jabatan' => ['required', 'string', 'max:40'],
        ]);

        try {
            $action->updatePosition($position, $validated);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->withInput()->with('error', 'Jabatan gagal diperbarui (nama jabatan mungkin sudah ada di unit tersebut).');
        }

        return back()->with('status', 'Jabatan berhasil diperbarui.');
    }

    public function togglePosition(Request $request, Position $position, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $action->togglePosition($position);

        return back()->with('status', "Status jabatan {$position->nama} berhasil diperbarui.");
    }

    public function storeEmployee(Request $request, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:40'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'setuju_whatsapp' => ['nullable', 'boolean'],
        ]);

        $action->createEmployee($validated);

        return back()->with('status', 'Pegawai berhasil ditambahkan.');
    }

    public function updateEmployee(Request $request, Employee $employee, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:40'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'setuju_whatsapp' => ['nullable', 'boolean'],
        ]);

        $action->updateEmployee($employee, $validated);

        return back()->with('status', 'Pegawai berhasil diperbarui.');
    }

    public function toggleEmployee(Request $request, Employee $employee, SaveOrganizationEntity $action): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $action->toggleEmployee($employee);

        return back()->with('status', "Status pegawai {$employee->nama_lengkap} berhasil diperbarui.");
    }

    public function syncRolePermissions(Request $request, Role $role, SyncRolePermissions $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'izin_ids' => ['nullable', 'array'],
            'izin_ids.*' => ['integer', 'exists:izin,id'],
        ]);

        $permissionIds = array_map('intval', $validated['izin_ids'] ?? []);
        $action->handle($role, $permissionIds);

        return back()->with('status', "Izin untuk peran {$role->nama} berhasil diperbarui.");
    }

    public function storeUser(Request $request, CreateSystemUser $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'peran_id' => ['required', 'exists:peran,id'],
        ]);

        $user = $action->handle($validated);

        return back()->with('status', "Akun {$user->username} berhasil dibuat.");
    }

    public function toggleUser(Request $request, User $user, CreateSystemUser $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        try {
            $action->toggleActive($user, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Status akun {$user->username} berhasil diperbarui.");
    }

    public function resetTwoFactor(Request $request, User $user, ManageTwoFactor $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        try {
            $action->adminReset($user, $request->user(), (string) $validated['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Verifikasi dua langkah (2FA) untuk akun {$user->username} berhasil direset.");
    }

    public function storeDelegation(Request $request, CreateDelegation $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'pemberi_pegawai_id' => ['required', 'exists:pegawai,id'],
            'pengganti_pegawai_id' => ['required', 'exists:pegawai,id'],
            'izin_terbatas' => ['required', 'array', 'min:1'],
            'izin_terbatas.*' => ['string', 'max:80'],
            'mulai_pada' => ['required', 'date'],
            'berakhir_pada' => ['required', 'date'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $tz = (string) config('esurat.display_timezone', 'Asia/Jakarta');

        try {
            $action->handle(
                jabatanId: (int) $validated['jabatan_id'],
                pemberiPegawaiId: (int) $validated['pemberi_pegawai_id'],
                penggantiPegawaiId: (int) $validated['pengganti_pegawai_id'],
                izinTerbatas: array_values($validated['izin_terbatas']),
                mulaiPada: Carbon::parse((string) $validated['mulai_pada'], $tz)->setTimezone('UTC'),
                berakhirPada: Carbon::parse((string) $validated['berakhir_pada'], $tz)->setTimezone('UTC'),
                alasan: (string) $validated['alasan'],
                dibuatOlehUserId: $request->user()->id,
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Delegasi berhasil disimpan.');
    }

    public function retryWhatsapp(Request $request, OutboxMessage $outbox, RetryFailedWhatsappOutbox $action): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $user = $request->user();
        $position = $user->jabatan_aktif_id !== null ? Position::query()->find($user->jabatan_aktif_id) : null;

        try {
            $action->handle($outbox->id, $user, $position, 'Percobaan ulang dari menu Admin');
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Antrean WhatsApp dijadwalkan untuk rekonsiliasi / percobaan ulang.');
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        if ($user === null || ! Gate::forUser($user)->allows('manage-global-admin')) {
            abort(403, 'Hanya Super Administrator yang dapat mengakses menu Kelola Sistem.');
        }
    }
}
