<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    private const AUDITED_FIELDS = ['id_role', 'nama_lengkap', 'email', 'no_telepon', 'instansi', 'status_aktif'];

    public function index(Request $request): View
    {
        $search = is_string($request->query('cari')) ? trim($request->query('cari')) : '';
        $roleName = is_string($request->query('peran')) ? $request->query('peran') : '';

        $users = User::query()
            ->with('role')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $query) => $query
                    ->whereLike('nama_lengkap', $pattern)
                    ->orWhereLike('email', $pattern));
            })
            ->when($roleName !== '', fn (Builder $query) => $query->whereRelation('role', 'nama_role', $roleName))
            ->orderBy('nama_lengkap')
            ->orderBy('id_user')
            ->paginate(15)
            ->withQueryString();

        return view('admin.akun.index', [
            'users' => $users,
            'search' => $search,
            'roleName' => $roleName,
        ]);
    }

    public function create(): View
    {
        return view('admin.akun.create', ['roles' => Role::orderBy('id_role')->get()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                ...$request->safe()->except('password'),
                'password_hash' => $request->validated('password'),
            ]);
            AuditLog::record('tambah_akun', $user, after: $user->only(self::AUDITED_FIELDS));

            return $user;
        });

        return redirect()->route('admin.akun.index')->with('status', "Akun {$user->nama_lengkap} berhasil ditambahkan.");
    }

    public function edit(Request $request, User $user): View
    {
        $isOwnAccount = $user->is($request->user());

        return view('admin.akun.edit', [
            'user' => $user,
            'isOwnAccount' => $isOwnAccount,
            'roles' => Role::query()
                ->when($isOwnAccount, fn (Builder $query) => $query->whereKey($user->id_role))
                ->orderBy('id_role')
                ->get(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $before = $user->only(self::AUDITED_FIELDS);
        $user->fill($request->validated());

        if (! $user->isDirty()) {
            return redirect()->route('admin.akun.index')->with('status', 'Tidak ada data yang diubah.');
        }

        $changedFields = $user->getDirty();

        DB::transaction(function () use ($user, $before, $changedFields): void {
            $user->save();
            AuditLog::record(
                'edit_akun',
                $user,
                array_intersect_key($before, $changedFields),
                array_intersect_key($user->only(self::AUDITED_FIELDS), $changedFields),
            );
        });

        return redirect()->route('admin.akun.index')->with('status', "Akun {$user->nama_lengkap} berhasil diperbarui.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->changeStatus($user, true);

        return back()->with('status', "Akun {$user->nama_lengkap} berhasil diaktifkan.");
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $this->changeStatus($user, false);

        return back()->with('status', "Akun {$user->nama_lengkap} berhasil dinonaktifkan.");
    }

    /**
     * Sesi pemilik akun ikut berakhir lewat middleware auth.session.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('password.edit')
                ->with('error', 'Gunakan halaman ini untuk mengubah kata sandi akun Anda sendiri.');
        }

        DB::transaction(function () use ($request, $user): void {
            $user->update(['password_hash' => $request->validated('password')]);
            AuditLog::record('reset_password', $user);
        });

        return redirect()->route('admin.akun.index')->with('status', "Kata sandi akun {$user->nama_lengkap} berhasil direset.");
    }

    private function changeStatus(User $user, bool $isActive): void
    {
        if ($user->status_aktif === $isActive) {
            return;
        }

        DB::transaction(function () use ($user, $isActive): void {
            $user->update(['status_aktif' => $isActive]);
            AuditLog::record(
                $isActive ? 'aktifkan_akun' : 'nonaktifkan_akun',
                $user,
                ['status_aktif' => ! $isActive],
                ['status_aktif' => $isActive],
            );
        });
    }
}
