<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class UserGuide extends Model
{
    use HasFactory;

    public const CREATED_AT = null;

    /**
     * Semua PDF, termasuk panduan publik, hanya disajikan lewat route yang
     * memeriksa hak akses.
     */
    public const DISK = 'supabase_private';

    public const MAX_KILOBYTES = 10240;

    public const PUBLIC_LABEL = 'Publik';

    protected $table = 'user_guides';

    protected $primaryKey = 'id_panduan';

    protected $fillable = [
        'id_role',
        'updated_by',
        'judul_panduan',
        'konten_file',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'id_role' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * Peran yang dapat menjadi sasaran panduan. Masyarakat tidak login,
     * sehingga panduannya adalah panduan publik (id_role null).
     *
     * @return Collection<int, Role>
     */
    public static function audienceRoles(): Collection
    {
        return Role::where('nama_role', '!=', 'masyarakat')->orderBy('id_role')->get();
    }

    public static function storeFile(UploadedFile $file): string
    {
        return $file->storeAs('panduan', Str::uuid().'.pdf', self::DISK)
            ?: throw new RuntimeException('Berkas panduan gagal disimpan.');
    }

    /**
     * Kegagalan menghapus hanya dilaporkan, karena data sudah tersimpan.
     */
    public static function deleteFile(?string $path): void
    {
        if ($path !== null) {
            rescue(fn () => Storage::disk(self::DISK)->delete($path));
        }
    }

    public function isPublic(): bool
    {
        return $this->id_role === null;
    }

    public function audienceLabel(): string
    {
        return $this->isPublic() ? self::PUBLIC_LABEL : $this->role->label();
    }

    public function downloadName(): string
    {
        return Str::slug(str_replace('.', '-', "{$this->judul_panduan} versi {$this->versi}")).'.pdf';
    }

    public function scopePublic(Builder $query): void
    {
        $query->whereNull('id_role');
    }

    /**
     * Panduan untuk peran user ditambah panduan publik.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('id_role')->orWhere('id_role', $user->id_role));
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }
}
