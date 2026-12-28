<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsQueryFilters;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGuide;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Hanya membaca: log audit tidak dapat diubah atau dihapus dari aplikasi.
 */
class AuditLogController extends Controller
{
    use ReadsQueryFilters;

    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $recorded = AuditLog::query()->toBase()->distinct()->get(['id_user', 'aksi', 'nama_tabel']);
        $userOptions = User::whereKey($recorded->pluck('id_user')->unique())->orderBy('nama_lengkap')->pluck('nama_lengkap', 'id_user');
        $actionOptions = $recorded->pluck('aksi', 'aksi')->map(AuditLog::actionLabel(...))->sort();
        $tableOptions = $recorded->pluck('nama_tabel', 'nama_tabel')->sort();

        [$from, $until] = $this->dateRange($request);

        $filters = array_filter([
            'dari' => $from?->toDateString(),
            'sampai' => $until?->toDateString(),
            'pelaku' => $this->selectedOption($request->query('pelaku'), $userOptions),
            'aksi' => $this->selectedOption($request->query('aksi'), $actionOptions),
            'tabel' => $this->selectedOption($request->query('tabel'), $tableOptions),
        ], fn (?string $value): bool => $value !== null);

        $logs = AuditLog::query()
            ->with('user.role')
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $this->startOfDay($from)))
            ->when($until, fn (Builder $query) => $query->where('created_at', '<', $this->startOfDay($until->addDay())))
            ->when($filters['pelaku'] ?? null, fn (Builder $query, string $id) => $query->where('id_user', (int) $id))
            ->when($filters['aksi'] ?? null, fn (Builder $query, string $action) => $query->where('aksi', $action))
            ->when($filters['tabel'] ?? null, fn (Builder $query, string $table) => $query->where('nama_tabel', $table))
            ->orderByDesc('created_at')
            ->orderByDesc('id_log')
            ->paginate(self::PER_PAGE)
            ->appends($filters);

        return view('admin.log.index', [
            'logs' => $logs,
            'filters' => $filters,
            'userOptions' => $userOptions,
            'actionOptions' => $actionOptions,
            'tableOptions' => $tableOptions,
        ]);
    }

    public function show(AuditLog $log): View
    {
        $changes = $log->changes();

        return view('admin.log.show', [
            'log' => $log->load('user.role'),
            'changes' => $changes,
            'names' => $this->referencedNames($log, collect($changes)),
        ]);
    }

    /**
     * Awal hari menurut WIB; created_at tersimpan dalam UTC.
     */
    private function startOfDay(CarbonImmutable $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString(), 'Asia/Jakarta')->utc();
    }

    /**
     * Nama peran dan user untuk kolom yang hanya berisi ID.
     *
     * @param  Collection<int, array{field: string, before: mixed, after: mixed, changed: bool}>  $changes
     * @return array<string, array<array-key, string>>
     */
    private function referencedNames(AuditLog $log, Collection $changes): array
    {
        $userFields = $changes->whereIn('field', AuditLog::USER_FIELDS);
        $userIds = $userFields->pluck('before')->merge($userFields->pluck('after'))->filter()->unique();
        $userNames = $userIds->isEmpty() ? [] : User::whereKey($userIds)->pluck('nama_lengkap', 'id_user')->all();

        $names = array_fill_keys(AuditLog::USER_FIELDS, $userNames);

        $references = [
            'id_kategori' => [EventCategory::class, 'nama_kategori'],
            'id_lokasi' => [Location::class, 'nama_lokasi'],
            'id_penyelenggara' => [Organizer::class, 'nama_organisasi'],
            'id_event' => [Event::class, 'nama_event'],
        ];

        foreach ($references as $field => [$model, $nameColumn]) {
            $ids = $changes->where('field', $field)->flatMap(fn (array $change): array => [$change['before'], $change['after']])->filter();

            if ($ids->isNotEmpty()) {
                $names[$field] = $model::whereKey($ids)->pluck($nameColumn, (new $model)->getKeyName())->all();
            }
        }

        if ($changes->contains('field', 'id_role')) {
            $names['id_role'] = Role::all()->mapWithKeys(fn (Role $role): array => [$role->id_role => $role->label()])->all();

            if ($log->nama_tabel === (new UserGuide)->getTable()) {
                $names['id_role'][''] = UserGuide::PUBLIC_LABEL;
            }
        }

        return $names;
    }
}
