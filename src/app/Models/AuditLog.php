<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_LABELS = [
        'tambah_akun' => 'Tambah akun',
        'edit_akun' => 'Edit akun',
        'aktifkan_akun' => 'Aktifkan akun',
        'nonaktifkan_akun' => 'Nonaktifkan akun',
        'reset_password' => 'Reset kata sandi',
        'ubah_password' => 'Ubah kata sandi sendiri',
        'ubah_status_event' => 'Ubah status event',
        'ajukan_ulang_event' => 'Ajukan ulang event',
        'tambah_event' => 'Tambah event',
        'edit_event' => 'Edit event',
        'tambah_kategori' => 'Tambah kategori',
        'edit_kategori' => 'Edit kategori',
        'aktifkan_kategori' => 'Aktifkan kategori',
        'nonaktifkan_kategori' => 'Nonaktifkan kategori',
        'hapus_kategori' => 'Hapus kategori',
        'tambah_lokasi' => 'Tambah lokasi',
        'edit_lokasi' => 'Edit lokasi',
        'aktifkan_lokasi' => 'Aktifkan lokasi',
        'nonaktifkan_lokasi' => 'Nonaktifkan lokasi',
        'hapus_lokasi' => 'Hapus lokasi',
        'tambah_penyelenggara' => 'Tambah penyelenggara',
        'edit_penyelenggara' => 'Edit penyelenggara',
        'aktifkan_penyelenggara' => 'Aktifkan penyelenggara',
        'nonaktifkan_penyelenggara' => 'Nonaktifkan penyelenggara',
        'hapus_penyelenggara' => 'Hapus penyelenggara',
        'tambah_promosi' => 'Tambah promosi',
        'edit_promosi' => 'Edit promosi',
        'APPROVE_PERMIT' => 'Setujui izin',
        'REJECT_PERMIT' => 'Tolak izin',
        'VALIDATE_EVAL' => 'Validasi evaluasi',
        'RETURN_EVAL' => 'Kembalikan evaluasi',
        'tambah_panduan' => 'Tambah panduan',
        'edit_panduan' => 'Edit panduan',
        'hapus_panduan' => 'Hapus panduan',
    ];

    /**
     * Kolom data log yang berisi id_user.
     */
    public const USER_FIELDS = ['submitted_by', 'validator_id', 'pengambil_keputusan_id', 'updated_by', 'created_by', 'id_user'];

    protected $table = 'audit_logs';

    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_user',
        'aksi',
        'nama_tabel',
        'record_id',
        'data_sebelum',
        'data_sesudah',
        'ip_address',
    ];

    /**
     * Log bersifat append-only.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log audit tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Log audit tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
        ];
    }

    /**
     * Mencatat aksi user yang sedang login. Atribut $hidden milik model
     * dan semua kolom password selalu dibuang dari data yang disimpan.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(string $action, Model $target, ?array $before = null, ?array $after = null): self
    {
        $withoutHidden = fn (?array $data): ?array => $data === null
            ? null
            : array_filter(
                array_diff_key($data, array_flip($target->getHidden())),
                fn (string $field): bool => ! Str::contains($field, ['password', 'token'], ignoreCase: true),
                ARRAY_FILTER_USE_KEY,
            );

        return self::create([
            'id_user' => auth()->id(),
            'aksi' => $action,
            'nama_tabel' => $target->getTable(),
            'record_id' => (string) $target->getKey(),
            'data_sebelum' => $withoutHidden($before),
            'data_sesudah' => $withoutHidden($after),
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Menyimpan model beserta lognya. Data baru dicatat lengkap, sedangkan
     * perubahan hanya kolom yang berbeda. Tanpa perbedaan, tidak ada log.
     */
    public static function saveAndRecord(string $action, Model $model): void
    {
        $before = $model->exists ? self::snapshot($model->newFromBuilder($model->getRawOriginal())) : null;
        $after = self::snapshot($model);

        if ($before !== null) {
            $after = array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH);
            $before = array_intersect_key($before, $after);
        }

        if ($after === []) {
            return;
        }

        DB::transaction(function () use ($action, $model, $before, $after): void {
            $model->save();
            self::record($action, $model, $before, $after);
        });
    }

    public static function deleteAndRecord(string $action, Model $model): void
    {
        DB::transaction(function () use ($action, $model): void {
            $model->delete();
            self::record($action, $model, before: self::snapshot($model));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(Model $model): array
    {
        $values = $model->only($model->getFillable());

        foreach ($values as $field => $value) {
            if ($value instanceof CarbonInterface) {
                $values[$field] = $model->hasCast($field, 'date') ? $value->toDateString() : $value->toJSON();
            }
        }

        return $values;
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? $action;
    }

    /**
     * Perbandingan per kolom. Pada penambahan atau penghapusan, semua kolom
     * dianggap berubah karena salah satu sisinya tidak ada.
     *
     * @return array<int, array{field: string, before: mixed, after: mixed, changed: bool}>
     */
    public function changes(): array
    {
        $before = $this->data_sebelum ?? [];
        $after = $this->data_sesudah ?? [];

        return array_map(fn (string $field): array => [
            'field' => $field,
            'before' => $before[$field] ?? null,
            'after' => $after[$field] ?? null,
            'changed' => array_key_exists($field, $before) !== array_key_exists($field, $after)
                || ($before[$field] ?? null) !== ($after[$field] ?? null),
        ], array_keys($before + $after));
    }

    /**
     * Nilai kolom untuk dibaca admin.
     *
     * @param  array<array-key, string>  $names  Nama untuk nilai berupa ID; kunci '' untuk nilai null
     */
    public static function formatValue(mixed $value, array $names = []): string
    {
        return match (true) {
            $value === null => $names[''] ?? '(kosong)',
            $value === '' => '(kosong)',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_int($value) && isset($names[$value]) => "{$names[$value]} (ID {$value})",
            is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T[\d:.]+Z$/', $value) === 1 => Carbon::parse($value)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
